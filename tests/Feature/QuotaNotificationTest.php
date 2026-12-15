<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageDistributions;
use App\Filament\Resources\AssistanceRequestResource;
use App\Models\AssistanceRequest;
use App\Models\User;
use App\Services\AssistanceQuota;
use App\Services\AssistanceReviewService;
use App\Services\DistributionService;
use App\Support\OperationalAlerts;
use App\Support\QuotaReviewAlerts;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class QuotaNotificationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // A separate in-memory connection: never migrate or write the team database.
        config(['database.default' => 'quota_review_test',
            'database.connections.quota_review_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
            'firebase.enabled' => false]);
        foreach ([
            'CREATE TABLE users (id INTEGER PRIMARY KEY, email TEXT, staff_role TEXT, app_role TEXT, account_status TEXT, deleted_at TEXT)',
            'CREATE TABLE profiles (user_id INTEGER, full_name TEXT, phone TEXT)',
            'CREATE TABLE identity_documents (user_id INTEGER, nik TEXT)',
            'CREATE TABLE assistance_policy (id INTEGER PRIMARY KEY, monthly_request_limit INTEGER, max_request_cost REAL)',
            'CREATE TABLE assistance_requests (id INTEGER PRIMARY KEY, user_id INTEGER, assistance_type TEXT, need_description TEXT, reason TEXT, delivery_address TEXT, requested_amount REAL, status TEXT, quota_month TEXT, cancelled_at TEXT, deleted_at TEXT, created_at TEXT, updated_at TEXT)',
            'CREATE TABLE assistance_reviews (id INTEGER PRIMARY KEY, request_id INTEGER, review_type TEXT, decision TEXT, exception_month TEXT, is_current INTEGER, approved_budget REAL, reviewed_by INTEGER, review_note TEXT, reviewed_at TEXT, created_at TEXT, updated_at TEXT)',
            'CREATE TABLE notifications (id INTEGER PRIMARY KEY, user_id INTEGER, type TEXT, title TEXT, body TEXT, data TEXT, read_at TEXT, created_at TEXT, updated_at TEXT)',
        ] as $sql) {
            DB::statement($sql);
        }
        DB::table('users')->insert([
            ['id' => 1, 'email' => 'recipient@example.test', 'staff_role' => null, 'app_role' => 'recipient', 'account_status' => 'active'],
            ['id' => 2, 'email' => 'admin@example.test', 'staff_role' => 'super_admin', 'app_role' => 'recipient', 'account_status' => 'active'],
        ]);
        DB::table('assistance_policy')->insert(['id' => 1, 'monthly_request_limit' => 3, 'max_request_cost' => 30000]);
        $month = now('Asia/Jakarta')->startOfMonth()->toDateString();
        for ($id = 1; $id <= 4; $id++) {
            DB::table('assistance_requests')->insert(['id' => $id, 'user_id' => 1, 'assistance_type' => 'money',
                'need_description' => 'Obat mendesak', 'reason' => 'Memerlukan obat hari ini', 'requested_amount' => 15000,
                'status' => $id <= 3 ? 'completed' : 'pending', 'quota_month' => $id <= 3 ? $month : null,
                'created_at' => now()->toDateTimeString(), 'updated_at' => now()->toDateTimeString()]);
        }
        DB::statement('CREATE TABLE firebase_deliveries (id TEXT PRIMARY KEY, user_id INTEGER, event_key TEXT, channel TEXT, notify INTEGER, attempts INTEGER, created_at TEXT, updated_at TEXT, UNIQUE(user_id,event_key))');
        DB::statement('CREATE TABLE admin_notification_preferences (user_id INTEGER, assistance_request INTEGER)');
        foreach (['aid_category', 'recipient_name', 'contact_phone', 'fulfillment_method', 'requested_provider', 'recipient_payment_channel', 'recipient_payment_provider', 'recipient_account_number', 'recipient_account_name', 'latitude', 'longitude'] as $column) {
            DB::statement('ALTER TABLE assistance_requests ADD COLUMN '.$column.' TEXT');
        }
        config(['firebase.enabled' => true, 'firebase.deliver_immediately' => false]);
        $this->actingAs(User::findOrFail(2));
    }

    public function test_extra_request_alert_is_deduplicated_persistent_and_links_to_owner_review(): void
    {
        $alerts = app(QuotaReviewAlerts::class);
        $alerts->syncForUser(1);
        $alerts->syncForUser(1);
        $this->assertDatabaseCount('notifications', 1);
        $this->assertDatabaseCount('firebase_deliveries', 1);
        $this->assertDatabaseHas('firebase_deliveries', ['user_id' => 2, 'notify' => 1]);
        $items = $alerts->forAdmin(User::findOrFail(2));
        $this->assertCount(1, $items);
        $this->assertSame(4, $items[0]['request_id']);
        $this->assertStringContainsString('user=1', $items[0]['url']);
        $this->postJson('/admin/notifikasi-kuota/periksa')->assertOk()->assertJsonPath('unread', 1);
        $this->postJson('/admin/notifikasi-kuota/'.$items[0]['id'].'/baca')->assertOk();
        $this->assertEmpty($alerts->forAdmin(User::findOrFail(2)));
        $this->assertSame('pending', AssistanceRequest::findOrFail(4)->status);
        $this->assertDatabaseCount('assistance_reviews', 0);
    }

    public function test_saved_staples_limits_apply_to_mobile_landing_and_review(): void
    {
        (require database_path('migrations/2026_12_15_000001_add_sembako_limits_to_assistance_policy.php'))->up();
        DB::table('assistance_policy')->update(['sembako_monthly_request_limit' => 1, 'sembako_max_request_cost' => 80000]);
        DB::table('assistance_requests')->whereIn('id', [1, 4])->update(['assistance_type' => 'staples']);

        $this->get('/')->assertOk()->assertSeeInOrder(['3 kali', 'Rp30.000', 'Sembako', '1 kali', 'Rp80.000']);
        Sanctum::actingAs(User::findOrFail(1));
        $this->getJson('/api/assistance-policy')->assertOk()->assertJsonPath('data.staples_monthly_limit', 1)
            ->assertJsonPath('data.staples_max_cost', 80000)->assertJsonPath('data.monthly_request_limit', 3);
        $this->assertCount(1, OperationalAlerts::quotaUsers());
        $this->assertTrue(app(QuotaReviewAlerts::class)->waiting(1)->where('ar.id', 4)->exists());
        $review = app(AssistanceReviewService::class)->review(AssistanceRequest::findOrFail(4), User::findOrFail(2),
            'quota_exception', 'approved', null, 'Kebutuhan tambahan telah diverifikasi.');
        $this->assertSame('80000.00', $review->approved_budget);
    }

    public function test_staples_have_two_separate_slots_and_do_not_trigger_cash_exceptions(): void
    {
        DB::table('assistance_requests')->where('id', 4)->delete();
        Sanctum::actingAs(User::findOrFail(1));
        $this->getJson('/api/assistance-policy')->assertOk()->assertJsonPath('data.staples_monthly_limit', 2)
            ->assertJsonPath('data.staples_max_cost', 100000)->assertJsonPath('data.monthly_request_limit', 3);
        $payload = ['assistance_type' => 'staples', 'aid_category' => 'staples', 'need_description' => 'Beras',
            'reason' => 'Makan', 'recipient_name' => 'Penerima Uji', 'contact_phone' => '0800000000',
            'fulfillment_method' => 'ranger', 'delivery_address' => 'Alamat uji'];
        $id = $this->postJson('/api/assistance-requests', $payload)->assertCreated()->json('id');
        $this->postJson('/api/assistance-requests', $payload)->assertCreated();
        $this->postJson('/api/assistance-requests', $payload)->assertCreated()->assertJsonPath('status', 'pending');
        $this->assertDatabaseCount('notifications', 0);
        $this->assertEmpty(\App\Support\OperationalAlerts::quotaUsers());
        DB::table('assistance_requests')->where('id', $id)->update(['status' => 'cancelled', 'cancelled_at' => now()]);
        $this->postJson('/api/assistance-requests', $payload)->assertCreated();
    }

    public function test_third_staples_request_is_queued_and_notifies_admin_without_using_money_quota(): void
    {
        DB::table('assistance_requests')->whereIn('id', [1, 2])->update(['assistance_type' => 'staples']);
        Sanctum::actingAs(User::findOrFail(1));
        $id = $this->postJson('/api/assistance-requests', [
            'assistance_type' => 'staples', 'aid_category' => 'staples', 'need_description' => 'Beras tambahan',
            'reason' => 'Keperluan mendesak', 'recipient_name' => 'Penerima Uji', 'contact_phone' => '081234567890',
            'fulfillment_method' => 'external_delivery', 'requested_provider' => 'Biteship', 'delivery_address' => 'Alamat penerima uji',
        ])->assertCreated()->assertJsonPath('status', 'pending')->json('id');
        $this->assertSame(2, app(AssistanceQuota::class)->reserved(1, type: 'staples'));
        $this->assertSame(1, app(AssistanceQuota::class)->reserved(1));
        $this->assertDatabaseHas('notifications', ['user_id' => 2, 'type' => QuotaReviewAlerts::TYPE]);
        $this->assertStringContainsString('Sembako setelah batas 2 kali per bulan', DB::table('notifications')->value('body'));
        app(QuotaReviewAlerts::class)->syncForUser(1);
        $this->assertDatabaseCount('notifications', 1);
        $this->assertSame($id, app(QuotaReviewAlerts::class)->forAdmin(User::findOrFail(2))[0]['request_id']);
        $this->assertCount(1, OperationalAlerts::quotaUsers());
        $this->actingAs(User::findOrFail(2));
        $page = new \App\Filament\Pages\ReviewQuotaLimit();
        $page->mount();
        $data = $page->vm();
        $this->assertSame(2, $data['limit']);
        $this->assertSame(2, $data['used']);
        $this->assertSame('Sembako', $data['quota_type']);
        $this->assertSame($id, $data['target']['id']);
        $service = app(AssistanceReviewService::class);
        $review = $service->review(AssistanceRequest::findOrFail($id), User::findOrFail(2), 'quota_exception', 'approved', null, 'Kebutuhan mendesak telah diverifikasi.');
        $this->assertSame('100000.00', $review->approved_budget);
        $this->assertSame('approved', AssistanceRequest::findOrFail($id)->status);
        $this->assertEmpty(app(QuotaReviewAlerts::class)->forAdmin(User::findOrFail(2)));
        $this->assertSame(2, app(AssistanceQuota::class)->reserved(1, type: 'staples'));
        // Approval is specific to this request; it does not raise the monthly policy.
        $this->assertSame(2, \App\Models\AssistancePolicy::STAPLES_LIMIT);
    }

    public function test_extra_staples_can_be_rejected_without_changing_regular_quota(): void
    {
        DB::table('assistance_requests')->whereIn('id', [1, 2, 4])->update(['assistance_type' => 'staples']);
        $review = app(AssistanceReviewService::class)->review(AssistanceRequest::findOrFail(4), User::findOrFail(2),
            'quota_exception', 'rejected', null, 'Belum memenuhi alasan bantuan tambahan.');
        $this->assertSame('rejected', $review->decision);
        $this->assertSame('rejected', AssistanceRequest::findOrFail(4)->status);
        $this->assertSame(2, app(AssistanceQuota::class)->reserved(1, type: 'staples'));
    }
    public function test_staples_cannot_consume_the_shared_medicine_and_meal_limit(): void
    {
        DB::table('assistance_requests')->whereIn('id', [1, 2])->update(['assistance_type' => 'staples']);
        $this->assertSame(1, app(AssistanceQuota::class)->reserved(1));
        $this->assertSame(2, app(AssistanceQuota::class)->reserved(1, type: 'staples'));
        $this->assertEmpty(\App\Support\OperationalAlerts::quotaUsers());
        Sanctum::actingAs(User::findOrFail(1));
        $payload = ['assistance_type' => 'money', 'aid_category' => 'medicine', 'need_description' => 'Obat',
            'reason' => 'Uji batas', 'recipient_name' => 'Penerima Uji', 'contact_phone' => '0800000000',
            'fulfillment_method' => 'transfer', 'recipient_payment_channel' => 'bank_transfer',
            'recipient_payment_provider' => 'BNI', 'recipient_account_number' => '1234567890',
            'recipient_account_name' => 'Penerima Uji'];
        $this->postJson('/api/assistance-requests', $payload + ['requested_amount' => 30001])
            ->assertUnprocessable()->assertJsonValidationErrors('requested_amount');
        $this->postJson('/api/assistance-requests', $payload + ['requested_amount' => 30000])->assertCreated();
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_actual_api_submission_after_three_used_slots_creates_admin_alert(): void
    {
        DB::table('assistance_requests')->where('id', 4)->delete();
        Sanctum::actingAs(User::findOrFail(1));
        $id = $this->postJson('/api/assistance-requests', [
            'assistance_type' => 'money', 'need_description' => 'Obat darurat', 'reason' => 'Membutuhkan obat',
            'recipient_name' => 'Penerima Uji', 'contact_phone' => '08123456789', 'fulfillment_method' => 'transfer',
            'requested_amount' => 15000, 'recipient_payment_channel' => 'bank_transfer', 'recipient_payment_provider' => 'BNI',
            'recipient_account_number' => '1234567890', 'recipient_account_name' => 'Penerima Uji',
        ])->assertCreated()->assertJsonPath('status', 'pending')->json('id');
        $this->assertDatabaseCount('notifications', 1);
        $data = json_decode(DB::table('notifications')->value('data'), true);
        $this->assertSame((int) $id, $data['request_id']);
    }

    public function test_third_normal_approval_alerts_for_an_already_waiting_extra_request(): void
    {
        DB::table('assistance_requests')->where('id', 3)->update(['quota_month' => null, 'status' => 'pending']);
        app(AssistanceReviewService::class)->review(AssistanceRequest::findOrFail(3), User::findOrFail(2), 'normal', 'approved', 15000, null);
        $this->assertCount(1, app(QuotaReviewAlerts::class)->forAdmin(User::findOrFail(2)));
        $data = json_decode(DB::table('notifications')->where('type', QuotaReviewAlerts::TYPE)->value('data'), true);
        $this->assertSame(4, $data['request_id']);
    }

    public function test_below_limit_and_cancelled_requests_do_not_raise_alerts(): void
    {
        DB::table('assistance_requests')->where('id', 3)->delete();
        app(QuotaReviewAlerts::class)->syncForUser(1);
        $this->assertDatabaseCount('notifications', 0);
        DB::table('assistance_policy')->update(['monthly_request_limit' => 2]);
        DB::table('assistance_requests')->where('id', 4)->update(['status' => 'cancelled', 'cancelled_at' => now()]);
        app(QuotaReviewAlerts::class)->syncForUser(1);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_preference_is_respected_and_alerts_disappear_when_request_is_resolved(): void
    {
        DB::table('admin_notification_preferences')->insert(['user_id' => 2, 'assistance_request' => 0]);
        $alerts = app(QuotaReviewAlerts::class);
        $alerts->syncForUser(1);
        $this->assertDatabaseCount('notifications', 0);
        DB::table('admin_notification_preferences')->update(['assistance_request' => 1]);
        $alerts->syncForUser(1);
        $this->assertCount(1, $alerts->forAdmin(User::findOrFail(2)));
        DB::table('assistance_requests')->where('id', 4)->update(['status' => 'rejected']);
        $this->assertEmpty($alerts->forAdmin(User::findOrFail(2)));
    }

    public function test_user_cannot_read_admin_notifications_and_other_admin_cannot_mark_them_read(): void
    {
        app(QuotaReviewAlerts::class)->syncForUser(1);
        $id = DB::table('notifications')->value('id');
        $this->actingAs(User::findOrFail(1));
        $this->postJson('/admin/notifikasi-kuota/periksa')->assertForbidden();
        $this->postJson('/admin/notifikasi-kuota/'.$id.'/baca')->assertForbidden();
        DB::table('users')->insert(['id' => 3, 'email' => 'other-admin@example.test', 'staff_role' => 'super_admin', 'app_role' => 'recipient', 'account_status' => 'active']);
        $this->actingAs(User::findOrFail(3));
        $this->postJson('/admin/notifikasi-kuota/'.$id.'/baca')->assertOk();
        $this->assertNull(DB::table('notifications')->where('id', $id)->value('read_at'));
    }

    public function test_old_month_alert_is_not_shown_after_month_rollover(): void
    {
        $alerts = app(QuotaReviewAlerts::class);
        $alerts->syncForUser(1);
        $this->assertCount(1, $alerts->forAdmin(User::findOrFail(2)));
        Carbon::setTestNow(OperationalAlerts::now()->addMonthNoOverflow());
        try {
            $alerts->syncForUser(1);
            $this->assertEmpty($alerts->forAdmin(User::findOrFail(2)));
            $this->assertDatabaseCount('notifications', 1);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_regular_api_request_can_go_straight_to_distribution_without_review_action(): void
    {
        DB::table('assistance_requests')->delete();
        DB::statement('ALTER TABLE assistance_requests ADD COLUMN processing_started_at TEXT');
        DB::statement('CREATE TABLE distributions (id INTEGER PRIMARY KEY,request_id INTEGER UNIQUE,review_id INTEGER,operator_id INTEGER,assistance_amount REAL,shipping_fee REAL,transfer_fee REAL,status TEXT,created_at TEXT,updated_at TEXT)');
        Sanctum::actingAs(User::findOrFail(1));
        $id = $this->postJson('/api/assistance-requests', [
            'assistance_type' => 'money', 'need_description' => 'Makan hari ini', 'reason' => 'Kebutuhan makan',
            'recipient_name' => 'Penerima Uji', 'contact_phone' => '08123456789', 'fulfillment_method' => 'transfer',
            'requested_amount' => 15000, 'recipient_payment_channel' => 'bank_transfer', 'recipient_payment_provider' => 'BNI',
            'recipient_account_number' => '1234567890', 'recipient_account_name' => 'Penerima Uji',
        ])->assertCreated()->json('id');
        $this->assertDatabaseCount('assistance_reviews', 0);
        $this->actingAs(User::findOrFail(2));
        \Livewire\Livewire::test(\App\Livewire\AssistanceRequestsTable::class)->assertCanSeeTableRecords([AssistanceRequest::findOrFail($id)]);
        $distribution = app(DistributionService::class)->create(User::findOrFail(2), ['request_id' => $id, 'assistance_amount' => 15000]);
        $this->assertSame('preparing', $distribution->status);
        $this->assertDatabaseHas('assistance_requests', ['id' => $id, 'status' => 'processing']);
        $this->assertDatabaseCount('assistance_reviews', 1);
        $this->assertSame(1, app(AssistanceQuota::class)->used(1));
        $this->assertDatabaseMissing('notifications', ['type' => 'assistance.review']);
    }

    public function test_custom_limit_and_distribution_has_no_separate_request_button(): void
    {
        DB::table('assistance_policy')->update(['monthly_request_limit' => 2]);
        DB::table('assistance_requests')->where('id', 3)->delete();
        app(QuotaReviewAlerts::class)->syncForUser(1);
        $this->assertStringContainsString('2 kali per bulan', DB::table('notifications')->value('body'));
        $method = new \ReflectionMethod(ManageDistributions::class, 'getHeaderActions');
        $action = collect($method->invoke(new ManageDistributions))->first(fn ($a) => $a->getName() === 'requests');
        $this->assertNull($action);
    }
}
