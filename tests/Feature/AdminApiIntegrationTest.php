<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\DonorApplication;
use App\Models\User;
use App\Services\DonorApplicationReviewService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminApiIntegrationTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['staff_role' => 'super_admin'])->save();
        Profile::create(['user_id' => $admin->id, 'full_name' => 'Admin Integrasi Uji', 'phone' => '0800000000']);
        return $admin;
    }

    public function test_web_dashboard_and_existing_management_pages_remain_available(): void
    {
        $this->actingAs($this->admin(), 'web');
        foreach (['/admin', '/admin/manajemen-pengguna', '/admin/manajemen-donatur', '/admin/manajemen-penyaluran', '/admin/pesan', '/admin/laporan'] as $path) {
            $this->get($path)->assertOk();
        }
        $this->assertTrue(DB::getSchemaBuilder()->hasTable('admin_case_actions'));
        $this->assertSame(3, DB::table('information_schema.table_constraints')->where('constraint_schema', 'public')->where('table_name', 'admin_case_actions')->where('constraint_type', 'FOREIGN KEY')->count());
    }

    public function test_mobile_users_cannot_enter_admin_web_or_operator_inbox(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'web')->get('/admin')->assertForbidden();
        Sanctum::actingAs($user);
        $this->getJson('/api/support-inbox')->assertForbidden();
    }

    public function test_mobile_super_admin_can_use_operator_inbox_but_not_donor_or_recipient_features(): void
    {
        $admin = $this->admin();
        Sanctum::actingAs($admin);
        $this->getJson('/api/me')->assertOk()->assertJsonPath('id', $admin->id)
            ->assertJsonPath('staff_role', 'super_admin');
        $this->getJson('/api/support-inbox')->assertOk()->assertJsonStructure(['data']);
        $this->getJson('/api/donations')->assertForbidden();
        $this->getJson('/api/assistance-requests')->assertForbidden();
    }

    public function test_api_registration_appears_on_web_without_removing_existing_accounts_or_identity_files(): void
    {
        Storage::fake('local');
        $old = User::factory()->create(['email' => 'existing.integration@example.test']);
        Profile::create(['user_id' => $old->id, 'full_name' => 'Akun Lama Uji', 'phone' => '0800000001']);
        $oldPath = 'identity-documents/existing-integration.png';
        $bytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jXioAAAAASUVORK5CYII=');
        Storage::disk('local')->put($oldPath, $bytes);
        DB::table('identity_documents')->insert(['user_id' => $old->id, 'nik' => null, 'ktp_path' => $oldPath, 'uploaded_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        $oldHash = $old->password;
        $response = $this->postJson('/api/register', [
            'email' => 'new.integration@example.test', 'password' => 'test-password', 'password_confirmation' => 'test-password',
            'full_name' => 'Akun Baru Integrasi', 'phone' => '0800000002', 'address' => 'Jl. Contoh Integrasi No. 2, Semarang', 'nik' => '0000000000000000', 'terms_accepted' => true,
            'ktp' => UploadedFile::fake()->createWithContent('ktp.png', $bytes),
        ])->assertCreated()->assertJsonPath('user.identity_uploaded', true)->assertJsonPath('user.donor_application', null);
        $this->assertNotSame($old->id, $response->json('user.id'));
        $this->assertSame($oldHash, $old->fresh()->password);
        $this->assertDatabaseHas('profiles', ['user_id' => $old->id, 'full_name' => 'Akun Lama Uji']);
        $this->assertDatabaseHas('identity_documents', ['user_id' => $old->id, 'nik' => null, 'ktp_path' => $oldPath]);
        Storage::disk('local')->assertExists($oldPath);
        $this->actingAs($this->admin(), 'web')->get('/admin/manajemen-pengguna')->assertOk()->assertSee('Akun Lama Uji')->assertSee('Akun Baru Integrasi');
    }

    public function test_web_super_admin_approval_switches_the_mobile_account_to_donor(): void
    {
        $donor = User::factory()->create();
        Profile::create(['user_id' => $donor->id, 'full_name' => 'Donatur Integrasi Uji', 'phone' => '0800000003']);
        Sanctum::actingAs($donor);
        $id = $this->postJson('/api/donor-applications', ['donor_terms_accepted' => true])->assertCreated()->assertJsonPath('status', 'pending')->json('id');
        $this->getJson('/api/me')->assertOk()->assertJsonPath('donor_enabled', false)->assertJsonPath('donor_application.status', 'pending');
        $admin = $this->admin();
        app(DonorApplicationReviewService::class)->review(
            DonorApplication::findOrFail($id),
            $admin,
            'approved',
            null,
        );
        Sanctum::actingAs($donor->fresh());
        $this->getJson('/api/me')->assertOk()->assertJsonPath('app_role', 'donor')->assertJsonPath('donor_enabled', true)->assertJsonPath('donor_application.status', 'approved');
        $this->app['auth']->forgetGuards();
        $this->app['auth']->shouldUse('web');
        $this->actingAs($this->admin(), 'web')->get('/admin/manajemen-donatur')->assertOk()->assertSee('Donatur Integrasi Uji');
    }
}
