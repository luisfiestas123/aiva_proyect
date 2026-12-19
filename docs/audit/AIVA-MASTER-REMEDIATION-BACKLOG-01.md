# AIVA — BACKLOG MAESTRO DE REMEDIACIÓN (GATE 5)

**Documento ID:** `AIVA-MASTER-REMEDIATION-BACKLOG-01`  
**Orden Rectora:** `AIVA-MASTER-LOCAL-INTEGRAL-AUDIT-CONTINUATION-ORDER-02`  
**Adenda:** `AIVA-MASTER-LOCAL-ONLY-EXECUTION-AMENDMENT-01`  
**Fecha de Emisión:** 1 de noviembre de 2026  
**Entorno:** Local exclusivo (`C:\xampp\htdocs\AIVA`)  
**Estado:** `AUTHORIZED FOR PROGRESSIVE LOCAL REMEDIATION`

---

## 1. INVENTARIO PRIORIZADO DE DEFECTOS Y VULNERABILIDADES

### SEVERIDAD P0 — RIESGOS CRÍTICOS DE SEGURIDAD E INTEGRIDAD DE DATOS

#### AUD-SEC-01: DDL Destructivo en Controlador CRM (`DROP TABLE customers`)
- **Severidad:** **P0 (Catastrófico)**
- **Ubicación:** [`app/Modules/CRM/Controllers/Customer360Controller.php:32-37`](file:///c:/xampp/htdocs/AIVA/app/Modules/CRM/Controllers/Customer360Controller.php#L32-L37)
- **Evidencia:** `if (!DB::getSchemaBuilder()->hasColumn('customers', 'total_spent_amount')) { DB::statement('DROP TABLE IF EXISTS customers;'); ... }`
- **Causa Raíz:** Lógica de "autocuración" arcaica introducida durante el desarrollo temprano para recrear tablas en caso de desajuste de columnas.
- **Impacto:** Destrucción completa de la tabla de clientes comerciales si la columna no existe o la conexión falla en verificarla.
- **Dependencias:** Ninguna (corrección atómica e inmediata).
- **Solución:** Eliminar de inmediato las sentencias `DROP TABLE` y `create` del controlador. Delegar la estructura estrictamente a migraciones canónicas.
- **Prueba Requerida:** Invocación HTTP de `/api/v1/crm/customers` confirmando que jamás ejecuta DDL ni altera el esquema.
- **Estado:** `CONFIRMED ACTIVE — READY FOR REMEDIATION`

---

#### AUD-SEC-02: DDL en Constructor de `CatalogController`
- **Severidad:** **P0**
- **Ubicación:** [`app/Http/Controllers/CatalogController.php:19-28`](file:///c:/xampp/htdocs/AIVA/app/Http/Controllers/CatalogController.php#L19-L28)
- **Evidencia:** En el `__construct()`, ejecuta `Schema::table('products', function($table) { $table->integer('stock')... });`
- **Causa Raíz:** Intento de asegurar la existencia de columnas en tiempo de ejecución.
- **Impacto:** Bloqueo de concurrencia en MySQL (metadata locks) durante cada petición a catálogo y violación de principios constitucionales (DDL por HTTP).
- **Dependencias:** Ninguna.
- **Solución:** Eliminar el bloque de alteración de esquema en el constructor.
- **Prueba Requerida:** Petición a `/catalog` verificando ausencia de llamadas a `Schema::table`.
- **Estado:** `CONFIRMED ACTIVE — READY FOR REMEDIATION`

---

#### AUD-SEC-03: Elevación de Privilegios por URL y Bypass en `UserTenantAccessService` (F-02)
- **Severidad:** **P0**
- **Ubicación:** [`app/Modules/Tenant/Services/UserTenantAccessService.php:24, 49-54, 101-110`](file:///c:/xampp/htdocs/AIVA/app/Modules/Tenant/Services/UserTenantAccessService.php#L24)
- **Evidencia:**
  1. `if (request()->is('admin*')) return true;` otorga rol `SUPERADMIN` por prefijo de ruta.
  2. Si el usuario es anónimo, `getAllowedTenants()` devuelve todos los tenants de la BD.
  3. `latest_active_tenant_id` se escribe en `tenant_settings` global y contamina a otros usuarios.
- **Causa Raíz:** Helpers de conveniencia para pruebas que debilitaron las fronteras de aislamiento multi-tenant.
- **Impacto:** Acceso no autorizado cross-tenant y robo de contexto entre sesiones.
- **Dependencias:** Ninguna.
- **Solución:**
  - Eliminar comprobación de `request()->is('admin*')`.
  - Si `Auth::user()` es `null`, retornar colección vacía (fail-closed).
  - Eliminar lectura y escritura de `latest_active_tenant_id` en base de datos; almacenar el tenant activo únicamente en la sesión de Laravel (`session('active_tenant_id')`).
- **Prueba Requerida:** Pruebas unitarias de aislamiento donde usuario anónimo no tiene acceso a ningún tenant y usuario de tenant A no puede ver tenant B.
- **Estado:** `CONFIRMED ACTIVE — READY FOR REMEDIATION`

---

#### AUD-SEC-04: Backdoor de Auto-Login en `PlatformAdminMiddleware` (F-05)
- **Severidad:** **P0**
- **Ubicación:** [`app/Shared/Middleware/PlatformAdminMiddleware.php:18-29`](file:///c:/xampp/htdocs/AIVA/app/Shared/Middleware/PlatformAdminMiddleware.php#L18-L29)
- **Evidencia:** `if (!$user && app()->environment('local')) { $user = PlatformUser::firstOrCreate(['email' => 'admin@aiva.com'], ...); Auth::guard('platform')->login($user); }`
- **Causa Raíz:** Atajo de desarrollo para saltarse el login en `/admin`.
- **Impacto:** En cualquier host configurado con `APP_ENV=local` (incluyendo on-premise y previews), `/admin` queda abierto sin autenticación a cualquier visitante.
- **Dependencias:** Ninguna.
- **Solución:** Eliminar completamente las líneas 18 a 29. Todo acceso a `/admin` debe requerir login explícito.
- **Prueba Requerida:** Petición HTTP anónima a `/admin` debe redirigir a `/login` con 302 o devolver 401 si espera JSON.
- **Estado:** `CONFIRMED ACTIVE — READY FOR REMEDIATION`

---

#### AUD-SEC-05: Secreto por Defecto y Filtración en `GatewayAuthMiddleware` (F-06)
- **Severidad:** **P0**
- **Ubicación:** [`app/Shared/Middleware/GatewayAuthMiddleware.php:28-40`](file:///c:/xampp/htdocs/AIVA/app/Shared/Middleware/GatewayAuthMiddleware.php#L28-L40)
- **Evidencia:** `env('AIVA_GATEWAY_SECRET', 'aiva_qr_gateway_master_secret_2026')` y aceptación por `query('gateway_secret')`.
- **Causa Raíz:** Secreto hardcodeado como fallback en código fuente.
- **Impacto:** Bypass de autenticación en pasarela de mensajería QR WhatsApp utilizando el secreto público.
- **Dependencias:** Ninguna.
- **Solución:**
  - Eliminar el fallback de texto plano; si la variable no existe en `.env`, denegar con 401.
  - Eliminar aceptación por query string (solo `Authorization: Bearer` o encabezado `X-Gateway-Secret`).
  - Comparar con `hash_equals()`.
- **Prueba Requerida:** Prueba de rechazo de peticiones anónimas o con secreto por URL.
- **Estado:** `CONFIRMED ACTIVE — READY FOR REMEDIATION`

---

#### AUD-SEC-06: Mutación en GET y Tenant Hardcodeado en Commercial Media (F-01)
- **Severidad:** **P0**
- **Ubicación:** [`routes/web.php:50-115`](file:///c:/xampp/htdocs/AIVA/routes/web.php#L50-L115)
- **Evidencia:** Invocación de `@mkdir` y `@copy` en `GET /api/v1/commercial-media/{uuid}` y lógica específica para `tenant_id === 11` (Wallpa Brasa).
- **Causa Raíz:** Script de parcheo temporal incrustado en el archivo de rutas para servir imágenes de una demo específica.
- **Impacto:** Mutaciones de disco durante lecturas GET, acoplamiento indebido de un tenant a nivel de framework y potencial path traversal.
- **Dependencias:** Módulo Multimodal / Storage.
- **Solución:** Migrar la ruta a un controlador limpio que resuelva la ruta del archivo exclusivamente mediante `Storage::disk('public')` sin ejecutar `mkdir` ni `copy`, y sin condicionales de tenant 11.
- **Prueba Requerida:** Petición GET a imagen comercial sirviendo el archivo estático sin escrituras en disco.
- **Estado:** `CONFIRMED ACTIVE — READY FOR REMEDIATION`

---

### SEVERIDAD P1 — INTEGRIDAD ARQUITECTÓNICA Y CONTROL DE ACCESO

#### AUD-TEN-01: Protección de Rutas de Negocio con Middleware de Autenticación (F-03)
- **Severidad:** **P1**
- **Ubicación:** `routes/web.php`
- **Evidencia:** Rutas comerciales `/catalog`, `/settings`, `/customers`, `/operations` expuestas en grupo web sin middleware `auth`.
- **Impacto:** Exposición de interfaces de administración de negocio a usuarios no autenticados.
- **Solución:** Agrupar las rutas comerciales bajo `Route::middleware(['auth:web'])`.
- **Dependencias:** Saneamiento previo de `UserTenantAccessService`.
- **Estado:** `CONFIRMED ACTIVE`

---

#### AUD-QA-01: Incompatibilidad de Fixtures en Tests Heredados (Sprint 1 a 20)
- **Severidad:** **P1**
- **Ubicación:** `tests/Feature/P313OperationsAndChannelIntegrityTest.php` y similares.
- **Evidencia:** Inserciones directas `DB::table('tenants')->insert(['id' => 11, ...])` fallan con `Field 'uuid' doesn't have a default value`.
- **Causa Raíz:** La migración de `tenants` agregó `uuid NOT NULL` y los fixtures antiguos no fueron actualizados.
- **Solución:** Actualizar los fixtures de tests heredados para incluir `Str::uuid()`.
- **Estado:** `CONFIRMED ACTIVE`

---

#### AUD-QA-02: Linter Arquitectónico `ArchitecturalFreezeTest`
- **Severidad:** **P1**
- **Ubicación:** `tests/Feature/ArchitecturalFreezeTest.php`
- **Evidencia:** Falla por llamadas directas a `->save()` o `->update()` en `AuthenticationController` y `CatalogController`, y `new UserTenantAccessService` en `AIPlaygroundController`.
- **Solución:** Inyectar `UserTenantAccessService` por contenedor y delegar operaciones de persistencia a servicios/actions.
- **Estado:** `CONFIRMED ACTIVE`

---

### SEVERIDAD P2 — ROBUSTEZ Y RENDIMIENTO OPERATIVO

#### AUD-DB-01: Dependencia de Servidor Redis en Entornos Locales
- **Severidad:** **P2**
- **Ubicación:** `tests/Feature/MenuIngestionEngineIntegrationTest.php`, `config/database.php`
- **Evidencia:** Pruebas de menú esperan backend Redis activo; en local se corre en modo sync/file.
- **Solución:** Implementar fallback condicional o mock de Redis en tests de ingesta.
- **Estado:** `CONFIRMED ACTIVE`

---

#### AUD-UI-01: Verificación de CSRF y Métodos HTTP en Formularios
- **Severidad:** **P2**
- **Ubicación:** `resources/views/`, `routes/web.php`
- **Evidencia:** `GET /logout` usado en enlaces de plantillas en lugar de `POST /logout` con `@csrf`.
- **Solución:** Actualizar vistas para enviar formulario POST con CSRF para el logout y eliminar la ruta `GET /logout`.
- **Estado:** `CONFIRMED ACTIVE`

---

### SEVERIDAD P3 — DOCUMENTACIÓN Y DEUDA TÉCNICA

#### AUD-DOC-01: Rotación de Credenciales de Seeders
- **Severidad:** **P3**
- **Ubicación:** `database/seeders/`
- **Evidencia:** Contraseñas y correos por defecto en seeders de desarrollo.
- **Solución:** Documentar runbook de rotación y variables de entorno para producción.
- **Estado:** `CONFIRMED ACTIVE`
