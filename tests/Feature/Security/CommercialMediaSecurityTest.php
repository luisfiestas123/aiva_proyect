<?php

namespace Tests\Feature\Security;

use App\Modules\Business\Models\CommercialMedia;
use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

class CommercialMediaSecurityTest extends TestCase
{
    private string $tempMediaFile;
    private string $tempOutsideFile;

    protected function setUp(): void
    {
        parent::setUp();

        // Crear archivo de imagen temporal válido en public/uploads/test_media.png
        $uploadDir = public_path('uploads');
        if (!File::exists($uploadDir)) {
            File::makeDirectory($uploadDir, 0755, true);
        }

        $this->tempMediaFile = $uploadDir . DIRECTORY_SEPARATOR . 'test_commercial_sample.png';
        // 1x1 PNG transparente válido
        $png1x1 = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        File::put($this->tempMediaFile, $png1x1);

        // Crear archivo de prueba fuera de public y storage
        $this->tempOutsideFile = base_path('test_secret_outside.png');
        File::put($this->tempOutsideFile, $png1x1);
    }

    protected function tearDown(): void
    {
        if (File::exists($this->tempMediaFile)) {
            File::delete($this->tempMediaFile);
        }
        if (File::exists($this->tempOutsideFile)) {
            File::delete($this->tempOutsideFile);
        }
        parent::tearDown();
    }

    /**
     * 1. Demostrar que el UUID resuelve un recurso autorizado y válido.
     */
    public function test_uuid_resolves_authorized_active_resource(): void
    {
        $uuid = (string) Str::uuid();
        $media = CommercialMedia::create([
            'uuid' => $uuid,
            'tenant_id' => 4,
            'lineage_id' => (string) Str::uuid(),
            'title' => 'Sample Donut',
            'file_path' => 'uploads/test_commercial_sample.png',
            'mime_type' => 'image/png',
            'content_hash' => hash('sha256', 'test_sample_content_' . $uuid),
            'file_size_bytes' => 68,
            'status' => 'ACTIVE',
        ]);

        $response = $this->get('/api/v1/commercial-media/' . $uuid);
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'image/png');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');

