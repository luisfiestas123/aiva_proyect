<?php

namespace Tests\Feature\Security;

use App\Shared\Middleware\GatewayAuthMiddleware;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class GatewayTenantSecretIsolationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Asegurar que existan secretos específicos para Tenant 5 y Tenant 6 en tenant_settings
        DB::table('tenant_settings')->updateOrInsert(
            ['tenant_id' => 5, 'setting_key' => 'gateway_secret'],
            ['setting_value' => json_encode('secret_boutique_tenant_5'), 'created_at' => now(), 'updated_at' => now()]
        );

        DB::table('tenant_settings')->updateOrInsert(
            ['tenant_id' => 6, 'setting_key' => 'gateway_secret'],
            ['setting_value' => json_encode('secret_odontosmile_tenant_6'), 'created_at' => now(), 'updated_at' => now()]
        );

        // Limpiar o establecer master secret seguro para testing
        Config::set('services.gateway.secret', 'master_isolated_test_secret_2026');
    }

    /**
     * 1. Sin credenciales: debe retornar 401 UNAUTHORIZED_GATEWAY.
     */
    public function test_gateway_rejects_missing_credentials(): void
    {
        $middleware = new GatewayAuthMiddleware();
        $request = Request::create('/api/v1/messaging/qr-inbound', 'POST');

        $response = $middleware->handle($request, function ($req) {
            return response()->json(['status' => 'OK']);
        });

        $this->assertEquals(401, $response->getStatusCode());
        $content = json_decode($response->getContent(), true);
        $this->assertEquals('UNAUTHORIZED_GATEWAY', $content['code']);
    }

    /**
     * 2. Secreto inválido: debe retornar 401 UNAUTHORIZED_GATEWAY.
     */
    public function test_gateway_rejects_invalid_secret(): void
    {
        $middleware = new GatewayAuthMiddleware();
        $request = Request::create('/api/v1/messaging/qr-inbound', 'POST');
        $request->headers->set('Authorization', 'Bearer complete_garbage_token_9999');

        $response = $middleware->handle($request, function ($req) {
            return response()->json(['status' => 'OK']);
        });

        $this->assertEquals(401, $response->getStatusCode());
        $content = json_decode($response->getContent(), true);
        $this->assertEquals('UNAUTHORIZED_GATEWAY', $content['code']);
    }

    /**
     * 3. Secreto por query string: debe ser ignorado y retornar 401.
     */
    public function test_gateway_rejects_query_string_secret(): void
    {
        $middleware = new GatewayAuthMiddleware();
        $request = Request::create('/api/v1/messaging/qr-inbound?gateway_secret=master_isolated_test_secret_2026', 'POST');

        $response = $middleware->handle($request, function ($req) {
            return response()->json(['status' => 'OK']);
        });

        $this->assertEquals(401, $response->getStatusCode());
        $content = json_decode($response->getContent(), true);
        $this->assertEquals('UNAUTHORIZED_GATEWAY', $content['code']);
    }

    /**
     * 4. Secreto válido del Tenant A en el contexto autorizado A: aceptación (200 OK).
     */
    public function test_gateway_accepts_tenant_a_secret_in_context_a(): void
    {
        $middleware = new GatewayAuthMiddleware();
        $request = Request::create('/api/v1/messaging/qr-inbound', 'POST', [
            'tenant_id' => 5, // Contexto declarado de Tenant 5
        ]);
        $request->headers->set('Authorization', 'Bearer secret_boutique_tenant_5');

        $executed = false;
        $response = $middleware->handle($request, function ($req) use (&$executed) {
            $executed = true;
            $this->assertEquals(5, $req->attributes->get('tenant_id'));
            return response()->json(['status' => 'OK']);
        });

        $this->assertTrue($executed);
        $this->assertEquals(200, $response->getStatusCode());
    }

    /**
     * 5. Secreto válido del Tenant A utilizado para Tenant B: rechazo (409 TENANT_CONTEXT_MISMATCH).
     */
    public function test_gateway_rejects_tenant_a_secret_used_for_tenant_b(): void
    {
        $middleware = new GatewayAuthMiddleware();
        // Se envía el secreto del Tenant 5 pero se declara operar sobre el Tenant 6
        $request = Request::create('/api/v1/messaging/qr-inbound', 'POST', [
            'tenant_id' => 6,
        ]);
        $request->headers->set('Authorization', 'Bearer secret_boutique_tenant_5');

        $response = $middleware->handle($request, function ($req) {
            return response()->json(['status' => 'OK']);
        });

        $this->assertEquals(409, $response->getStatusCode());
        $content = json_decode($response->getContent(), true);
        $this->assertEquals('TENANT_CONTEXT_MISMATCH', $content['code']);
    }

    /**
     * 6. Secreto inválido para ambos tenants: rechazo (401 UNAUTHORIZED_GATEWAY).
     */
    public function test_gateway_rejects_secret_invalid_for_both_tenants(): void
    {
        $middleware = new GatewayAuthMiddleware();
        $request = Request::create('/api/v1/messaging/qr-inbound', 'POST', [
            'tenant_id' => 5,
        ]);
        $request->headers->set('Authorization', 'Bearer forged_fake_secret_tenant');

        $response = $middleware->handle($request, function ($req) {
            return response()->json(['status' => 'OK']);
        });

        $this->assertEquals(401, $response->getStatusCode());
        $content = json_decode($response->getContent(), true);
        $this->assertEquals('UNAUTHORIZED_GATEWAY', $content['code']);
    }

    /**
     * 7. Tenant no resuelto o ambiguo: rechazo (422 TENANT_UNRESOLVED).
     */
    public function test_gateway_rejects_unresolved_or_ambiguous_tenant(): void
    {
        $middleware = new GatewayAuthMiddleware();
        // Con master secret válido pero sin datos de canal/sesión resolubles
        $request = Request::create('/api/v1/messaging/qr-inbound', 'POST', [
            'gateway_session_id' => 'unregistered-session-xyz',
        ]);
        $request->headers->set('Authorization', 'Bearer master_isolated_test_secret_2026');

        $response = $middleware->handle($request, function ($req) {
            return response()->json(['status' => 'OK']);
        });

        $this->assertEquals(422, $response->getStatusCode());
        $content = json_decode($response->getContent(), true);
        $this->assertEquals('TENANT_UNRESOLVED', $content['code']);
    }

    /**
     * 8. Secretos ausentes en configuración: rechazo (401 UNAUTHORIZED_GATEWAY).
     */
    public function test_gateway_rejects_when_secrets_absent_in_config(): void
    {
        // Forzar master secret vacío en config y entorno
        Config::set('services.gateway.secret', '');
        putenv('AIVA_GATEWAY_SECRET=');
        $_ENV['AIVA_GATEWAY_SECRET'] = '';

        $middleware = new GatewayAuthMiddleware();
        $request = Request::create('/api/v1/messaging/qr-inbound', 'POST');
        $request->headers->set('Authorization', 'Bearer master_isolated_test_secret_2026');

        $response = $middleware->handle($request, function ($req) {
            return response()->json(['status' => 'OK']);
        });

        $this->assertEquals(401, $response->getStatusCode());
        $content = json_decode($response->getContent(), true);
        $this->assertEquals('UNAUTHORIZED_GATEWAY', $content['code']);
    }
}
