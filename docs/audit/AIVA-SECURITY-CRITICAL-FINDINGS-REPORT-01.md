# AIVA — AUDITORÍA FORENSE DE SEGURIDAD CRÍTICA P0 (GATE 1)

**Documento ID:** `AIVA-SECURITY-CRITICAL-FINDINGS-REPORT-01`  
**Orden Rectora:** `AIVA-MASTER-LOCAL-INTEGRAL-AUDIT-CONTINUATION-ORDER-02`  
**Adenda:** `AIVA-MASTER-LOCAL-ONLY-EXECUTION-AMENDMENT-01`  
**Fecha de Ejecución:** 1 de noviembre de 2026  
**Entorno:** Local exclusivo (`C:\xampp\htdocs\AIVA`) — **CERO OPERACIONES GIT**  
**Estado General:** `AUDITED / ALL 5 FINDINGS CONFIRMED ACTIVE`

---

## 1. RESUMEN DE CLASIFICACIÓN DE HALLAZGOS

| ID | Hallazgo | Ubicación Principal | Severidad | Estado |
|---|---|---|:---:|:---:|
| **F-01** | Commercial Media: mutaciones en GET, path traversal y tenant 11 literal | `routes/web.php:50-115` | **P0** | `CONFIRMED ACTIVE` |
| **F-02** | Select-Tenant: bypass de aislamiento, superadmin por URL y fuga de sesión | `UserTenantAccessService.php` / `routes/web.php:305` | **P0** | `CONFIRMED ACTIVE` |
| **F-03** | Rutas de Negocio sin Auth y DDL destructivo en controladores | `routes/web.php`, `Customer360Controller.php`, `CatalogController.php` | **P0** | `CONFIRMED ACTIVE` |
| **F-05** | PlatformAdminMiddleware: Backdoor de auto-login SUPERADMIN en `local` | `app/Shared/Middleware/PlatformAdminMiddleware.php:18-29` | **P0** | `CONFIRMED ACTIVE` |
| **F-06** | GatewayAuthMiddleware: Secreto por defecto versionado y leak por Query String | `app/Shared/Middleware/GatewayAuthMiddleware.php:28-40` | **P0** | `CONFIRMED ACTIVE` |

---

## 2. DETALLE FORENSE POR HALLAZGO

### F-01 — Commercial Media (`GET /api/v1/commercial-media/{uuid}`)
* **Ubicación:** `routes/web.php:50-115`.
* **Evidencia observada en código local:**
  1. **Mutación de sistema de archivos en petición GET:** En cada invocación se ejecuta `@mkdir($cardsDir, 0777, true)` y `@copy($source, $target)` (líneas 60 y 76).
  2. **Inyección de lógica de tenant específico (Wallpa Brasa):**
     ```php
     if ((int)$media->tenant_id === 11) {
         if (isset($realWallpaCards[$media->category])) { ... }
     ```
  3. **Riesgo de Path Traversal:** El array de candidatos construye rutas combinando `$media->file_path` sin sanear contra secuencias `../` (`public_path($media->file_path)`, `storage_path('app/' . $media->file_path)`).
  4. **Acceso anónimo y cross-tenant:** La ruta no posee middleware de autenticación ni valida que el solicitante pertenezca al `tenant_id` propietario de la imagen.
* **Impacto:** Posible lectura de archivos arbitrarios del servidor, escrituras innecesarias en disco y contaminación entre tenants.
* **Propuesta de Remediación:**
  - Extraer la lógica a un controlador dedicado (`CommercialMediaController`).
  - Eliminar por completo `@mkdir` y `@copy` en tiempo de consulta `GET`.
  - Eliminar el bloque hardcodeado de tenant 11 (`Wallpa Brasa`).
  - Aplicar `basename()` estricto o resolución a través del disco `Storage` de Laravel con scope explícito de `tenant_id`.

---

### F-02 — Selección de Tenant (`POST /api/v1/dashboard/select-tenant`)
* **Ubicación:** `routes/web.php:305-313` y `app/Modules/Tenant/Services/UserTenantAccessService.php`.
* **Evidencia observada en código local:**
  1. **Elevación de privilegios basada en URL:**
     ```php
     // UserTenantAccessService.php:24
     if (session('is_super_admin') === true || request()->is('super-admin*') || request()->is('admin*')) {
         return true; // Se declara SuperAdmin simplemente si la URL empieza con admin*
     }
     ```
  2. **Bypass de aislamiento para usuarios anónimos:**
     ```php
     // UserTenantAccessService.php:49-54
     if (!$this->isSuperAdmin()) {
         $userTenantId = Auth::user()->tenant_id ?? session('active_tenant_id');
         if ($userTenantId) {
             $query->where('tenants.id', (int)$userTenantId);
         }
     }
     ```
     Si el usuario no está autenticado, `$userTenantId` es `null`, por lo que **no se filtra la consulta**. La función devuelve la lista de **TODOS los tenants de la base de datos**.
  3. **Contaminación global de sesión:**
     Al ejecutar `select-tenant`, se actualiza la tabla global `tenant_settings`:
     `DB::table('tenant_settings')->updateOrInsert(['setting_key' => 'latest_active_tenant_id'], ...)`
     Cualquier otro usuario sin sesión activa que entre después hereda automáticamente ese tenant como fallback en `requireActiveTenant()`.
