<?php

namespace Tests\Feature;

use App\Models\DonorApplication;
use App\Models\Profile;
use App\Models\User;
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
    }

    public function test_register_creates_one_account_with_private_identity_and_no_donor_access(): void
    {
        Storage::fake('local');
        $file = UploadedFile::fake()->createWithContent('ktp.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jXioAAAAASUVORK5CYII='));
        $response = $this->postJson('/api/register', ['email'=>'NEW@example.test', 'password'=>'test-password', 'password_confirmation'=>'test-password', 'full_name'=>'Test User', 'phone'=>'0800000', 'ktp'=>$file]);
        $response->assertCreated()->assertJsonPath('user.email', 'new@example.test')->assertJsonPath('user.donor_enabled', false)->assertJsonPath('user.staff_role', null);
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

    public function test_donor_is_approved_by_operator_on_the_same_account(): void
    {
        $user = User::factory()->create();
        Profile::create(['user_id'=>$user->id, 'full_name'=>'Test', 'phone'=>'0800']);
        Sanctum::actingAs($user);
        $response = $this->postJson('/api/donor-applications')->assertCreated()->assertJsonPath('status','pending');
        $id = $response->json('id');
        $this->postJson('/api/donor-applications')->assertConflict();
        $this->postJson('/api/operator/donor-applications/'.$id.'/review', ['decision'=>'approved'])->assertForbidden();
        $operator = User::factory()->create();
        $operator->forceFill(['staff_role'=>'operator'])->save();
        Sanctum::actingAs($operator);
        $this->postJson('/api/operator/donor-applications/'.$id.'/review', ['decision'=>'approved'])->assertOk()->assertJsonPath('user_id', $user->id);
        $this->assertTrue($user->fresh()->isDonor());
        $this->assertSame(1, User::where('id', $user->id)->count());
    }

    public function test_super_admin_does_not_log_in_through_the_mobile_api(): void
    {
        $user = User::factory()->create(['password'=>'test-password']);
        $user->forceFill(['staff_role'=>'super_admin'])->save();
        $this->postJson('/api/login', ['email'=>$user->email, 'password'=>'test-password'])->assertForbidden();
        $this->assertSame(0, $user->tokens()->count());
    }
}
