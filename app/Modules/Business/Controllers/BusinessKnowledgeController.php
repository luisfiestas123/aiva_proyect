<?php

namespace App\Modules\Business\Controllers;

use App\Modules\Business\Models\BusinessSource;
use App\Modules\Business\Models\KnowledgeItem;
use App\Modules\Business\Models\CatalogVersion;
use App\Modules\Business\Services\KnowledgeApprovalService;
use App\Modules\Business\Services\CatalogPublishingService;
use App\Modules\Tenant\Services\UserTenantAccessService;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Str;

class BusinessKnowledgeController extends Controller
{
    protected KnowledgeApprovalService $approvalService;
    protected CatalogPublishingService $publishingService;
    protected UserTenantAccessService $tenantAccessService;

    public function __construct()
    {
        $this->approvalService = app(KnowledgeApprovalService::class);
        $this->publishingService = app(CatalogPublishingService::class);
        $this->tenantAccessService = app(UserTenantAccessService::class);
    }

    /**
     * Obtener todas las fuentes, borradores e información del catálogo del Tenant activo.
     */
    public function getKnowledgeData(Request $request)
    {
        try {
            $tenantId = $this->tenantAccessService->requireActiveTenant($request->input('tenant_id') ? (int)$request->input('tenant_id') : null);

            $sources = Schema::hasTable('business_sources') ? DB::table('business_sources')->where('tenant_id', $tenantId)->orderByDesc('id')->get() : [];
            $items = Schema::hasTable('knowledge_items') ? DB::table('knowledge_items')->where('tenant_id', $tenantId)->where('status', 'PENDING_APPROVAL')->orderByDesc('id')->get() : [];

            $lastVersion = Schema::hasTable('catalog_versions') ? DB::table('catalog_versions')->where('tenant_id', $tenantId)->orderByDesc('version_number')->first() : null;
            $publishedProductsCount = Schema::hasTable('products') ? DB::table('products')->where('tenant_id', $tenantId)->count() : 0;

            $customAiInstructions = '';
            if (Schema::hasTable('business_profiles')) {
                $profile = DB::table('business_profiles')->where('tenant_id', $tenantId)->first();
                $customAiInstructions = ($profile && isset($profile->custom_ai_instructions)) ? $profile->custom_ai_instructions : '';
            }

            return response()->json([
                'tenant_id' => $tenantId,
                'sources' => $sources,
                'knowledge_items' => $items,
                'published_products_count' => $publishedProductsCount,
                'catalog_version' => $lastVersion ? $lastVersion->version_number : 0,
                'custom_ai_instructions' => $customAiInstructions,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Guardar instrucciones y reglas personalizadas del comerciante para la IA.
     */
    public function saveCustomAiInstructions(Request $request)
    {
        $tenantId = $this->tenantAccessService->requireActiveTenant($request->input('tenant_id') ? (int)$request->input('tenant_id') : null);
        $instructions = trim($request->input('custom_ai_instructions', ''));

        DB::table('business_profiles')->updateOrInsert(
            ['tenant_id' => $tenantId],
            [
                'custom_ai_instructions' => $instructions,
                'updated_at' => now()
            ]
        );

        return response()->json([
            'status' => 'SUCCESS',
            'message' => 'Instrucciones y reglas personalizadas guardadas con éxito. AIVA las acatará de forma inmediata en las conversaciones.',
            'custom_ai_instructions' => $instructions,
        ]);
    }

    /**
     * Cargar un archivo (PDF, Imagen, Excel) o registrar una URL externa.
     */
    public function uploadSource(Request $request)
    {
        $tenantId = $this->tenantAccessService->requireActiveTenant($request->input('tenant_id') ? (int)$request->input('tenant_id') : null);

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $fileName = time() . '_' . Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) . '.' . $file->getClientOriginalExtension();
            
            // Guardar en public/uploads/sources/{tenantId}/
            $destinationPath = public_path("uploads/sources/{$tenantId}");
            if (!file_exists($destinationPath)) {
                mkdir($destinationPath, 0777, true);
            }
            $file->move($destinationPath, $fileName);
            $filePath = "/uploads/sources/{$tenantId}/{$fileName}";

            $extension = strtolower($file->getClientOriginalExtension());
            $sourceType = in_array($extension, ['jpg', 'png', 'jpeg', 'webp']) ? 'IMAGE_MENU' : (in_array($extension, ['xlsx', 'csv']) ? 'EXCEL_CSV' : 'DOCUMENT_PDF');

            $source = BusinessSource::create([
                'tenant_id' => $tenantId,
                'source_type' => $sourceType,
                'title' => $file->getClientOriginalName(),
                'file_path' => $filePath,
                'mime_type' => $file->getClientMimeType(),
                'file_size_bytes' => filesize($destinationPath . '/' . $fileName),
                'status' => 'ACTIVE_RESOURCE',
            ]);

            // Excel/CSV y Word (.docx) generan candidatos de producto para revisión.
            // PDF y otros quedan como recurso enviable (sin extracción automática).
            if ($sourceType === 'EXCEL_CSV' || $extension === 'docx') {
                $this->extractSampleProductsFromSource($tenantId, $source);
            }

            return response()->json([
                'status' => 'SUCCESS',
                'message' => 'Recurso multimedia registrado con éxito. AIVA podrá enviarlo a los clientes en WhatsApp.',
                'source' => $source,
            ]);
        }

        if ($request->filled('external_url')) {
            $url = trim($request->input('external_url'));
            $title = $request->input('title', 'Catálogo Visual Interactivo');

            $source = BusinessSource::create([
                'tenant_id' => $tenantId,
                'source_type' => 'WEB_URL',
                'title' => $title,
                'external_url' => $url,
                'status' => 'ACTIVE_RESOURCE',
            ]);

            return response()->json([
                'status' => 'SUCCESS',
                'message' => 'Enlace de catálogo visual registrado con éxito. AIVA compartirá este link con los clientes en WhatsApp.',
                'source' => $source,
            ]);
        }

        return response()->json(['error' => 'No se proporcionó ningún archivo ni URL.'], 422);
    }

    /**
     * Eliminar una fuente cargada.
     */
    public function deleteSource(Request $request, int $id)
    {
        $tenantId = $this->tenantAccessService->requireActiveTenant($request->input('tenant_id') ? (int)$request->input('tenant_id') : null);
        $source = BusinessSource::where('tenant_id', $tenantId)->findOrFail($id);
        
        // Eliminar items borrador asociados pendientes
        KnowledgeItem::where('tenant_id', $tenantId)->where('source_id', $source->id)->delete();
        $source->delete();

        return response()->json([
            'status' => 'DELETED',
            'message' => 'Fuente eliminada correctamente.',
        ]);
    }

    /**
     * Motor de extracción de productos desde la fuente cargada (PDF, Excel, Web Scraping real).
     */
    protected function extractSampleProductsFromSource(int $tenantId, BusinessSource $source)
    {
        $ext = strtolower(pathinfo((string)$source->file_path, PATHINFO_EXTENSION));
        $isWebUrl = $source->source_type === 'WEB_URL' || !empty($source->external_url);
        $isExcel = in_array($ext, ['xlsx', 'csv']) || $source->source_type === 'EXCEL_CSV';
        $isDocx = $ext === 'docx';

        $sampleItems = [];
        if ($isWebUrl) {
            // Un enlace es un recurso que AIVA comparte; no se inventan productos.
            $sampleItems = [];
        } elseif ($isExcel) {
            $parser = new \App\Modules\Business\Services\ExcelMenuParserService();
            $sampleItems = $parser->parseFile(public_path($source->file_path)) ?: [];
        } elseif ($isDocx) {
            $parser = new \App\Modules\Business\Services\DocxProductParserService();
            $sampleItems = $parser->parseFile(public_path($source->file_path)) ?: [];
        } else {
            // PDF u otros: se guardan como recurso enviable; sin extracción automática fiable.
            // (Se recomienda la plantilla Excel para importar datos exactos.)
            $sampleItems = [];
        }

        foreach ($sampleItems as $item) {
            KnowledgeItem::create([
                'tenant_id' => $tenantId,
                'source_id' => $source->id,
                'item_type' => 'PRODUCT_CANDIDATE',
                'detected_name' => $item['name'],
                'detected_category' => $item['category'] ?? 'General',
                'detected_price' => $item['price'] ?? 0.00,
                'detected_description' => $item['description'] ?? null,
                'extracted_metadata' => !empty($item['attributes']) ? $item['attributes'] : null,
                'confidence_score' => $item['confidence'] ?? 0.95,
                'status' => 'PENDING_APPROVAL',
            ]);
        }
    }

    /**
     * Aprobar borrador e insertarlo directamente en el catálogo oficial de productos.
     */
    public function approveItem(Request $request, int $id)
    {
        $tenantId = $this->tenantAccessService->requireActiveTenant($request->input('tenant_id') ? (int)$request->input('tenant_id') : null);
        $item = $this->approvalService->approveItem($tenantId, $id);
        return response()->json(['status' => 'APPROVED', 'item' => $item]);
    }

    /**
     * Aprobar todos los borradores pendientes e importarlos de golpe al catálogo oficial.
     */
    public function approveAll(Request $request)
    {
        $tenantId = $this->tenantAccessService->requireActiveTenant($request->input('tenant_id') ? (int)$request->input('tenant_id') : null);
        $count = $this->approvalService->approveAllItems($tenantId);
        return response()->json([
            'status' => 'APPROVED_ALL',
            'count' => $count,
            'message' => "Se han importado {$count} productos directamente al Catálogo & Inventario oficial."
        ]);
    }

    /**
     * Reprocesar una fuente ya cargada (útil para re-extraer desde el Excel físico existente).
     */
    public function reprocessSource(Request $request, int $id)
    {
        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }

        $tenantId = $this->tenantAccessService->requireActiveTenant($request->input('tenant_id') ? (int)$request->input('tenant_id') : null);
        $source = BusinessSource::where('tenant_id', $tenantId)->findOrFail($id);

        // Limpiar candidatos anteriores generados por esta fuente
        KnowledgeItem::where('tenant_id', $tenantId)->where('source_id', $source->id)->delete();

        // Extraer nuevamente con el parser real
        $this->extractSampleProductsFromSource($tenantId, $source);

        $newItems = KnowledgeItem::where('tenant_id', $tenantId)->where('status', 'PENDING_APPROVAL')->get();

        return response()->json([
            'status' => 'SUCCESS',
            'message' => 'Archivo Excel reprocesado con éxito.',
            'items_count' => $newItems->count(),
            'items' => $newItems
        ]);
    }

    /**
     * Rechazar borrador.
     */
    public function rejectItem(Request $request, int $id)
    {
        $tenantId = $this->tenantAccessService->requireActiveTenant($request->input('tenant_id') ? (int)$request->input('tenant_id') : null);
        $item = $this->approvalService->rejectItem($tenantId, $id);
        return response()->json(['status' => 'REJECTED', 'item' => $item]);
    }

    /**
     * Publicar todos los ítems aprobados hacia el catálogo transaccional.
     */
    public function publishCatalog(Request $request)
    {
        $tenantId = $this->tenantAccessService->requireActiveTenant($request->input('tenant_id') ? (int)$request->input('tenant_id') : null);
        $version = $this->publishingService->publishApprovedCatalog($tenantId);
        return response()->json(['status' => 'PUBLISHED', 'version' => $version]);
    }
}
