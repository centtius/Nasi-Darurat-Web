<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\FirebaseGateway;
use App\Support\FirebaseRelay;
use App\Support\SupportInbox;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FirebaseIntegrationTest extends TestCase
{
    use DatabaseTransactions;
    private string $keyFile;
    private string $publicKey;
    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($key, $private);
        $this->publicKey = openssl_pkey_get_details($key)['key'];
        $this->keyFile = tempnam(sys_get_temp_dir(), 'firebase-test-');
        file_put_contents($this->keyFile, json_encode(['project_id' => 'nasi-darurat-25479', 'client_email' => 'test@nasi-darurat-25479.iam.gserviceaccount.com', 'private_key' => $private, 'private_key_id' => (string) Str::uuid()]));
        config(['firebase.enabled' => true, 'firebase.deliver_immediately' => false, 'firebase.credentials' => $this->keyFile, 'cache.default' => 'array']);
        Cache::flush();
    }
    protected function tearDown(): void
    {
        if (isset($this->keyFile)) unlink($this->keyFile);
        parent::tearDown();
    }

    public function test_custom_token_is_signed_for_current_account_only_and_not_cached(): void
    {
        $user = User::factory()->create();
        $this->postJson('/api/firebase/session', [])->assertUnauthorized();
        Sanctum::actingAs($user);
        $response = $this->postJson('/api/firebase/session', ['uid' => 'user_1'])->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $jwt = JWT::decode($response->json('data.token'), new Key($this->publicKey, 'RS256'));
        $this->assertSame('user_'.$user->id, $jwt->uid);
        $this->assertSame(300, $jwt->exp - $jwt->iat);
        $this->assertSame('nasi-darurat-25479', $response->json('data.config.projectId'));
        $user->forceFill(['account_status' => 'blocked'])->save();
        $this->postJson('/api/firebase/session')->assertForbidden();
    }

    public function test_device_is_encrypted_and_moves_to_new_account_without_duplicate_push(): void
    {
        $one = User::factory()->create(); $two = User::factory()->create();
        $target = 'test-fid-'.Str::uuid();
        Sanctum::actingAs($one);
        $this->postJson('/api/firebase/device', ['target' => $target, 'platform' => 'android', 'user_id' => $two->id])->assertOk();
        $row = DB::table('firebase_devices')->where('target_hash', hash('sha256', $target))->first();
        $this->assertSame($one->id, $row->user_id);
        $this->assertNotSame($target, $row->target_encrypted);
        $this->assertSame($target, Crypt::decryptString($row->target_encrypted));
        Sanctum::actingAs($two);
        $this->postJson('/api/firebase/device', ['target' => $target, 'platform' => 'android'])->assertOk();
        Sanctum::actingAs($one);
        $this->postJson('/api/firebase/device', ['target' => $target, 'platform' => 'android', 'remove' => true])->assertOk();
        $this->assertDatabaseHas('firebase_devices', ['target_hash' => hash('sha256', $target), 'user_id' => $two->id]);
    }

    public function test_message_outbox_is_private_idempotent_and_rolled_back_with_message(): void
    {
        $owner = User::factory()->create(); $other = User::factory()->create();
        $staff = User::factory()->create(['staff_role' => 'super_admin']);
        $key = (string) Str::uuid();
        $inbox = app(SupportInbox::class);
        $message = $inbox->send($owner, $owner->id, 'recipient', 'Pesan privat', $key);
        $first = DB::table('firebase_deliveries')->where('event_key', 'support:'.$message->id)->get();
        $inbox->send($owner, $owner->id, 'recipient', 'Pesan privat', $key);
        $this->assertSame($first->count(), DB::table('firebase_deliveries')->where('event_key', 'support:'.$message->id)->count());
        $this->assertFalse($first->contains('user_id', $other->id));
        $this->assertTrue($first->contains('user_id', $staff->id));
        $this->assertFalse((bool) $first->firstWhere('user_id', $owner->id)->notify);
        $before = DB::table('firebase_deliveries')->count();
        try { DB::transaction(function () use ($inbox, $owner) { $inbox->send($owner, $owner->id, 'recipient', 'Rollback'); throw new \RuntimeException('rollback'); }); } catch (\RuntimeException) {}
        $this->assertSame($before, DB::table('firebase_deliveries')->count());
        $this->assertDatabaseMissing('support_messages', ['user_id' => $owner->id, 'body' => 'Rollback']);
    }

    public function test_delivery_retries_without_losing_message_and_contains_no_private_body(): void
    {
        $owner = User::factory()->create(); $staff = User::factory()->create(['staff_role' => 'super_admin']);
        DB::table('firebase_devices')->insert(['user_id' => $owner->id, 'target_hash' => hash('sha256', 'test-fid-target'), 'target_encrypted' => Crypt::encryptString('test-fid-target'), 'platform' => 'android', 'last_seen_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        $inbox = app(SupportInbox::class);
        $inbox->send($owner, $owner->id, 'recipient', 'Pertanyaan');
        $reply = $inbox->send($staff, $owner->id, 'recipient', 'Isi privat tidak boleh masuk push');
        $row = DB::table('firebase_deliveries')->where('user_id', $owner->id)->where('event_key', 'support:'.$reply->id)->first();
        Http::fake(['oauth2.googleapis.com/*' => Http::response(['access_token' => 'test-access']), 'firestore.googleapis.com/*' => Http::sequence()->push([], 503)->push(['name' => 'signal']), 'fcm.googleapis.com/*' => function ($request) {
            $this->assertSame('test-fid-target', $request['message']['fid']);
            $this->assertSame('chat', $request['message']['data']['kind']);
            $this->assertStringNotContainsString('Isi privat', $request->body());
            return Http::response(['name' => 'sent']);
        }]);
        $relay = app(FirebaseRelay::class); $relay->deliver($row->id);
        $this->assertDatabaseHas('firebase_deliveries', ['id' => $row->id, 'attempts' => 1, 'delivered_at' => null]);
        $this->assertDatabaseHas('support_messages', ['id' => $reply->id]);
        $relay->deliver($row->id);
        $this->assertNotNull(DB::table('firebase_deliveries')->where('id', $row->id)->value('delivered_at'));
        $before = count(Http::recorded()); $relay->deliver($row->id);
        $this->assertSame($before, count(Http::recorded()));
    }
}
