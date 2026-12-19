<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\GatewayBridgeController;
use App\Http\Controllers\AIPlaygroundController;
use App\Http\Controllers\AuthenticationController;
use App\Modules\Business\Controllers\BusinessKnowledgeController;
use App\Modules\Business\Controllers\ProductImageController;
use App\Modules\Business\Controllers\BusinessHealthController;
use App\Modules\Messaging\Controllers\WhatsAppWebhookController;
use App\Modules\Messaging\Controllers\TenantBrainController;
use App\Modules\Messaging\Controllers\DashboardConversationController;
use App\Modules\Core\Controllers\ConfigurationCenterController;
use App\Modules\Core\Controllers\TenantOnboardingController;
use App\Modules\Core\Controllers\CommerceCertificationReportController;
use App\Modules\Core\Controllers\SuperAdminControlPlaneController;
use App\Modules\Orders\Controllers\OperationsCenterController;
use App\Modules\CRM\Controllers\Customer360Controller;
use App\Shared\Middleware\GatewayAuthMiddleware;
use App\Shared\Middleware\PlatformAdminMiddleware;

/*
|--------------------------------------------------------------------------
| AIVA Enterprise SaaS Platform — Rutas HTTP
|--------------------------------------------------------------------------
| R4-05A (AIVA-SECURITY-R4-05-IMPLEMENTATION-ORDER-01):
| Las rutas de desarrollo, DDL/migraciones, runners, suites de
| certificación y mutaciones globales fueron RETIRADAS del enrutamiento
| HTTP. Migraciones y certificaciones se ejecutan exclusivamente por
| CLI (Artisan/PHPUnit) bajo control operativo.
| Ver: docs de la orden R4-05 e inventario adjunto.
*/

Route::get('/health', [HealthController::class, 'liveness'])->name('health.liveness');
Route::get('/ready', [HealthController::class, 'readiness'])->name('health.readiness');

Route::get('/', function () {
    return response()->json([
        'name' => 'AIVA Enterprise SaaS Platform',
        'version' => '20.0-FREEZE',
        'status' => 'ONLINE',
        'health_check' => url('/ready'),
        'dashboard' => url('/dashboard'),
        'ai_playground' => url('/ai-playground'),
    ]);
});

