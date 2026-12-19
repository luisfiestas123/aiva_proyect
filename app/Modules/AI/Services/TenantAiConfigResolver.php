<?php

namespace App\Modules\AI\Services;

use Illuminate\Support\Facades\DB;

/**
 * Resuelve la configuración del motor de IA de forma HÍBRIDA (R4-05B):
 *  1) Primero toma lo que el dueño del negocio guardó por tenant en
 *     business_settings.preferences['ai'].
 *  2) Para cualquier valor que el negocio no haya definido, usa el valor GLOBAL
 *     del .env / config('aiva.ai') como respaldo.
 *
 * Así cada negocio (tenant) puede traer su propia llave/modelo/proveedor, y si no
 * configura nada, opera con la configuración global de la plataforma.
 */
class TenantAiConfigResolver
{
    public static function resolve(int $tenantId): array
    {
        $ai = [];
        try {
            $pref = DB::table('business_settings')->where('tenant_id', $tenantId)->value('preferences');
            if (!empty($pref)) {
                $decoded = json_decode($pref, true);
                if (is_array($decoded) && isset($decoded['ai']) && is_array($decoded['ai'])) {
                    $ai = $decoded['ai'];
                }
            }
        } catch (\Throwable $e) {
            $ai = [];
        }

        return [
            'provider'         => strtoupper((string) ($ai['provider'] ?? env('AI_PROVIDER', 'GROQ'))),
            'groq_key'         => (string) ($ai['groq']['key'] ?? env('GROQ_API_KEY', '')),
            'groq_model'       => (string) ($ai['groq']['model'] ?? env('GROQ_MODEL', 'openai/gpt-oss-120b')),
            'openai_key'       => (string) ($ai['openai']['key'] ?? env('OPENAI_API_KEY', '')),
            'gemini_key'       => (string) ($ai['gemini']['key'] ?? env('GEMINI_API_KEY', '')),
            'ollama_url'       => (string) ($ai['ollama']['url'] ?? env('OLLAMA_BASE_URL', 'http://127.0.0.1:11434')),
            'ollama_model'     => (string) ($ai['ollama']['model'] ?? env('OLLAMA_MODEL', 'llama3.2')),
            'openrouter_key'   => (string) ($ai['openrouter']['key'] ?? env('OPENROUTER_API_KEY', '')),
            'openrouter_model' => (string) ($ai['openrouter']['model'] ?? env('OPENROUTER_MODEL', 'openai/gpt-4o-mini')),
            'openrouter_base'  => (string) ($ai['openrouter']['base_url'] ?? env('OPENROUTER_BASE_URL', 'https://openrouter.ai/api/v1')),
            'deepseek_key'     => (string) ($ai['deepseek']['key'] ?? env('DEEPSEEK_API_KEY', '')),
        ];
    }
}
