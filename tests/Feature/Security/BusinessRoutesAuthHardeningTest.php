<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinessRoutesAuthHardeningTest extends TestCase
{
    /**
     * AUD-UI-01: GET /logout must not exist (must return 405 Method Not Allowed or 404).
     */
    public function test_get_logout_is_disabled_against_csrf(): void
    {
        $response = $this->get('/logout');
        $this->assertContains($response->getStatusCode(), [404, 405]);
    }

    /**
     * AUD-TEN-01: Business routes must reject unauthenticated requests.
     */
    public function test_unauthenticated_requests_to_business_routes_redirect_to_login(): void
    {
        // 1. Dashboard
        $respDashboard = $this->get('/dashboard');
        $respDashboard->assertRedirect('/login');

        // 2. Catalog
        $respCatalog = $this->get('/catalog');
        $respCatalog->assertRedirect('/login');

        // 3. Operations
        $respOperations = $this->get('/operations');
        $respOperations->assertRedirect('/login');

        // 4. Customers
        $respCustomers = $this->get('/customers');
        $respCustomers->assertRedirect('/login');
    }

    /**
     * AUD-TEN-01: Unauthenticated JSON requests to business routes return 401 Unauthorized.
     */
    public function test_unauthenticated_json_requests_to_business_routes_return_401(): void
    {
        $resp = $this->getJson('/dashboard');
        $resp->assertStatus(401);
    }
}
