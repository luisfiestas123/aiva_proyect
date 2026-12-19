# AIVA — Evaluación del Asistente IA, Envío de Medios y Knowledge Hub

**Documento ID:** `AIVA-R4-05C-EVAL-ASISTENTE-MEDIOS-KNOWLEDGEHUB-01`
**Fecha:** 19 de diciembre de 2026
**Base:** pruebas reales del tenant 12 (Carenados) por WhatsApp + inspección de código y del Excel real.
**Modalidad:** solo evaluación (sin cambios de código). Diagnóstico con causa raíz y arreglo propuesto por punto.

---

## Resumen

Las incoherencias NO vienen del modelo de IA (`openai/gpt-4o-mini` **sí** soporta imágenes y es capaz). Vienen de tres capas propias de AIVA:
1. El **clasificador de intención y la cascada de reglas** están afinados para un restaurante (Wallpa), no para autopartes; y un estado de "aclaración pendiente" se queda pegado y genera bucles.
2. El **envío de imágenes** nunca ocurre: la IA escribe un texto placeholder y, además, no hay imágenes de producto asociadas.
3. El **Knowledge Hub** extrae mal el Excel (precios en S/0.00), pierde datos clave (SKU, modelo, compatibilidad) y deja todo en "borradores" sin importar al catálogo que el cerebro consulta.

---

## A. Coherencia conversacional

**A1 — El clasificador de intención está sesgado a comida y no entiende "¿a qué se dedica?/¿qué vende?".**
`IntentResolverService` usa palabras clave como `gaseosa, bebidas, platos, wallpa, 1/4, mostrito, bbq`. Para Carenados eso no aplica, y no existe una intención tipo `BUSINESS_INFO` para "¿qué vende?", "¿a qué se dedica?". Esas frases caen a `GENERAL_QUERY` o peor, al parser técnico.
→ **Arreglo:** agregar intención `BUSINESS_INFO` (responder desde el perfil/knowledge del negocio) y quitar el sesgo de rubro (que las keywords vengan del catálogo del tenant, no fijas de comida).

**A2 — Bucle de "¿Para qué modelo lo necesitas?" (lo más visible).**
Cuando el parser técnico no identifica un modelo, deja un estado de *aclaración pendiente* (`setPendingTechnicalClarification`). A partir de ahí, **todo** mensaje siguiente ("A qué se dedica", "Que vende", "Le pregunté que vende") se interpreta como respuesta a esa aclaración y **re-emite la misma pregunta**.
Ref: `TenantBrainController` ~1034–1096; `ConversationStateManager::setPendingTechnicalClarification`.
→ **Arreglo:** la aclaración pendiente debe (a) caducar tras 1 intento o cambio de tema, y (b) re-clasificar la intención del mensaje antes de asumir que es la respuesta a la aclaración.

**A3 — El carrito agrega productos sin confirmación.**
"Para la pulsar" (que era la respuesta a "¿para qué modelo?") se tomó como `ADD_TO_CART` y agregó "Kit carenado urbano completo S/640". Luego "Quisiera una imagen" y "pásame una imagen" **volvieron a agregar** (+640, total 1,280). El `aiva-multi-item-cart-orchestrator` agrega ante señales débiles.
→ **Arreglo:** separar "elegir modelo/ver producto" de "agregar al carrito"; exigir intención/confirmación explícita antes de sumar al pedido; nunca agregar en mensajes cuya intención real es pedir una imagen.

**A4 — Modo Humano/IA intermitente.**
El terminal muestra "Intervención Humana activa… La IA no respondió" para los primeros "Hola" y luego la IA sí responde. El cambio AI↔HUMAN_HANDOVER es inconsistente al inicio de conversación.
→ **Arreglo:** revisar la regla que activa handover (parece dispararse por defecto en los primeros mensajes) y el arranque en modo AI.

---

## B. Envío de imágenes / medios

**B1 — El modelo sí soporta imágenes.** `openai/gpt-4o-mini` acepta imágenes de entrada (visión) por la API de chat (y por OpenRouter). No es el limitante.

**B2 — La IA responde con un placeholder en vez de enviar la imagen.**
Se vio la respuesta literal `[Imagen de referencia del carenado]`. Eso lo generó el LLM como texto; el sistema no lo convierte en un envío real de media. El envío real solo ocurre por el camino `MEDIA_DISPATCH`/`REQUEST_MEDIA` (`TenantBrainController` ~736–862), que **no se activó** para "pásame una imagen de ese carenado" (el clasificador lo mandó a carrito).
→ **Arreglo:** detectar bien la intención "enviar imagen/foto del producto X" y resolver+adjuntar el asset; e instruir al LLM a NO fabricar placeholders de imagen.

