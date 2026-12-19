<?php

namespace App\Modules\Identity\Database\Seeders;

use App\Modules\Identity\Models\PlatformUser;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PlatformAdminSeeder extends Seeder
{
    public function run(): void
    {
        // AUD-DOC-01: Protección estricta contra ejecución accidental en entornos de PRODUCCIÓN
        if (app()->isProduction() && !config('app.allow_insecure_seeding') && !env('AIVA_ALLOW_INSECURE_SEEDING', false)) {
            throw new \RuntimeException(
                "CRITICAL SECURITY GUARD: PlatformAdminSeeder está estrictamente bloqueado en ambiente PRODUCTION. " .
                "El aprovisionamiento de credenciales administrativas en producción requiere ejecución CLI autorizada " .
                "o la variable explícita AIVA_ALLOW_INSECURE_SEEDING=true con contraseñas no predeterminadas."
            );
        }

        $adminEmail = env('AIVA_ADMIN_INITIAL_EMAIL', 'admin@aiva.pe');
        $adminPassword = env('AIVA_ADMIN_INITIAL_PASSWORD', 'Admin123!@#');

        if (app()->isProduction() && $adminPassword === 'Admin123!@#') {
            throw new \RuntimeException(
                "CRITICAL SECURITY GUARD: Prohibido sembrar la contraseña administrativa predeterminada en PRODUCCIÓN."
            );
        }

        // 1. Super Admin de la Plataforma (Control Plane)
        PlatformUser::firstOrCreate(
            ['email' => $adminEmail],
            [
                'uuid' => (string) Str::uuid(),
                'name' => 'Super Administrator',
                'password' => Hash::make($adminPassword),
                'role' => 'SUPERADMIN',
                'status' => 'ACTIVE',
            ]
        );

        // 2. Owner de Tenant #4 (Donuts FS Express)
        $ownerRole = Role::where('name', 'OWNER')->first();
        $tenantEmail = env('AIVA_TENANT_INITIAL_EMAIL', 'donuts@fs.com');
        $tenantPassword = env('AIVA_TENANT_INITIAL_PASSWORD', 'Donuts123!');

        $tenantUser = User::firstOrCreate(
            ['tenant_id' => 4, 'email' => $tenantEmail],
            [
                'uuid' => (string) Str::uuid(),
                'name' => 'Owner Donuts',
                'password' => Hash::make($tenantPassword),
                'status' => 'ACTIVE',
            ]
        );

        if ($ownerRole) {
            \Illuminate\Support\Facades\DB::table('role_user')->updateOrInsert(
                ['user_id' => $tenantUser->id, 'tenant_id' => 4],
                ['role_id' => $ownerRole->id, 'created_at' => now(), 'updated_at' => now()]
            );
        }
    }
}
