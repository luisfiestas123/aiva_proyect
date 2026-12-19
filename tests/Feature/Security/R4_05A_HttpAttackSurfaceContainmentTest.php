<?php

namespace Tests\Feature\Security;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * R4-05A — HTTP Attack Surface Containment.
 * Orden: AIVA-SECURITY-R4-05-IMPLEMENTATION-ORDER-01
 *
 * Pruebas negativas: las rutas retiradas no deben estar registradas
 * ni ejecutar ninguna operación (404). Las rutas conservadas que
 * requieren autenticación deben responder 401/403.
 */
class R4_05A_HttpAttackSurfaceContainmentTest extends TestCase
{
    /** Rutas GET eliminadas en R4-05A. */
    private const REMOVED_GET_URIS = [
        'api/v1/p311-migrate-v1',
        'api/v1/p311-migrate-v2',
        'api/v1/get-last-log',
        'api/v1/debug-step-2',
        'api/v1/p312-migrate',
        'api/v1/p312-verification-runner',
        'api/v1/conversational-t1-t6-runner',
        'api/v1/dev/diagnose-media',
        'api/v1/p311-verification-runner-v2',
        'api/v1/p311-e2e-business-runner',
        'api/v1/debug-wallpa-brasa',
        'api/v1/sync-full-wallpa-catalog',
        'api/v1/test-natural-conversation',
        'api/v1/tci-verification-runner',
        'api/v1/p310-a-semantic-runner-v8',
        'api/v1/p310-b-runner-v5',
        'api/v1/p310-b-runner-v4',
        'api/v1/p310-b-runner-v3',
        'api/v1/p310-b-runner-v2',
        'api/v1/p310-b-runner-v1',
        'api/v1/p310-a2-runner-v5',
        'api/v1/p310-a2-runner-v4',
        'api/v1/p310-a2-runner-v3',
        'api/v1/p310-a2-runner-v2',
        'api/v1/p310-a2-runner-v1',
        'api/v1/p310-a1-runner-v2',
        'api/v1/p310/bloque-a1-test-runner',
        'api/v1/payment-evidence/master-certification-v1',
        'api/v1/orders/operational-truth-certification-v1',
        'api/v1/orders/context-integrity-certification-v3',
        'api/v1/orders/context-integrity-certification-v5',
        'api/v1/orders/context-integrity-certification',
        'api/v1/orders/context-integrity-certification-v12',
        'api/v1/debug/last-orders',
        'api/v1/f1-execute-migration',
        'api/v1/payment-evidence/gold-dataset-v8',
        'api/v1/payment-evidence/pi01-negative-paths',
        'api/v1/payment-evidence/whatsapp-suite-v20',
        'api/v1/payment-evidence/review-suite-v7',
        'api/v1/payment-evidence/policy-suite-v5',
        'api/v1/payment-evidence/fraud-suite-v4',
        'api/v1/payment-evidence/validation-suite-v10',
        'api/v1/payment-evidence/yape-suite-run',
        'api/v1/payment-evidence/intake-suite-v2',
        'api/v1/dev/sync-all-orders',
        'api/v1/conversations/reset-all-ai',
        'api/v1/redis-runtime-gate',
        'dev/migrate-m7',
        'dev/migrate-m8',
        'dev/migrate-m10',
        'dev/migrate-pr14-pr23',
        'dev/certify-core-v21',
        'dev/run-commerce-pilot',
        'api/v1/commerce-certification/run',
        'api/v1/security-regression/run',
        'api/v1/governance-certification/run',
        'api/v1/tenant-ux-certification/run',
        'api/v1/production-security-audit/run',
        'api/v1/production-readiness/run',
    ];

    /** Rutas POST eliminadas en R4-05A (match get|post). */
    private const REMOVED_POST_URIS = [
        'api/v1/security-regression/run',
        'api/v1/governance-certification/run',
        'api/v1/tenant-ux-certification/run',
        'api/v1/production-security-audit/run',
        'api/v1/production-readiness/run',
    ];