**B3 — No hay imágenes de producto que enviar.**
El catálogo de carenados no está publicado y no tiene imágenes por producto (solo existen las *cartas* del restaurante en `commercial_media`). Para que "mándame la foto del Kit X" funcione, cada producto necesita su imagen asociada por SKU (`product_visual_references` / `commercial_media`).
→ **Arreglo:** flujo para subir y **vincular** la foto de cada producto (ver C4).

**B4 — Entrada de imágenes del cliente (decisión de producto).**
Hoy el chat normal tiene Vision deshabilitado salvo para comprobantes de pago (política "Pixel Firewall"). Si quieres que el cliente mande una foto y el asistente **reconozca el producto**, hay que habilitarlo explícitamente para ese caso (no afecta la regla de que el precio nunca sale de la imagen).

---

## C. Knowledge Hub / ingesta de catálogo

**C1 — BUG de precios en S/0.00 (causa raíz exacta).**
El Excel de carenados tiene cabeceras en la fila 4: `SKU | CATEGORÍA | PRODUCTO | MARCA | MODELO | AÑO/COMPATIBILIDAD | TIPO/PRESENTACIÓN | MATERIAL | COLOR | PRECIO (S/) | STOCK | VALOR STOCK (S/) | ESTADO | DESCRIPCIÓN`.
El parser (`ExcelMenuParserService::processRawRowsToItems`, ~203) detecta la columna de precio con el patrón `precio|costo|pvp|valor|importe|s/`. **Dos** columnas coinciden: `PRECIO (S/)` y `VALOR STOCK (S/)` (contiene "valor" y "s/"). Como el código deja ganar al **último match**, la columna de precio queda apuntando a `VALOR STOCK (S/)`, que está **vacía** → todos los precios = 0.00.
→ **Arreglo:** puntuar cabeceras (preferir `precio` sobre `valor`), excluir columnas con `stock`, y no sobrescribir el mapeo si ya se encontró una columna "precio".

**C2 — Se pierden los datos ricos del Excel.**
El extractor solo guarda `name/category/price/description`. El Excel trae **SKU, marca, modelo, año/compatibilidad, material, color, stock** — justo lo que el asistente necesita para responder bien en autopartes (y para desambiguar por modelo sin bucles).
→ **Arreglo:** mapear esas columnas a atributos del producto (`canonical_catalog_items` / atributos de `products`).

**C3 — Los borradores nunca llegan al catálogo.**
Hay "15 Pending Approval" sin importar. El catálogo oficial que consulta el cerebro está vacío/parcial, lo que **alimenta los bucles de desambiguación** (no hay productos reales que emparejar) y los precios 0.
→ **Arreglo:** corregir C1 primero, luego aprobar/importar; revisar que "Aprobar Todos e Importar" publique con precio y atributos correctos.

**C4 — No hay vínculo foto ↔ producto.**
Se pueden subir PDF/fotos como "recursos", pero no existe un flujo para asociar **la imagen de cada producto por SKU**. Sin eso, B2/B3 no se resuelven.
→ **Arreglo:** permitir cargar imágenes por producto (o por SKU) y guardarlas en `product_visual_references`.

**C5 — Fallbacks de comida hardcodeados.**
Si la detección de "excel" falla, el extractor inyecta items de muestra de restaurante (Pollo a la Brasa, etc.) con precios fijos, contaminando catálogos de otros rubros (`BusinessKnowledgeController::extractSampleProductsFromSource`).
→ **Arreglo:** eliminar los datos de muestra o aislarlos a un modo demo explícito.

---

## Prioridad sugerida

**P1 — rápidas y de alto impacto (desbloquean todo lo demás):**
- C1 (precio 0) + C3 (aprobar/importar) → el catálogo queda con precios reales y vivo.
- A2 (romper el bucle de aclaración) + A1 (intención "¿qué vende?/a qué se dedica?").

**P2:**
- A3 (el carrito exige confirmación; no agregar al pedir imagen).
- B2 + B3/C4 (enviar imagen real + vincular foto a producto).

**P3:**
- C2 (atributos ricos: SKU, modelo, compatibilidad), A4 (modo humano), B4 (decidir visión de producto).

---

## Recomendación

Empezar por **C1 + C3** (que el catálogo de carenados tenga precios y esté publicado) porque además reduce de inmediato los bucles de desambiguación, y luego **A1 + A2** (coherencia conversacional). Cada arreglo en su propio cambio, con respaldo y verificación, como venimos haciendo.

*Evaluación en solo lectura; no se modificó código en esta fase.*
