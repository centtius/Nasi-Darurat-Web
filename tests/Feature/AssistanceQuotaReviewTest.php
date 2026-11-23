<?php

namespace Tests\Feature;

use App\Models\AssistanceRequest;
use App\Models\User;
use App\Services\AssistanceQuota;
use App\Services\AssistanceReviewService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AssistanceQuotaReviewTest extends TestCase
{
    use DatabaseTransactions;

    private function requestFor(User $user, string $description): int
    {
        Sanctum::actingAs($user);

        return $this->postJson('/api/assistance-requests', [
            'assistance_type' => 'money',
            'need_description' => $description,
            'reason' => 'Kebutuhan mendesak',
            'recipient_name' => 'Penerima Uji',
            'contact_phone' => '0800000000',
            'fulfillment_method' => 'transfer',
            'requested_amount' => 30000,
            'recipient_payment_channel' => 'bank_transfer',
            'recipient_payment_provider' => 'Bank Uji',
            'recipient_account_number' => '00000000',
            'recipient_account_name' => 'Penerima Uji',
        ])->assertCreated()->json('id');
    }

    private function consumeMonthlyQuota(User $user, int $count = 3): void
    {
        $ids = [];
        for ($i = 1; $i <= $count; $i++) {
            $ids[] = $this->requestFor($user, "Kuota terpakai {$i}");
        }

        $month = Carbon::now('Asia/Jakarta')->startOfMonth();
        DB::table('assistance_requests')->whereIn('id', $ids)->update([
            'status' => 'processing',
            'processing_started_at' => Carbon::now('Asia/Jakarta')->toIso8601String(),
            'quota_month' => $month->toDateString(),
        ]);
    }

    public function test_mobile_api_cannot_review_an_over_quota_request(): void
    {
        $recipient = User::factory()->create();
        $this->consumeMonthlyQuota($recipient);
        $requestId = $this->requestFor($recipient, 'Permintaan tambahan');
        Sanctum::actingAs($recipient);

        $this->postJson("/api/assistance-requests/{$requestId}/reviews", [
            'decision' => 'approved',
            'approved_budget' => 30000,
        ])->assertNotFound();
    }

    public function test_super_admin_can_review_a_quota_exception_from_the_admin_workflow(): void
    {
        $recipient = User::factory()->create();
        $this->consumeMonthlyQuota($recipient);
        $requestId = $this->requestFor($recipient, 'Permintaan tambahan untuk Super Admin');
        $admin = User::factory()->create();
        $admin->forceFill(['staff_role' => 'super_admin'])->save();

        $review = app(AssistanceReviewService::class)->review(
            AssistanceRequest::findOrFail($requestId),
            $admin,
            'quota_exception',
            'approved',
            null,
            'Kebutuhan darurat terverifikasi.',
        );

        $this->assertSame('quota_exception', $review->review_type);
        $this->assertSame('approved', $review->decision);
        $this->assertDatabaseHas('assistance_requests', ['id' => $requestId, 'status' => 'approved']);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $recipient->id,
            'type' => 'assistance.quota_exception',
        ]);
    }

    public function test_super_admin_can_review_regular_requests_and_normal_approvals_reserve_quota(): void
    {
        $recipient = User::factory()->create();
        $requestId = $this->requestFor($recipient, 'Permintaan reguler');
        $admin = User::factory()->create();
        $admin->forceFill(['staff_role' => 'super_admin'])->save();

        $review = app(AssistanceReviewService::class)->review(
            AssistanceRequest::findOrFail($requestId),
            $admin,
            'normal',
            'approved',
            30000,
            null,
        );

        $this->assertSame('normal', $review->review_type);
        $this->assertSame('approved', $review->decision);
        $this->assertSame(1, DB::table('assistance_reviews')->where('request_id', $requestId)->where('is_current', true)->count());
        $this->assertSame(1, app(AssistanceQuota::class)->reserved($recipient->id));
    }
}