    /** Cadenas prohibidas en el archivo de rutas tras R4-05A. */
    private const FORBIDDEN_STRINGS_IN_ROUTES_FILE = [
        'p311-migrate',
        'p312-migrate',
        'f1-execute-migration',
        'migrate-m7',
        'migrate-m8',
        'migrate-m10',
        'migrate-pr14-pr23',
        'sync-full-wallpa-catalog',
        'reset-all-ai',
        'get-last-log',
        'sync-all-orders',
        'certify-core-v21',
        'run-commerce-pilot',
        'DROP TABLE',
        'ALTER TABLE',
        'Schema::create',
        'aiva_qr_gateway_master_secret_2026',
    ];

    /** @test */
    public function removed_routes_are_not_registered(): void
    {
        $registeredUris = collect(Route::getRoutes()->getRoutes())
            ->map(fn ($route) => $route->uri())
            ->all();

        foreach (self::REMOVED_GET_URIS as $uri) {
            $this->assertNotContains($uri, $registeredUris, "La ruta GET /{$uri} sigue registrada.");
        }
    }

    /** @test */
    public function removed_get_routes_respond_404(): void
    {
        foreach (self::REMOVED_GET_URIS as $uri) {
            $response = $this->get('/' . $uri);
            $this->assertSame(
                404,
                $response->getStatusCode(),
                "GET /{$uri} respondió {$response->getStatusCode()} en lugar de 404."
            );
        }
    }

    /** @test */
    public function removed_post_routes_respond_404(): void
    {
        foreach (self::REMOVED_POST_URIS as $uri) {
            $response = $this->post('/' . $uri);
            $this->assertSame(
                404,
                $response->getStatusCode(),
                "POST /{$uri} respondió {$response->getStatusCode()} en lugar de 404."
            );
        }
    }

    /** @test */
    public function routes_file_contains_no_ddl_or_dev_endpoints(): void
    {
        $content = File::get(base_path('routes/web.php'));

        foreach (self::FORBIDDEN_STRINGS_IN_ROUTES_FILE as $needle) {
            $this->assertStringNotContainsString(
                $needle,
                $content,
                "routes/web.php todavía contiene la cadena prohibida: '{$needle}'."
            );
        }
    }

    /** @test */
    public function gateway_routes_require_authentication(): void
    {
        // Sin secreto: el middleware GatewayAuthMiddleware debe responder 401.
        $this->post('/api/v1/messaging/qr-inbound', [
            'gateway_session_id' => 'test-session',
            'phone' => '51999000111',
            'message' => 'hola',
        ])->assertStatus(401);
    }

    /** @test */
    public function admin_control_plane_is_not_publicly_accessible(): void
    {
        $response = $this->get('/admin');
        $this->assertNotSame(
            200,
            $response->getStatusCode(),
            'GET /admin respondió 200 sin autenticación de plataforma.'
        );
        $this->assertContains($response->getStatusCode(), [401, 302, 403]);
    }

    /** @test */
    public function health_endpoints_remain_available(): void
    {
        $this->get('/health')->assertOk();
        $this->get('/health/live')->assertOk();
    }

    /** @test */
    public function legitimate_product_routes_remain_registered(): void
    {
        $registeredUris = collect(Route::getRoutes()->getRoutes())
            ->map(fn ($route) => $route->uri())
            ->all();

        $expected = [
            'login',
            'dashboard',
            'catalog',
            'operations',
            'customers',
            'knowledge',
            'commerce-certification',
            'api/v1/commercial-media/{uuid}',
            'api/v1/messaging/qr-inbound',
            'api/v1/dashboard/conversations',
            'api/v1/business/knowledge-data',
            'webhook',
        ];

        foreach ($expected as $uri) {
            $this->assertContains($uri, $registeredUris, "La ruta legítima /{$uri} dejó de estar registrada.");
        }
    }
}