Route::get('/api/v1/commercial-media/{uuid}', function($uuid) {
    $cleanUuid = preg_replace('/\.(png|jpg|jpeg|webp|gif|svg)$/i', '', $uuid);

    // 1. Validación de formato canónico UUID (previene path traversal temprano o IDs maliciosos)
    if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $cleanUuid)) {
        return response()->json(['error' => 'Invalid media UUID format'], 404);
    }

    // 2. Resolución del recurso autorizado
    $media = \App\Modules\Business\Models\CommercialMedia::where('uuid', $cleanUuid)->first();
    if (!$media) {
        return response()->json(['error' => 'Media not found'], 404);
    }

    // 3. Aislamiento estricto de Tenant: El contexto autenticado/sesión es AUTORITATIVO y tiene precedencia absoluta
    $authenticatedTenantId = (auth()->check() ? auth()->user()->tenant_id : null)
        ?? session('active_tenant_id');

    $headerTenantId = request()->header('X-Tenant-ID') ? (int) request()->header('X-Tenant-ID') : null;

    $isSuperAdmin = auth()->guard('platform')->check()
        || (auth()->check() && (auth()->user()->role ?? null) === 'SUPERADMIN');

    if ($authenticatedTenantId !== null && !$isSuperAdmin) {
        // Si el usuario autenticado declara una cabecera X-Tenant-ID contradictoria, denegar por spoofing
        if ($headerTenantId !== null && $headerTenantId !== (int)$authenticatedTenantId) {
            return response()->json([
                'error' => 'Forbidden: Tenant isolation mismatch',
                'message' => 'Cabecera de tenant no coincide con el contexto de sesión autenticado.'
            ], 403);
        }
        $requestTenantId = (int)$authenticatedTenantId;
    } else {
        $requestTenantId = $headerTenantId;
    }

    if ($requestTenantId !== null && !$isSuperAdmin) {
        if ((int)$requestTenantId !== (int)$media->tenant_id) {
            return response()->json([
                'error' => 'Forbidden: Tenant isolation mismatch',
                'message' => 'No tiene autorización para acceder a los medios del tenant propietario.'
            ], 403);
        }
    }

    // Control de estado: medios inactivos no se entregan públicamente
    if ($media->status !== 'ACTIVE' && !$isSuperAdmin && !auth()->check()) {
        return response()->json(['error' => 'Media not accessible'], 403);
    }

    // 4. Prevención de Path Traversal sobre el registro de almacenamiento
    if (empty($media->file_path) || str_contains($media->file_path, '..') || str_contains($media->file_path, "\0")) {
        return response()->json(['error' => 'Invalid media path configuration'], 403);
    }

    // 5. Canonicalización y limitación a directorios raíz autorizados (confinado a medios públicos)
    $allowedRoots = array_filter([
        realpath(public_path()),
        realpath(storage_path('app/public')),
    ]);

    $candidates = [
        $media->file_path,
        public_path($media->file_path),
        public_path('uploads/' . $media->file_path),
        public_path('uploads/sources/' . $media->tenant_id . '/' . basename($media->file_path)),
        storage_path('app/public/' . $media->file_path),
    ];

    $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/svg+xml'];

    foreach ($candidates as $cand) {
        if (!$cand) continue;
        $real = realpath($cand);
        if (!$real || !file_exists($real) || is_dir($real)) {
            continue;
        }

        // Verificar que la ruta física canonicalizada resida estrictamente dentro de un root permitido
        $isSafe = false;
        foreach ($allowedRoots as $root) {
            if ($root && (str_starts_with($real, $root . DIRECTORY_SEPARATOR) || $real === $root)) {
                $isSafe = true;
                break;
            }
        }

        if (!$isSafe) {
            continue;
        }

        // 8. Validación de tipo MIME autorizado
        $mime = mime_content_type($real) ?: ($media->mime_type ?: 'image/png');
        if (!in_array($mime, $allowedMimes, true)) {
            return response()->json(['error' => 'Unsupported media MIME type'], 415);
        }

        // 6. Entrega en modo streaming (solo lectura, cero escrituras ni copias en GET)
        return response()->file($real, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="' . basename($real) . '"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    // 7. Respuesta segura ante archivos inexistentes en disco
    return response()->json(['error' => 'Physical file not found on disk', 'uuid' => $cleanUuid], 404);
});

// ---------------------------------------------------------------------------
// Health de Producción (P2.10)
// ---------------------------------------------------------------------------
Route::get('/health/live', function() {
    return response()->json((new \App\Services\Production\ProductionHealthService())->checkLiveness());
});

Route::get('/health/ready', function() {
    $health = (new \App\Services\Production\ProductionHealthService())->checkReadiness();
    return response()->json($health, $health['is_ready'] ? 200 : 503);
});

// ---------------------------------------------------------------------------
// Webhook de WhatsApp (verificación + recepción)
// ---------------------------------------------------------------------------
Route::get('/webhook', [WhatsAppWebhookController::class, 'verify']);
Route::get('/whatsapp/webhook', [WhatsAppWebhookController::class, 'verify']);
Route::get('/api/v1/messaging/whatsapp/webhook', [WhatsAppWebhookController::class, 'verify']);

Route::post('/webhook', [WhatsAppWebhookController::class, 'handle']);
Route::post('/whatsapp/webhook', [WhatsAppWebhookController::class, 'handle']);
Route::post('/api/v1/messaging/whatsapp/webhook', [WhatsAppWebhookController::class, 'handle']);

// ---------------------------------------------------------------------------
// Gateway de Mensajería (protegido por GatewayAuthMiddleware)
// ---------------------------------------------------------------------------
Route::middleware([GatewayAuthMiddleware::class])->group(function () {
    Route::get('/api/v1/messaging/tenant-brain', [TenantBrainController::class, 'getBrainContext']);
    Route::post('/api/v1/messaging/qr-inbound', [TenantBrainController::class, 'processInboundMessage']);
});

