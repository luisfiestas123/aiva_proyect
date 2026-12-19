<?php

namespace Tests\Feature\Security;

use App\Modules\Identity\Models\PlatformUser;
use App\Shared\Middleware\GatewayAuthMiddleware;
use App\Shared\Middleware\PlatformAdminMiddleware;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class AuthenticationBackdoorRemediationTest extends TestCase
{
    /**
     * AUD-SEC-04: PlatformAdminMiddleware must NEVER auto-login or create admin@aiva.com
     * when an unauthenticated request arrives, even in 'local' environment.
     */
    public function test_platform_admin_middleware_rejects_unauthenticated_request_in_local_environment(): void
    {
        // Force environment to local
        $this->app->detectEnvironment(fn () => 'local');
        $this->assertTrue(app()->environment('local'));

        Auth::guard('platform')->logout();
        Auth::logout();

        $middleware = new PlatformAdminMiddleware();
        $request = Request::create('/admin/overview', 'GET');
        $request->headers->set('Accept', 'application/json');

        $response = $middleware->handle($request, function ($req) {
            return response()->json(['status' => 'OK']);
        });

        // Must reject with 401
        $this->assertEquals(401, $response->getStatusCode());
        $content = json_decode($response->getContent(), true);
        $this->assertTrue($content['error']);
        $this->assertStringContainsString('no autenticado', $content['message']);

        // Must NOT have created admin@aiva.com
        $createdUser = PlatformUser::where('email', 'admin@aiva.com')->first();
        $this->assertNull($createdUser);
    }

    /**
     * AUD-SEC-05: GatewayAuthMiddleware must reject query parameter 'gateway_secret'.
     */
    public function test_gateway_auth_middleware_rejects_query_param_secret(): void
    {
        $middleware = new GatewayAuthMiddleware();
        $validSecret = env('AIVA_GATEWAY_SECRET', 'aiva_qr_gateway_master_secret_2026');

        // Sending secret via query parameter MUST BE IGNORED and rejected
        $request = Request::create('/api/v1/messaging/qr-inbound?gateway_secret=' . urlencode($validSecret), 'POST');

        $response = $middleware->handle($request, function ($req) {
            return response()->json(['status' => 'OK']);
        });

        $this->assertEquals(401, $response->getStatusCode());
        $content = json_decode($response->getContent(), true);
        $this->assertEquals('UNAUTHORIZED_GATEWAY', $content['code']);
    }

    /**
     * AUD-SEC-05: GatewayAuthMiddleware must reject invalid secret tokens.
     */
    public function test_gateway_auth_middleware_rejects_invalid_token(): void
    {
        $middleware = new GatewayAuthMiddleware();
        $request = Request::create('/api/v1/messaging/qr-inbound', 'POST');
        $request->headers->set('Authorization', 'Bearer invalid_wrong_secret_12345');

        $response = $middleware->handle($request, function ($req) {
            return response()->json(['status' => 'OK']);
        });

        $this->assertEquals(401, $response->getStatusCode());
        $content = json_decode($response->getContent(), true);
        $this->assertEquals('UNAUTHORIZED_GATEWAY', $content['code']);
    }

    /**
     * AUD-SEC-05: GatewayAuthMiddleware accepts valid Bearer token.
     */
    public function test_gateway_auth_middleware_accepts_valid_bearer_token(): void
    {
        $middleware = new GatewayAuthMiddleware();
        $validSecret = env('AIVA_GATEWAY_SECRET', 'aiva_qr_gateway_master_secret_2026');
        $request = Request::create('/api/v1/messaging/qr-inbound', 'POST', [
            'gateway_session_id' => 'valid-session',
            'phone' => '+51999999999',
        ]);
        $request->headers->set('Authorization', 'Bearer ' . $validSecret);

        $executedNext = false;
        $response = $middleware->handle($request, function ($req) use (&$executedNext) {
            $executedNext = true;
            return response()->json(['status' => 'OK']);
        });

        // It may pass auth or encounter tenant binding resolution, but NOT 401 UNAUTHORIZED_GATEWAY
        $this->assertNotEquals(401, $response->getStatusCode());
    }

    /**
     * AUD-SEC-04: Authenticated regular web user without SUPERADMIN privileges must be rejected with 403.
     */
    public function test_platform_admin_middleware_rejects_regular_authenticated_user(): void
    {
        $regularUser = new \App\Modules\Identity\Models\User(['id' => 999, 'name' => 'Regular Web User']);
        Auth::setUser($regularUser);

        $middleware = new PlatformAdminMiddleware();
        $request = Request::create('/admin/overview', 'GET');
        $request->headers->set('Accept', 'application/json');

        $response = $middleware->handle($request, function ($req) {
            return response()->json(['status' => 'OK']);
        });

        $this->assertEquals(403, $response->getStatusCode());
        $content = json_decode($response->getContent(), true);
        $this->assertTrue($content['error']);
        $this->assertStringContainsString('SUPERADMIN', $content['message']);
    }

    /**
     * AUD-SEC-04: Legitimate PlatformUser with SUPERADMIN role is authorized.
     */
    public function test_platform_admin_middleware_allows_legitimate_superadmin(): void
    {
        $superAdmin = new PlatformUser([
            'id' => 1,
            'email' => 'super@aiva.pe',
            'role' => 'SUPERADMIN',
            'status' => 'ACTIVE'
        ]);
        Auth::guard('platform')->setUser($superAdmin);

        $middleware = new PlatformAdminMiddleware();
        $request = Request::create('/admin/overview', 'GET');

        $executed = false;
        $response = $middleware->handle($request, function ($req) use (&$executed) {
            $executed = true;
            return response()->json(['status' => 'OK']);
        });

        $this->assertTrue($executed);
        $this->assertEquals(200, $response->getStatusCode());
    }
}
