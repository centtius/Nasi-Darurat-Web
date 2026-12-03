<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageDistributions;
use App\Filament\Pages\ManageUsers;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\ReviewQuotaLimit;
use App\Models\AssistanceRequest;
use App\Models\User;
use App\Services\AssistanceReviewService;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class QuotaReviewEntryTest extends TestCase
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
        ] as $sql) DB::statement($sql);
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
        $this->actingAs(User::findOrFail(2));
    }

    public function test_user_management_button_opens_the_existing_quota_review(): void
    {
        $method = new \ReflectionMethod(ManageUsers::class, 'getHeaderActions');
        $actions = $method->invoke(new ManageUsers());
        $action = collect($actions)->first(fn ($action) => $action->getName() === 'reviewAssistance');
        $this->assertNotNull($action);
        $this->assertSame('Tinjau Bantuan Pengguna', $action->getLabel());
        $this->assertSame(ReviewQuotaLimit::getUrl(), $action->getUrl());
    }

    public function test_distribution_page_no_longer_has_the_review_button(): void
    {
        $method = new \ReflectionMethod(ManageDistributions::class, 'getHeaderActions');
        $actions = $method->invoke(new ManageDistributions());
        $this->assertNull(collect($actions)->first(fn ($action) => $action->getName() === 'reviewAssistance'));
    }

    public function test_quota_review_returns_to_dashboard(): void
    {
        $this->assertSame(Dashboard::getUrl(), (new ReviewQuotaLimit())->dashboardUrl());
    }
    public function test_review_displays_the_fourth_request_reason_and_quota(): void
    {
        $page = new ReviewQuotaLimit();
        $page->mount();
        $data = $page->vm();
        $this->assertSame(3, $data['used']);
        $this->assertSame(4, $data['target']['id']);
        $this->assertSame('Memerlukan obat hari ini', $data['target']['reason']);
        $this->assertSame('Obat mendesak', $data['target']['need']);
    }

    public function test_urgent_exception_uses_requested_amount_and_cannot_be_decided_twice(): void
    {
        $service = app(AssistanceReviewService::class);
        $request = AssistanceRequest::findOrFail(4);
        $actor = User::findOrFail(2);
        $review = $service->review($request, $actor, 'quota_exception', 'approved', null, 'Kebutuhan obat mendesak terverifikasi.');
        $this->assertSame('15000.00', $review->approved_budget);
        $this->assertSame('approved', $request->fresh()->status);
        $this->assertDatabaseHas('notifications', ['user_id' => 1, 'type' => 'assistance.quota_exception']);
        $this->expectException(HttpException::class);
        $service->review($request, $actor, 'quota_exception', 'rejected', null, 'Keputusan kedua');
    }

    public function test_non_urgent_exception_can_be_rejected_with_reason(): void
    {
        app(AssistanceReviewService::class)->review(AssistanceRequest::findOrFail(4), User::findOrFail(2),
            'quota_exception', 'rejected', null, 'Kebutuhan tidak mendesak setelah verifikasi.');
        $this->assertDatabaseHas('assistance_requests', ['id' => 4, 'status' => 'rejected']);
        $this->assertDatabaseHas('assistance_reviews', ['request_id' => 4, 'decision' => 'rejected',
            'review_note' => 'Kebutuhan tidak mendesak setelah verifikasi.']);
    }

    public function test_recipient_cannot_open_admin_review(): void
    {
        $this->actingAs(User::findOrFail(1));
        $this->expectException(HttpException::class);
        (new ReviewQuotaLimit())->mount();
    }
}