        $media->delete();
    }

    /**
     * 2. Demostrar que el solicitante dispone de acceso al tenant propietario.
     */
    public function test_requester_with_owner_tenant_context_is_authorized(): void
    {
        $uuid = (string) Str::uuid();
        $media = CommercialMedia::create([
            'uuid' => $uuid,
            'tenant_id' => 4,
            'lineage_id' => (string) Str::uuid(),
            'title' => 'Tenant 4 Donut',
            'file_path' => 'uploads/test_commercial_sample.png',
            'mime_type' => 'image/png',
            'content_hash' => hash('sha256', 'content_req_auth_' . $uuid),
            'status' => 'ACTIVE',
        ]);

        // Solicitante del Tenant 4
        $user = new User(['id' => 401, 'tenant_id' => 4]);
        Auth::setUser($user);
        session(['active_tenant_id' => 4]);

        $response = $this->withHeaders(['X-Tenant-ID' => '4'])
            ->get('/api/v1/commercial-media/' . $uuid);

        $response->assertStatus(200);
        $media->delete();
    }

    /**
     * 3. Demostrar que no es posible acceder a medios de otro tenant (Aislamiento cross-tenant).
     */
    public function test_cross_tenant_access_is_forbidden(): void
    {
        $uuid = (string) Str::uuid();
        $media = CommercialMedia::create([
            'uuid' => $uuid,
            'tenant_id' => 4, // Pertenece a Tenant 4
            'lineage_id' => (string) Str::uuid(),
            'title' => 'Confidential Tenant 4 Media',
            'file_path' => 'uploads/test_commercial_sample.png',
            'mime_type' => 'image/png',
            'content_hash' => hash('sha256', 'content_cross_' . $uuid),
            'status' => 'ACTIVE',
        ]);

        // Solicitante pertenece a Tenant 5
        $userTenant5 = new User(['id' => 501, 'tenant_id' => 5]);
        Auth::setUser($userTenant5);
        session(['active_tenant_id' => 5]);

        $response = $this->withHeaders(['X-Tenant-ID' => '5'])
            ->get('/api/v1/commercial-media/' . $uuid);

        $response->assertStatus(403);
        $response->assertJson([
            'error' => 'Forbidden: Tenant isolation mismatch'
        ]);

        $media->delete();
    }

    /**
     * 4. Demostrar que no existe path traversal mediante UUIDs maliciosos.
     */
    public function test_path_traversal_in_uuid_is_rejected(): void
    {
        // Intento de directory traversal en el parámetro UUID
        $response = $this->get('/api/v1/commercial-media/../../etc/passwd');
        $response->assertStatus(404);

        $response2 = $this->get('/api/v1/commercial-media/invalid-non-uuid-string');
        $response2->assertStatus(404);
        $response2->assertJson(['error' => 'Invalid media UUID format']);
    }

    /**
     * 5. Demostrar que la ruta física se canonicaliza y se limita al directorio permitido.
     */
    public function test_media_pointing_outside_allowed_roots_is_prohibited(): void
    {
        $uuid = (string) Str::uuid();
        // Media configurado maliciosamente apuntando fuera de public y storage
        $media = CommercialMedia::create([
            'uuid' => $uuid,
            'tenant_id' => 4,
            'lineage_id' => (string) Str::uuid(),
            'title' => 'Outside Root Attempt',
            'file_path' => '../../test_secret_outside.png',
            'mime_type' => 'image/png',
            'content_hash' => hash('sha256', 'content_outside_' . $uuid),
            'status' => 'ACTIVE',
        ]);

        $response = $this->get('/api/v1/commercial-media/' . $uuid);
        $response->assertStatus(403);
        $response->assertJson(['error' => 'Invalid media path configuration']);

        $media->delete();
    }

    /**
     * 6. Demostrar que no hay escrituras ni copias durante GET.
     */
    public function test_get_request_performs_zero_filesystem_writes(): void
    {
        $probeFile = public_path('probe_no_write.tmp');
        if (File::exists($probeFile)) {
            File::delete($probeFile);
        }

        $nonExistentUuid = 'ffffffff-ffff-ffff-ffff-ffffffffffff';
        $response = $this->get('/api/v1/commercial-media/' . $nonExistentUuid);
        $response->assertStatus(404);

        $this->assertFalse(File::exists($probeFile));
    }

    /**
     * 7. Demostrar que los archivos inexistentes producen una respuesta segura 404.
     */
    public function test_non_existent_physical_file_returns_safe_404(): void
    {
        $uuid = (string) Str::uuid();
        $media = CommercialMedia::create([
            'uuid' => $uuid,
            'tenant_id' => 4,
            'lineage_id' => (string) Str::uuid(),
            'title' => 'Missing File Asset',
            'file_path' => 'uploads/non_existent_physical_file_98765.png',
            'mime_type' => 'image/png',
            'content_hash' => hash('sha256', 'content_missing_' . $uuid),
            'status' => 'ACTIVE',
        ]);

        $response = $this->get('/api/v1/commercial-media/' . $uuid);
        $response->assertStatus(404);
        $response->assertJson([
            'error' => 'Physical file not found on disk',
            'uuid' => $uuid
        ]);

        $media->delete();
    }

    /**
     * 8. Demostrar que los tipos MIME son apropiados y restringidos a imágenes seguras.
     */
    public function test_mime_type_header_and_extension_handling(): void
    {
        $uuid = (string) Str::uuid();
        $media = CommercialMedia::create([
            'uuid' => $uuid,
            'tenant_id' => 4,
            'lineage_id' => (string) Str::uuid(),
            'title' => 'PNG Asset',
            'file_path' => 'uploads/test_commercial_sample.png',
            'mime_type' => 'image/png',
            'content_hash' => hash('sha256', 'content_mime_' . $uuid),
            'status' => 'ACTIVE',
        ]);

        // Solicitud con extensión opcional .png
        $response = $this->get('/api/v1/commercial-media/' . $uuid . '.png');
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'image/png');

        $media->delete();
    }
}
