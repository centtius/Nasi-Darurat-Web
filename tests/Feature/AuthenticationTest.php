<?php

namespace Tests\Feature;

use App\Models\DonorApplication;
use App\Models\Profile;
use App\Models\User;
use App\Services\DonorApplicationReviewService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_registration_requires_ktp_and_prevents_privilege_assignment(): void
    {
        $data = ['email'=>'new@example.test', 'password'=>'test-password', 'password_confirmation'=>'test-password', 'full_name'=>'Test User', 'phone'=>'0800000'];
        $this->postJson('/api/register', $data)->assertUnprocessable()->assertJsonValidationErrors('ktp');
        $this->postJson('/api/register', $data + ['staff_role'=>'operator'])->assertUnprocessable()->assertJsonValidationErrors('staff_role');
        $this->postJson('/api/register', $data + ['app_role'=>'donor'])->assertUnprocessable()->assertJsonValidationErrors('app_role');
    }

    public function test_register_creates_one_account_with_private_identity_and_no_donor_access(): void
    {
        Storage::fake('local');
        $file = UploadedFile::fake()->createWithContent('ktp.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jXioAAAAASUVORK5CYII='));
        $response = $this->postJson('/api/register', ['email'=>'NEW@example.test', 'password'=>'test-password', 'password_confirmation'=>'test-password', 'full_name'=>'Test User', 'phone'=>'0800000', 'address'=>'Jl. Contoh Uji No. 1, Semarang', 'ktp'=>$file, 'nik'=>'0000000000000000', 'terms_accepted'=>true]);
        $response->assertCreated()->assertJsonPath('user.profile.address', 'Jl. Contoh Uji No. 1, Semarang')->assertJsonPath('user.identity_uploaded', true)->assertJsonPath('user.donor_application', null)->assertJsonPath('user.email', 'new@example.test')->assertJsonPath('user.donor_enabled', false)->assertJsonPath('user.staff_role', null)->assertJsonPath('user.app_role', 'recipient');
        $user = User::where('email', 'new@example.test')->sole();
        $this->assertSame('0800000', $user->profile->phone);
        Storage::disk('local')->assertExists($user->identityDocument->ktp_path);
        $this->assertArrayNotHasKey('password', $response->json('user'));
        $this->assertArrayNotHasKey('ktp_path', $response->json('user'));
        $this->withToken($response->json('token'))->getJson('/api/me')->assertOk();
    }

    public function test_login_logout_and_blocked_account_are_enforced(): void
    {
        $user = User::factory()->create(['password'=>'test-password']);
        $response = $this->postJson('/api/login', ['email'=>$user->email, 'password'=>'test-password']);
        $response->assertOk();
        $token = $response->json('token');
        $this->withToken($token)->getJson('/api/me')->assertOk();
        DB::table('users')->where('id', $user->id)->update(['account_status'=>'blocked']);
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/me')->assertForbidden();
        DB::table('users')->where('id', $user->id)->update(['account_status'=>'active']);
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->postJson('/api/logout')->assertOk();
        $this->assertSame(0, $user->tokens()->count());
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_super_admin_approves_donor_in_web_and_the_user_can_switch_roles(): void
    {
        $user = User::factory()->create();
        Profile::create(['user_id'=>$user->id, 'full_name'=>'Test', 'phone'=>'0800']);
        Sanctum::actingAs($user);
        $response = $this->postJson('/api/donor-applications', ['donor_terms_accepted'=>true])->assertCreated()->assertJsonPath('status','pending');
        $id = $response->json('id');
        $this->getJson('/api/me')->assertOk()->assertJsonPath('donor_application.status', 'pending')->assertJsonPath('donor_enabled', false);
        $this->postJson('/api/donor-applications', ['donor_terms_accepted'=>true])->assertConflict();
        $this->postJson('/api/role', ['app_role' => 'donor'])->assertForbidden();
        $this->postJson('/api/operator/donor-applications/'.$id.'/review', ['decision'=>'approved'])->assertForbidden();
        $this->assertDatabaseHas('donor_applications', ['id' => $id, 'status' => 'pending', 'reviewed_by' => null]);

        $admin = User::factory()->create();
        $admin->forceFill(['staff_role'=>'super_admin'])->save();
        app(DonorApplicationReviewService::class)->review(
            DonorApplication::findOrFail($id),
            $admin,
            'approved',
            null,
        );

        $this->assertTrue($user->fresh()->isDonor());
        Sanctum::actingAs($user->fresh());
        $this->getJson('/api/me')->assertOk()->assertJsonPath('app_role', 'donor')->assertJsonPath('donor_application.status', 'approved')->assertJsonPath('donor_enabled', true);
        $this->postJson('/api/role', ['app_role'=>'recipient'])->assertOk()->assertJsonPath('app_role', 'recipient')->assertJsonPath('donor_enabled', false);
        $this->postJson('/api/role', ['app_role'=>'donor'])->assertOk()->assertJsonPath('app_role', 'donor')->assertJsonPath('donor_enabled', true);
        $this->assertSame(1, User::where('id', $user->id)->count());
    }

    public function test_registration_rejects_missing_nik_and_unaccepted_terms_without_creating_an_account(): void
    {
        Storage::fake('local');
        $file = UploadedFile::fake()->createWithContent('ktp.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jXioAAAAASUVORK5CYII='));
        $data = ['email'=>'missing-fields@example.test', 'password'=>'test-password', 'password_confirmation'=>'test-password', 'full_name'=>'Test User', 'phone'=>'0800000', 'ktp'=>$file];
        $this->postJson('/api/register', $data)->assertUnprocessable()->assertJsonValidationErrors(['address','nik','terms_accepted']);
        $this->postJson('/api/register', $data + ['address'=>'Pendek'])->assertUnprocessable()->assertJsonValidationErrors('address');
        $data['address'] = 'Jl. Contoh Uji No. 1, Semarang';
        $this->postJson('/api/register', $data + ['nik'=>'123', 'terms_accepted'=>false])->assertUnprocessable()->assertJsonValidationErrors(['nik','terms_accepted']);
        $this->postJson('/api/register', $data + ['nik'=>'0000000000000000', 'terms_accepted'=>false])->assertUnprocessable()->assertJsonValidationErrors('terms_accepted');
        $this->assertDatabaseMissing('users', ['email'=>'missing-fields@example.test']);
        $this->assertSame([], Storage::disk('local')->allFiles('identity-documents'));
    }

    public function test_donor_application_requires_explicit_terms_agreement(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $this->postJson('/api/donor-applications')->assertUnprocessable()->assertJsonValidationErrors('donor_terms_accepted');
        $this->postJson('/api/donor-applications', ['donor_terms_accepted'=>false])->assertUnprocessable()->assertJsonValidationErrors('donor_terms_accepted');
        $this->assertDatabaseMissing('donor_applications', ['user_id'=>$user->id]);
    }

    public function test_super_admin_mobile_access_is_limited_to_operator_features(): void
    {
        $user = User::factory()->create(['password'=>'test-password']);
        $user->forceFill(['staff_role'=>'super_admin'])->save();
        $this->postJson('/api/login', ['email'=>$user->email, 'password'=>'test-password'])->assertOk()->assertJsonPath('user.staff_role', 'super_admin');
        $this->assertSame(1, $user->tokens()->count());
        Sanctum::actingAs($user);
        $this->getJson('/api/me')->assertOk();
        $this->getJson('/api/donations')->assertForbidden();
    }
}
