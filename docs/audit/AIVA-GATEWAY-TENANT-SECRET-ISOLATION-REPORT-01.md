# AIVA Enterprise SaaS — Gateway Tenant Secret Isolation Audit Report

**ID:** `AIVA-GATEWAY-TENANT-SECRET-ISOLATION-REPORT-01`  
**Directiva:** `AIVA-SECURITY-RESIDUAL-CLOSURE-AND-PROJECT-CONTINUATION-01`  
**Ambiente:** `C:\xampp\htdocs\AIVA` (LOCAL ONLY, MySQL Port 3308 `aiva_test`, PHP 8.2)  
**Fecha:** 2026-11-09  
**Estado:** `VERIFIED / MATHEMATICALLY SOUND`  
**Git/GitHub:** `PROHIBIDO`

---

## 1. OBJETIVO Y ARQUITECTURA DEL GATEWAY DE MENSAJERÍA

El presente documento certifica la auditoría exhaustiva del flujo de seguridad, autenticación y resolución determinística de contexto implementado en `App\Shared\Middleware\GatewayAuthMiddleware`.

### 1.1 Principio de Autoridad Determinística

Bajo la arquitectura de AIVA SaaS, el Gateway de Mensajería (WhatsApp/QR Gateway) es un componente de transporte. **Ningún `tenant_id` suministrado por el cliente o transportado en el payload es aceptado como autoridad suficiente.**

El flujo de ejecución del middleware opera en 7 pasos inmutables:
```mermaid
graph TD
    A["Request entrante a /api/v1/messaging/*"] --> B{"¿Credenciales presentes en Header?"}
    B -- No --> C["401 UNAUTHORIZED_GATEWAY"]
    B -- Sí (Bearer / X-Gateway-Secret) --> D{"¿Token coincide con Master Secret o tenant_settings?"}
    D -- No --> C
    D -- Sí (tenant_settings) --> E["officialTenantId = setting.tenant_id"]
    D -- Sí (Master Secret) --> F["Resolver binding estricto en WhatsAppChannelResolver"]
    F -- No resuelto / 0 bindings --> G["422 TENANT_UNRESOLVED"]
    F -- Ambigüedad / >1 bindings --> H["409 TENANT_CONTEXT_MISMATCH"]
    F -- 1 Binding activo --> I["officialTenantId = matchedTenantId"]
    E --> J{"¿Cliente declaró tenant_id claim?"}
    I --> J
    J -- Sí y declarado != officialTenantId --> K["409 TENANT_CONTEXT_MISMATCH"]
    J -- Coincide o no declarado --> L["Construir TenantContextDTO inmutable"]
    L --> M["Ejecutar Controller con TenantContext::setContext"]
```

---

## 2. MATRIZ DE VERIFICACIÓN EMPÍRICA (8 CONDICIONES CERTIFICADAS)

Las pruebas automatizadas residen en `tests/Feature/Security/GatewayTenantSecretIsolationTest.php` y fueron ejecutadas sobre MySQL en el puerto 3308:

| # | Condición Evaluada | Vector de Entrada | Código HTTP Esperado | Código HTTP Obtenido | Resultado |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **1** | Sin credenciales | Sin headers de autorización | `401 Unauthorized` | `401 UNAUTHORIZED_GATEWAY` | **PASS** |
| **2** | Secreto inválido | `Authorization: Bearer invalid_secret_999` | `401 Unauthorized` | `401 UNAUTHORIZED_GATEWAY` | **PASS** |
| **3** | Secreto por query string | `POST /inbound?gateway_secret=master_secret` | `401 Unauthorized` | `401 UNAUTHORIZED_GATEWAY` | **PASS** |
| **4** | Secreto válido Tenant A en Contexto A | `Authorization: Bearer secret_tenant_5` + `tenant_id: 5` | `200 OK` | `200 OK` (`tenant_id = 5`) | **PASS** |
| **5** | Secreto válido Tenant A para Tenant B | `Authorization: Bearer secret_tenant_5` + `tenant_id: 6` | `409 Conflict` | `409 TENANT_CONTEXT_MISMATCH` | **PASS** |
| **6** | Secreto inválido para ambos tenants | `Authorization: Bearer forged_secret` + `tenant_id: 5` | `401 Unauthorized` | `401 UNAUTHORIZED_GATEWAY` | **PASS** |
| **7** | Tenant no resuelto o ambiguo | `Bearer master_secret` + `session: unregistered` | `422 Unprocessable` | `422 TENANT_UNRESOLVED` | **PASS** |
| **8** | Secretos ausentes en configuración | Config `services.gateway.secret = ''` | `401 Unauthorized` | `401 UNAUTHORIZED_GATEWAY` | **PASS** |

