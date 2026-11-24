<?php

namespace Tests\Feature;

use App\Models\IdentityDocument;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class IdentityPreviewTest extends TestCase
{
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jXioAAAAASUVORK5CYII=';
    protected function setUp(): void
    {
        parent::setUp();
        // These tests use in-memory models and fake storage; never a team DB.
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        Storage::fake('local');
    }

    private function document(): IdentityDocument
    {
        $document = new IdentityDocument();
        $document->forceFill(['id' => 42, 'user_id' => 7, 'ktp_path' => 'identity-documents/test.png']);
        $document->exists = true;
        return $document;
    }

    public function test_preview_uses_authenticated_relative_url_without_exposing_storage_path(): void
    {
        Storage::disk('local')->put('identity-documents/test.png', 'test-image');
        $html = view('admin.identity_documents.preview', ['document' => $this->document()])->render();
        $this->assertStringContainsString('/admin/identity-documents/42/file', $html);
        $this->assertStringContainsString('Foto KTP pengguna', $html);
        $this->assertStringNotContainsString('identity-documents/test.png', $html);
        $this->assertStringNotContainsString('/storage/', $html);
    }

    public function test_missing_and_absent_files_show_clear_messages(): void
    {
        $missing = view('admin.identity_documents.preview', ['document' => $this->document()])->render();
        $this->assertStringContainsString('tidak ditemukan', $missing);
        $this->assertStringNotContainsString('<img', $missing);
        $absent = view('admin.identity_documents.preview', ['document' => null])->render();
        $this->assertStringContainsString('Belum ada foto KTP', $absent);
    }

    public function test_private_file_rejects_non_admin_and_serves_admin_without_public_cache(): void
    {
        $document = $this->document();
        Route::bind('identityDocument', fn () => $document);
        Storage::disk('local')->put($document->ktp_path, base64_decode(self::PNG));
        Log::shouldReceive('channel')->andReturnSelf();
        Log::shouldReceive('info')->zeroOrMoreTimes();
        $user = new User();
        $user->forceFill(['id' => 99, 'email' => 'fixture@example.test', 'account_status' => 'active', 'staff_role' => null]);
        $user->exists = true;
        $this->actingAs($user)->get('/admin/identity-documents/42/file')->assertForbidden();
        $user->staff_role = 'super_admin';
        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->get('/admin/identity-documents/42/file')->assertOk();
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('private', $response->headers->get('Cache-Control'));
    }

    public function test_cloud_preview_does_not_require_a_local_copy_or_expose_a_cloud_url(): void
    {
        \Illuminate\Support\Facades\Http::preventStrayRequests();
        $document = $this->document();
        $document->ktp_disk = 'cloudinary';
        Storage::disk('local')->assertMissing($document->ktp_path);
        $html = view('admin.identity_documents.preview', ['document' => $document])->render();
        $this->assertStringContainsString('/admin/identity-documents/42/file', $html);
        $this->assertStringContainsString('<img', $html);
        $this->assertStringNotContainsString('res.cloudinary.com', $html);
        $this->assertStringNotContainsString($document->ktp_path, $html);
    }
}
