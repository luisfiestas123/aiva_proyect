<?php

namespace App\Modules\Messaging\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Agente conversacional con herramientas (function calling).
 *
 * Deja que el LLM conduzca la conversación y la selección de producto consultando
 * el catálogo REAL (no inventa) y gestionando el carrito mediante herramientas:
 *   - buscar_productos(consulta)
 *   - agregar_al_carrito(sku, cantidad)
 *   - ver_carrito()
 *
 * Agnóstico al rubro. Devuelve ['reply_text' => string, 'used_model' => string,
 * 'did_add' => bool] o null si no se pudo (para que el flujo determinístico siga).
 */
class ConversationalAgentService
{
    protected ConversationStateManager $state;

    /** Imágenes de producto a enviar junto a la respuesta (las despacha el gateway). */
    protected array $pendingAttachments = [];

    public function __construct()
    {
        $this->state = new ConversationStateManager();
    }

    /**
     * @param array $ctx tenant_id, conversation_id, system_prompt, catalog_link,
     *                   history (Collection de mensajes), user_message, ai_cfg (array)
     */
    public function handle(array $ctx): ?array
    {
        $tenantId = (int)($ctx['tenant_id'] ?? 0);
        $conversationId = (string)($ctx['conversation_id'] ?? '');
        $systemPrompt = (string)($ctx['system_prompt'] ?? '');
        $catalogLink = (string)($ctx['catalog_link'] ?? '');
        $userMessage = (string)($ctx['user_message'] ?? '');
        $history = $ctx['history'] ?? collect();
        $aiCfg = $ctx['ai_cfg'] ?? [];

        [$apiKey, $endpoint, $models] = $this->resolveProvider($aiCfg);
        if (empty($apiKey)) {
            return null; // Sin llave -> que el flujo normal maneje.
        }

        $toolsInstruction = "\n\n=== HERRAMIENTAS Y REGLAS DEL AGENTE ===\n"
            . "Tienes herramientas para consultar el catálogo REAL y gestionar el pedido.\n"
            . "- USA 'buscar_productos' ANTES de afirmar disponibilidad, precio o compatibilidad. NUNCA inventes productos, precios ni modelos.\n"
            . "- Si el cliente pide algo que NO aparece en el catálogo, díselo con claridad y ofrece lo que SÍ hay.\n"
            . "- Para agregar algo al pedido usa 'agregar_al_carrito' con el SKU exacto del producto encontrado.\n"
            . "- Cuando el cliente pida una FOTO o IMAGEN de un producto, LLAMA a 'enviar_foto_producto' con el SKU exacto (NO digas que no puedes enviar imágenes; sí puedes). Si devuelve que no hay imagen, dilo con naturalidad y ofrece el catálogo.\n"
            . "- NUNCA escribas marcadores de imagen como '[Imagen de referencia]' ni '[Foto del producto]'.\n"
            . "- Usa 'ver_carrito' si el cliente pregunta por su pedido o el total.\n"
            . ($catalogLink !== '' ? "- Enlace del catálogo virtual: {$catalogLink} (compártelo si lo piden).\n" : '')
            . "- Responde natural, cercano y breve, como un vendedor humano por WhatsApp. No repitas preguntas ya respondidas.\n";

        $memory = $this->buildMemoryContext($tenantId, $conversationId, (string)($ctx['customer_name'] ?? ''));
        $messages = [['role' => 'system', 'content' => $systemPrompt . $toolsInstruction . $memory]];
        foreach ($history->take(-24) as $m) {
            $role = $m->sender_type === 'CUSTOMER' ? 'user' : 'assistant';
            $content = trim(preg_replace('#https?://[^\s]+#', '', (string)$m->content));
            if ($content === '') $content = (string)$m->content;
            if ($content !== '') $messages[] = ['role' => $role, 'content' => $content];
        }
        // El mensaje actual ya puede venir en el history; si no, lo añadimos.
        $lastUser = $history->last();
        if (!$lastUser || $lastUser->sender_type !== 'CUSTOMER') {
            $messages[] = ['role' => 'user', 'content' => $userMessage];
        }

        $tools = $this->toolSchema();
        $didAdd = false;
        $usedModel = $models[0] ?? 'agent';

        try {
            $buildReply = function (string $reply) use ($usedModel, &$didAdd) {
                $reply = preg_replace('/\[\s*(?:imagen|img|image|foto|photo|picture)\b[^\]]*\]/iu', '', trim($reply));
                $reply = trim(preg_replace('/[ \t]{2,}/', ' ', (string)$reply));
                if ($reply === '') {
                    $reply = !empty($this->pendingAttachments) ? 'Te comparto la imagen solicitada.' : '¿Te ayudo con algo más?';
                }
                return [
                    'reply_text' => $reply,
                    'used_model' => $usedModel,
                    'did_add' => $didAdd,
                    'attachments' => $this->pendingAttachments,
                    'media_url' => $this->pendingAttachments[0]['url'] ?? null,
                ];
            };

            $maxRounds = 4;
            $toolSeen = [];
            \Illuminate\Support\Facades\Log::info("[Agent] start tenant={$tenantId} conv={$conversationId} model={$usedModel}");

            for ($round = 0; $round < $maxRounds; $round++) {
                $lastRound = ($round === $maxRounds - 1);
                $payload = [
                    'model' => $usedModel,
                    'messages' => $messages,
                    'temperature' => 0.4,
                ];
                // En la última ronda forzamos un cierre de texto (sin herramientas).
                if (!$lastRound) {
                    $payload['tools'] = $tools;
                    $payload['tool_choice'] = 'auto';
                }

                $resp = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $apiKey,
                    'Content-Type' => 'application/json',
                ])->timeout(10)->post($endpoint, $payload);

                if (!$resp->successful()) {
                    Log::warning('[Agent] LLM call failed r' . $round . ': ' . $resp->status() . ' ' . substr($resp->body(), 0, 300));
                    // Si ya habíamos encolado una imagen, devolvemos algo útil en vez de null.
                    return !empty($this->pendingAttachments) ? $buildReply('Te comparto la imagen solicitada.') : null;
                }

                $data = $resp->json();
                $choice = $data['choices'][0]['message'] ?? null;
                if (!$choice) return !empty($this->pendingAttachments) ? $buildReply('') : null;

                $toolCalls = $choice['tool_calls'] ?? [];
                if (empty($toolCalls)) {
                    return $buildReply((string)($choice['content'] ?? ''));
                }

                $messages[] = [
                    'role' => 'assistant',
                    'content' => $choice['content'] ?? '',
                    'tool_calls' => $toolCalls,
                ];

                foreach ($toolCalls as $tc) {
                    $fn = $tc['function']['name'] ?? '';
                    $argsRaw = $tc['function']['arguments'] ?? '{}';
                    $args = json_decode($argsRaw, true);
                    if (!is_array($args)) $args = [];

                    // Anti-repetición: no ejecutar la misma herramienta con los mismos args más de 2 veces.
                    $sig = $fn . '|' . json_encode($args);
                    $toolSeen[$sig] = ($toolSeen[$sig] ?? 0) + 1;
                    if ($toolSeen[$sig] > 2) {
                        $messages[] = [
                            'role' => 'tool',
                            'tool_call_id' => $tc['id'] ?? ('call_' . $round),
                            'content' => json_encode(['nota' => 'ya_ejecutado_responde_al_cliente'], JSON_UNESCAPED_UNICODE),
                        ];
                        continue;
                    }

                    \Illuminate\Support\Facades\Log::info("[Agent] tool={$fn} args={$argsRaw}");
                    [$result, $added] = $this->execTool($tenantId, $conversationId, $fn, $args);
                    if ($added) $didAdd = true;
                    $messages[] = [
                        'role' => 'tool',
                        'tool_call_id' => $tc['id'] ?? ('call_' . $round),
                        'content' => json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    ];
                }
            }
            // No debería llegar aquí; por si acaso, cierre seguro.
            return $buildReply('');
        } catch (\Throwable $e) {
            Log::error('ConversationalAgentService error: ' . $e->getMessage());
            return null;
        }
    }

    protected function resolveProvider(array $aiCfg): array
    {
        $provider = $aiCfg['provider'] ?? 'GROQ';
        $groq = trim((string)($aiCfg['groq_key'] ?? ''));
        $openai = trim((string)($aiCfg['openai_key'] ?? ''));
        $orouter = trim((string)($aiCfg['openrouter_key'] ?? ''));

        if ($provider === 'OPENROUTER' && $orouter !== '') {
            $base = rtrim((string)($aiCfg['openrouter_base'] ?? 'https://openrouter.ai/api/v1'), '/');
            return [$orouter, $base . '/chat/completions', [(string)($aiCfg['openrouter_model'] ?? 'openai/gpt-4o-mini')]];
        }
        $key = $groq !== '' ? $groq : $openai;
        $isGroq = str_starts_with($key, 'gsk_');
        $endpoint = $isGroq ? 'https://api.groq.com/openai/v1/chat/completions' : 'https://api.openai.com/v1/chat/completions';
        // Modelos con soporte de herramientas (function calling).
        $models = $isGroq ? ['llama-3.3-70b-versatile'] : ['gpt-4o-mini'];
        return [$key, $endpoint, $models];
    }

    protected function toolSchema(): array
    {
        return [
            [
                'type' => 'function',
                'function' => [
                    'name' => 'buscar_productos',
                    'description' => 'Busca productos en el catálogo real del negocio por nombre, SKU, marca, modelo, compatibilidad o característica. Úsalo antes de afirmar disponibilidad o precio.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'consulta' => ['type' => 'string', 'description' => 'Términos a buscar, p. ej. "carenado pulsar ns200" o "aceite 10w40".'],
                        ],
                        'required' => ['consulta'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'agregar_al_carrito',
                    'description' => 'Agrega un producto al pedido del cliente usando su SKU exacto (obtenido de buscar_productos).',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'sku' => ['type' => 'string', 'description' => 'SKU exacto del producto.'],
                            'cantidad' => ['type' => 'integer', 'description' => 'Cantidad a agregar (por defecto 1).'],
                        ],
                        'required' => ['sku'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'enviar_foto_producto',
                    'description' => 'Envía al cliente la foto de un producto por WhatsApp usando su SKU exacto. Úsalo cuando el cliente pida ver una imagen/foto de un producto.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'sku' => ['type' => 'string', 'description' => 'SKU exacto del producto cuya foto se enviará.'],
                        ],
                        'required' => ['sku'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'ver_carrito',
                    'description' => 'Devuelve los ítems actuales del pedido del cliente y el total acumulado.',
                    'parameters' => ['type' => 'object', 'properties' => (object)[]],
                ],
            ],
        ];
    }

    /** @return array{0: array, 1: bool} [resultado, agregó_al_carrito] */
    protected function execTool(int $tenantId, string $conversationId, string $fn, array $args): array
    {
        if ($fn === 'buscar_productos') {
            return [$this->searchProducts($tenantId, (string)($args['consulta'] ?? '')), false];
        }
        if ($fn === 'agregar_al_carrito') {
            return $this->addToCart($tenantId, $conversationId, (string)($args['sku'] ?? ''), (int)($args['cantidad'] ?? 1));
        }
        if ($fn === 'ver_carrito') {
            return [$this->viewCart($tenantId, $conversationId), false];
        }
        if ($fn === 'enviar_foto_producto') {
            return [$this->queueProductPhoto($tenantId, (string)($args['sku'] ?? '')), false];
        }
        return [['error' => 'herramienta_desconocida'], false];
    }

    protected function searchProducts(int $tenantId, string $query): array
    {
        $query = trim($query);
        $q = DB::table('products')->where('tenant_id', $tenantId);
        if ($query !== '') {
            $terms = array_filter(preg_split('/\s+/', $query));
            $q->where(function ($w) use ($terms) {
                foreach ($terms as $t) {
                    $like = '%' . $t . '%';
                    $w->orWhere('name', 'like', $like)
                      ->orWhere('sku', 'like', $like)
                      ->orWhere('search_keywords', 'like', $like)
                      ->orWhere('compatibility', 'like', $like)
                      ->orWhere('attributes', 'like', $like);
                }
            });
        }
        $rows = $q->limit(15)->get();
        $out = [];
        foreach ($rows as $p) {
            $compat = is_string($p->compatibility ?? null) ? json_decode($p->compatibility, true) : ($p->compatibility ?? null);
            $attrs = is_string($p->attributes ?? null) ? json_decode($p->attributes, true) : ($p->attributes ?? null);
            $compat = is_array($compat) ? ($compat[0] ?? $compat) : [];
            $attrs = is_array($attrs) ? $attrs : [];
            $out[] = [
                'sku' => $p->sku,
                'nombre' => $p->name,
                'precio' => (float)($p->base_price ?? $p->price ?? 0),
                'marca' => $compat['brand'] ?? ($attrs['brand'] ?? null),
                'modelo' => $compat['model'] ?? ($attrs['model'] ?? null),
                'compatibilidad' => $compat['year_raw'] ?? null,
                'color' => $attrs['color'] ?? null,
                'disponible' => ($p->stock_status ?? 'UNKNOWN') !== 'OUT_OF_STOCK',
            ];
        }
        return ['encontrados' => count($out), 'productos' => $out];
    }

    protected function addToCart(int $tenantId, string $conversationId, string $sku, int $qty): array
    {
        $sku = trim($sku);
        $qty = max(1, $qty);
        if ($sku === '') return [['ok' => false, 'motivo' => 'sku_vacio'], false];

        $p = DB::table('products')->where('tenant_id', $tenantId)->where('sku', $sku)->first();
        if (!$p) return [['ok' => false, 'motivo' => 'sku_no_encontrado', 'sku' => $sku], false];

        $price = (float)($p->base_price ?? $p->price ?? 0);
        try {
            $this->state->addItemToCart($tenantId, $conversationId, (int)$p->id, $p->name, $price, $qty);
        } catch (\Throwable $e) {
            return [['ok' => false, 'motivo' => 'error_carrito'], false];
        }
        $cart = $this->state->getCart($tenantId, $conversationId);
        return [[
            'ok' => true,
            'agregado' => ['sku' => $sku, 'nombre' => $p->name, 'cantidad' => $qty, 'precio_unitario' => $price],
            'total_acumulado' => (float)($cart['subtotal'] ?? 0),
        ], true];
    }

    protected function viewCart(int $tenantId, string $conversationId): array
    {
        $cart = $this->state->getCart($tenantId, $conversationId);
        return [
            'items' => $cart['items'] ?? [],
            'total' => (float)($cart['subtotal'] ?? 0),
        ];
    }

    /**
     * Resumen de memoria de la conversación para dar continuidad (hilo del tema):
     * cliente, pedido en curso y último producto consultado.
     */
    protected function buildMemoryContext(int $tenantId, string $conversationId, string $customerName = ''): string
    {
        $parts = [];
        if (trim($customerName) !== '') {
            $parts[] = "Cliente: " . trim($customerName) . ".";
        }

        try {
            $cart = $this->state->getCart($tenantId, $conversationId);
            $items = $cart['items'] ?? [];
            if (!empty($items)) {
                $lines = [];
                foreach ($items as $it) {
                    $n = $it['name'] ?? 'ítem';
                    $q = $it['quantity'] ?? 1;
                    $lines[] = "{$q}x {$n}";
                }
                $parts[] = "Pedido en curso: " . implode(', ', $lines)
                    . ". Total: S/ " . number_format((float)($cart['subtotal'] ?? 0), 2) . ".";
            }
        } catch (\Throwable $e) {}

        try {
            $last = $this->state->getLastResolvedTechnicalProduct($tenantId, $conversationId);
            if ($last && !empty($last['name'])) {
                $parts[] = "Último producto consultado: " . $last['name']
                    . (!empty($last['sku']) ? " (SKU " . $last['sku'] . ")" : "") . ".";
            }
        } catch (\Throwable $e) {}

        if (empty($parts)) return '';

        return "\n\n=== MEMORIA DE LA CONVERSACIÓN (mantén el hilo) ===\n"
            . implode("\n", $parts)
            . "\nCuando el cliente diga 'ese', 'el mismo', 'ese modelo' o similar, se refiere a lo último hablado. "
            . "No vuelvas a preguntar datos que ya están arriba o en el historial.\n";
    }

    /** Encola la foto del producto (por SKU) para que el gateway la envíe junto a la respuesta. */
    protected function queueProductPhoto(int $tenantId, string $sku): array
    {
        $sku = trim($sku);
        if ($sku === '') return ['ok' => false, 'motivo' => 'sku_vacio'];

        $p = DB::table('products')->where('tenant_id', $tenantId)->where('sku', $sku)->first();
        if (!$p) return ['ok' => false, 'motivo' => 'sku_no_encontrado', 'sku' => $sku];

        // Imagen principal: de la galería (product_images) o del campo image_path.
        $imgPath = null;
        if (\Illuminate\Support\Facades\Schema::hasTable('product_images')) {
            $img = DB::table('product_images')
                ->where('tenant_id', $tenantId)->where('product_id', $p->id)
                ->orderByDesc('is_primary')->orderBy('position')->orderBy('id')->first();
            if ($img) $imgPath = $img->image_path;
        }
        if (!$imgPath) {
            $imgPath = $p->image_path ?? null;
        }
        if (!$imgPath) {
            return ['ok' => false, 'motivo' => 'sin_imagen', 'sku' => $sku, 'nombre' => $p->name];
        }

        // Normalizar a ruta relativa /uploads/... (el gateway la resuelve contra public/).
        $rel = $imgPath;
        if (is_string($imgPath) && str_contains($imgPath, '/uploads/')) {
            $rel = substr($imgPath, strpos($imgPath, '/uploads/'));
        }

        // Evitar duplicados.
        foreach ($this->pendingAttachments as $a) {
            if (($a['url'] ?? null) === $rel) {
                return ['ok' => true, 'enviando' => $p->name, 'nota' => 'ya_en_cola'];
            }
        }
        $this->pendingAttachments[] = [
            'url' => $rel,
            'file_path' => $rel,
            'caption' => $p->name,
        ];
        return ['ok' => true, 'enviando' => $p->name, 'sku' => $sku];
    }
}
