<?php

namespace Tests\Feature;

use App\Filament\Pages\Reports;
use App\Http\Controllers\Api\DonationController;
use App\Http\Controllers\Api\XenditWebhookController;
use App\Models\Donation;
use App\Models\User;
use App\Support\ReportData;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // A dedicated in-memory connection: never migrate, reset, or write to the project's PostgreSQL databases.
        config(['database.default' => 'reports_test', 'database.connections.reports_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
        ]]);
        DB::purge('reports_test');
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('email');
            $t->timestamp('email_verified_at')->nullable();
            $t->string('app_role')->default('recipient');
            $t->string('password')->nullable();
            $t->string('staff_role')->nullable();
            $t->string('account_status')->default('active');
            $t->timestamp('deleted_at')->nullable();
            $t->rememberToken();
            $t->timestamps();
        });
        Schema::create('profiles', function (Blueprint $t) {
            $t->id();
            $t->integer('user_id')->unique();
            $t->string('full_name');
        });
        Schema::create('payment_destinations', function (Blueprint $t) {
            $t->id();
            $t->string('channel');
            $t->string('provider_name');
        });
        Schema::create('donations', function (Blueprint $t) {
            $t->id();
            $t->integer('donor_id');
            $t->integer('payment_destination_id');
            $t->decimal('amount', 14, 2);
            $t->string('status');
            $t->timestamp('reviewed_at')->nullable();
            $t->timestamp('created_at');
        });
        Schema::create('assistance_requests', function (Blueprint $t) {
            $t->id();
            $t->integer('user_id');
            $t->string('recipient_name');
            $t->string('assistance_type');
            $t->string('status');
            $t->timestamp('deleted_at')->nullable();
            $t->timestamp('created_at');
        });
        Schema::create('distributions', function (Blueprint $t) {
            $t->id();
            $t->integer('request_id');
            $t->decimal('assistance_amount', 14, 2);
            $t->decimal('shipping_fee', 14, 2);
            $t->decimal('transfer_fee', 14, 2);
            $t->string('status');
            $t->timestamp('disbursed_at')->nullable();
        });
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    private function report(): ReportData
    {
        return new ReportData(CarbonImmutable::parse('2026-10-01', ReportData::TZ), CarbonImmutable::parse('2026-10-31', ReportData::TZ));
    }

    public function test_default_report_includes_previous_month_and_month_filter_still_works(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-03 10:00:00', ReportData::TZ));
        try {
            foreach ([[650000, '2026-11-30 12:00:00'], [50000, '2026-12-01 12:00:00']] as [$amount, $at]) {
                DB::table('donations')->insert(['donor_id' => 1, 'payment_destination_id' => 1, 'amount' => $amount,
                    'status' => 'confirmed', 'reviewed_at' => $at, 'created_at' => $at]);
            }
            $this->actingAs($this->admin());
            Livewire::test(Reports::class)->assertSet('from', '2026-11-30')
                ->assertViewHas('summary', fn ($s) => $s['income'] === 700000.0 && $s['operational'] === 35000.0 && $s['net'] === 665000.0)
                ->call('preset', 'month')->assertSet('from', '2026-12-01')
                ->assertViewHas('summary', fn ($s) => $s['income'] === 50000.0)
                ->call('preset', 'all')->assertViewHas('summary', fn ($s) => $s['income'] === 700000.0);
        } finally {
            CarbonImmutable::setTestNow();
        }
    }
    private function fixtures(): void
    {
        DB::table('profiles')->insert(['user_id' => 1, 'full_name' => '=HYPERLINK("https://invalid.test")']);
        DB::table('payment_destinations')->insert(['id' => 1, 'channel' => 'qris', 'provider_name' => 'Sandbox']);
        foreach ([
            [10000.25, 'confirmed', '2026-09-30 17:00:00'], // First second of October WIB.
            [20000.50, 'confirmed', '2026-10-31 16:59:59'], // Last second of October WIB.
            [90000, 'confirmed', '2026-09-30 16:59:59'],
            [80000, 'confirmed', '2026-10-31 17:00:00'],
            [70000, 'pending_review', '2026-10-15 00:00:00'],
            [60000, 'rejected', '2026-10-15 00:00:00'],
            [50000, 'confirmed', null],
        ] as [$amount, $status, $at]) {
            DB::table('donations')->insert(['donor_id' => 1, 'payment_destination_id' => 1, 'amount' => $amount, 'status' => $status, 'reviewed_at' => $at, 'created_at' => '2026-09-01 00:00:00']);
        }
        foreach ([['money', 'completed', null], ['food', 'cancelled', '2026-10-20 00:00:00'], ['staples', 'pending', null]] as $index => [$type, $status, $deleted]) {
            DB::table('assistance_requests')->insert(['id' => $index + 1, 'user_id' => 2, 'recipient_name' => 'Penerima contoh', 'assistance_type' => $type, 'status' => $status, 'deleted_at' => $deleted, 'created_at' => '2026-09-30 17:00:00']);
        }
        foreach ([
            [1, 25000, 0, 1000, 'completed', '2026-10-12 12:00:00'],
            [2, 20000, 5000, 0, 'stopped', '2026-10-13 12:00:00'],
            [3, 30000, 5000, 1000, 'preparing', null],
            [3, 30000, 0, 0, 'disbursed', '2026-10-31 17:00:00'],
        ] as [$id, $amount, $shipping, $fee, $status, $at]) {
            DB::table('distributions')->insert(['request_id' => $id, 'assistance_amount' => $amount, 'shipping_fee' => $shipping, 'transfer_fee' => $fee, 'status' => $status, 'disbursed_at' => $at]);
        }
    }

    public function test_totals_follow_verification_disbursement_and_wib_boundaries_without_erasing_archived_history(): void
    {
        $this->fixtures();
        $report = $this->report();
        $summary = $report->summary();
        $this->assertSame(30000.75, $summary['income']);
        $this->assertSame(2, $summary['donations']);
        $this->assertSame(1, $summary['donors']);
        $this->assertSame(51000.0, $summary['expense']);
        $this->assertSame(2, $summary['distributions']);
        $this->assertSame(1, $summary['recipients']);
        $this->assertSame(5000.0, $summary['shipping']);
        $this->assertSame(1000.0, $summary['transfer']);
        $this->assertSame(30000.75, $report->trend()[0]['income']);
        $this->assertSame(51000.0, $report->trend()[0]['expense']);
        $this->assertCount(2, $report->types());
        $this->assertSame([
            ['label' => 'Makan', 'total' => 2, 'amount' => 51000.0],
            ['label' => 'Sembako', 'total' => 0, 'amount' => 0.0],
            ['label' => 'Obat', 'total' => 0, 'amount' => 0.0],
        ], $report->needs());
        $this->assertSame(3, (int) array_sum(array_column($report->requestStatuses(), 'total')));
        $this->assertSame(1, (int) array_sum(array_column($report->requestStatuses(), 'archived')));
    }

    public function test_csv_contains_full_details_and_neutralizes_formula_names(): void
    {
        $this->fixtures();
        $stream = fopen('php://temp', 'w+');
        $this->report()->writeCsv($stream);
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString('ND-DON-1', $csv);
        $this->assertStringContainsString('ND-DON-2', $csv);
        $this->assertStringNotContainsString('ND-DON-3;', $csv);
        $this->assertStringContainsString('ND-DEL-2', $csv);
        $this->assertStringNotContainsString('ND-DEL-3;', $csv);
        $this->assertStringContainsString('01/10/2026 00:00', $csv);
        $this->assertStringContainsString('Makan;2;51000', $csv);
        $this->assertStringContainsString('Sembako;0;0', $csv);
        $this->assertStringContainsString('Obat;0;0', $csv);
    }

    private function admin(): User
    {
        $user = new User;
        $user->forceFill(['id' => 99, 'email' => 'report-admin@example.test', 'staff_role' => 'super_admin', 'account_status' => 'active']);

        return $user;
    }

    public function test_admin_can_read_report_and_invalid_dates_do_not_change_applied_period(): void
    {
        $this->fixtures();
        $this->actingAs($this->admin());
        Livewire::test(Reports::class, ['from' => '2026-10-01', 'until' => '2026-10-31'])
            ->assertSee('Rp 30.000,75')
            ->set('draftFrom', '2026-10-20')->set('draftUntil', '2026-10-01')
            ->call('applyFilters')->assertHasErrors(['draftUntil'])
            ->assertSet('from', '2026-10-01')->assertSet('until', '2026-10-31')
            ->set('draftFrom', '2026-11-01')->set('draftUntil', '2026-11-01')
            ->call('applyFilters')->assertHasNoErrors()->assertSee('Belum ada pengajuan')
            ->call('selectDetail', 'distributions')->assertSee('ND-DEL-4');
    }

    public function test_report_is_not_available_to_operator(): void
    {
        $this->actingAs(User::factory()->create());
        Livewire::test(Reports::class)->assertForbidden();
    }

    public function test_export_rechecks_authorization(): void
    {
        $this->actingAs($this->admin());
        $component = Livewire::test(Reports::class, ['from' => '2026-10-01', 'until' => '2026-10-31']);
        auth()->user()->staff_role = null;
        $component->call('exportCsv')->assertForbidden();
    }

    public function test_pagination_limits_screen_rows_but_csv_keeps_every_matching_transaction(): void
    {
        $this->fixtures();
        for ($index = 0; $index < 15; $index++) {
            DB::table('donations')->insert(['donor_id' => 1, 'payment_destination_id' => 1, 'amount' => 1000, 'status' => 'confirmed', 'reviewed_at' => '2026-10-15 00:00:00', 'created_at' => '2026-10-15 00:00:00']);
        }
        $this->actingAs($this->admin());
        Livewire::test(Reports::class, ['from' => '2026-10-01', 'until' => '2026-10-31'])
            ->assertSee('ND-DON-22')->assertDontSee('ND-DON-1</div>', false)
            ->assertSee('Halaman <strong>1</strong> dari <strong>2</strong>', false)
            ->call('goTo', 2)->assertSee('ND-DON-1</div>', false)->assertSee('Halaman <strong>2</strong> dari <strong>2</strong>', false)
            ->call('exportCsv')->assertFileDownloaded('laporan-nasi-darurat-2026-10-01_2026-10-31.csv');
        $stream = fopen('php://temp', 'w+');
        $this->report()->writeCsv($stream);
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);
        $this->assertSame(17, preg_match_all('/^ND-DON-/m', $csv));
        $this->assertStringContainsString('ND-DON-1;', $csv);
        $this->assertStringContainsString('ND-DON-22;', $csv);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin/laporan')->assertRedirect('/admin/login');
    }

    public function test_gateway_payments_use_paid_at_and_goods_do_not_inflate_cash_reports(): void
    {
        $this->fixtures();
        Schema::table('donations', function (Blueprint $table) {
            $table->string('type')->default('money');
            $table->timestamp('paid_at')->nullable();
            $table->string('gateway')->nullable();
            $table->string('payment_method')->nullable();
        });
        $gateway = DB::table('donations')->insertGetId([
            'donor_id' => 1, 'payment_destination_id' => 1, 'amount' => 12000,
            'type' => 'money', 'status' => 'confirmed', 'gateway' => 'xendit', 'payment_method' => 'QRIS',
            'paid_at' => '2026-09-30 17:00:00', 'reviewed_at' => null, 'created_at' => '2026-09-30 16:00:00',
        ]);
        DB::table('donations')->insert([
            'donor_id' => 1, 'payment_destination_id' => 1, 'amount' => 99999,
            'type' => 'goods', 'status' => 'confirmed', 'reviewed_at' => '2026-10-15 00:00:00', 'created_at' => '2026-10-15 00:00:00',
        ]);
        $report = $this->report();
        $this->assertSame(42000.75, $report->summary()['income']);
        $this->assertSame(3, $report->summary()['donations']);
        $this->assertSame(42000.75, $report->trend()[0]['income']);
        $this->assertTrue($report->donationRows()->get()->contains('id', $gateway));
        $this->assertTrue(class_exists(DonationController::class));
        $this->assertTrue(class_exists(XenditWebhookController::class));
        $this->assertInstanceOf(HasMany::class, (new Donation)->items());
    }
}
