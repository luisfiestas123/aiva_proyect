<?php

namespace Tests\Feature\Security;

use App\Modules\Tenant\Services\UserTenantAccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class TenantAccessHardeningTest extends TestCase
{
    /**
     * AUD-SEC-03: isSuperAdmin must NEVER return true merely based on request URI 'admin*'.
     */
    public function test_is_super_admin_rejects_url_spoofing(): void
    {
        Auth::logout();
        Auth::guard('platform')->logout();

        // Simulate request hitting /admin/dashboard
        $request = Request::create('/admin/dashboard', 'GET');
        $this->app->instance('request', $request);

        $service = new UserTenantAccessService();
        $this->assertFalse($service->isSuperAdmin(), 'URL path matching /admin* must not grant superadmin privileges');

        // Simulate request hitting /super-admin/tenants
        $request2 = Request::create('/super-admin/tenants', 'GET');
        $this->app->instance('request', $request2);

        $this->assertFalse($service->isSuperAdmin(), 'URL path matching /super-admin* must not grant superadmin privileges');
    }

    /**
     * AUD-SEC-03: setActiveTenantId must NOT write latest_active_tenant_id to global tenant_settings.
     */
    public function test_set_active_tenant_id_does_not_mutate_global_tenant_settings(): void
    {
        $service = new UserTenantAccessService();

        // Set active tenant in session
        $service->setActiveTenantId(5);
        $this->assertEquals(5, session('active_tenant_id'));

        // Verify that global tenant_settings has NO latest_active_tenant_id record written
        if (Schema::hasTable('tenant_settings')) {
            $record = DB::table('tenant_settings')
                ->where('setting_key', 'latest_active_tenant_id')
                ->first();
            $this->assertNull($record, 'latest_active_tenant_id must never be persisted in global database settings');
        }
    }

    /**
     * AUD-SEC-06: commercial-media endpoint returns 404 for non-existent media without runtime errors.
     */
    public function test_commercial_media_endpoint_safe_from_filesystem_mutation(): void
    {
        $testTarget = public_path('cards/test_mutation_probe.png');
        if (file_exists($testTarget)) {
            unlink($testTarget);
        }

        $response = $this->get('/api/v1/commercial-media/00000000-0000-0000-0000-000000000000');
        $response->assertStatus(404);
        $this->assertFalse(file_exists($testTarget), 'Endpoint must not create arbitrary files on disk');
    }

    /**
     * AUD-SEC-03: Tenant A user cannot access Tenant B resources (cross-tenant isolation).
     */
    public function test_tenant_a_cannot_access_tenant_b(): void
    {
        $userA = new \App\Modules\Identity\Models\User(['id' => 101, 'tenant_id' => 4]);
        Auth::setUser($userA);
        session(['active_tenant_id' => 4]);

        $service = new UserTenantAccessService();

        // Attempting to access Tenant 5 must throw 403
        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('No posee autorización sobre el Tenant ID 5');
        $service->validateTenantAccess(5);
    }

    /**
     * AUD-SEC-01: CRM Customers endpoint does not execute DDL and preserves customers table.
     */
    public function test_crm_customers_endpoint_never_executes_ddl(): void
    {
        $this->assertTrue(Schema::hasTable('customers'));

        $user = new \App\Modules\Identity\Models\User(['id' => 201, 'tenant_id' => 4]);
        $response = $this->actingAs($user, 'web')->get('/api/v1/crm/customers');

        // Confirm endpoint responds without executing DDL, table customers remains intact
        $this->assertContains($response->getStatusCode(), [200, 302]);
        $this->assertTrue(Schema::hasTable('customers'), 'customers table must never be dropped by HTTP requests');
    }
}
