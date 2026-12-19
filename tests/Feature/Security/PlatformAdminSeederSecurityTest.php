<?php

namespace Tests\Feature\Security;

use App\Modules\Identity\Database\Seeders\PlatformAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Tests\TestCase;

class PlatformAdminSeederSecurityTest extends TestCase
{
    /**
     * AUD-DOC-01: Probar que PlatformAdminSeeder bloquea terminantemente su ejecución en producción.
     */
    public function test_platform_admin_seeder_throws_exception_in_production(): void
    {
        // Simular ambiente de producción
        $this->app->detectEnvironment(fn () => 'production');
        $this->assertTrue(app()->isProduction());

        $seeder = new PlatformAdminSeeder();

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('CRITICAL SECURITY GUARD: PlatformAdminSeeder está estrictamente bloqueado en ambiente PRODUCTION');

        $seeder->run();
    }

    /**
     * AUD-DOC-01: Probar que incluso con override en producción, la contraseña por defecto es rechazada.
     */
    public function test_platform_admin_seeder_rejects_default_password_in_production_with_override(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        putenv('AIVA_ALLOW_INSECURE_SEEDING=true');
        putenv('AIVA_ADMIN_INITIAL_PASSWORD=Admin123!@#');

        $seeder = new PlatformAdminSeeder();

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('CRITICAL SECURITY GUARD: Prohibido sembrar la contraseña administrativa predeterminada en PRODUCCIÓN');

        try {
            $seeder->run();
        } finally {
            putenv('AIVA_ALLOW_INSECURE_SEEDING=');
            putenv('AIVA_ADMIN_INITIAL_PASSWORD=');
        }
    }

    /**
     * AUD-DOC-01: Probar que en ambiente local/testing se ejecuta de manera segura sin alterar cuentas legítimas.
     */
    public function test_platform_admin_seeder_runs_in_testing_environment(): void
    {
        $this->app->detectEnvironment(fn () => 'testing');
        $this->assertFalse(app()->isProduction());

        $seeder = new PlatformAdminSeeder();
        $seeder->run();

        // Verificar que el usuario administrador existe
        $this->assertDatabaseHas('platform_users', [
            'email' => 'admin@aiva.pe',
            'role' => 'SUPERADMIN',
            'status' => 'ACTIVE'
        ]);
    }
}