// ---------------------------------------------------------------------------
// Autenticación Web (AUD-UI-01: logout estrictamente POST con CSRF)
// ---------------------------------------------------------------------------
Route::get('/login', [AuthenticationController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthenticationController::class, 'login']);
Route::post('/logout', [AuthenticationController::class, 'logout'])->name('logout');
Route::get('/forgot-password', [AuthenticationController::class, 'showForgotPassword']);
Route::post('/forgot-password', [AuthenticationController::class, 'sendResetLink']);
Route::get('/reset-password/{token}', [AuthenticationController::class, 'showResetPassword']);
Route::post('/reset-password', [AuthenticationController::class, 'resetPassword']);

// ---------------------------------------------------------------------------
// Control Plane Super Admin (protegido por PlatformAdminMiddleware)
// ---------------------------------------------------------------------------
Route::middleware([PlatformAdminMiddleware::class])->group(function () {
    Route::get('/admin', [SuperAdminControlPlaneController::class, 'index']);
    Route::get('/admin/tenants', [SuperAdminControlPlaneController::class, 'tenants']);
    Route::get('/admin/tenants/create', [SuperAdminControlPlaneController::class, 'createTenant']);
    Route::post('/admin/tenants', [SuperAdminControlPlaneController::class, 'storeTenant']);
    Route::post('/admin/tenants/{id}/status', [SuperAdminControlPlaneController::class, 'updateTenantStatus']);
    Route::get('/admin/tenants/{id}/features', [SuperAdminControlPlaneController::class, 'tenantFeatures']);
    Route::post('/admin/tenants/{id}/features', [SuperAdminControlPlaneController::class, 'updateTenantFeatures']);
    Route::get('/admin/users', [SuperAdminControlPlaneController::class, 'users']);
    Route::post('/admin/users/{id}/status', [SuperAdminControlPlaneController::class, 'updateUserStatus']);
    Route::get('/admin/roles', [SuperAdminControlPlaneController::class, 'roles']);
    Route::get('/admin/security/sessions', [SuperAdminControlPlaneController::class, 'sessions']);
    Route::post('/admin/security/sessions/{id}/revoke', [SuperAdminControlPlaneController::class, 'revokeSession']);
    Route::get('/admin/audit', [SuperAdminControlPlaneController::class, 'audit']);
    Route::get('/admin/certification', [SuperAdminControlPlaneController::class, 'certification']);
});

