<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\GoogleIdentity;
use Firebase\JWT\JWT;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AccountSecurityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'security_test', 'database.connections.security_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ], 'cache.default' => 'array', 'firebase.enabled' => false]);
        DB::purge('security_test');
        foreach ([
            'CREATE TABLE users (id INTEGER PRIMARY KEY,email TEXT UNIQUE,password TEXT,staff_role TEXT,app_role TEXT DEFAULT "recipient",account_status TEXT DEFAULT "active",email_verified_at TEXT,remember_token TEXT,deleted_at TEXT,created_at TEXT,updated_at TEXT)',
            'CREATE TABLE profiles (id INTEGER PRIMARY KEY,user_id INTEGER,full_name TEXT,phone TEXT,address TEXT,created_at TEXT,updated_at TEXT)',
            'CREATE TABLE identity_documents (id INTEGER PRIMARY KEY,user_id INTEGER,nik TEXT,ktp_path TEXT,ktp_disk TEXT,uploaded_at TEXT,created_at TEXT,updated_at TEXT)',
            'CREATE TABLE donor_applications (id INTEGER PRIMARY KEY,user_id INTEGER,status TEXT,submitted_at TEXT)',
            'CREATE TABLE password_reset_tokens (email TEXT PRIMARY KEY, token TEXT, created_at TEXT)',
        ] as $sql) DB::statement($sql);
        Schema::create('personal_access_tokens', function (Blueprint $t) {
            $t->id(); $t->morphs('tokenable'); $t->string('name'); $t->string('token', 64)->unique();
            $t->text('abilities')->nullable(); $t->timestamp('last_used_at')->nullable();
            $t->timestamp('expires_at')->nullable(); $t->timestamps();
        });
        Http::preventStrayRequests();
    }

    private function user(): User
    {
        return User::create(['email' => 'uji@gmail.com', 'password' => 'old-password']);
    }

    public function test_google_token_signature_project_provider_and_verified_email_are_checked(): void
    {
        $options = ['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA];
        $config = dirname(PHP_BINARY).'/extras/ssl/openssl.cnf';
        if (is_file($config)) $options['config'] = $config;
        $key = openssl_pkey_new($options);
        openssl_pkey_export($key, $private, null, $options);
        $public = openssl_pkey_get_details($key)['key'];
        Cache::forget('firebase.google-login.certificates');
        Http::fake(['www.googleapis.com/*' => Http::response(['test-key' => $public])]);
        config(['firebase.project_id' => 'test-project']);
        $claims = ['aud' => 'test-project', 'iss' => 'https://securetoken.google.com/test-project',
            'sub' => 'google-test-user', 'iat' => time() - 10, 'auth_time' => time() - 10,
            'exp' => time() + 300, 'email' => 'UJI@gmail.com', 'email_verified' => true,
            'firebase' => ['sign_in_provider' => 'google.com']];
        $service = app(GoogleIdentity::class);
        $this->assertSame('uji@gmail.com', $service->verify(JWT::encode($claims, $private, 'RS256', 'test-key'))['email']);
        foreach ([['aud' => 'other-project'], ['iss' => 'https://wrong.test'], ['exp' => time() - 1],
            ['email_verified' => false], ['firebase' => ['sign_in_provider' => 'custom']], ['sub' => '']] as $changes) {
            try { $service->verify(JWT::encode(array_replace($claims, $changes), $private, 'RS256', 'test-key')); $this->fail('Invalid identity accepted'); }
            catch (ValidationException $e) { $this->assertArrayHasKey('google_id_token', $e->errors()); }
        }
        try { $service->verify(JWT::encode($claims, str_repeat('synthetic-key-', 4), 'HS256', 'test-key')); $this->fail('Wrong signature accepted'); }
        catch (ValidationException $e) { $this->assertNotEmpty($e->errors()); }
    }

    public function test_google_recovery_replaces_password_once_and_invalidates_sessions_and_email_link(): void
    {
        $user = $this->user();
        $user->createToken('phone', ['mobile']);
        DB::table('password_reset_tokens')->insert(['email' => $user->email, 'token' => 'previous']);
        $this->mock(GoogleIdentity::class)->shouldReceive('verify')->andReturn([
            'email' => $user->email, 'subject' => 'fixture-google', 'auth_time' => time(),
        ]);
        $data = ['email' => $user->email, 'google_id_token' => 'fixture',
            'password' => 'fresh-password', 'password_confirmation' => 'fresh-password'];
        $path = '/api/auth/google/reset-password';
        $this->postJson($path, $data)->assertOk()->assertJsonMissingPath('token');
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertDatabaseCount('password_reset_tokens', 0);
        $this->postJson($path, array_replace($data, ['google_id_token' => 'refreshed']))
            ->assertUnprocessable()->assertJsonValidationErrors('google_id_token');
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'fresh-password'])
            ->assertOk()->assertJsonPath('user.id', $user->id);
    }

    public function test_google_recovery_rejects_wrong_email_expired_sign_in_and_ineligible_accounts(): void
    {
        $user = $this->user();
        $identity = ['email' => $user->email, 'subject' => 'fixture-google', 'auth_time' => time()];
        $this->mock(GoogleIdentity::class)->shouldReceive('verify')->andReturn(
            array_replace($identity, ['email' => 'other@example.test']),
            array_replace($identity, ['auth_time' => time() - 600]),
            $identity
        );
        $data = ['email' => $user->email, 'google_id_token' => 'fixture',
            'password' => 'fresh-password', 'password_confirmation' => 'fresh-password'];
        $path = '/api/auth/google/reset-password';
        $this->postJson($path, $data)->assertJsonValidationErrors('email');
        $this->postJson($path, $data)->assertJsonValidationErrors('google_id_token');
        $user->forceFill(['staff_role' => 'super_admin'])->save();
        $this->postJson($path, $data)->assertJsonValidationErrors('email');
        $user->forceFill(['staff_role' => null, 'account_status' => 'suspended'])->save();
        $this->postJson($path, $data)->assertJsonValidationErrors('email');
        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_new_google_user_must_complete_registration_and_ktp(): void
    {
        $this->mock(GoogleIdentity::class)->shouldReceive('verify')->andReturn(['email' => 'new@gmail.com', 'name' => 'Pengguna Google']);
        $this->postJson('/api/auth/google', ['google_id_token' => 'synthetic'])
            ->assertNotFound()->assertJsonPath('registration_required', true)->assertJsonPath('email', 'new@gmail.com');
        $this->assertSame(0, User::count());
        $this->postJson('/api/register', ['email' => 'other@gmail.com', 'google_id_token' => 'synthetic'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->postJson('/api/register', ['email' => 'new@gmail.com', 'google_id_token' => 'synthetic'])
            ->assertUnprocessable()->assertJsonValidationErrors(['ktp', 'nik', 'terms_accepted']);
        $this->assertSame(0, User::count());
    }

    public function test_google_login_preserves_account_and_role_and_rejects_disabled_users(): void
    {
        $user = $this->user();
        $this->mock(GoogleIdentity::class)->shouldReceive('verify')->andReturn(['email' => $user->email, 'name' => 'Uji']);
        $this->postJson('/api/auth/google', ['google_id_token' => 'synthetic', 'app_role' => 'donor'])
            ->assertOk()->assertJsonPath('user.id', $user->id)->assertJsonPath('user.app_role', 'recipient')->assertJsonStructure(['token']);
        $this->assertSame(1, User::count());
        foreach (['operator', 'super_admin'] as $role) {
            $user->forceFill(['staff_role' => $role])->save();
            $this->postJson('/api/auth/google', ['google_id_token' => 'synthetic', 'app_role' => 'donor'])
                ->assertOk()->assertJsonPath('user.id', $user->id)
                ->assertJsonPath('user.staff_role', $role)->assertJsonPath('user.donor_enabled', false)
                ->assertJsonStructure(['token']);
        }
        foreach ([['staff_role' => 'super_admin', 'account_status' => 'blocked'],
            ['staff_role' => 'unsupported', 'account_status' => 'active'],
            ['staff_role' => null, 'account_status' => 'suspended'],
            ['account_status' => 'active', 'deleted_at' => now()]] as $changes) {
            $user->forceFill($changes)->save();
            $this->postJson('/api/auth/google', ['google_id_token' => 'synthetic'])->assertForbidden();
        }
    }

    public function test_change_password_requires_current_password_and_revokes_other_sessions_only(): void
    {
        $user = $this->user();
        $current = $user->createToken('current', ['mobile']);
        $other = $user->createToken('other', ['mobile']);
        $payload = ['current_password' => 'wrong-password', 'password' => 'new-password', 'password_confirmation' => 'new-password'];
        $this->withToken($current->plainTextToken)->postJson('/api/auth/change-password', $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('current_password');
        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
        $payload['current_password'] = 'old-password';
        $this->withToken($current->plainTextToken)->postJson('/api/auth/change-password', $payload)->assertOk();
        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
        $this->assertDatabaseHas('personal_access_tokens', ['id' => $current->accessToken->id]);
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $other->accessToken->id]);
    }

    public function test_change_password_rejects_guest_and_password_mismatch(): void
    {
        $this->postJson('/api/auth/change-password', [])->assertUnauthorized();
        $user = $this->user();
        $this->withToken($user->createToken('test', ['mobile'])->plainTextToken)->postJson('/api/auth/change-password', [
            'current_password' => 'old-password', 'password' => 'new-password', 'password_confirmation' => 'different-password',
        ])->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }
    public function test_google_registration_stores_full_identity_and_then_uses_the_same_account(): void
    {
        config(['identity_documents.disk' => 'local']);
        \Illuminate\Support\Facades\Storage::fake('local');
        $this->mock(GoogleIdentity::class)->shouldReceive('verify')->andReturn(['email' => 'new@gmail.com', 'name' => 'Nama Google']);
        $photo = \Illuminate\Http\UploadedFile::fake()->createWithContent('ktp.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jXioAAAAASUVORK5CYII='));
        $response = $this->postJson('/api/register', [
            'google_id_token' => 'synthetic', 'email' => 'new@gmail.com', 'full_name' => 'Nama Identitas Uji',
            'phone' => '0800000000', 'address' => 'Alamat identitas uji Semarang', 'nik' => '0000000000000000',
            'ktp' => $photo, 'password' => 'alternate-password', 'password_confirmation' => 'alternate-password', 'terms_accepted' => true,
        ])->assertCreated()->assertJsonPath('user.identity_uploaded', true)->assertJsonPath('user.app_role', 'recipient');
        $this->postJson('/api/auth/google', ['google_id_token' => 'synthetic'])->assertOk()->assertJsonPath('user.id', $response->json('user.id'));
        $this->assertSame(1, User::count());
        $this->assertDatabaseHas('profiles', ['full_name' => 'Nama Identitas Uji', 'phone' => '0800000000']);
        $this->assertDatabaseHas('identity_documents', ['nik' => '0000000000000000', 'ktp_disk' => 'local']);
        $this->assertTrue(Hash::check('alternate-password', User::sole()->password));
    }
}
