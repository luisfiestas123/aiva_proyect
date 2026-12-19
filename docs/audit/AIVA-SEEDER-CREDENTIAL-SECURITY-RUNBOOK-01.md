# AIVA Enterprise SaaS — Seeder Credential Security & Administration Runbook

**ID:** `AIVA-SEEDER-CREDENTIAL-SECURITY-RUNBOOK-01`  
**Directiva:** `AIVA-SECURITY-RESIDUAL-CLOSURE-AND-PROJECT-CONTINUATION-01`  
**Ambiente:** `C:\xampp\htdocs\AIVA` (LOCAL ONLY, MySQL Port 3308 `aiva_test`, PHP 8.2)  
**Fecha:** 2026-11-09  
**Estado:** `OPERATIONAL RUNBOOK`  
**Git/GitHub:** `PROHIBIDO`

---

## 1. AUDITORÍA DE SEGURIDAD DE SEEDERS (AUD-DOC-01)

Se inspeccionaron los tres seeders del sistema AIVA:

| Archivo del Seeder | Objeto de Datos Creado | ¿Crea Credenciales Administrativas? | Riesgo Residual Previo | Salvaguarda Implementada |
| :--- | :--- | :---: | :---: | :---: |
| `PlatformAdminSeeder.php` | `PlatformUser` (SUPERADMIN) y `User` (OWNER Tenant 4) | **SÍ** | Ejecución accidental en producción con contraseñas hardcodeadas | **Environment Guard + Exception Throw + Dynamic ENV Override** |
| `IdentityInitializationSeeder.php` | Catálogo de Permisos y Roles RBAC | **NO** | Ninguno (solo enum metadata) | Conforme por diseño |
| `MultiTenantTestSeeder.php` | Tenants 4, 5, 6 y Catálogos de prueba | **SÍ (Gateway Secrets)** | Secrets de prueba en `tenant_settings` | Confinado a testing; aislado por tenant |

---

## 2. EVALUACIÓN DE VECTORES DE RIESGO

1. **¿Existen credenciales predeterminadas?**  
   - En desarrollo/testing sí existían credenciales preconfiguradas para permitir la ejecución de la suite de pruebas sin interacción manual.
2. **¿Pueden utilizarse en producción?**  
   - **NO.** Con la salvaguarda de `PlatformAdminSeeder`, la ejecución en `production` lanza inmediatamente una `\RuntimeException` bloqueando la transacción.
3. **¿Puede el seeder ejecutarse accidentalmente durante un despliegue?**  
   - Si un script de despliegue invoca `php artisan db:seed` o `php artisan migrate --seed` en producción, el proceso fallará con código de salida no cero, impidiendo la siembra accidental de cuentas administrativas por defecto.
4. **¿Exige configuración explícita?**  
   - Sí. Para aprovisionar credenciales en producción mediante seeder se exige la variable de entorno `AIVA_ALLOW_INSECURE_SEEDING=true` Y contraseñas personalizadas de alta entropía (`AIVA_ADMIN_INITIAL_PASSWORD`). Si se intenta usar la contraseña por defecto, se aborta con error.
5. **¿Utiliza hashes seguros?**  
   - Sí. Todas las contraseñas son procesadas a través de `Hash::make()` (Bcrypt con factor de costo predeterminado de Laravel).

---

## 3. PROCEDIMIENTO OPERATIVO LOCAL (RUNBOOK)

### 3.1 Creación Segura de Superadministrador en Producción (Vía CLI)
En entornos de producción, la vía autorizada y recomendada para crear o restablecer el Superadministrador es mediante la consola interactiva CLI (Artisan Tinker):

```bash
php artisan tinker
```
```php
use App\Modules\Identity\Models\PlatformUser;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

$admin = PlatformUser::updateOrCreate(
    ['email' => 'admin_oficial@aiva.pe'],
    [
        'uuid' => (string) Str::uuid(),
        'name' => 'Platform Superadmin',
        'password' => Hash::make('SECRETO_GENERADO_DE_ALTA_ENTROPIA'),
        'role' => 'SUPERADMIN',
        'status' => 'ACTIVE',
    ]
);
echo "Superadmin creado con ID: " . $admin->id;
```

### 3.2 Rotación de Contraseña del Superadministrador
Para rotar la credencial de una cuenta existente sin alterar su UUID, historial ni roles:

```bash
php artisan tinker
```
```php
use App\Modules\Identity\Models\PlatformUser;
use Illuminate\Support\Facades\Hash;

$user = PlatformUser::where('email', 'admin@aiva.pe')->firstOrFail();
$user->password = Hash::make('NUEVA_CONTRASENA_SEGURA_2026');
$user->save();

echo "Contraseña rotada exitosamente para usuario ID: " . $user->id;
```

### 3.3 Rotación de Contraseña del Owner de Tenant
Para rotar la credencial del propietario legítimo de un tenant (ej. Tenant ID 4):

```bash
php artisan tinker
```
```php
use App\Modules\Identity\Models\User;
use Illuminate\Support\Facades\Hash;

$owner = User::where('tenant_id', 4)->where('email', 'donuts@fs.com')->firstOrFail();
$owner->password = Hash::make('NUEVA_CONTRASENA_OWNER_2026');
$owner->save();

echo "Credencial rotada para Owner de Tenant 4 (ID: {$owner->id})";
```

### 3.4 Revocación de Sesiones Activas tras Rotación
Para invalidar todas las sesiones web activas en caso de sospecha de compromiso:

```bash
php artisan tinker
```
```php
// Truncar sesiones en base de datos si se utiliza driver database
if (Schema::hasTable('sessions')) {
    DB::table('sessions')->truncate();
    echo "Todas las sesiones web activas han sido invalidadas.";
}
```

---

## 4. PRESERVACIÓN DE CUENTAS PROPIETARIAS Y USUARIOS LEGÍTIMOS

- **Regla Estricta:** Las rotaciones y mantenimientos nunca deben eliminar registros de la tabla `users` ni `platform_users` (`DELETE` está estrictamente desaconsejado para identidades operativas).
- En caso de baja o desactivación de un colaborador o usuario administrativo, se debe actualizar el campo `status` a `'INACTIVE'` o `'SUSPENDED'`, preservando la integridad referencial de auditoría, trazabilidad de pedidos y registros de eventos.
