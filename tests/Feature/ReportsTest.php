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
        Schema::create('assistance_reviews', function (Blueprint $t) {
            $t->integer('request_id');
            $t->boolean('is_current');
            $t->string('decision');
            $t->decimal('approved_budget', 14, 2);
            $t->timestamp('reviewed_at');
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
                ->assertViewHas('summary', fn ($s) => $s['income'] === 700000.0 && $s['operational'] === 0.0 && $s['operational_reserve'] === 35000.0 && $s['remaining'] === 700000.0)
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
    private function costSchema(): void
    {
        (require database_path('migrations/2026_12_07_000001_create_report_cost_items.php'))->up();
        DB::table('users')->insert(['id' => 99, 'email' => 'cost-admin@example.test', 'staff_role' => 'super_admin', 'account_status' => 'active']);
        $this->actingAs($this->admin());
    }

    private function distributionDetail(): array
    {
        return ['distribution_id' => 2, 'items' => [
            ['category' => 'assistance', 'description' => 'Paket makanan', 'quantity' => 20, 'unit' => 'porsi', 'unit_price' => 1000],
            ['category' => 'shipping', 'description' => 'Pengantaran kurir', 'quantity' => 1, 'unit' => 'perjalanan', 'unit_price' => 5000],
        ]];
    }

    public function test_itemization_and_actual_operational_costs_reconcile_without_double_counting(): void
    {
        $this->fixtures();
        $this->costSchema();
        $service = app(\App\Support\ReportCosts::class);
        $service->record($this->distributionDetail(), false);
        $service->record(['spent_date' => '2026-10-15', 'items' => [
            ['category' => 'jumat_berkah', 'description' => 'Kemasan', 'quantity' => 70, 'unit' => 'buah', 'unit_price' => 1000],
        ]], true);
        $report = $this->report();
        $s = $report->summary();
        $this->assertSame(51000.0, $s['expense']);
        $this->assertSame(70000.0, $s['operational']);
        $this->assertSame(121000.0, $s['total_expense']);
        $this->assertSame(-90999.25, $s['remaining']);
        $this->assertEquals($s['total_expense'], array_sum(array_column($report->costItems(), 'amount')));
        $this->assertSame(121000.0, $report->trend()[0]['total_expense']);
        $this->assertSame(20, collect($report->costItems())->firstWhere('description', 'Paket makanan')['quantity']);
        $service->record($this->distributionDetail(), false);
        $this->assertSame(3, DB::table('report_cost_items')->count()); // Replacing details does not duplicate expense.
        Livewire::test(Reports::class, ['from' => '2026-10-01', 'until' => '2026-10-31'])
            ->assertSee('Rincian Transaksi')->assertSee('20 porsi')->assertSee('Kekurangan Dana Bantuan')
            ->assertSee('ND-DON-1')->assertSee('ND-DEL-1')->assertSee('ND-OP-')
            ->assertDontSee('Pengeluaran yang sudah tersimpan')
            ->call('selectDetail', 'donations')->assertSee('ND-DON-1')->assertDontSee('ND-DEL-1</div>', false)
            ->call('selectDetail', 'distributions')->assertSee('20 porsi')->assertSee('70 buah')
            ->assertDontSee('ND-DON-1</div>', false)->call('selectDetail', 'all')->assertSee('ND-DON-1');
    }

    public function test_itemization_refuses_mismatched_totals_and_unpaid_distributions_atomically(): void
    {
        $this->fixtures(); $this->costSchema();
        foreach ([['distribution_id' => 3] + $this->distributionDetail(), ['items' => [
            ['category' => 'assistance', 'description' => 'Salah nominal', 'quantity' => 1, 'unit' => 'paket', 'unit_price' => 999],
        ]] + $this->distributionDetail()] as $data) {
            try { app(\App\Support\ReportCosts::class)->record($data, false); $this->fail('Invalid detail accepted'); }
            catch (\Illuminate\Validation\ValidationException $e) { $this->assertNotEmpty($e->errors()); }
        }
        $this->assertSame(0, DB::table('report_cost_items')->count());
    }

    public function test_legacy_expenses_have_no_invented_quantity_and_operational_dates_use_wib(): void
    {
        $this->fixtures(); $this->costSchema();
        $this->assertNull($this->report()->costItems()[0]['quantity']);
        $this->assertFalse($this->report()->costItems()[0]['itemized']);
        foreach (['2026-10-01', '2026-11-01'] as $date) app(\App\Support\ReportCosts::class)->record([
            'spent_date' => $date, 'items' => [['category' => 'jumat_berkah', 'description' => 'Operasional', 'quantity' => 1, 'unit' => 'paket', 'unit_price' => '100.25']]], true);
        $this->assertSame(100.25, $this->report()->summary()['operational']);
        $this->assertSame('2026-09-30 17:00:00', DB::table('report_cost_items')->orderBy('id')->value('spent_at'));
    }

    public function test_only_admin_can_record_costs_and_invalid_values_cannot_be_booked(): void
    {
        $this->fixtures(); $this->costSchema();
        foreach ([0, -1, 1.5] as $quantity) {
            try { app(\App\Support\ReportCosts::class)->record(['spent_date' => '2026-10-01', 'items' => [
                ['category' => 'jumat_berkah', 'description' => 'Belanja', 'quantity' => $quantity, 'unit' => 'buah', 'unit_price' => 1000]]], true);
                $this->fail('Invalid quantity accepted'); }
            catch (\Illuminate\Validation\ValidationException $e) { $this->assertNotEmpty($e->errors()); }
        }
        auth()->user()->staff_role = null;
        try { app(\App\Support\ReportCosts::class)->record($this->distributionDetail(), false); $this->fail('Recipient booked costs'); }
        catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) { $this->assertSame(403, $e->getStatusCode()); }
        $this->assertSame(0, DB::table('report_cost_items')->count());
    }

    public function test_published_cost_snapshot_protects_private_paths_and_keeps_original_receipt(): void
    {
        $this->fixtures(); $this->costSchema();
        Schema::create('published_reports', function (Blueprint $t) { $t->id(); $t->date('period_from'); $t->date('period_until'); $t->text('payload'); $t->integer('published_by'); $t->timestamps(); });
        Schema::create('donor_applications', function (Blueprint $t) { $t->id(); $t->integer('user_id'); $t->string('status'); });
        \Illuminate\Support\Facades\Storage::fake('local');
        app(\App\Support\ReportCosts::class)->record($this->distributionDetail() + ['proof' => \Illuminate\Http\UploadedFile::fake()->createWithContent('nota.pdf', '%PDF-1.4 receipt')], false);
        $page = new Reports(); $page->from = '2026-10-01'; $page->until = '2026-10-31'; $page->publishToDonors();
        $snapshot = json_decode(DB::table('published_reports')->value('payload'), true);
        $this->assertSame(4, $snapshot['schema_version']);
        $this->assertStringNotContainsString('Penerima contoh', json_encode($snapshot));
        // Later edits leave the report and its receipt immutable.
        app(\App\Support\ReportCosts::class)->record($this->distributionDetail(), false);
        $this->assertSame($snapshot, json_decode(DB::table('published_reports')->value('payload'), true));
        DB::table('users')->insert(['id' => 3, 'email' => 'cost-donor@example.test', 'app_role' => 'donor', 'account_status' => 'active']);
        DB::table('donor_applications')->insert(['user_id' => 3, 'status' => 'approved']);
        \Laravel\Sanctum\Sanctum::actingAs(User::find(3));
        $response = $this->getJson('/api/published-reports')->assertOk();
        $this->assertStringNotContainsString('report-proofs/', $response->getContent());
        $this->assertNotEmpty(collect($snapshot['cost_items'])->firstWhere('proof_path'));
        $response->assertJsonMissingPath('data.0.cost_items')
            ->assertJsonMissingPath('data.0.summary.recipients')
            ->assertJsonMissingPath('data.0.summary.expense_breakdown.0.principal')
            ->assertJsonPath('data.0.summary.total_expense', $snapshot['summary']['total_expense']);
        $this->assertStringNotContainsString('proof_url', $response->getContent());
        $this->get(route('report.proof', ['report' => 1, 'item' => 2]))->assertForbidden();
        auth()->user()->app_role = 'recipient';
        $this->getJson('/api/published-reports')->assertForbidden();
    }
    public function test_imported_and_unreadable_report_snapshots_do_not_break_the_page_or_donor_api(): void
    {
        $this->fixtures();
        $this->publicationSchema();
        $this->actingAs($this->admin());
        $period = ['from' => '2026-10-01', 'until' => '2026-10-31'];
        $json = json_encode(['period' => $period, 'summary' => ['income' => 70000, 'expense' => 10000],
            'cost_items' => [['proof_path' => 'report-proofs/private.pdf']]]);
        $record = ['period_from' => $period['from'], 'period_until' => $period['until'], 'published_by' => 99];
        DB::table('published_reports')->insert($record + ['payload' => json_encode($json)]);
        Livewire::test(Reports::class, $period)->assertOk()
            ->assertViewHas('published', fn ($published) => $published['period'] === $period
                && (int) $published['income'] === 70000 && (int) $published['paid'] === 10000);
        DB::table('published_reports')->insert($record + ['payload' => '"invalid"']);
        Livewire::test(Reports::class, $period)->assertOk()->assertViewHas('published', fn ($published) => $published === null);

        Schema::create('donor_applications', function (Blueprint $t) { $t->id(); $t->integer('user_id'); $t->string('status'); });
        DB::table('users')->insert(['id' => 3, 'email' => 'reader@example.test', 'app_role' => 'donor', 'account_status' => 'active']);
        DB::table('donor_applications')->insert(['user_id' => 3, 'status' => 'approved']);
        \Laravel\Sanctum\Sanctum::actingAs(User::find(3));
        $this->getJson('/api/published-reports')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.summary.income', 70000)->assertJsonMissingPath('data.0.cost_items');
    }

    private function publicationSchema(): void
    {
        Schema::create('published_reports', function (Blueprint $t) { $t->id(); $t->date('period_from'); $t->date('period_until'); $t->text('payload'); $t->integer('published_by'); $t->timestamps(); });
    }

    private function inlineDraft(): array
    {
        return ['add_distribution' => true, 'distribution' => $this->distributionDetail(),
            'add_operational' => true, 'operational' => ['spent_date' => '2026-10-15', 'items' => [
                ['category' => 'jumat_berkah', 'description' => 'Kemasan', 'quantity' => 80, 'unit' => 'buah', 'unit_price' => 500],
            ]], 'void_ids' => []];
    }

    public function test_inline_costs_save_only_on_publish_and_header_has_two_actions(): void
    {
        $this->fixtures(); $this->costSchema(); $this->publicationSchema();
        $page = Livewire::test(Reports::class, ['from' => '2026-10-01', 'until' => '2026-10-31'])
            ->assertActionExists('export')->assertActionExists('exportCsv')
            ->assertActionDoesNotExist('recordOperational')->assertActionDoesNotExist('itemizeDistribution')->assertActionDoesNotExist('voidOperational')
            ->assertSee('Isi rincian laporan')->set('costDraft', $this->inlineDraft());
        $this->assertSame(0, DB::table('report_cost_items')->count());
        $page->call('exportCsv')->assertFileDownloaded('laporan-nasi-darurat-2026-10-01_2026-10-31.csv');
        $this->assertSame(0, DB::table('report_cost_items')->count());
        $this->assertSame(0, DB::table('published_reports')->count());
        $page->call('publishToDonors')->assertHasNoErrors()->assertSee('80 buah')->assertSee('20 porsi');
        $this->assertSame(40000.0, $this->report()->summary()['operational']);
        $this->assertSame(91000.0, $this->report()->summary()['total_expense']);
        $payload = json_decode(DB::table('published_reports')->value('payload'), true);
        $this->assertSame(91000, $payload['summary']['total_expense']);
        $this->assertSame(5, count($payload['cost_items']));
        $page->call('publishToDonors')->assertHasNoErrors();
        $this->assertSame(3, DB::table('report_cost_items')->count()); // Cleared draft cannot book again.
        $id = DB::table('report_cost_items')->whereNull('distribution_id')->value('id');
        $page->set('costDraft', ['add_distribution' => false, 'add_operational' => false, 'void_ids' => [$id]])
            ->call('publishToDonors')->assertHasNoErrors();
        $this->assertSame(0.0, $this->report()->summary()['operational']);
        $this->assertNotNull(DB::table('report_cost_items')->where('id', $id)->value('voided_at'));
        $this->assertEquals(99, DB::table('report_cost_items')->where('id', $id)->value('voided_by'));
    }

    public function test_invalid_inline_cost_rolls_back_other_details_and_keeps_draft(): void
    {
        $this->fixtures(); $this->costSchema(); $this->publicationSchema();
        $draft = $this->inlineDraft();
        $draft['operational']['items'][0]['unit_price'] = -1;
        Livewire::test(Reports::class, ['from' => '2026-10-01', 'until' => '2026-10-31'])
            ->set('costDraft', $draft)->call('publishToDonors')->assertHasErrors()
            ->assertSet('costDraft.add_distribution', true);
        $this->assertSame(0, DB::table('report_cost_items')->count());
        $this->assertSame(0, DB::table('published_reports')->count());
    }

    public function test_failed_publication_rolls_back_costs_and_cleans_uploaded_receipt(): void
    {
        $this->fixtures(); $this->costSchema();
        \Illuminate\Support\Facades\Storage::fake('local');
        $draft = $this->inlineDraft();
        $draft['distribution']['proof'] = \Illuminate\Http\UploadedFile::fake()->createWithContent('nota.pdf', '%PDF-1.4 receipt');
        // The missing publication table simulates a write failure after cost recording.
        $page = new Reports(); $page->from = '2026-10-01'; $page->until = '2026-10-31';
        $page->form->fill($draft);
        try { $page->publishToDonors(); $this->fail('Publication should fail'); }
        catch (\Illuminate\Database\QueryException $e) { $this->assertStringContainsString('published_reports', $e->getMessage()); }
        $this->assertSame(0, DB::table('report_cost_items')->count());
        $this->assertSame([], \Illuminate\Support\Facades\Storage::disk('local')->allFiles('report-proofs'));
    }
    public function test_header_action_publishes_distribution_only_and_reports_invalid_totals(): void
    {
        $this->fixtures(); $this->costSchema(); $this->publicationSchema();
        $draft = ['add_distribution' => true, 'distribution' => $this->distributionDetail(), 'add_operational' => false, 'void_ids' => []];
        $page = Livewire::test(Reports::class, ['from' => '2026-10-01', 'until' => '2026-10-31'])
            ->set('costDraft', $draft)->callAction('export')->assertHasNoErrors()
            ->assertNotified('Rincian disimpan dan laporan terkirim ke aplikasi donatur');
        $this->assertSame(1, DB::table('published_reports')->count());
        $this->assertSame(2, DB::table('report_cost_items')->count());
        $payload = json_decode(DB::table('published_reports')->value('payload'), true);
        $this->assertSame(51000, $payload['summary']['expense']);
        $draft['distribution']['items'][0]['category'] = 'transfer';
        $page->set('costDraft', $draft)->callAction('export')->assertHasErrors(['costDraft.distribution.items'])->assertNotified('Laporan belum terkirim')->assertSee('Perbaiki rincian berikut')->assertSet('costDraft.add_distribution', true);
        $this->assertSame(1, DB::table('published_reports')->count());
    }
    public function test_header_action_reports_server_failure_without_clearing_draft(): void
    {
        $this->fixtures(); $this->costSchema();
        Livewire::test(Reports::class, ['from' => '2026-10-01', 'until' => '2026-10-31'])
            ->set('costDraft', $this->inlineDraft())->callAction('export')
            ->assertNotified('Laporan gagal dikirim')->assertSet('costDraft.add_distribution', true);
        $this->assertSame(0, DB::table('report_cost_items')->count());
    }
    public function test_confirmation_pauses_polling_and_can_submit_once_without_click_away(): void
    {
        $this->fixtures(); $this->costSchema(); $this->publicationSchema();
        $page = Livewire::test(Reports::class, ['from' => '2026-10-01', 'until' => '2026-10-31'])
            ->assertSee('wire:poll.5s.visible="refreshReport"', false)->mountAction('export')
            ->assertDontSee('wire:poll.5s.visible="refreshReport"', false);
        $this->assertFalse($page->instance()->getMountedAction()->isModalClosedByClickingAway());
        $page->call('refreshReport')->assertSet('mountedActions', ['export']);
        $this->assertSame(0, DB::table('published_reports')->count());
        $page->callMountedAction()->assertHasNoErrors()
            ->assertNotified('Rincian disimpan dan laporan terkirim ke aplikasi donatur')
            ->assertSee('wire:poll.5s.visible="refreshReport"', false);
        $this->assertSame(1, DB::table('published_reports')->count());
        $page->call('refreshReport');
        $this->assertSame(1, DB::table('published_reports')->count());
        $page->mountAction('export')->unmountAction()->assertSet('mountedActions', [])
            ->assertSee('wire:poll.5s.visible="refreshReport"', false);
        $this->assertSame(1, DB::table('published_reports')->count());
    }

    public function test_cost_draft_pauses_polling_until_the_editor_is_closed(): void
    {
        $this->fixtures(); $this->costSchema();
        $draft = $this->inlineDraft();
        Livewire::test(Reports::class, ['from' => '2026-10-01', 'until' => '2026-10-31'])
            ->set('costDraft', $draft)->assertDontSee('wire:poll.5s.visible="refreshReport"', false)
            ->call('refreshReport')->assertSet('costDraft', $draft)
            ->set('costDraft.add_distribution', false)->set('costDraft.add_operational', false)
            ->assertSee('wire:poll.5s.visible="refreshReport"', false);
    }
    public function test_medicine_transfers_are_distinct_from_meal_funds(): void
    {
        $this->fixtures();
        Schema::table('assistance_requests', fn (Blueprint $t) => $t->string('aid_category')->nullable());
        DB::table('assistance_requests')->where('id', 1)->update(['aid_category' => 'medicine']);
        $s = $this->report()->summary();
        $rows = array_column($s['expense_breakdown'], null, 'label');
        $this->assertSame(26000.0, $rows['Obat']['paid']);
        $this->assertSame(1000.0, $rows['Obat']['transfer']);
        $this->assertSame(0.0, $rows['Dana makan']['paid']);
        $this->assertSame(25000.0, $rows['Makanan']['paid']);
        $this->assertSame($s['total_expense'], array_sum(array_column($rows, 'paid')));
    }

    public function test_staples_reduce_available_funds_once_from_approval_to_disbursement(): void
    {
        $this->fixtures(); $this->costSchema(); $this->publicationSchema();
        DB::table('donations')->where('status', 'confirmed')->update(['amount' => 350000]);
        DB::table('distributions')->where('request_id', 3)->delete();
        $request = DB::table('assistance_requests')->where('id', 3);
        $review = ['request_id' => 3, 'is_current' => true, 'decision' => 'approved',
            'approved_budget' => 14998, 'reviewed_at' => '2026-09-30 17:00:00'];
        DB::table('assistance_reviews')->insert([$review, ['is_current' => false] + $review]);
        $this->assertSame(0.0, $this->report()->summary()['staples_reserved']);
        $request->update(['status' => 'approved']);
        $this->assertSame(14998.0, $this->report()->summary()['staples_reserved']);
        $request->update(['status' => 'cancelled']);
        $this->assertSame(0.0, $this->report()->summary()['staples_reserved']);
        $request->update(['status' => 'processing']);
        DB::table('assistance_reviews')->update(['reviewed_at' => '2026-09-30 16:59:59']);
        $this->assertSame(0.0, $this->report()->summary()['staples_reserved']);
        DB::table('assistance_reviews')->update(['reviewed_at' => $review['reviewed_at']]);
        DB::table('distributions')->insert(['request_id' => 3, 'assistance_amount' => 14998, 'shipping_fee' => 9000,
            'transfer_fee' => 0, 'status' => 'preparing']);
        $s = $this->report()->summary();
        $this->assertSame(23998.0, $s['staples_reserved']);
        $this->assertSame(74998.0, $s['expense_with_reservations']);
        $this->assertSame(0.0, $s['expense_breakdown'][0]['paid']);
        $this->assertSame(9000.0, $s['expense_breakdown'][0]['shipping']);
        $this->assertSame(74998.0, array_sum(array_column($s['expense_breakdown'], 'total')));
        $this->assertSame(590002.0, $s['available_for_assistance']);
        $this->assertSame(51000.0, $s['total_expense']);
        Livewire::test(Reports::class, ['from' => '2026-10-01', 'until' => '2026-10-31'])
            ->assertSee('Total Pengeluaran')->assertSee('Rp 51.000,00')->assertSee('Rp 590.002,00')
            ->assertSee('Bantuan dalam Proses')->assertSee('Rp 23.998,00')->assertSee('1 pengajuan menunggu penyaluran')
            ->call('selectDetail', 'donations')->assertDontSee('Bantuan dalam Proses')
            ->call('selectDetail', 'distributions')->assertSee('Bantuan dalam Proses')
            ->assertDontSee('disisihkan untuk')->assertDontSee('Lihat pengajuan')->assertDontSee('Rp 74.998,00')
            ->call('publishToDonors')->assertHasNoErrors();
        $stream = fopen('php://temp', 'w+');
        $this->report()->writeCsv($stream);
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);
        $this->assertStringContainsString('"Total Sembako dalam proses (Rp)";23998', $csv);
        $this->assertStringNotContainsString('cadang', strtolower($csv));
        $published = json_decode(DB::table('published_reports')->value('payload'), true);
        $this->assertSame(23998, $published['summary']['staples_reserved']);
        $this->assertSame(23998, $published['summary']['expense_breakdown'][0]['total']);
        $this->assertSame(35000, $published['summary']['friday_reserve']);
        $dist = DB::table('distributions')->where('request_id', 3);
        $dist->update(['status' => 'stopped']);
        $this->assertSame(0.0, $this->report()->summary()['staples_reserved']);
        $dist->update(['status' => 'disbursed', 'disbursed_at' => '2026-10-15 00:00:00']);
        $s = $this->report()->summary();
        $this->assertSame(0.0, $s['staples_reserved']);
        $this->assertSame(590002.0, $s['available_for_assistance']);
        $this->assertSame(74998.0, $s['total_expense']);
        $this->assertSame(74998.0, $s['expense_with_reservations']);
        $this->assertSame(23998.0, $s['expense_breakdown'][0]['paid']);
        Livewire::test(Reports::class, ['from' => '2026-10-01', 'until' => '2026-10-31'])
            ->assertDontSee('Bantuan dalam Proses')->assertSee('Rp 74.998,00')->assertSee('Rp 590.002,00');
        $this->assertSame(23998.0, $this->report()->needs()[1]['amount']);
        $this->assertSame(74998.0, $this->report()->trend()[0]['total_expense']);
    }

    public function test_historical_costs_are_not_relabelled_as_friday_spending(): void
    {
        $this->fixtures(); $this->costSchema();
        DB::table('report_cost_items')->insert(['category' => 'operational', 'description' => 'Kemasan lama',
            'quantity' => 1, 'unit' => 'paket', 'unit_price' => 1000, 'amount' => 1000,
            'spent_at' => '2026-10-15 12:00:00', 'recorded_by' => 99]);
        $summary = $this->report()->summary();
        $this->assertSame(1000.0, $summary['legacy_operational']);
        $this->assertSame(0.0, $summary['friday_spent']);
        $this->assertSame($summary['friday_reserve'], $summary['friday_remaining']);
        $this->assertSame(52000.0, $summary['total_expense']);
    }

    public function test_five_percent_is_reserved_and_actual_spending_is_not_deducted_twice(): void
    {
        $this->fixtures(); $this->costSchema(); $this->publicationSchema();
        DB::table('donations')->where('status', 'confirmed')->update(['amount' => 350000]);
        // Two confirmed donations in this period total Rp700,000; Rp51,000 already disbursed.
        $summary = $this->report()->summary();
        $this->assertSame(700000.0, $summary['income']);
        $this->assertSame(35000.0, $summary['operational_reserve']);
        $this->assertSame(665000.0, $summary['assistance_budget']);
        $this->assertSame(614000.0, $summary['available_for_assistance']);
        $this->assertSame(649000.0, $summary['remaining']);
        $service = app(\App\Support\ReportCosts::class);
        $service->record(['spent_date' => '2026-10-15', 'items' => [
            ['category' => 'jumat_berkah', 'description' => 'Kemasan', 'quantity' => 10, 'unit' => 'buah', 'unit_price' => 1000],
        ]], true);
        $summary = $this->report()->summary();
        $this->assertSame(25000.0, $summary['operational_remaining']);
        $this->assertSame(10000.0, $summary['friday_spent']);
        $this->assertSame(614000.0, $summary['available_for_assistance']);
        $this->assertSame(61000.0, $summary['total_expense']);
        $this->assertSame(639000.0, $summary['remaining']);
        $service->record(['spent_date' => '2026-10-15', 'items' => [
            ['category' => 'jumat_berkah', 'description' => 'Operasional tambahan', 'quantity' => 1, 'unit' => 'transaksi', 'unit_price' => 30000],
        ]], true);
        $summary = $this->report()->summary();
        $this->assertSame(0.0, $summary['operational_remaining']);
        $this->assertSame(5000.0, $summary['operational_overrun']);
        $this->assertSame(609000.0, $summary['available_for_assistance']);
        Livewire::test(Reports::class, ['from' => '2026-10-01', 'until' => '2026-10-31'])
            ->assertSee('Alokasi Jumat Berkah 5%')->assertSee('Sisa Dana Bantuan')
            ->callAction('export')->assertHasNoErrors();
        $payload = json_decode(DB::table('published_reports')->value('payload'), true);
        $this->assertSame(4, $payload['schema_version']);
        $this->assertSame(35000, $payload['summary']['operational_reserve']);
        $this->assertSame(609000, $payload['summary']['available_for_assistance']);
        $stream = fopen('php://temp', 'w+'); $this->report()->writeCsv($stream); rewind($stream);
        $csv = stream_get_contents($stream); fclose($stream);
        $this->assertStringContainsString('Alokasi Jumat Berkah 5% (Rp)', $csv);
    }
}
