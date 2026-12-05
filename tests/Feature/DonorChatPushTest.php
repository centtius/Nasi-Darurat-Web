<?php
namespace Tests\Feature;

use App\Models\DonorApplication;
use App\Models\User;
use App\Services\DonorApplicationReviewService;
use App\Support\FirebaseRelay;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class DonorChatPushTest extends TestCase
{
    private string $keyFile;
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'push_test', 'database.connections.push_test' =>
            ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
            'firebase.enabled' => true, 'firebase.deliver_immediately' => false,
            'firebase.project_id' => 'push-test', 'cache.default' => 'array']);
        Http::preventStrayRequests();
        Cache::flush();
        foreach ([
            'CREATE TABLE users (id INTEGER PRIMARY KEY, email TEXT, staff_role TEXT, app_role TEXT, account_status TEXT, deleted_at TEXT, updated_at TEXT)',
            'CREATE TABLE donor_applications (id INTEGER PRIMARY KEY, user_id INTEGER, status TEXT, reviewed_by INTEGER, reviewed_at TEXT, review_note TEXT, updated_at TEXT)',
            'CREATE TABLE firebase_devices (id INTEGER PRIMARY KEY, user_id INTEGER, target_encrypted TEXT)',
            'CREATE TABLE firebase_deliveries (id TEXT PRIMARY KEY, user_id INTEGER, event_key TEXT, channel TEXT, notify INTEGER, attempts INTEGER, next_attempt_at TEXT, delivered_at TEXT, last_error TEXT, created_at TEXT, updated_at TEXT, UNIQUE(user_id,event_key))',
        ] as $sql) DB::statement($sql);
        DB::table('users')->insert([
            ['id'=>1, 'email'=>'user@example.test', 'staff_role'=>null, 'app_role'=>'recipient', 'account_status'=>'active'],
            ['id'=>2, 'email'=>'admin@example.test', 'staff_role'=>'super_admin', 'app_role'=>'recipient', 'account_status'=>'active'],
            ['id'=>3, 'email'=>'staff@example.test', 'staff_role'=>'super_admin', 'app_role'=>'recipient', 'account_status'=>'active'],
        ]);
        DB::table('donor_applications')->insert(['id'=>10, 'user_id'=>1, 'status'=>'pending']);
        $key = openssl_pkey_new(['private_key_bits'=>2048, 'private_key_type'=>OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($key, $private);
        $this->keyFile = tempnam(sys_get_temp_dir(), 'nd-push-test-');
        file_put_contents($this->keyFile, json_encode(['project_id'=>'push-test', 'client_email'=>'test@example.test', 'private_key'=>$private]));
        config(['firebase.credentials'=>$this->keyFile]);
    }
    protected function tearDown(): void
    {
        if (isset($this->keyFile)) unlink($this->keyFile);
        parent::tearDown();
    }
    private function approve(): void
    {
        app(DonorApplicationReviewService::class)->review(DonorApplication::findOrFail(10), User::findOrFail(2), 'approved', null);
    }
    private function device(): void
    {
        DB::table('firebase_devices')->insert(['id'=>1,'user_id'=>1,'target_encrypted'=>Crypt::encryptString('fixture-fid')]);
    }
    private function fakeDelivery(): void
    {
        Http::fake(['oauth2.googleapis.com/*'=>Http::response(['access_token'=>'fixture-token']),
            'firestore.googleapis.com/*'=>Http::response(['name'=>'signal']),
            'fcm.googleapis.com/*'=>Http::response(['name'=>'sent'])]);
    }
    public function test_approval_queues_one_owner_event_and_duplicate_review_is_rejected(): void
    {
        $this->approve();
        $this->assertDatabaseCount('firebase_deliveries', 1);
        $this->assertDatabaseHas('firebase_deliveries', ['user_id'=>1,'event_key'=>'donor-approved:10','notify'=>1]);
        $this->assertDatabaseHas('users',['id'=>1,'app_role'=>'donor']);
        $this->expectException(HttpException::class);
        $this->approve();
    }
    public function test_rejection_never_emits_approval_push(): void
    {
        app(DonorApplicationReviewService::class)->review(DonorApplication::findOrFail(10), User::findOrFail(2), 'rejected', 'Identitas perlu diperbaiki.');
        $this->assertDatabaseCount('firebase_deliveries', 0);
    }
    public function test_rolled_back_approval_does_not_leave_a_push(): void
    {
        try { DB::transaction(function () { $this->approve(); throw new \RuntimeException('rollback'); }); }
        catch (\RuntimeException) {}
        $this->assertDatabaseCount('firebase_deliveries', 0);
        $this->assertDatabaseHas('donor_applications',['id'=>10,'status'=>'pending']);
    }
    public function test_approval_fcm_has_correct_type_account_sound_and_channel(): void
    {
        $this->device(); $this->fakeDelivery(); $this->approve();
        $row=DB::table('firebase_deliveries')->sole();
        app(FirebaseRelay::class)->deliver($row->id);
        $this->assertNull(DB::table('firebase_deliveries')->where('id', $row->id)->value('last_error'));
        Http::assertSent(fn ($r) => str_contains($r->url(), 'fcm.googleapis.com')
            && $r['message']['data']['type']==='donor_approved'
            && $r['message']['data']['account_id']==='1'
            && $r['message']['android']['notification']['channel_id']==='nasi_darurat_messages_v1'
            && $r['message']['android']['notification']['sound']==='default'
            && $r['message']['fid']==='fixture-fid');
        $this->assertNotNull(DB::table('firebase_deliveries')->value('delivered_at'));
    }
    public function test_admin_chat_push_remains_separate_and_does_not_expose_chat_content(): void
    {
        $this->device(); $this->fakeDelivery();
        app(FirebaseRelay::class)->record(1,2,'recipient','support:88');
        $row=DB::table('firebase_deliveries')->where('user_id',1)->sole();
        app(FirebaseRelay::class)->deliver($row->id);
        $this->assertNull(DB::table('firebase_deliveries')->where('id', $row->id)->value('last_error'));
        Http::assertSent(fn ($r) => str_contains($r->url(), 'fcm.googleapis.com')
            && $r['message']['data']['kind']==='chat' && !isset($r['message']['data']['type'])
            && $r['message']['notification']['title']==='Pesan baru dari Admin Nasi Darurat'
            && !isset($r['message']['data']['body']));
        $this->assertDatabaseHas('firebase_deliveries',['user_id'=>2,'notify'=>0]);
    }
    public function test_quota_push_targets_admin_and_links_to_owner_review(): void
    {
        DB::statement('CREATE TABLE assistance_requests (id INTEGER PRIMARY KEY, user_id INTEGER)');
        DB::table('assistance_requests')->insert(['id' => 44, 'user_id' => 1]);
        DB::table('firebase_devices')->insert(['id' => 2, 'user_id' => 2, 'target_encrypted' => Crypt::encryptString('admin-fid')]);
        $this->fakeDelivery();
        app(FirebaseRelay::class)->record(2, 1, 'recipient', 'quota-review:2026-12-01:44', true, true);
        $row = DB::table('firebase_deliveries')->sole();
        app(FirebaseRelay::class)->deliver($row->id);
        $this->assertNull(DB::table('firebase_deliveries')->value('last_error'));
        Http::assertSent(fn ($r) => str_contains($r->url(), 'fcm.googleapis.com')
            && $r['message']['data']['kind'] === 'quota_review'
            && $r['message']['data']['account_id'] === '2'
            && str_contains($r['message']['data']['url'], 'tinjau-batas-permintaan?user=1')
            && $r['message']['fid'] === 'admin-fid');
    }
    public function test_chat_preference_mutes_admin_push_but_preserves_realtime_and_recipient_notifications(): void
    {
        DB::statement('CREATE TABLE admin_notification_preferences (user_id INTEGER, incoming_message INTEGER)');
        DB::table('admin_notification_preferences')->insert(['user_id' => 2, 'incoming_message' => 0]);
        app(FirebaseRelay::class)->record(1, 1, 'recipient', 'support:98');
        $this->assertDatabaseHas('firebase_deliveries', ['user_id' => 2, 'event_key' => 'support:98', 'notify' => 0]);
        $this->assertDatabaseHas('firebase_deliveries', ['user_id' => 3, 'event_key' => 'support:98', 'notify' => 1]);
        app(FirebaseRelay::class)->record(1, 2, 'recipient', 'support:99');
        $this->assertDatabaseHas('firebase_deliveries', ['user_id' => 1, 'event_key' => 'support:99', 'notify' => 1]);
    }

    public function test_queued_chat_rechecks_preference_at_delivery_time(): void
    {
        DB::statement('CREATE TABLE admin_notification_preferences (user_id INTEGER, incoming_message INTEGER)');
        app(FirebaseRelay::class)->record(1, 1, 'recipient', 'support:100');
        DB::table('firebase_devices')->insert(['id' => 2, 'user_id' => 2, 'target_encrypted' => Crypt::encryptString('admin-fid')]);
        DB::table('admin_notification_preferences')->insert(['user_id' => 2, 'incoming_message' => 0]);
        $this->fakeDelivery();
        $row = DB::table('firebase_deliveries')->where('user_id', 2)->sole();
        app(FirebaseRelay::class)->deliver($row->id);
        Http::assertNotSent(fn ($r) => str_contains($r->url(), 'fcm.googleapis.com'));
        $this->assertNotNull(DB::table('firebase_deliveries')->where('id', $row->id)->value('delivered_at'));
    }
    public function test_event_waits_for_device_registration_instead_of_being_lost(): void
    {
        $this->fakeDelivery(); $this->approve();
        $row=DB::table('firebase_deliveries')->sole();
        app(FirebaseRelay::class)->deliver($row->id);
        $this->assertDatabaseHas('firebase_deliveries',['id'=>$row->id,'delivered_at'=>null,'attempts'=>1]);
        $this->device();
        app(FirebaseRelay::class)->deliver($row->id);
        $this->assertNotNull(DB::table('firebase_deliveries')->value('delivered_at'));
    }
}