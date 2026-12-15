<?php
namespace Tests\Feature;

use App\Models\DonorApplication;
use App\Models\IdentityDocument;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OperatorDonorReviewTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['firebase.enabled' => false, 'database.default' => 'operator_test', 'database.connections.operator_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
        ]]);
        \DB::purge('operator_test');
        foreach (glob(database_path('migrations/*.php')) as $file) {
            if (str_contains($file, 'create_admin_case_actions') || str_contains($file, 'harden_abuse_reports')) continue;
            (require $file)->up();
        }
    }

    private function application(User $user): DonorApplication
    {
        Profile::create(['user_id' => $user->id, 'full_name' => 'Calon Donatur', 'phone' => '081234567890', 'address' => 'Alamat uji']);
        return DonorApplication::forceCreate(['user_id' => $user->id, 'status' => 'pending', 'submitted_at' => now()]);
    }

    public function test_operator_reviews_the_same_application_once_and_activates_donor(): void
    {
        $applicant = User::factory()->create();
        $item = $this->application($applicant);
        Sanctum::actingAs(User::factory()->create(['staff_role' => 'operator']));
        $this->getJson('/api/operator/donor-applications?status=pending&q=Calon')->assertOk()->assertJsonPath('data.0.id', $item->id);
        $path = '/api/operator/donor-applications/'.$item->id;
        $this->getJson($path)->assertOk()->assertJsonPath('data.address', 'Alamat uji');
        $this->postJson($path.'/review', ['decision' => 'rejected'])->assertUnprocessable();
        $this->postJson($path.'/review', ['decision' => 'approved'])->assertOk()->assertJsonPath('data.status', 'approved');
        $this->assertSame('donor', $applicant->fresh()->app_role);
        $this->assertNotNull($item->fresh()->reviewed_by);
        $this->postJson($path.'/review', ['decision' => 'rejected', 'review_note' => 'Ulang'])->assertConflict();
        $this->assertSame('approved', $item->fresh()->status);
    }

    public function test_rejection_and_self_review_and_unauthorized_access(): void
    {
        $owner = User::factory()->create();
        $item = $this->application($owner);
        $path = '/api/operator/donor-applications/'.$item->id;
        Sanctum::actingAs($owner);
        $this->getJson('/api/operator/donor-applications')->assertForbidden();
        $this->getJson($path)->assertForbidden();
        $this->getJson($path.'/identity')->assertForbidden();
        $this->postJson($path.'/review', ['decision' => 'approved'])->assertForbidden();
        $owner->forceFill(['staff_role' => 'operator'])->save();
        Sanctum::actingAs($owner);
        $this->postJson($path.'/review', ['decision' => 'approved'])->assertForbidden();
        Sanctum::actingAs(User::factory()->create(['staff_role' => 'super_admin']));
        $this->postJson($path.'/review', ['decision' => 'rejected', 'review_note' => 'Data belum lengkap'])
            ->assertOk()->assertJsonPath('data.review_note', 'Data belum lengkap');
        $this->assertSame('recipient', $owner->fresh()->app_role);
    }

    public function test_identity_stays_private_and_requires_active_staff(): void
    {
        Storage::fake('local');
        $item = $this->application(User::factory()->create());
        $path = 'identity-documents/test.png';
        Storage::disk('local')->put($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='));
        IdentityDocument::create(['user_id' => $item->user_id, 'nik' => '1234567890123456', 'ktp_path' => $path, 'ktp_disk' => 'local', 'uploaded_at' => now()]);
        $operator = User::factory()->create(['staff_role' => 'operator']);
        Sanctum::actingAs($operator);
        $url = '/api/operator/donor-applications/'.$item->id;
        $response = $this->getJson($url)->assertOk()->assertJsonPath('data.has_identity', true);
        $this->assertStringNotContainsString('1234567890123456', $response->getContent());
        $this->assertStringNotContainsString($path, $response->getContent());
        $this->get($url.'/identity')->assertOk()->assertHeader('Content-Type', 'image/png');
        Sanctum::actingAs(User::factory()->create(['staff_role' => 'super_admin']));
        $this->getJson($url)->assertOk()->assertJsonPath('data.has_identity', true);
        $image = $this->get($url.'/identity', ['Accept' => 'image/*'])->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertSame(Storage::disk('local')->get($path), $image->streamedContent());
        $this->assertTrue($image->headers->hasCacheControlDirective('no-store'));
        Sanctum::actingAs(User::findOrFail($item->user_id));
        $this->getJson($url.'/identity')->assertForbidden();
        $operator->forceFill(['account_status' => 'inactive'])->save();
        Sanctum::actingAs($operator);
        $this->getJson($url)->assertForbidden();
        $this->postJson($url.'/review', ['decision' => 'approved'])->assertForbidden();
    }
}
