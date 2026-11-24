<?php

namespace Tests\Feature;

use App\Models\IdentityDocument;
use App\Models\User;
use App\Services\IdentityDocumentStorage;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class IdentityCloudStorageTest extends TestCase
{
    use DatabaseTransactions;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jXioAAAAASUVORK5CYII=';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Http::preventStrayRequests();
        config(['identity_documents.disk' => 'cloudinary', 'identity_documents.cloudinary' => [
            'cloud_name' => 'synthetic-test', 'api_key' => 'test-key', 'api_secret' => 'test-secret',
        ]]);
    }

    private function file(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('ktp.png', base64_decode(self::PNG));
    }

    private function payload(): array
    {
        return ['email' => 'cloud-identity-test@example.test', 'password' => 'test-password',
            'password_confirmation' => 'test-password', 'full_name' => 'Synthetic Storage Test', 'phone' => '00000000',
            'address' => 'Alamat pengujian fiktif saja', 'nik' => '0000000000000000', 'terms_accepted' => true, 'ktp' => $this->file()];
    }

    private function fakeCloud(?string $downloadBytes = null): void
    {
        Http::fake(function ($request) use ($downloadBytes) {
            if (str_ends_with($request->url(), '/upload')) return Http::response([
                'public_id' => $this->field($request, 'public_id'), 'format' => 'png', 'type' => 'authenticated', 'resource_type' => 'image',
            ]);
            if (str_contains($request->url(), '/download?')) return Http::response($downloadBytes ?? base64_decode(self::PNG), 200, ['Content-Type' => 'image/png']);
            if (str_ends_with($request->url(), '/destroy')) return Http::response(['result' => 'ok']);
            return Http::response([], 500);
        });
    }

    private function field($request, string $name)
    {
        return $request->isMultipart() ? collect($request->data())->firstWhere('name', $name)['contents'] : $request[$name];
    }

    public function test_registration_uploads_authenticated_asset_and_hides_storage_details(): void
    {
        $this->fakeCloud();
        $response = $this->postJson('/api/register', $this->payload())->assertCreated();
        $document = IdentityDocument::where('user_id', $response->json('user.id'))->sole();
        $this->assertSame('cloudinary', $document->ktp_disk);
        Storage::disk('local')->assertMissing($document->ktp_path);
        $this->assertArrayNotHasKey('ktp_path', $document->toArray());
        $this->assertArrayNotHasKey('ktp_disk', $document->toArray());
        $this->assertStringNotContainsString('test-secret', $response->getContent());
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/upload') && $this->field($request, 'type') === 'authenticated'
            && $this->field($request, 'overwrite') === 'false' && strlen($this->field($request, 'signature')) === 64);
    }

    public function test_failed_cloud_upload_does_not_create_account_or_fall_back_to_local(): void
    {
        Http::fake(['*' => Http::response(['error' => ['message' => 'internal-sensitive-detail']], 503)]);
        $response = $this->postJson('/api/register', $this->payload())->assertStatus(503);
        $this->assertDatabaseMissing('users', ['email' => 'cloud-identity-test@example.test']);
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertStringNotContainsString('internal-sensitive-detail', $response->getContent());
    }

    public function test_missing_cloud_credentials_fail_before_any_upload(): void
    {
        config(['identity_documents.cloudinary.api_secret' => null]);
        Http::fake();
        $this->postJson('/api/register', $this->payload())->assertStatus(503);
        Http::assertNothingSent();
    }

    public function test_invalid_image_is_rejected_without_uploading(): void
    {
        Http::fake();
        $payload = $this->payload();
        $temporary = tempnam(sys_get_temp_dir(), 'invalid-image');
        file_put_contents($temporary, '<?php echo "not a photo";');
        $payload['ktp'] = new UploadedFile($temporary, 'ktp.png', null, null, true);
        $this->postJson('/api/register', $payload)->assertUnprocessable()->assertJsonValidationErrors('ktp');
        Http::assertNothingSent();
        unlink($temporary);
    }

    public function test_staff_can_read_cloud_ktp_but_member_and_guest_cannot(): void
    {
        $this->fakeCloud();
        $owner = User::factory()->create()->refresh();
        $document = IdentityDocument::create(['user_id' => $owner->id, 'uploaded_at' => now(), 'ktp_disk' => 'cloudinary', 'ktp_path' => 'identity-documents/synthetic.png']);
        $url = route('admin.identity-documents.file', $document);
        $this->get($url)->assertRedirect();
        $this->actingAs($owner)->get($url)->assertForbidden();
        Http::assertNothingSent();
        $staff = User::factory()->create(['staff_role' => 'super_admin'])->refresh();
        $response = $this->actingAs($staff)->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertSame(base64_decode(self::PNG), $response->streamedContent());
        $this->assertFalse($response->isRedirection());
    }

    public function test_old_local_document_remains_readable_after_cloud_is_selected(): void
    {
        Http::fake();
        $owner = User::factory()->create();
        Storage::disk('local')->put('identity/ktp/1/legacy.png', base64_decode(self::PNG));
        $document = IdentityDocument::create(['user_id' => $owner->id, 'uploaded_at' => now(), 'ktp_path' => 'identity/ktp/1/legacy.png']);
        $staff = User::factory()->create(['staff_role' => 'super_admin'])->refresh();
        $response = $this->actingAs($staff)->get(route('admin.identity-documents.file', $document))->assertOk();
        $this->assertSame(base64_decode(self::PNG), $response->streamedContent());
        Http::assertNothingSent();
    }

    public function test_replacement_switches_disk_only_after_success_and_cleans_old_local_file(): void
    {
        $this->fakeCloud();
        $owner = User::factory()->create()->refresh();
        Storage::disk('local')->put('identity-documents/old.png', base64_decode(self::PNG));
        $document = IdentityDocument::create(['user_id' => $owner->id, 'uploaded_at' => now(), 'ktp_path' => 'identity-documents/old.png']);
        Sanctum::actingAs($owner);
        $this->postJson('/api/identity-document', ['nik' => '0000000000000000', 'ktp' => $this->file()])->assertCreated();
        $this->assertSame('cloudinary', $document->refresh()->ktp_disk);
        Storage::disk('local')->assertMissing('identity-documents/old.png');
    }

    public function test_cloud_failure_keeps_existing_document_unchanged(): void
    {
        Http::fake(['*' => Http::response([], 500)]);
        $owner = User::factory()->create()->refresh();
        Storage::disk('local')->put('identity-documents/old.png', base64_decode(self::PNG));
        $document = IdentityDocument::create(['user_id' => $owner->id, 'uploaded_at' => now(), 'ktp_path' => 'identity-documents/old.png']);
        Sanctum::actingAs($owner);
        $this->postJson('/api/identity-document', ['nik' => '0000000000000000', 'ktp' => $this->file()])->assertStatus(503);
        $this->assertSame('local', $document->refresh()->ktp_disk);
        $this->assertSame('identity-documents/old.png', $document->ktp_path);
        Storage::disk('local')->assertExists($document->ktp_path);
    }

    public function test_local_mode_still_works_and_unsupported_disk_is_rejected(): void
    {
        Http::fake();
        config(['identity_documents.disk' => 'local']);
        $stored = app(IdentityDocumentStorage::class)->store($this->file());
        Storage::disk('local')->assertExists($stored['ktp_path']);
        Http::assertNothingSent();
        config(['identity_documents.disk' => 'public']);
        $this->postJson('/api/register', $this->payload())->assertStatus(503);
    }

    public function test_path_traversal_does_not_trigger_cloud_request(): void
    {
        Http::fake();
        $staff = User::factory()->create(['staff_role' => 'super_admin'])->refresh();
        $owner = User::factory()->create();
        $document = IdentityDocument::create(['user_id' => $owner->id, 'uploaded_at' => now(), 'ktp_disk' => 'cloudinary', 'ktp_path' => 'identity-documents/../secret.png']);
        $this->actingAs($staff)->get(route('admin.identity-documents.file', $document))->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_verified_migration_preserves_local_original(): void
    {
        $this->fakeCloud();
        $owner = User::factory()->create();
        Storage::disk('local')->put('identity-documents/legacy.png', base64_decode(self::PNG));
        $document = IdentityDocument::create(['user_id' => $owner->id, 'uploaded_at' => now(), 'ktp_path' => 'identity-documents/legacy.png'])->refresh();
        $this->assertTrue(app(IdentityDocumentStorage::class)->copyLocalToCloud($document));
        $this->assertSame('cloudinary', $document->refresh()->ktp_disk);
        Storage::disk('local')->assertExists('identity-documents/legacy.png');
        $this->assertFalse(app(IdentityDocumentStorage::class)->copyLocalToCloud($document));
    }

    public function test_migration_checksum_failure_keeps_local_metadata_and_file(): void
    {
        $this->fakeCloud('wrong bytes');
        $owner = User::factory()->create();
        Storage::disk('local')->put('identity-documents/legacy.png', base64_decode(self::PNG));
        $document = IdentityDocument::create(['user_id' => $owner->id, 'uploaded_at' => now(), 'ktp_path' => 'identity-documents/legacy.png'])->refresh();
        try {
            app(IdentityDocumentStorage::class)->copyLocalToCloud($document);
            $this->fail('Checksum mismatch must fail.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) { $this->assertSame(503, $e->getStatusCode()); }
        $this->assertSame('local', $document->refresh()->ktp_disk);
        $this->assertSame('identity-documents/legacy.png', $document->ktp_path);
        Storage::disk('local')->assertExists('identity-documents/legacy.png');
    }
}
