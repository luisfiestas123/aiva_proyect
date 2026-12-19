<?php

namespace App\Modules\Identity\Repositories;

use App\Modules\Identity\Models\PlatformUser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AuthPersistenceRepository
{
    /**
     * Actualizar hash de contraseña de un usuario de plataforma.
     */
    public function rehashPlatformUserPassword(int $userId, string $newPasswordHash): void
    {
        DB::table('platform_users')
            ->where('id', $userId)
            ->update([
                'password' => $newPasswordHash,
                'updated_at' => now(),
            ]);
    }

    /**
     * Actualizar hash de contraseña de un usuario de tenant.
     */
    public function rehashTenantUserPassword(int $userId, string $newPasswordHash): void
    {
        DB::table('users')
            ->where('id', $userId)
            ->update([
                'password' => $newPasswordHash,
                'updated_at' => now(),
            ]);
    }

    /**
     * Sincronizar teléfono de canal de WhatsApp para el Tenant.
     */
    public function syncWhatsAppChannelPhone(int $tenantId, string $cleanPhone): void
    {
        if (!Schema::hasTable('whatsapp_channels')) {
            return;
        }

        $existing = DB::table('whatsapp_channels')->where('tenant_id', $tenantId)->first();
        if ($existing) {
            DB::table('whatsapp_channels')
                ->where('tenant_id', $tenantId)
                ->update([
                    'display_phone_number' => $cleanPhone,
                    'status' => 'ACTIVE',
                    'updated_at' => now(),
                ]);
        } else {
            DB::table('whatsapp_channels')->insert([
                'tenant_id' => $tenantId,
                'phone_number_id' => 'channel_' . $tenantId . '_' . $cleanPhone,
                'display_phone_number' => $cleanPhone,
                'active_phone_e164' => '+51' . $cleanPhone,
                'status' => 'ACTIVE',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Restablecer contraseña de usuario (PlatformUser o Tenant User).
     */
    public function resetUserPassword(object $user, string $newPasswordHash): void
    {
        $table = ($user instanceof PlatformUser) ? 'platform_users' : 'users';
        DB::table($table)
            ->where('id', $user->id)
            ->update([
                'password' => $newPasswordHash,
                'updated_at' => now(),
            ]);
    }
}