* **Impacto:** Violación absoluta del aislamiento multi-tenant.
* **Propuesta de Remediación:**
  - Eliminar `request()->is('admin*')` como criterio de autorización.
  - Fail-closed estricto: si `Auth::user()` es `null`, `getAllowedTenants()` debe devolver una colección vacía.
  - Eliminar la persistencia de `latest_active_tenant_id` en `tenant_settings`. El tenant activo debe residir exclusivamente en la sesión individual del usuario autenticado.

---

### F-03 — Autenticación de Rutas de Negocio y DDL en Controladores
* **Ubicación:** `routes/web.php` (rutas `/catalog`, `/customers`, `/operations`, `/settings`, `/dashboard`, etc.), `Customer360Controller.php:32-37`, `CatalogController.php:19-28`.
* **Evidencia observada en código local:**
  1. **Ausencia de Middleware de Autenticación:** Las rutas de negocio no están agrupadas bajo `middleware(['auth:web'])`.
  2. **DDL en Controladores (Riesgo Catastrófico de Pérdida de Datos):**
     En [`Customer360Controller.php`](file:///c:/xampp/htdocs/AIVA/app/Modules/CRM/Controllers/Customer360Controller.php#L32-L37):
     ```php
     if (!DB::getSchemaBuilder()->hasColumn('customers', 'total_spent_amount')) {
         DB::statement('SET FOREIGN_KEY_CHECKS=0;');
         DB::statement('DROP TABLE IF EXISTS customers;');
         DB::statement('SET FOREIGN_KEY_CHECKS=1;');
         ...
     ```
     Cualquier petición a `/customers` puede invocar un `DROP TABLE IF EXISTS customers` en caliente si una columna auxiliar no es detectada.
  3. **Alteración de esquema en constructor de CatalogController:**
     [`CatalogController.php`](file:///c:/xampp/htdocs/AIVA/app/Http/Controllers/CatalogController.php#L19-L28) ejecuta `Schema::table('products', ...)` en el constructor de la clase para agregar columnas.
* **Impacto:** Destrucción irreversible de datos en producción y ejecución de DDL arbitrario durante peticiones HTTP.
* **Propuesta de Remediación:**
  - Eliminar de inmediato cualquier sentencia `DROP TABLE`, `ALTER TABLE` o `Schema::table` dentro de controladores y código de aplicación.
  - Proteger las rutas comerciales con un grupo `Route::middleware(['auth:web', RequireActiveTenantMiddleware::class])`.

---

### F-05 — PlatformAdminMiddleware (Backdoor en Entorno Local)
* **Ubicación:** `app/Shared/Middleware/PlatformAdminMiddleware.php:18-29`.
* **Evidencia observada en código local:**
  ```php
  if (!$user && app()->environment('local')) {
      $user = PlatformUser::firstOrCreate(
          ['email' => 'admin@aiva.com'],
          [
              'name' => 'Super Administrator',
              'password' => '$2y$12$e8rO2zM4vS6J2H6J6H6J6e.g.1234567890',
              'role' => 'SUPERADMIN',
              'status' => 'ACTIVE'
          ]
      );
      Auth::guard('platform')->login($user);
  }
  ```
* **Impacto:** Cualquier solicitud anónima a `/admin/*` en entornos de desarrollo, staging o despliegues locales se autentica automáticamente con privilegios de SUPERADMIN.
* **Propuesta de Remediación:**
  - Retirar por completo el bloque de auto-login.
  - La autenticación en `/admin` debe requerir siempre credenciales explícitas en el guard `platform`.

---

### F-06 — GatewayAuthMiddleware (Credenciales Versionadas y Leak por Query String)
* **Ubicación:** `app/Shared/Middleware/GatewayAuthMiddleware.php:28-40`.
* **Evidencia observada en código local:**
  ```php
  $token = $request->bearerToken() ?? $request->header('X-Gateway-Secret') ?? $request->query('gateway_secret');
  $masterSecret = env('AIVA_GATEWAY_SECRET', 'aiva_qr_gateway_master_secret_2026');

  if (empty($token) || $token !== $masterSecret) {
  ```
* **Impacto:**
  1. Si `AIVA_GATEWAY_SECRET` no se define en `.env`, el sistema utiliza `'aiva_qr_gateway_master_secret_2026'`, el cual es público en el repositorio.
  2. `$request->query('gateway_secret')` permite enviar el secreto en la URL, provocando filtración en logs de acceso y proxies.
  3. Comparación insegura contra ataques de canal lateral / timing (`$token !== $masterSecret`).
* **Propuesta de Remediación:**
  - Eliminar el valor por defecto: si `env('AIVA_GATEWAY_SECRET')` está vacío, debe fallar cerrado (`UNAUTHORIZED_GATEWAY`).
  - Aceptar el token **únicamente** a través del encabezado `Authorization: Bearer` o `X-Gateway-Secret`.
  - Usar `hash_equals($masterSecret, (string)$token)`.

---

## 3. ESTADO DE CIERRE DE GATE 1

Los 5 hallazgos de seguridad P0 han sido **auditados forensemente y clasificados como CONFIRMED ACTIVE** con evidencia indiscutible en los archivos locales.

Se presentará el plan de remediación priorizado en el Gate 5, con autorización para ejecutar las correcciones de forma desacoplada y trazable.