---

## 3. MECANISMO DE RESOLUCIÓN PREVIO A LA VALIDACIÓN DEL SECRETO

1. **Prioridad del Secreto por Tenant:** Si el token coincide criptográficamente (vía `hash_equals()`) con un `gateway_secret` almacenado en `tenant_settings`, el sistema fija `$officialTenantId` en dicho tenant propietario. Cualquier discrepancia posterior con lo que afirme el cliente resulta en rechazo inmediato (409).
2. **Prioridad de Normalización Telefónica E.164:** Si se utiliza el Master Secret, la resolución se delega a `WhatsAppChannelResolver::resolveStrictBinding`. Si se provee `connected_phone`, se normaliza mediante `PhoneNormalizer::toCanonical` y se busca en `whatsapp_channels` activo. Si existe más de un tenant activo asignado a dicho número, se aborta inmediatamente con excepción de ambigüedad (409).
3. **Imposibilidad de Spoofing:** El valor de `request('tenant_id')` es evaluado exclusivamente como aserción de control y **nunca como fuente de verdad**. Si difiere en un solo bit del binding oficial resuelto, se deniega la petición.

---

## 4. PROTOCOLO DE ROTACIÓN DE SECRETOS DEL GATEWAY

Cualquier credencial de Gateway que haya sido versionada o se sospeche comprometida debe rotarse mediante el siguiente procedimiento operativo:

### 4.1 Rotación de Secreto Maestro (`AIVA_GATEWAY_SECRET`)
1. Generar nuevo secreto de alta entropía (mínimo 64 caracteres criptográficamente seguros):
   ```bash
   php -r "echo bin2hex(random_bytes(32));"
   ```
2. Actualizar la variable de entorno en el servidor o contenedor seguro:
   ```env
   AIVA_GATEWAY_SECRET=nuevo_secreto_generado_64_chars
   ```
3. Limpiar y recrear la cache de configuración de Laravel:
   ```bash
   php artisan config:clear
   php artisan config:cache
   ```
4. Actualizar las credenciales en el Gateway de mensajería (Node.js / Go / Baileys).

### 4.2 Rotación de Secreto por Tenant (`tenant_settings`)
Para regenerar el secreto específico de un tenant determinado (ej. Tenant ID 5):
```bash
php artisan tinker
> $newSecret = bin2hex(random_bytes(32));
> DB::table('tenant_settings')->updateOrInsert(
    ['tenant_id' => 5, 'setting_key' => 'gateway_secret'],
    ['setting_value' => json_encode($newSecret), 'updated_at' => now()]
  );
```
El cambio surte efecto inmediatamente en tiempo real sin reiniciar los servicios.

### 4.3 Política de Cero Fuga de Secretos
- Prohibido imprimir secretos en logs de Laravel (`Log::info`, `Log::error`).
- `GatewayAuthMiddleware` no incluye el valor del secreto en los mensajes de excepción ni en las respuestas JSON de error (`correlation_id` se incluye, pero nunca el payload de autenticación).
- Las pruebas automatizadas utilizan cadenas aleatorias o de prueba aisladas en memoria y nunca secretos de infraestructura real.
