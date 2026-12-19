# AIVA — Correcciones de Seguridad R4-05B y Auditoría Integral

**Documento ID:** `AIVA-R4-05B-SECURITY-CORRECTIONS-AND-FULL-AUDIT-REPORT-01`
**Fecha:** 18 de diciembre de 2026
**Entorno auditado:** `C:\xampp\htdocs\AIVA` (Windows / XAMPP / Laravel 11.55.1 / PHP 8.2–8.3)
**Modalidad:** Inspección en solo lectura + correcciones puntuales aprobadas por el usuario
**Estado:** 3 grupos de correcciones aplicados y verificados · Auditoría integral documentada · Pendientes priorizados

---

## 0. Advertencia de alcance y confianza

Este informe se basa en el **código real presente en disco** al 18-dic-2026, no en el dossier `AIVA_PROJECT_CONTEXT_MASTER_2026-10-15.md`. Se detectaron discrepancias importantes entre ambos (ver §1). Las correcciones se aplicaron sobre copias verificadas con `php -l`, con respaldo previo de cada archivo original. No se modificó la base de datos, el esquema ni ningún dato.

---

## 1. Hallazgos de contexto (el repo NO coincide con el dossier)

| Punto | Dossier (15-oct) | Realidad en disco (18-dic) |
|---|---|---|
| Fase vigente | R4-05 "pendiente de ejecución" | R4-05A ya ejecutada (1-nov) + trabajo posterior hasta 18-nov |
| Hash base R4-04 | `f80e865f…` | **No existe** en este repositorio |
| Git | Repo de trabajo con remoto | **Solo 2 commits**; último `7cf6baf` (~1-abr). Todo el trabajo de meses está **sin commitear** |
| Remoto | `git@github.com:TecnologiFh/aiva_proyect.git` | `refs/remotes/origin/master` apunta a `7cf6baf`; sin relación con el estado actual |

> **Riesgo estructural #1 (no es código):** no hay red de seguridad en Git. Un borrado de carpeta elimina meses de trabajo irrecuperablemente. **Recomendación urgente:** inicializar control de versiones real (rama + commit del estado actual) antes de continuar.

---

## 2. Correcciones aplicadas en esta sesión (R4-05B)

Respaldo de los originales en:
`docs/audit/backups/20261218_security_corrections/`

### 2.1 Backdoor de credenciales en el login — **CRÍTICO**

**Archivo:** `app/Http/Controllers/AuthenticationController.php`

**Problema:** En cada intento de login, `login()` recreaba en la base de datos las cuentas maestras `admin@aiva.pe` / `Admin123!@#` (SUPERADMIN) y `donuts@fs.com` / `Donuts123!` si no existían, y además "auto-reparaba" (rehash) esas contraseñas conocidas si la verificación fallaba. Esto constituye una puerta trasera con credenciales públicas que anula el bloqueo de producción del `PlatformAdminSeeder`.

**Corrección:** Se eliminó el bloque de auto-seeding y los dos bloques de auto-rehash. El flujo normal de autenticación (`Hash::check` contra la contraseña almacenada) permanece intacto. Las cuentas que ya existan en BD siguen funcionando con sus contraseñas actuales; simplemente dejan de recrearse/repararse solas.

- SHA-256 antes: `9720a0174fe27a08f736a7798fda27bae057780a5b7faef77cd7b822fa071c81`
- SHA-256 después: `95d0deb40469b530d1ee14bfa2b6799f15b54fcafc16b865e0c129f9fb856622`

### 2.2 Secretos por defecto hardcodeados — **ALTO**

**Archivos:** `config/aiva.php`, `app/Modules/Messaging/Controllers/WhatsAppWebhookController.php`

**Problema:** Varios secretos tenían valor por defecto en el código (`aiva_meta_app_secret_master_2026`, `aiva_secure_verify_token_2026`, `aiva_internal_gateway_secret_2026`, `aiva_webhook_secret_token`). Si `.env` no los define, el sistema arranca con secretos públicos → falsificación de webhooks de WhatsApp y de mensajes de tenant.

**Corrección:** Se eliminaron los valores por defecto. Ahora deben definirse en `.env`; si faltan, la verificación falla de forma cerrada (fail-closed). `WhatsAppWebhookController::verify()` devuelve 403 si no hay token configurado.

- `config/aiva.php` SHA-256 antes: `5a5255e505621e0056566e5d1f524be0d2975abbf209aa181e7ddf0fdb901da8`
- `config/aiva.php` SHA-256 después: `905c8c6e2ad4be416fbcc8deebfefaf5c4ff4e949156212ccd830ee050dbe65f`
- `WhatsAppWebhookController.php` SHA-256 antes: `53b18555f201be71301b1f13a5ae485519f955ea38d3f0e7904531855501ff69`
- `WhatsAppWebhookController.php` SHA-256 después: `97bdc174a2ca4196e69e524a34c8cb307a44d520b79dc7d585d5107198a9f674`

