<?php

namespace App\Modules\Business\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use App\Modules\Business\DTOs\InventoryDTO;

/**
 * ProductUpsertService — punto ÚNICO de escritura de productos.
 *
 * Tanto el alta/edición manual (ConfigurationCenterController::saveProduct) como la
 * importación (KnowledgeApprovalService::syncItemToProductsCatalog) escriben a `products`
 * a través de aquí, para garantizar coherencia: mismos campos, misma resolución de
 * categoría/SKU y mismo emparejamiento. Agnóstico al rubro del negocio.
 *
 * $data admite (todas opcionales salvo name):
 *   id, name, category (nombre), sku, price, cost, stock (crudo), description,
 *   compatibility (array ya con la forma final), attributes (assoc),
 *   ai_instructions, advance_days, advance_percentage, image_path, product_type, status
 *
 * Criterio: un campo vacío/ausente NO pisa el valor existente (evita borrar datos al
 * editar). Al CREAR, la categoría vacía usa/crea "General".
 *
 * Devuelve ['id' => int, 'created' => bool].
 */
class ProductUpsertService
{
    public function upsert(int $tenantId, array $data): array
    {
        if (!Schema::hasTable('products')) {
            return ['id' => 0, 'created' => false];
        }

        $name = trim((string)($data['name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('El producto requiere un nombre.');
        }

        $prodCols = Schema::getColumnListing('products');

        // --- SKU: usar el real si viene; si no, generar uno estable. ---
        $realSku = trim((string)($data['sku'] ?? ''));
        $sku = $realSku !== '' ? $realSku : ('SKU-' . strtoupper(Str::random(6)));

        // --- Emparejar: id explícito (edición) > SKU real > nombre (tenant-scoped). ---
        $existing = null;
        if (!empty($data['id'])) {
            $existing = DB::table('products')->where('tenant_id', $tenantId)->where('id', (int)$data['id'])->first();
        }
        if (!$existing && $realSku !== '' && in_array('sku', $prodCols)) {
            $existing = DB::table('products')->where('tenant_id', $tenantId)->where('sku', $realSku)->first();
        }
        if (!$existing) {
            $existing = DB::table('products')->where('tenant_id', $tenantId)->where('name', $name)->first();
        }
        $isCreate = ($existing === null);

        $row = ['updated_at' => now()];

        // --- Categoría: nombre dado -> resolver/crear; vacío al crear -> General; vacío al editar -> no tocar. ---
        $categoryName = trim((string)($data['category'] ?? ''));
        if (in_array('category_id', $prodCols)) {
            if ($categoryName !== '') {
                $row['category_id'] = $this->resolveCategoryId($tenantId, $categoryName);
            } elseif ($isCreate) {
                $row['category_id'] = $this->resolveCategoryId($tenantId, 'General');
            }
        }

        // --- Precio: siempre que venga (0 es válido). ---
        if (array_key_exists('price', $data)) {
            $price = (float)$data['price'];
            if (in_array('base_price', $prodCols)) $row['base_price'] = $price;
            if (in_array('price', $prodCols)) $row['price'] = $price;
        }

        // --- Costo: sólo si viene con valor (vacío = no tocar). ---
        if (in_array('cost', $prodCols) && isset($data['cost']) && $data['cost'] !== '') {
            $row['cost'] = (float)$data['cost'];
        }

        // --- Stock: sólo si viene (invariante: NULL sin evidencia -> UNKNOWN). ---
        if (array_key_exists('stock', $data) && $data['stock'] !== '' && $data['stock'] !== null) {
            $inv = InventoryDTO::fromRaw($data['stock']);
            if (in_array('stock', $prodCols)) $row['stock'] = $inv->stock;
            if (in_array('stock_status', $prodCols)) $row['stock_status'] = $inv->stockStatus;
            if (in_array('current_stock', $prodCols)) $row['current_stock'] = $inv->stock;
            if (in_array('quantity', $prodCols)) $row['quantity'] = $inv->stock;
            if (in_array('calculated_stock', $prodCols)) $row['calculated_stock'] = $inv->stock;
        }

        // --- Descripción: sólo si viene con texto (vacío = no tocar). ---
        if (in_array('description', $prodCols) && isset($data['description']) && trim((string)$data['description']) !== '') {
            $row['description'] = (string)$data['description'];
        }

        // --- Imagen principal: sólo si viene. ---
        if (in_array('image_path', $prodCols) && !empty($data['image_path'])) {
            $row['image_path'] = (string)$data['image_path'];
        }

        // --- Reglas IA opcionales. ---
        if (in_array('advance_days', $prodCols) && isset($data['advance_days'])) $row['advance_days'] = (int)$data['advance_days'];
        if (in_array('advance_percentage', $prodCols) && isset($data['advance_percentage'])) $row['advance_percentage'] = (float)$data['advance_percentage'];
        if (in_array('ai_instructions', $prodCols) && isset($data['ai_instructions']) && trim((string)$data['ai_instructions']) !== '') {
            $row['ai_instructions'] = (string)$data['ai_instructions'];
        }

        // --- JSON: compatibilidad y atributos (el caller entrega la forma final). ---
        if (in_array('compatibility', $prodCols) && !empty($data['compatibility'])) {
            $row['compatibility'] = json_encode($data['compatibility'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        if (in_array('attributes', $prodCols) && !empty($data['attributes'])) {
            $row['attributes'] = json_encode($data['attributes'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        if ($existing) {
            if (in_array('sku', $prodCols)) $row['sku'] = $sku;
            if (in_array('status', $prodCols) && $isCreate) $row['status'] = 'ACTIVE';
            DB::table('products')->where('id', $existing->id)->update($row);
            return ['id' => (int)$existing->id, 'created' => false];
        }

        // Inserción
        if (in_array('uuid', $prodCols)) $row['uuid'] = (string)Str::uuid();
        if (in_array('slug', $prodCols)) $row['slug'] = Str::slug($name) . '-' . Str::random(4);
        if (in_array('sku', $prodCols)) $row['sku'] = $sku;
        if (in_array('status', $prodCols)) $row['status'] = (string)($data['status'] ?? 'ACTIVE');
        if (in_array('is_available', $prodCols)) $row['is_available'] = 1;
        if (in_array('product_type', $prodCols)) $row['product_type'] = (string)($data['product_type'] ?? 'PRODUCT');
        $row['tenant_id'] = $tenantId;
        $row['name'] = $name;
        $row['created_at'] = now();
        $id = DB::table('products')->insertGetId($row);

        return ['id' => (int)$id, 'created' => true];
    }

    /**
     * Resuelve el category_id por nombre (tenant-scoped), creándolo si no existe.
     */
    public function resolveCategoryId(int $tenantId, string $categoryName): ?int
    {
        if (!Schema::hasTable('categories')) {
            return null;
        }
        $name = trim($categoryName) !== '' ? trim($categoryName) : 'General';

        $existing = DB::table('categories')
            ->where('tenant_id', $tenantId)
            ->where('name', $name)
            ->first();
        if ($existing) {
            return (int)$existing->id;
        }

        $catCols = Schema::getColumnListing('categories');
        $catData = [
            'tenant_id' => $tenantId,
            'name' => $name,
            'slug' => Str::slug($name) . '-' . Str::random(4),
            'created_at' => now(),
            'updated_at' => now(),
        ];
        if (in_array('uuid', $catCols)) {
            $catData['uuid'] = (string)Str::uuid();
        }
        if (in_array('status', $catCols)) {
            $catData['status'] = 'ACTIVE';
        }
        return (int)DB::table('categories')->insertGetId($catData);
    }
}
