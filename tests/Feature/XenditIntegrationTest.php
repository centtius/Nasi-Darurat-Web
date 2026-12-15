<?php

namespace Tests\Feature;

use App\Models\Donation;
use App\Models\User;
use App\Support\ReportData;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class XenditIntegrationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('testing', app()->environment());
        $this->assertSame('pgsql', DB::getDriverName());
        Http::preventStrayRequests();
        config(['services.xendit.secret_key' => 'test-only-key', 'services.xendit.webhook_token' => 'test-only-callback', 'services.xendit.base_url' => 'https://api.xendit.co']);
    }

    private function donor(): array
    {
        $admin = User::factory()->create();
        $admin->forceFill(['staff_role' => 'super_admin'])->save();
        $donor = User::factory()->create(['app_role' => 'donor']);
        DB::table('donor_applications')->insert(['user_id' => $donor->id, 'status' => 'approved', 'submitted_at' => now(), 'reviewed_by' => $admin->id, 'reviewed_at' => now(), 'created_at' => now(), 'updated_at' => now()]);

        return [$donor, $admin];
    }

    private function report(): ReportData
    {
        return new ReportData(CarbonImmutable::parse('2020-01-01', ReportData::TZ), CarbonImmutable::parse('2030-12-31', ReportData::TZ));
    }

    public function test_invoice_callback_and_report_work_together_without_real_payments(): void
    {
        [$donor] = $this->donor();
        $expiry = now()->addDay()->utc()->startOfSecond();
        Http::fake(['api.xendit.co/v2/invoices' => Http::response(['id' => 'invoice-test', 'invoice_url' => 'https://checkout-staging.xendit.co/web/test', 'expiry_date' => $expiry->toIso8601String()]),
            'api.xendit.co/v2/invoices/invoice-test' => Http::response([], 503)]);
        Sanctum::actingAs($donor);
        $id = $this->postJson('/api/donations/money', ['amount' => 30000])->assertCreated()->assertJsonPath('invoice_url', 'https://checkout-staging.xendit.co/web/test')->json('donation_id');
        $this->getJson('/api/donations/summary')->assertOk()->assertJsonPath('pending_count', 1)->assertJsonPath('pending_total', 30000);
        $donation = Donation::findOrFail($id);
        $this->assertTrue($expiry->equalTo($donation->expires_at));
        $this->getJson('/api/donations/'.$id)->assertOk()->assertJsonPath('status', 'awaiting_payment');
        $before = $this->report()->summary();
        $paid = now()->utc()->startOfSecond();
        $payload = ['external_id' => $donation->order_id, 'status' => 'PAID', 'paid_amount' => 30000, 'payment_channel' => 'QRIS', 'paid_at' => $paid->toIso8601String()];
        $this->postJson('/api/webhook/xendit', $payload)->assertUnauthorized();
        $this->withHeader('x-callback-token', 'test-only-callback')->postJson('/api/webhook/xendit', $payload)->assertOk();
        $this->withHeader('x-callback-token', 'test-only-callback')->postJson('/api/webhook/xendit', $payload)->assertOk();
        $this->assertSame('confirmed', $donation->fresh()->status);
        $this->assertTrue($paid->equalTo($donation->fresh()->paid_at));
        $this->assertNull($donation->fresh()->reviewed_at);
        $after = $this->report()->summary();
        $this->assertSame($before['income'] + 30000, $after['income']);
        $this->assertSame($before['donations'] + 1, $after['donations']);
        $this->assertTrue($this->report()->donationRows()->get()->contains('id', $id));
        Http::assertSentCount(2);
    }

    public function test_missed_callback_reconciles_once_from_an_authenticated_lookup(): void
    {
        [$donor] = $this->donor();
        $d = Donation::create(['donor_id' => $donor->id, 'type' => 'money', 'gateway' => 'xendit',
            'amount' => 50000, 'order_id' => 'DON-sync', 'gateway_transaction_id' => 'inv-sync',
            'status' => 'awaiting_payment', 'invoice_url' => 'https://checkout.xendit.co/test']);
        $p = ['id' => 'inv-sync', 'external_id' => 'DON-sync', 'status' => 'SETTLED',
            'currency' => 'IDR', 'amount' => 50000, 'paid_amount' => 50000, 'paid_at' => now()->toIso8601String()];
        Http::fake(['api.xendit.co/v2/invoices/inv-sync' => Http::response($p)]);
        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/donations/'.$d->id)->assertNotFound();
        Http::assertNothingSent();
        Sanctum::actingAs($donor);
        $this->getJson('/api/donations/'.$d->id)->assertOk()->assertJsonPath('status', 'confirmed')->assertJsonPath('invoice_url', null);
        $this->getJson('/api/donations')->assertOk()->assertJsonPath('data.0.status', 'confirmed');
        $this->withHeader('x-callback-token', 'test-only-callback')->postJson('/api/webhooks/xendit', $p)->assertOk();
        $this->getJson('/api/donations/summary')->assertJsonPath('confirmed_count', 1);
        Http::assertSentCount(1);
    }

    public function test_history_does_not_confirm_mismatched_payments_and_recovers_expiry(): void
    {
        [$donor] = $this->donor();
        Sanctum::actingAs($donor);
        $d = Donation::create(['donor_id' => $donor->id, 'type' => 'money', 'gateway' => 'xendit',
            'amount' => 30000, 'order_id' => 'DON-check', 'gateway_transaction_id' => 'inv-check',
            'status' => 'awaiting_payment', 'invoice_url' => 'https://checkout.xendit.co/test']);
        $p = ['id' => 'inv-check', 'external_id' => 'DON-check', 'status' => 'PAID',
            'currency' => 'IDR', 'amount' => 30000, 'paid_amount' => 30000];
        $sequence = Http::fakeSequence('api.xendit.co/v2/invoices/inv-check');
        foreach (['external_id' => 'other', 'id' => 'other', 'currency' => 'USD', 'amount' => 50000, 'paid_amount' => 5000] as $key => $bad) {
            $sequence->push([...$p, $key => $bad]);
            $this->getJson('/api/donations/'.$d->id)->assertJsonPath('status', 'awaiting_payment');
            $this->travel(12)->seconds();
        }
        $sequence->push([...$p, 'status' => 'EXPIRED', 'paid_amount' => 0]);
        $this->getJson('/api/donations')->assertOk()->assertJsonPath('data.0.status', 'expired');
        $this->assertSame('expired', $d->fresh()->status);
    }

    public function test_scheduler_recovers_payment_without_an_open_app(): void
    {
        [$donor] = $this->donor();
        $d = Donation::create(['donor_id' => $donor->id, 'type' => 'money', 'gateway' => 'xendit',
            'amount' => 30000, 'order_id' => 'DON-auto', 'gateway_transaction_id' => 'inv-auto',
            'status' => 'awaiting_payment', 'invoice_url' => 'https://checkout.xendit.co/test']);
        Http::fake(['api.xendit.co/v2/invoices/inv-auto' => Http::response([
            'id' => 'inv-auto', 'external_id' => 'DON-auto', 'status' => 'PAID',
            'currency' => 'IDR', 'amount' => 30000, 'paid_amount' => 30000,
        ])]);
        $this->artisan('donations:sync')->assertSuccessful();
        $this->artisan('donations:sync')->assertSuccessful();
        Http::assertSentCount(1);
        $this->assertSame('confirmed', $d->fresh()->status);
    }

    public function test_elapsed_invoice_closes_payment_link_and_preserves_gateway_status(): void
    {
        [$donor] = $this->donor();
        $id = DB::table('donations')->insertGetId(['donor_id' => $donor->id, 'gateway' => 'xendit',
            'type' => 'money', 'amount' => 10000, 'status' => 'awaiting_payment', 'gateway_transaction_id' => 'elapsed-test',
            'invoice_url' => 'https://checkout.xendit.co/test', 'expires_at' => now()->subMinute(),
            'created_at' => now(), 'updated_at' => now()]);
        Sanctum::actingAs($donor);
        $this->getJson('/api/donations/'.$id)->assertOk()->assertJsonPath('status', 'awaiting_payment')
            ->assertJsonPath('display_status', 'payment_window_closed')->assertJsonPath('invoice_url', null);
        $this->getJson('/api/donations')->assertOk()->assertJsonPath('data.0.display_status', 'payment_window_closed');
        $this->getJson('/api/donations/summary')->assertOk()->assertJsonPath('pending_count', 0)->assertJsonPath('pending_total', 0);
        $this->assertDatabaseHas('donations', ['id' => $id, 'status' => 'awaiting_payment']);
    }

    public function test_only_recognized_invoice_links_reach_the_app(): void
    {
        [$donor] = $this->donor();
        Sanctum::actingAs($donor);
        Http::fake(['api.xendit.co/v2/invoices' => Http::response([
            'id' => 'wrong-link', 'invoice_url' => 'https://example.test/pay',
        ])]);
        $this->postJson('/api/donations/money', ['amount' => 30000])->assertStatus(502)->assertJsonMissingPath('invoice_url');
        $donation = Donation::where('donor_id', $donor->id)->sole();
        $this->assertNull($donation->invoice_url);
        $donation->update(['invoice_url' => 'https://example.test/pay']);
        $this->getJson('/api/donations/'.$donation->id)->assertOk()->assertJsonPath('invoice_url', null);
    }

    public function test_manual_confirmed_history_and_goods_remain_valid(): void
    {
        [$donor, $admin] = $this->donor();
        $at = now()->toIso8601String();
        $destination = DB::table('payment_destinations')->insertGetId(['channel' => 'bank_transfer', 'provider_name' => 'Test Bank', 'account_name' => 'Test', 'account_number' => '0000', 'is_active' => true, 'created_at' => $at, 'updated_at' => $at]);
        $before = $this->report()->summary();
        $manual = DB::table('donations')->insertGetId(['donor_id' => $donor->id, 'payment_destination_id' => $destination, 'type' => 'money', 'amount' => 25000, 'status' => 'confirmed', 'payment_proof_path' => 'test-only/proof.png', 'proof_submitted_at' => $at, 'reviewed_by' => $admin->id, 'reviewed_at' => $at, 'created_at' => $at, 'updated_at' => $at]);
        $goods = Donation::create(['donor_id' => $donor->id, 'type' => 'goods', 'amount' => null, 'status' => 'confirmed', 'reviewed_by' => $admin->id, 'reviewed_at' => $at]);
        $goods->items()->create(['item' => 'beras', 'quantity' => 2, 'unit' => 'kg']);
        $this->assertSame('2.00', $goods->items()->first()->quantity);
        $after = $this->report()->summary();
        $this->assertSame($before['income'] + 25000, $after['income']);
        $this->assertSame($before['donations'] + 1, $after['donations']);
        $ids = $this->report()->donationRows()->pluck('d.id')->all();
        $this->assertContains($manual, $ids);
        $this->assertNotContains($goods->id, $ids);
    }

    public function test_invoice_failure_keeps_a_rejected_record_instead_of_losing_history(): void
    {
        [$donor] = $this->donor();
        Http::fake(['api.xendit.co/v2/invoices' => Http::response(['message' => 'Invalid invoice'], 400)]);
        Sanctum::actingAs($donor);
        $this->postJson('/api/donations/money', ['amount' => 30000])->assertStatus(502);
        $this->assertSame('rejected', Donation::where('donor_id', $donor->id)->sole()->status);
    }

    public function test_late_callback_can_confirm_after_an_ambiguous_invoice_response(): void
    {
        [$donor] = $this->donor();
        Http::fake(['api.xendit.co/v2/invoices' => Http::response([], 503)]);
        Sanctum::actingAs($donor);
        $this->postJson('/api/donations/money', ['amount' => 30000])->assertStatus(502);
        $order = Donation::where('donor_id', $donor->id)->sole();
        $this->assertSame('awaiting_payment', $order->status);
        $this->withHeader('x-callback-token', 'test-only-callback')->postJson('/api/webhook/xendit',
            ['id' => 'late-invoice', 'external_id' => $order->order_id, 'status' => 'PAID', 'paid_amount' => 30000])->assertOk();
        $this->getJson('/api/donations')->assertJsonPath('data.0.status', 'confirmed');
    }
}
