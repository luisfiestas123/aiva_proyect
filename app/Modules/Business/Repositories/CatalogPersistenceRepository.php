<?php

namespace App\Modules\Business\Repositories;

use Illuminate\Support\Facades\DB;

class CatalogPersistenceRepository
{
    /**
     * Actualizar atributos de un producto para el Tenant activo.
     */
    public function updateProduct(int $tenantId, int $productId, array $attributes): void
    {
        DB::table('products')
            ->where('id', $productId)
            ->where('tenant_id', $tenantId)
            ->update($attributes);
    }

    /**
     * Archivar un producto comercial.
     */
    public function archiveProduct(int $tenantId, int $productId): void
    {
        DB::table('products')
            ->where('id', $productId)
            ->where('tenant_id', $tenantId)
            ->update([
                'status' => 'ARCHIVED',
                'updated_at' => now(),
            ]);
    }

    /**
     * Restaurar un producto a estado ACTIVO.
     */
    public function restoreProduct(int $tenantId, int $productId): void
    {
        DB::table('products')
            ->where('id', $productId)
            ->where('tenant_id', $tenantId)
            ->update([
                'status' => 'ACTIVE',
                'updated_at' => now(),
            ]);
    }
}
