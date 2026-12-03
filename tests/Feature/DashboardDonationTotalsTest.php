<?php

namespace Tests\Feature;

use App\Filament\Pages\Dashboard;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardDonationTotalsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'dashboard_test', 'database.connections.dashboard_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        foreach ([
            'CREATE TABLE users (id INTEGER PRIMARY KEY, deleted_at TEXT)',
            'CREATE TABLE donor_applications (user_id INTEGER, status TEXT, reviewed_at TEXT)',
            'CREATE TABLE assistance_requests (user_id INTEGER, deleted_at TEXT, status TEXT)',
            'CREATE TABLE donations (type TEXT, status TEXT, amount NUMERIC, paid_at TEXT, reviewed_at TEXT)',
            'CREATE TABLE distributions (status TEXT, assistance_amount NUMERIC, shipping_fee NUMERIC, transfer_fee NUMERIC, disbursed_at TEXT)',
        ] as $sql) {
            DB::statement($sql);
        }
    }

    public function test_trend_headline_is_the_actual_period_total_not_the_padded_axis_limit(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-03 10:00:00', 'Asia/Jakarta'));
        foreach ([[650000, '2026-11-30 12:00:00'], [50000, '2026-12-01 12:00:00']] as [$amount, $at]) {
            DB::table('donations')->insert(['type' => 'money', 'status' => 'confirmed', 'amount' => $amount, 'paid_at' => $at]);
        }
        DB::table('donations')->insert(['type' => 'money', 'status' => 'awaiting_payment', 'amount' => 900000, 'paid_at' => '2026-12-02 12:00:00']);
        $page = new Dashboard;
        $this->assertSame(700000.0, $page->trend()['total']);
        $this->assertSame('Rp 700 rb', $page->trend()['top_label']);
        $this->assertSame(50000.0, $page->stats()['income']);
        $page->range = 'bulanan';
        $this->assertSame(700000.0, $page->trend()['total']);
    }
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_confirmed_money_total_survives_month_rollover_and_excludes_unpaid_donations(): void
    {
        foreach ([['money', 'confirmed', 150000], ['money', 'confirmed', 500000],
            ['money', 'awaiting_payment', 900000], ['money', 'expired', 800000],
            ['money', 'pending_review', 700000], ['money', 'rejected', 600000],
            ['goods', 'confirmed', 100000]] as [$type, $status, $amount]) {
            DB::table('donations')->insert(compact('type', 'status', 'amount') + [
                'paid_at' => '2026-11-30 12:00:00', 'reviewed_at' => null,
            ]);
        }
        foreach (['2026-11-30 20:00:00', '2026-12-01 10:00:00'] as $date) {
            Carbon::setTestNow(Carbon::parse($date, 'Asia/Jakarta'));
            $this->assertSame(650000.0, (new Dashboard)->stats()['income_total']);
        }
    }

    public function test_disbursed_total_excludes_preparation_and_handles_nullable_fees(): void
    {
        DB::table('donations')->insert(['type' => 'money', 'status' => 'confirmed', 'amount' => 100000]);
        foreach ([['disbursed', 20000, null, null, '2026-11-30 12:00:00'],
            ['completed', 10000, 5000, 0, '2026-11-30 12:00:00'],
            ['preparing', 80000, 0, 0, null], ['stopped', 90000, 0, 0, '2026-11-30 12:00:00']]
            as [$status, $assistance_amount, $shipping_fee, $transfer_fee, $disbursed_at]) {
            DB::table('distributions')->insert(compact('status', 'assistance_amount', 'shipping_fee', 'transfer_fee', 'disbursed_at'));
        }
        $stats = (new Dashboard)->stats();
        $this->assertSame(35000.0, $stats['disbursed_total']);
        $this->assertSame(35, $stats['realization_total']);
    }

    public function test_empty_database_has_zero_totals(): void
    {
        $stats = (new Dashboard)->stats();
        $this->assertSame(0.0, $stats['income_total']);
        $this->assertSame(0.0, $stats['disbursed_total']);
        $this->assertNull($stats['realization_total']);
    }
}