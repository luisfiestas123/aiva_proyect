<?php

namespace App\Modules\Business\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Tenant\Services\UserTenantAccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Galería de imágenes por producto (varias por producto) y carga masiva por SKU.
 *
 * - products.image_path se mantiene en sync con la imagen marcada como principal,
 *   para que el cerebro de WhatsApp y el catálogo lean siempre la foto correcta.
 * - Agnóstico al rubro del negocio.
 */
class ProductImageController extends Controller
{
    protected UserTenantAccessService $tenantAccessService;

    public function __construct()
    {
        $this->tenantAccessService = app(UserTenantAccessService::class);
    }

    protected function tenant(Request $request): int
    {
        return $this->tenantAccessService->requireActiveTenant(
            $request->input('tenant_id') ? (int)$request->input('tenant_id') : null
        );
    }

    /**
     * Descarga una plantilla .xlsx (guía) con las columnas que el importador reconoce.
     * El negocio la llena y la vuelve a subir en el Knowledge Hub. Genérica para cualquier rubro.
     */
    public function downloadProductTemplate(Request $request)
    {
        if (!class_exists('\ZipArchive')) {
            return response()->json(['status' => 'ERROR', 'message' => 'ZipArchive no disponible en el servidor.'], 500);
        }

        $headers = ['PRODUCTO', 'CATEGORÍA', 'SKU', 'PRECIO (S/)', 'COSTO (S/)', 'STOCK', 'DESCRIPCIÓN', 'MARCA', 'MODELO', 'AÑO/COMPATIBILIDAD', 'PRESENTACIÓN', 'MATERIAL', 'COLOR'];
        $examples = [
            ['Ejemplo: Polo deportivo', 'Ropa', 'SKU-001', '49.90', '22.00', '30', 'Polo de algodón manga corta', 'MarcaX', 'ModeloY', '', 'Unidad', 'Algodón', 'Negro'],
            ['Ejemplo: Aceite 10W-40 1L', 'Lubricantes', 'SKU-002', '35.00', '20.00', '50', 'Aceite semisintético', 'MarcaZ', '', '2015-2020', 'Botella 1L', '', ''],
        ];
        $rows = array_merge([$headers], $examples);

        $sheetRows = '';
        foreach ($rows as $r => $cells) {
            $rowNum = $r + 1;
            $cols = '';
            foreach (array_values($cells) as $c => $val) {
                $ref = $this->colLetter($c) . $rowNum;
                $esc = htmlspecialchars((string)$val, ENT_QUOTES | ENT_XML1, 'UTF-8');
                $cols .= "<c r=\"{$ref}\" t=\"inlineStr\"><is><t xml:space=\"preserve\">{$esc}</t></is></c>";
            }
            $sheetRows .= "<row r=\"{$rowNum}\">{$cols}</row>";
        }

        $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>' . $sheetRows . '</sheetData></worksheet>';

        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '</Types>';
        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="Productos" sheetId="1" r:id="rId1"/></sheets></workbook>';
        $wbRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '</Relationships>';

        $tmp = tempnam(sys_get_temp_dir(), 'aiva_tpl_') . '.xlsx';
        $zip = new \ZipArchive();
        $zip->open($tmp, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', $contentTypes);
        $zip->addFromString('_rels/.rels', $rels);
        $zip->addFromString('xl/workbook.xml', $workbook);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $wbRels);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
        $zip->close();

        return response()->download($tmp, 'AIVA_plantilla_productos.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    protected function colLetter(int $i): string
    {
        $s = '';
        $i++;
        while ($i > 0) {
            $m = ($i - 1) % 26;
            $s = chr(65 + $m) . $s;
            $i = intdiv($i - 1, 26);
        }
        return $s;
    }

    protected function allowedExt(string $ext): bool
    {
        return in_array(strtolower($ext), ['jpg', 'jpeg', 'png', 'webp'], true);
    }

    /** Lista las imágenes de un producto (principal primero). */
    public function list(Request $request, int $id)
    {
        $tenantId = $this->tenant($request);
        $images = Schema::hasTable('product_images')
            ? DB::table('product_images')
                ->where('tenant_id', $tenantId)->where('product_id', $id)
                ->orderByDesc('is_primary')->orderBy('position')->orderBy('id')
                ->get()
            : collect();
        return response()->json(['status' => 'SUCCESS', 'images' => $images]);
    }

    /** Sube una o varias imágenes a un producto. */
    public function upload(Request $request, int $id)
    {
        $tenantId = $this->tenant($request);
        if (!Schema::hasTable('product_images')) {
            return response()->json(['status' => 'ERROR', 'message' => 'Falta migrar product_images (php artisan migrate).'], 500);
        }
        $product = DB::table('products')->where('tenant_id', $tenantId)->where('id', $id)->first();
        if (!$product) {
            return response()->json(['status' => 'ERROR', 'message' => 'Producto no encontrado.'], 404);
        }

        $files = $request->file('images');
        if (!$files) {
            $files = $request->hasFile('image') ? [$request->file('image')] : [];
        }
        if (!is_array($files)) {
            $files = [$files];
        }
        if (empty($files)) {
            return response()->json(['status' => 'ERROR', 'message' => 'No se enviaron imágenes.'], 422);
        }

        $dir = public_path("uploads/products/{$tenantId}");
        if (!is_dir($dir)) { @mkdir($dir, 0777, true); }

        $hasPrimary = DB::table('product_images')
            ->where('tenant_id', $tenantId)->where('product_id', $id)->where('is_primary', 1)->exists();
        $pos = (int)(DB::table('product_images')
            ->where('tenant_id', $tenantId)->where('product_id', $id)->max('position') ?? -1);

        $saved = [];
        foreach ($files as $file) {
            if (!$file) continue;
            $ext = $file->getClientOriginalExtension();
            if (!$this->allowedExt($ext)) continue;
            $fname = time() . '_' . Str::random(5) . '_' . Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) . '.' . strtolower($ext);
            $file->move($dir, $fname);
            $path = "/uploads/products/{$tenantId}/{$fname}";
            $pos++;
            $makePrimary = !$hasPrimary && empty($saved);
            $imgId = DB::table('product_images')->insertGetId([
                'tenant_id' => $tenantId,
                'product_id' => $id,
                'image_path' => $path,
                'is_primary' => $makePrimary ? 1 : 0,
                'position' => $pos,
                'source' => 'MANUAL',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            if ($makePrimary && Schema::hasColumn('products', 'image_path')) {
                DB::table('products')->where('id', $id)->update(['image_path' => $path, 'updated_at' => now()]);
            }
            $saved[] = ['id' => $imgId, 'image_path' => $path, 'is_primary' => $makePrimary];
        }

        if (empty($saved)) {
            return response()->json(['status' => 'ERROR', 'message' => 'Formato no válido. Use JPG, PNG o WEBP.'], 422);
        }
        return response()->json(['status' => 'SUCCESS', 'message' => count($saved) . ' imagen(es) subida(s).', 'images' => $saved]);
    }

    /** Marca una imagen como principal (sincroniza products.image_path). */
    public function setPrimary(Request $request, int $id, int $imageId)
    {
        $tenantId = $this->tenant($request);
        $img = DB::table('product_images')
            ->where('tenant_id', $tenantId)->where('product_id', $id)->where('id', $imageId)->first();
        if (!$img) {
            return response()->json(['status' => 'ERROR', 'message' => 'Imagen no encontrada.'], 404);
        }
        DB::table('product_images')->where('tenant_id', $tenantId)->where('product_id', $id)->update(['is_primary' => 0]);
        DB::table('product_images')->where('id', $imageId)->update(['is_primary' => 1, 'updated_at' => now()]);
        if (Schema::hasColumn('products', 'image_path')) {
            DB::table('products')->where('id', $id)->where('tenant_id', $tenantId)
                ->update(['image_path' => $img->image_path, 'updated_at' => now()]);
        }
        return response()->json(['status' => 'SUCCESS', 'message' => 'Imagen principal actualizada.']);
    }

    /** Elimina una imagen; si era la principal, re-elige otra. */
    public function delete(Request $request, int $id, int $imageId)
    {
        $tenantId = $this->tenant($request);
        $img = DB::table('product_images')
            ->where('tenant_id', $tenantId)->where('product_id', $id)->where('id', $imageId)->first();
        if (!$img) {
            return response()->json(['status' => 'ERROR', 'message' => 'Imagen no encontrada.'], 404);
        }
        $wasPrimary = (int)$img->is_primary === 1;
        DB::table('product_images')->where('id', $imageId)->delete();

        $fp = public_path(ltrim($img->image_path, '/'));
        if (is_file($fp)) { @unlink($fp); }

        if ($wasPrimary) {
            $next = DB::table('product_images')
                ->where('tenant_id', $tenantId)->where('product_id', $id)
                ->orderBy('position')->orderBy('id')->first();
            if (Schema::hasColumn('products', 'image_path')) {
                DB::table('products')->where('id', $id)->where('tenant_id', $tenantId)
                    ->update(['image_path' => $next->image_path ?? null, 'updated_at' => now()]);
            }
            if ($next) {
                DB::table('product_images')->where('id', $next->id)->update(['is_primary' => 1]);
            }
        }
        return response()->json(['status' => 'SUCCESS', 'message' => 'Imagen eliminada.']);
    }

    /**
     * Carga masiva: empareja cada imagen con un producto por SKU = nombre de archivo.
     * Comparación flexible (ignora mayúsculas, espacios, guiones y guiones bajos).
     */
    public function bulkBySku(Request $request)
    {
        $tenantId = $this->tenant($request);
        if (!Schema::hasTable('product_images')) {
            return response()->json(['status' => 'ERROR', 'message' => 'Falta migrar product_images (php artisan migrate).'], 500);
        }
        $files = $request->file('images');
        if (!$files) {
            return response()->json(['status' => 'ERROR', 'message' => 'No se enviaron imágenes.'], 422);
        }
        if (!is_array($files)) {
            $files = [$files];
        }

        $dir = public_path("uploads/products/{$tenantId}");
        if (!is_dir($dir)) { @mkdir($dir, 0777, true); }

        $matched = [];
        $unmatched = [];
        foreach ($files as $file) {
            if (!$file) continue;
            $origName = $file->getClientOriginalName();
            $ext = $file->getClientOriginalExtension();
            $base = pathinfo($origName, PATHINFO_FILENAME);
            if (!$this->allowedExt($ext)) { $unmatched[] = $origName . ' (formato no válido)'; continue; }

            $skuGuess = trim($base);
            $product = DB::table('products')->where('tenant_id', $tenantId)
                ->whereRaw('LOWER(sku) = ?', [strtolower($skuGuess)])->first();
            if (!$product) {
                $norm = strtolower(str_replace([' ', '-', '_'], '', $skuGuess));
                $product = DB::table('products')->where('tenant_id', $tenantId)
                    ->whereRaw("LOWER(REPLACE(REPLACE(REPLACE(sku,' ',''),'-',''),'_','')) = ?", [$norm])->first();
            }
            if (!$product) { $unmatched[] = $origName; continue; }

            $fname = time() . '_' . Str::random(5) . '_' . Str::slug($base) . '.' . strtolower($ext);
            $file->move($dir, $fname);
            $path = "/uploads/products/{$tenantId}/{$fname}";

            $hasPrimary = DB::table('product_images')
                ->where('tenant_id', $tenantId)->where('product_id', $product->id)->where('is_primary', 1)->exists();
            $pos = (int)(DB::table('product_images')
                ->where('tenant_id', $tenantId)->where('product_id', $product->id)->max('position') ?? -1) + 1;

            DB::table('product_images')->insert([
                'tenant_id' => $tenantId,
                'product_id' => $product->id,
                'image_path' => $path,
                'is_primary' => $hasPrimary ? 0 : 1,
                'position' => $pos,
                'source' => 'IMPORT_SKU',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            if (!$hasPrimary && Schema::hasColumn('products', 'image_path')) {
                DB::table('products')->where('id', $product->id)->update(['image_path' => $path, 'updated_at' => now()]);
            }
            $matched[] = ['sku' => $product->sku, 'name' => $product->name, 'file' => $origName];
        }

        // Si hubo archivos sin coincidencia, devolver una muestra de SKUs reales para guiar al usuario.
        $availableSkus = [];
        if (!empty($unmatched)) {
            $availableSkus = DB::table('products')
                ->where('tenant_id', $tenantId)
                ->whereNotNull('sku')->where('sku', '!=', '')
                ->orderBy('name')->limit(30)->pluck('sku')->toArray();
        }

        return response()->json([
            'status' => 'SUCCESS',
            'matched' => $matched,
            'unmatched' => $unmatched,
            'available_skus' => $availableSkus,
            'message' => count($matched) . ' emparejada(s), ' . count($unmatched) . ' sin coincidencia.',
        ]);
    }
}
