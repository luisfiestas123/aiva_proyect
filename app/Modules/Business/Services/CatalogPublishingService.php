<?php

namespace App\Modules\Business\Services;

use App\Modules\Business\Models\KnowledgeItem;
use App\Modules\Business\Models\CatalogVersion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CatalogPublishingService
{
    /**
     * Publicar todos los ítems aprobados desde Knowledge hacia la Verdad Transaccional (products).
     */
    public function publishApprovedCatalog(int $tenantId, ?int $userId = null): CatalogVersion
    {
        return DB::transaction(function () use ($tenantId, $userId) {
            $approvedItems = KnowledgeItem::where('tenant_id', $tenantId)
                ->whereIn('status', ['APPROVED', 'EDITED'])
                ->get();

            $publishedCount = 0;
            $publishedProducts = [];

            // Punto ÚNICO de escritura, compartido con la aprobación/importación: respeta
            // el SKU, costo, stock, compatibilidad y atributos REALES extraídos del Excel.
            $upsert = new ProductUpsertService();

            foreach ($approvedItems as $item) {
                $meta = is_array($item->extracted_metadata) ? $item->extracted_metadata : [];
                $compatibility = !empty($meta['compatibility']) ? [$meta['compatibility']] : null;
                $attrOnly = array_intersect_key($meta, array_flip(['brand', 'model', 'material', 'color', 'presentation']));

                $upsert->upsert($tenantId, [
                    'name' => $item->detected_name,
                    'category' => (string)($item->detected_category ?? ''),
                    'sku' => (string)($meta['sku'] ?? ''),
                    'price' => (float)($item->detected_price ?? 0.0),
                    'cost' => $meta['cost'] ?? null,
                    'stock' => $meta['stock'] ?? ($item->detected_stock ?? null),
                    'description' => $item->detected_description ?? 'Producto oficial publicado desde Knowledge Hub.',
                    'compatibility' => $compatibility,
                    'attributes' => !empty($attrOnly) ? $attrOnly : null,
                ]);

                $publishedCount++;
                $publishedProducts[] = [
                    'name' => $item->detected_name,
                    'price' => $item->detected_price,
                    'category' => $item->detected_category,
                    'sku' => $meta['sku'] ?? null,
                ];
            }

            // Incrementar número de versión
            $lastVersion = CatalogVersion::where('tenant_id', $tenantId)->max('version_number') ?? 0;
            $nextVersionNumber = $lastVersion + 1;

            // Desactivar versiones previas activas para satisfacer restricción única uq_single_active_catalog
            CatalogVersion::where('tenant_id', $tenantId)
                ->where('is_active', true)
                ->update([
                    'is_active' => false,
                    'status' => CatalogVersion::STATUS_SUPERSEDED,
                ]);

            $versionRecord = CatalogVersion::create([
                'tenant_id' => $tenantId,
                'version_number' => $nextVersionNumber,
                'changelog_summary' => "Publicación v{$nextVersionNumber}: {$publishedCount} productos publicados desde Knowledge Hub.",
                'published_items_count' => $publishedCount,
                'published_by' => $userId,
                'version_snapshot' => $publishedProducts,
                'status' => CatalogVersion::STATUS_PUBLISHED,
                'is_active' => true,
            ]);

            return $versionRecord;
        });
    }
}