> **ACCIÓN REQUERIDA:** agrega estas variables a tu `.env` (y al `.env` de producción) para restaurar la mensajería:
> ```
> WHATSAPP_APP_SECRET=<secreto real de la app de Meta>
> WHATSAPP_VERIFY_TOKEN=<token de verificación que configuraste en Meta>
> AIVA_GATEWAY_SECRET=<secreto fuerte y único del gateway QR>
> GATEWAY_SECRET=<mismo valor que AIVA_GATEWAY_SECRET, o define solo uno>
> ```
> Nota: quedan secretos por defecto **en el código Node** del gateway (`whatsapp-qr-gateway/server.js`, `render-gateway/app.js`). Deben moverse a variables de entorno en una fase aparte (ver §3).

### 2.3 Rutas `/api/dev/*` expuestas sin autenticación — **ALTO**

**Archivo:** `routes/api.php` (de 224 KB / 4.200 líneas → 1,3 KB / 33 líneas)

**Problema:** R4-05A limpió `routes/web.php` pero dejó intacto `routes/api.php`, que contenía decenas de endpoints de desarrollo accesibles sin autenticación, incluido `GET /api/dev/migrate-m7` (ejecuta `artisan migrate --force` por HTTP) y bloques `verify-ag46/47` que hacen `insert`/`delete`/`forceDelete` sobre datos.

**Corrección:** Se reemplazó `routes/api.php` por una versión mínima que conserva solo las rutas legítimas: raíz informativa (`/`) y resolución de medios (`/media/{mediaId}`, `/v1/media/{mediaId}`). Las operaciones de migración/verificación se ejecutan por CLI (Artisan/PHPUnit), coherente con la decisión de R4-05A. El archivo original completo quedó respaldado.

- SHA-256 antes: `5a7fac7ec991b44660d9fae054e932af8bd9cdaf7224c6754471d63b4d23f45b`
- SHA-256 después: `ee2a4623bf80d0b48e3c1d54cd21b11c28fb60d1c616ee58609b2287fbbcf0b1`

**Verificación aplicada a las tres correcciones:** `php -l` sin errores en los 4 archivos; relectura desde disco confirmando ausencia del backdoor, de los secretos por defecto y de las rutas `/dev`.

---

## 3. Pendientes priorizados (lo que falta, con ubicación)

### P0 / P1 — Seguridad aún abierta
1. **Secretos por defecto en los gateways Node.** `whatsapp-qr-gateway/server.js:118` y `render-gateway/app.js:13` conservan `aiva_qr_gateway_master_secret_2026` / `aiva_secure_verify_token_2026`. Mover a variables de entorno obligatorias.
2. **Confianza en cabeceras de tenant.** `app/Shared/Middleware/ResolveTenantContext.php` fija el tenant desde `X-Tenant-ID` / `X-Tenant-Slug` cuando no hay sesión. Debe anclarse a la identidad autenticada. Relacionado: `AccessResolver.php:205` y `NavigationResolver.php:16` caen al **tenant `4` hardcodeado** como fallback.
3. **Gates con actor falso.** `TenantUxSecurityGateService.php:172`, `GovernanceSecurityGateService.php:300`, `ProductionGoLiveGateService.php:233` usan `auth()->id() ?? 1` (asumen actor 1 si no hay sesión).
4. **Lógica de parcheo de datos en controladores.** `ConfigurationCenterController::index` borra campos "Donas Pepa" de perfiles; `DashboardConversationController::listConversations` reasigna conversaciones de IDs 1–15 al tenant 4. No debe llegar a producción.

### P2 — Integridad de identidad y pedidos (ya diagnosticado en tu informe del 18-nov)
5. `orders` sin `customer_id` físico; las métricas P9 cruzan por `c.phone = o.customer_phone` en texto crudo. (Migraciones del 23-nov intentan añadir la FK; requieren verificación de orden de ejecución.)
6. Dos normalizadores de teléfono divergentes; uno devuelve el centinela `'000000000'` → colisión de clientes anónimos.
7. `canonical_catalogs` señalado como bloqueador de reconstruibilidad de BD.

### P3 — Proceso y pruebas
8. **Reconciliar las "certificaciones".** Los informes declaran "334 tests / 0 fallos", pero `.phpunit.result.cache` registra 162 *defects* y la suite oficial apunta a MySQL `aiva_test:3308` (no reproducible sin esa base). Los "0 fallos" valen solo en subconjuntos curados.
9. **Credenciales de seed** (`PlatformAdminSeeder`) con contraseñas por defecto: rotar y gestionar por `.env`.

---

## 4. Verificación independiente realizada

- Réplica aislada de Laravel 11.55.1 (mismas versiones de `composer.lock`) levantada en entorno desechable para validar sintaxis y comportamiento, **sin tocar** la base de datos ni el código del usuario.
- Confirmado que una base creada desde cero deja `customers` sin columnas `phone`/`tag` (consistente con el hallazgo de identidad canónica).
- Las 4 ediciones pasan `php -l`; el contenido final fue releído desde el disco del usuario tras la escritura.

---

## 5. Siguiente paso recomendado

1. **Inicializar Git** y commitear el estado actual (incluye estas correcciones) en una rama. Es la prioridad por encima de cualquier otra corrección.
2. Definir las variables `.env` de §2.2 para restaurar la mensajería.
3. Abordar P0/P1 de §3 en fases separadas, una corrección por commit, con respaldo y verificación (mismo método de esta sesión).

*Correcciones aplicadas en solo lectura salvo los 4 archivos indicados; todos con respaldo en `docs/audit/backups/20261218_security_corrections/`.*