// ---------------------------------------------------------------------------
// Rutas de Administración Comercial y Negocio (AUD-TEN-01: protegidas por auth:web)
// ---------------------------------------------------------------------------
Route::middleware(['auth:web'])->group(function () {
    // Business Knowledge Hub
    Route::get('/knowledge', function () {
        return view('knowledge_hub');
    });
    Route::get('/api/v1/business/knowledge-data', [BusinessKnowledgeController::class, 'getKnowledgeData']);
    Route::post('/api/v1/business/upload-source', [BusinessKnowledgeController::class, 'uploadSource']);
    Route::post('/api/v1/business/sources/{id}/reextract', [BusinessKnowledgeController::class, 'reextractSource']);
    Route::post('/api/v1/business/sources/{id}/reprocess', [BusinessKnowledgeController::class, 'reprocessSource']);
    Route::delete('/api/v1/business/sources/{id}', [BusinessKnowledgeController::class, 'deleteSource']);
    Route::match(['get', 'post'], '/api/v1/business/knowledge-items/approve-all', [BusinessKnowledgeController::class, 'approveAll']);
    Route::match(['get', 'post'], '/api/v1/business/knowledge-items/{id}/approve', [BusinessKnowledgeController::class, 'approveItem']);
    Route::match(['get', 'post'], '/api/v1/business/knowledge-items/{id}/reject', [BusinessKnowledgeController::class, 'rejectItem']);
    Route::post('/api/v1/business/publish-catalog', [BusinessKnowledgeController::class, 'publishCatalog']);
    Route::post('/api/v1/business/custom-ai-instructions', [BusinessKnowledgeController::class, 'saveCustomAiInstructions']);
    // Carga masiva de imágenes emparejadas por SKU (Etapa 3)
    Route::post('/api/v1/business/products/images/bulk-by-sku', [ProductImageController::class, 'bulkBySku']);
    // Plantilla de importación de productos (.xlsx guía)
    Route::get('/api/v1/business/products/template', [ProductImageController::class, 'downloadProductTemplate']);

    // Operations Center
    Route::get('/operations', function(\Illuminate\Http\Request $request) {
        $tenantId = (new \App\Modules\Tenant\Services\UserTenantAccessService())->requireActiveTenant($request->input('tenant_id') ? (int)$request->input('tenant_id') : null);
        return view('operations_center', ['tenantId' => $tenantId]);
    });
    Route::get('/operations/data', function(\Illuminate\Http\Request $request) {
        $tenantId = (new \App\Modules\Tenant\Services\UserTenantAccessService())->requireActiveTenant($request->input('tenant_id') ? (int)$request->input('tenant_id') : null);
        return response()->json(['status' => 'SUCCESS', 'tenant_id' => $tenantId]);
    });
    Route::get('/api/v1/operations/data', [OperationsCenterController::class, 'getOperationsData']);
    Route::get('/api/v1/operations/orders', function(\Illuminate\Http\Request $request) {
        $tenantId = (new \App\Modules\Tenant\Services\UserTenantAccessService())->requireActiveTenant($request->input('tenant_id') ? (int)$request->input('tenant_id') : null);
        return response()->json(['status' => 'SUCCESS', 'tenant_id' => $tenantId]);
    });

    // Onboarding, Settings, Business Health & Certificación
    Route::get('/onboarding', [TenantOnboardingController::class, 'index']);
    Route::post('/api/v1/onboarding/step/{step}', [TenantOnboardingController::class, 'saveStep']);

    Route::get('/settings/roles', function() {
        return view('configuration.roles');
    });
    Route::get('/settings/team', [ConfigurationCenterController::class, 'index']);
    Route::get('/settings/{tab?}', [ConfigurationCenterController::class, 'index']);
    Route::post('/settings/hours', [ConfigurationCenterController::class, 'saveHours']);
    Route::post('/settings/payments', [ConfigurationCenterController::class, 'savePayments']);
    Route::post('/api/v1/settings/profile', [ConfigurationCenterController::class, 'updateProfile']);
    Route::post('/api/v1/settings/products/save', [ConfigurationCenterController::class, 'saveProduct']);
    Route::post('/api/v1/settings/zones/save', [ConfigurationCenterController::class, 'saveZone']);
    Route::post('/api/v1/settings/ai-config', [ConfigurationCenterController::class, 'updateAiTone']);
    Route::post('/api/v1/settings/ai-tone', [ConfigurationCenterController::class, 'updateAiTone']);
    // R4-05B: Guardado real del Motor Global de IA (proveedor + llaves). El método
    // exige SUPERADMIN de plataforma internamente (config global, no por tenant).
    Route::post('/api/v1/settings/ai-engine', [ConfigurationCenterController::class, 'updateAiEngine']);
    Route::post('/api/v1/settings/hours/save', [ConfigurationCenterController::class, 'saveHours']);
    Route::post('/api/v1/settings/hours', [ConfigurationCenterController::class, 'saveHours']);
    Route::post('/api/v1/settings/payments', [ConfigurationCenterController::class, 'savePayments']);
    Route::post('/api/v1/settings/users/save', [ConfigurationCenterController::class, 'saveUsers']);
    Route::post('/api/v1/settings/users/role', [ConfigurationCenterController::class, 'updateUserRole']);
    Route::post('/api/v1/settings/channels', [ConfigurationCenterController::class, 'saveChannels']);
    // Puente con el gateway de WhatsApp: QR/estado y re-vinculación desde la plataforma.
    Route::get('/api/v1/messaging/gateway/qr', [GatewayBridgeController::class, 'qr']);
    Route::post('/api/v1/messaging/gateway/relink', [GatewayBridgeController::class, 'relink']);
    Route::post('/api/v1/settings/inventory', [ConfigurationCenterController::class, 'saveInventory']);
    Route::post('/api/v1/settings/users', [ConfigurationCenterController::class, 'saveUsers']);

    Route::get('/business-health', [BusinessHealthController::class, 'index']);
    Route::get('/api/v1/business-health', [BusinessHealthController::class, 'getHealthData']);
    Route::post('/api/v1/business-health/activate-production', [BusinessHealthController::class, 'activateProduction']);
    Route::get('/commerce-certification', [CommerceCertificationReportController::class, 'index']);

    // CRM Customer 360
    Route::get('/customers', [Customer360Controller::class, 'index']);
    Route::get('/api/v1/crm/customers', [Customer360Controller::class, 'index']);
    Route::get('/api/v1/crm/customers/{id}', [Customer360Controller::class, 'show']);
    Route::post('/api/v1/crm/customers/{id}/tags', [Customer360Controller::class, 'updateTag']);

    // Dashboard
    Route::get('/dashboard', function () {
        $tenantId = (new \App\Modules\Tenant\Services\UserTenantAccessService())->requireActiveTenant();
        $totalOrders = DB::table('orders')->where('tenant_id', $tenantId)->count();
        $cols = DB::getSchemaBuilder()->getColumnListing('orders');
        $totalCol = in_array('total_amount', $cols) ? 'total_amount' : 'total';
        $totalRevenue = DB::table('orders')->where('tenant_id', $tenantId)->sum($totalCol);
        $totalConversations = DB::table('conversations')->where('tenant_id', $tenantId)->count();
        $humanHandover = DB::table('conversations')->where('tenant_id', $tenantId)->where('mode', 'HUMAN')->count();
        $aiActive = max(0, $totalConversations - $humanHandover);

        if (request()->wantsJson()) {
            return response()->json([
                'title' => 'AIVA Human Handover & Management Dashboard',
                'tenant_id' => $tenantId,
                'status' => 'ACTIVE',
                'handover_engine' => 'HandoverService (Módulo 6)',
                'tenant_mode' => 'Multi-Tenant Isolated',
                'endpoints' => [
                    'conversations' => url('/api/v1/dashboard/conversations'),
                    'metrics' => url('/api/v1/dashboard/metrics'),
                ]
            ]);
        }

        return view('dashboard', [
            'tenantId' => $tenantId,
            'metrics' => [
                'total_conversations' => $totalConversations,
                'ai_active' => $aiActive,
                'human_handover' => $humanHandover,
                'total_orders' => $totalOrders,
                'total_revenue' => (float)$totalRevenue,
            ]
        ]);
    });

    // Dashboard de Conversaciones e Intervención Humana
    Route::get('/api/v1/dashboard/tenants', function() {
        return response()->json((new \App\Modules\Tenant\Services\UserTenantAccessService())->getAllowedTenants());
    });
    Route::post('/api/v1/dashboard/select-tenant', function(\Illuminate\Http\Request $req) {
        $tenantId = (int)$req->input('tenant_id');
        (new \App\Modules\Tenant\Services\UserTenantAccessService())->setActiveTenantId($tenantId);
        return response()->json(['status' => 'SUCCESS', 'active_tenant_id' => $tenantId]);
    });
    Route::get('/api/v1/dashboard/conversations', [DashboardConversationController::class, 'listConversations']);
    Route::get('/api/v1/dashboard/conversations/{id}/messages', [DashboardConversationController::class, 'getMessages']);
    Route::post('/api/v1/dashboard/conversations/{id}/toggle-handover', [DashboardConversationController::class, 'toggleHandover']);
    Route::post('/api/v1/dashboard/conversations/{id}/send-agent-message', [DashboardConversationController::class, 'sendAgentMessage']);

    // Notificaciones del Dashboard
    Route::get('/api/v1/dashboard/notifications', function() {
        $tenantId = (new \App\Modules\Tenant\Services\UserTenantAccessService())->requireActiveTenant();
        $readAt = session('notifications_read_at');

        // 1. Obtener intervenciones humanas pendientes
        $handovers = DB::table('conversations')
            ->where('tenant_id', $tenantId)
            ->where('mode', 'HUMAN')
            ->orderByDesc('updated_at')
            ->take(5)
            ->get();

        // 2. Obtener últimos pedidos registrados
        $recentOrders = DB::table('orders')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('id')
            ->take(5)
            ->get();

        $notifications = [];

        foreach ($handovers as $h) {
            $isUnread = !$readAt || \Carbon\Carbon::parse($h->updated_at)->gt(\Carbon\Carbon::parse($readAt));
            $notifications[] = [
                'id' => 'handover_' . $h->id,
                'type' => 'HANDOVER',
                'title' => '🙋‍♂️ Solicitud de Asesor Humano',
                'description' => "El cliente " . ($h->customer_name ?: $h->customer_phone) . " requiere atención manual.",
                'time' => \Carbon\Carbon::parse($h->updated_at)->diffForHumans(),
                'link' => url('/dashboard?conversation_id=' . $h->id),
                'unread' => $isUnread,
            ];
        }

        foreach ($recentOrders as $o) {
            $isUnread = !$readAt || \Carbon\Carbon::parse($o->created_at)->gt(\Carbon\Carbon::parse($readAt));
            $notifications[] = [
                'id' => 'order_' . $o->id,
                'type' => 'ORDER',
                'title' => '📦 Nuevo Pedido Registrado',
                'description' => "Pedido #" . ($o->order_number ?? $o->id) . " por S/ " . number_format($o->total_amount ?? 0, 2) . " (" . ($o->delivery_zone ?? 'General') . ").",
                'time' => \Carbon\Carbon::parse($o->created_at)->diffForHumans(),
                'link' => url('/operations'),
                'unread' => $isUnread,
            ];
        }

        $unreadCount = count(array_filter($notifications, fn($n) => $n['unread']));

        return response()->json([
            'status' => 'SUCCESS',
            'unread_count' => $unreadCount,
            'notifications' => $notifications
        ]);
    });

    Route::post('/api/v1/dashboard/notifications/mark-read', function() {
        session(['notifications_read_at' => now()->toDateTimeString()]);
        return response()->json(['status' => 'SUCCESS', 'message' => 'Notificaciones marcadas como leídas.']);
    });

    // Catálogo
    Route::get('/catalog', [CatalogController::class, 'index'])->name('catalog.index');
    Route::post('/catalog/products', [CatalogController::class, 'store'])->name('catalog.store');
    Route::post('/catalog/products/{id}', [CatalogController::class, 'update']);
    Route::post('/catalog/products/{id}/update', [CatalogController::class, 'update'])->name('catalog.update');
    Route::post('/catalog/products/{id}/archive', [CatalogController::class, 'archive']);
    Route::post('/catalog/products/{id}/restore', [CatalogController::class, 'restore']);

    // Galería de imágenes por producto (Etapa 2) — bajo /api/v1/ (exento de CSRF)
    Route::get('/api/v1/catalog/products/{id}/images', [ProductImageController::class, 'list']);
    Route::post('/api/v1/catalog/products/{id}/images', [ProductImageController::class, 'upload']);
    Route::post('/api/v1/catalog/products/{id}/images/{imageId}/primary', [ProductImageController::class, 'setPrimary']);
    Route::post('/api/v1/catalog/products/{id}/images/{imageId}/delete', [ProductImageController::class, 'delete']);

    // AI Playground
    Route::get('/ai-playground', [AIPlaygroundController::class, 'index'])->name('ai.playground');
    Route::get('/ai-playground/ollama-status', [AIPlaygroundController::class, 'checkOllamaStatus'])->name('ai.ollama.status');
    Route::post('/ai-playground/chat', [AIPlaygroundController::class, 'processMessage'])->name('ai.chat');
    Route::post('/ai-playground/message', [AIPlaygroundController::class, 'processMessage']);
    Route::post('/ai-playground/config', [AIPlaygroundController::class, 'updateConfig'])->name('ai.config');
});
