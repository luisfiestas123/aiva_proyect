<?php

namespace App\Modules\Business\Services;

use App\Modules\Business\Models\KnowledgeItem;
use Illuminate\Support\Carbon;

class KnowledgeApprovalService
{
    /**
     * Aprobar un ítem borrador y publicarlo directamente en la tabla oficial products.
     */
    public function approveItem(int $tenantId, int $itemId, ?int $userId = null): KnowledgeItem
    {
        $item = KnowledgeItem::where('tenant_id', $tenantId)->findOrFail($itemId);
        $item->update([
            'status' => 'APPROVED',
            'reviewed_by' => $userId,
            'reviewed_at' => Carbon::now(),
        ]);

        $this->syncItemToProductsCatalog($tenantId, $item);

        return $item;
    }

    /**
     * Aprobar todos los ítems pendientes de un tenant y publicarlos en products.
     */
    public function approveAllItems(int $tenantId, ?int $userId = null): int
    {
        $pendingItems = KnowledgeItem::where('tenant_id', $tenantId)
            ->where('status', 'PENDING_APPROVAL')
            ->get();

        $count = 0;
        foreach ($pendingItems as $item) {
            $item->update([
                'status' => 'APPROVED',
                'reviewed_by' => $userId,
                'reviewed_at' => Carbon::now(),
            ]);
            $this->syncItemToProductsCatalog($tenantId, $item);
            $count++;
        }

        return $count;
    }

    /**
     * Inserción o actualización directa en la tabla de productos oficiales (Catálogo & Inventario).
     */
    public function syncItemToProductsCatalog(int $tenantId, KnowledgeItem $item): void
    {
        $meta = is_array($item->extracted_metadata) ? $item->extracted_metadata : [];

        // Compatibilidad (años/modelos) se guarda como lista.
        $compatibility = !empty($meta['compatibility']) ? [$meta['compatibility']] : null;

        // Atributos ricos genéricos (sin asumir rubro del negocio).
        $attrOnly = array_intersect_key($meta, array_flip(['brand', 'model', 'material', 'color', 'presentation']));

        $data = [
            'name' => $item->detected_name,
            'category' => (string)($item->detected_category ?? ''),
            'sku' => (string)($meta['sku'] ?? ''),
            'price' => (float)($item->detected_price ?? 0.0),
            'cost' => $meta['cost'] ?? null,
            'stock' => $meta['stock'] ?? ($item->detected_stock ?? null),
            'description' => $item->detected_description ?? 'Producto oficial importado.',
            'compatibility' => $compatibility,
            'attributes' => !empty($attrOnly) ? $attrOnly : null,
        ];

        // Punto ÚNICO de escritura, compartido con el alta manual (coherencia garantizada).
        (new ProductUpsertService())->upsert($tenantId, $data);
    }

    /**
     * Rechazar un ítem borrador.
     */
    public function rejectItem(int $tenantId, int $itemId, ?int $userId = null): KnowledgeItem
    {
        $item = KnowledgeItem::where('tenant_id', $tenantId)->findOrFail($itemId);
        $item->update([
            'status' => 'REJECTED',
            'reviewed_by' => $userId,
            'reviewed_at' => Carbon::now(),
        ]);
        return $item;
    }

    /**
     * Editar datos de un ítem borrador antes de aprobarlo.
     */
    public function editItem(int $tenantId, int $itemId, array $changes, ?int $userId = null): KnowledgeItem
    {
        $item = KnowledgeItem::where('tenant_id', $tenantId)->findOrFail($itemId);
        $updateData = array_merge($changes, [
            'status' => 'EDITED',
            'reviewed_by' => $userId,
            'reviewed_at' => Carbon::now(),
        ]);
        $item->update($updateData);
        return $item->fresh();
    }
}
