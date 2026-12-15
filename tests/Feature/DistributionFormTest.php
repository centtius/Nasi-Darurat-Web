<?php

namespace Tests\Feature;

use App\Filament\Resources\DistributionResource;
use App\Filament\Resources\DistributionResource\Pages\CreateDistribution;
use App\Filament\Resources\DistributionResource\Pages\EditDistribution;
use App\Models\Distribution;
use App\Models\User;
use App\Services\DistributionService;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class DistributionFormTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'distribution_test', 'database.connections.distribution_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''], 'firebase.enabled' => false, 'session.driver' => 'array']);
        foreach ([
            'CREATE TABLE users (id INTEGER PRIMARY KEY,email TEXT,password TEXT,staff_role TEXT,app_role TEXT,account_status TEXT,deleted_at TEXT,remember_token TEXT,created_at TEXT,updated_at TEXT)',
            'CREATE TABLE profiles (id INTEGER PRIMARY KEY,user_id INTEGER,full_name TEXT,phone TEXT)',
            'CREATE TABLE assistance_policy (id INTEGER PRIMARY KEY,monthly_request_limit INTEGER,max_request_cost REAL)',
            'CREATE TABLE assistance_requests (id INTEGER PRIMARY KEY,user_id INTEGER,recipient_name TEXT,contact_phone TEXT,need_description TEXT,delivery_address TEXT,fulfillment_method TEXT,assistance_type TEXT,status TEXT,requested_amount REAL,cancelled_at TEXT,deleted_at TEXT,quota_month TEXT,processing_started_at TEXT,created_at TEXT,updated_at TEXT)',
            'CREATE TABLE assistance_reviews (id INTEGER PRIMARY KEY,request_id INTEGER,decision TEXT,review_type TEXT,exception_month TEXT,is_current INTEGER,approved_budget REAL,reviewed_by INTEGER,reviewed_at TEXT,created_at TEXT,updated_at TEXT)',
            'CREATE TABLE distributions (id INTEGER PRIMARY KEY,request_id INTEGER UNIQUE,review_id INTEGER UNIQUE,operator_id INTEGER,assistance_amount REAL,shipping_fee REAL DEFAULT 0,transfer_fee REAL DEFAULT 0,status TEXT,operator_proof_path TEXT,disbursed_at TEXT,completed_at TEXT,stopped_at TEXT,created_at TEXT,updated_at TEXT)',
            'CREATE TABLE deliveries (id INTEGER PRIMARY KEY,distribution_id INTEGER,biteship_order_id TEXT)',
        ] as $sql) {
            DB::statement($sql);
        }
        DB::table('users')->insert([
            ['id' => 1, 'email' => 'recipient@example.test', 'staff_role' => null, 'app_role' => 'recipient', 'account_status' => 'active'],
            ['id' => 2, 'email' => 'admin@example.test', 'staff_role' => 'super_admin', 'app_role' => 'recipient', 'account_status' => 'active'],
        ]);
        DB::table('assistance_policy')->insert(['id' => 1, 'monthly_request_limit' => 3, 'max_request_cost' => 30000]);
        DB::table('assistance_requests')->insert(['id' => 1, 'user_id' => 1, 'recipient_name' => 'Penerima Uji',
            'contact_phone' => '0800000000', 'need_description' => 'Paket sembako', 'delivery_address' => 'Alamat uji',
            'fulfillment_method' => 'external_delivery', 'assistance_type' => 'staples', 'status' => 'approved', 'created_at' => now()]);
        DB::table('assistance_reviews')->insert(['id' => 10, 'request_id' => 1, 'decision' => 'approved', 'review_type' => 'normal',
            'is_current' => true, 'approved_budget' => 30000, 'reviewed_by' => 2, 'reviewed_at' => now()]);
        $this->actingAs(User::findOrFail(2));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Storage::fake('local');
    }

    private function regularRequest(): void
    {
        DB::table('assistance_reviews')->delete();
        DB::table('assistance_requests')->where('id', 1)->update(['status' => 'pending']);
    }

    public function test_admin_can_open_distribution_forms_from_the_management_page(): void
    {
        $record = $this->create();
        $this->get(DistributionResource::getUrl('create'))->assertOk()->assertSee('Kembali ke Penyaluran');
        $this->get(DistributionResource::getUrl('edit', ['record' => $record, 'action' => 'disburse']))
            ->assertOk()->assertSee('Kembali ke Penyaluran');
    }

    public function test_regular_request_is_managed_without_a_separate_approval(): void
    {
        $this->regularRequest();
        $this->assertTrue(DistributionResource::eligibleRequests()->whereKey(1)->exists());
        Livewire::test(\App\Livewire\AssistanceRequestsTable::class)
            ->assertCanSeeTableRecords([\App\Models\AssistanceRequest::findOrFail(1)]);
        Livewire::test(CreateDistribution::class)->fillForm(['request_id' => 1])
            ->assertSee('Paket Sembako')->assertSee('Rp100.000')
            ->assertFormFieldIsHidden('assistance_amount')->assertFormFieldIsHidden('shipping_fee')
            ->assertFormFieldIsHidden('transfer_fee')
            ->call('create')->assertHasNoErrors()
            ->assertRedirect(\App\Filament\Pages\Shipping::getUrl(['distribution' => 1]));
        $record = Distribution::sole();
        $this->assertSame(100000.0, (float) $record->assistance_amount);
        $this->assertDatabaseHas('assistance_requests', ['id' => 1, 'status' => 'processing']);
        $this->assertDatabaseHas('assistance_reviews', ['request_id' => 1, 'reviewed_by' => 2, 'approved_budget' => 100000]);
    }

    public function test_pending_request_over_quota_still_requires_exception_review(): void
    {
        $this->regularRequest();
        $this->exhaustQuota();
        Livewire::test(\App\Filament\Resources\AssistanceRequestResource\Pages\ViewAssistanceRequest::class, ['record' => 1])
            ->assertActionVisible('quotaException')->assertActionHidden('manageDistribution');
        try {
            $this->create(['assistance_amount' => 15000]);
            $this->fail('Quota bypass was allowed.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('distributions', 0);
            $this->assertDatabaseCount('assistance_reviews', 0);
            $this->assertDatabaseHas('assistance_requests', ['id' => 1, 'status' => 'pending']);
        }
    }

    public function test_direct_allocation_respects_policy_and_requested_amount(): void
    {
        $this->regularRequest();
        DB::table('assistance_requests')->where('id', 1)->update(['assistance_type' => 'money', 'requested_amount' => 15000, 'fulfillment_method' => 'transfer']);
        foreach ([40000, 16000, 0, -1] as $amount) {
            try {
                $this->create(['assistance_amount' => $amount]);
                $this->fail('Invalid allocation accepted.');
            } catch (ValidationException) {
                $this->assertDatabaseCount('distributions', 0);
                $this->assertDatabaseCount('assistance_reviews', 0);
            }
        }
        $this->assertSame('15000.00', $this->create(['assistance_amount' => 15000])->assistance_amount);
    }

    public function test_request_detail_offers_management_instead_of_approve_or_reject_form(): void
    {
        $this->regularRequest();
        Livewire::test(\App\Filament\Resources\AssistanceRequestResource\Pages\ViewAssistanceRequest::class, ['record' => 1])
            ->assertActionExists('manageDistribution')->assertActionDoesNotExist('review');
    }
    private function create(array $extra = []): Distribution
    {
        return app(DistributionService::class)->create(User::findOrFail(2), ['request_id' => 1, ...$extra]);
    }

    private function proof(Distribution $record): string
    {
        $path = 'distribution-proofs/'.$record->id.'/test.png';
        Storage::disk('local')->put($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jXioAAAAASUVORK5CYII='));

        return $path;
    }

    public function test_form_uses_approved_request_and_creates_automatic_fields(): void
    {
        Livewire::test(CreateDistribution::class)
            ->assertSee('Permintaan bantuan')->assertDontSee('Nominal bantuan')->assertDontSee('Review id')->assertDontSee('Operator id')
            ->fillForm(['request_id' => 1])->call('create')->assertHasNoFormErrors();
        $this->assertDatabaseHas('distributions', ['request_id' => 1, 'review_id' => 10, 'operator_id' => 2, 'assistance_amount' => 30000, 'status' => 'preparing']);
        $this->assertDatabaseHas('assistance_requests', ['id' => 1, 'status' => 'processing', 'quota_month' => now('Asia/Jakarta')->startOfMonth()->toDateString()]);
    }

    public function test_forged_fields_are_ignored_and_biteship_fee_starts_at_zero(): void
    {
        $record = $this->create(['review_id' => 999, 'operator_id' => 0, 'assistance_amount' => 900000, 'status' => 'completed', 'shipping_fee' => 15000]);
        $this->assertEquals(10, $record->review_id);
        $this->assertEquals(2, $record->operator_id);
        $this->assertEquals(30000, $record->assistance_amount);
        $this->assertEquals(0, $record->shipping_fee);
        $this->assertSame('preparing', $record->status);
        $this->assertNull($record->disbursed_at);
    }

    public function test_duplicate_request_cannot_create_a_second_distribution(): void
    {
        $this->create();
        $this->expectException(ValidationException::class);
        $this->create();
    }

    public function test_rejected_or_stale_approval_cannot_be_used(): void
    {
        DB::table('assistance_reviews')->where('id', 10)->update(['decision' => 'rejected']);
        $this->assertSame(0, DistributionResource::eligibleRequests()->count());
        $this->expectException(ValidationException::class);
        $this->create();
    }

    public function test_recipient_cannot_create_distributions(): void
    {
        $this->expectException(HttpException::class);
        app(DistributionService::class)->create(User::findOrFail(1), ['request_id' => 1]);
    }

    public function test_biteship_fee_cannot_be_overwritten_in_edit_form(): void
    {
        $record = $this->create();
        $record->update(['shipping_fee' => 15000]);
        app(DistributionService::class)->update($record, User::findOrFail(2), ['shipping_fee' => 1, 'request_id' => 999, 'operator_id' => 0]);
        $this->assertEquals(15000, $record->fresh()->shipping_fee);
        Livewire::test(EditDistribution::class, ['record' => $record->id])->assertSee('Pengiriman')->assertDontSee('Pengiriman Biteship')->assertSee('Salurkan Bantuan');
    }

    public function test_external_shipping_requires_order_before_disbursement(): void
    {
        $record = $this->create();
        $this->expectException(ValidationException::class);
        app(DistributionService::class)->disburse($record, User::findOrFail(2), $this->proof($record));
    }

    public function test_proof_and_times_follow_actual_actions_and_are_private(): void
    {
        $record = $this->create();
        DB::table('deliveries')->insert(['distribution_id' => $record->id, 'biteship_order_id' => 'fixture-order']);
        $path = $this->proof($record);
        $service = app(DistributionService::class);
        $service->disburse($record, User::findOrFail(2), $path);
        $this->assertSame('disbursed', $record->fresh()->status);
        $this->assertNotNull($record->fresh()->disbursed_at);
        $this->get(route('admin.distribution-proof', $record))->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        Livewire::test(EditDistribution::class, ['record' => $record->id])->callAction('complete')->assertHasNoErrors();
        $this->assertSame('completed', $record->fresh()->status);
        $this->assertDatabaseHas('assistance_requests', ['id' => 1, 'status' => 'completed']);
        $this->actingAs(User::findOrFail(1))->get(route('admin.distribution-proof', $record))->assertForbidden();
    }

    public function test_other_records_proof_or_fake_path_is_rejected(): void
    {
        $record = $this->create();
        $this->expectException(ValidationException::class);
        app(DistributionService::class)->disburse($record, User::findOrFail(2), 'identity-documents/private.png');
    }

    private function exhaustQuota(): void
    {
        DB::table('assistance_requests')->where('id', 1)->update(['assistance_type' => 'food']);
        for ($id = 2; $id <= 4; $id++) {
            DB::table('assistance_requests')->insert([
                'id' => $id, 'user_id' => 1, 'status' => 'completed', 'assistance_type' => 'money',
                'quota_month' => now('Asia/Jakarta')->startOfMonth()->toDateString(),
                'processing_started_at' => now(),
            ]);
        }
    }

    public function test_staples_allow_one_hundred_thousand_despite_full_meal_quota(): void
    {
        $this->regularRequest();
        $this->exhaustQuota();
        DB::table('assistance_requests')->where('id', 1)->update(['assistance_type' => 'staples']);
        $this->assertEquals(100000, $this->create(['assistance_amount' => 100000])->assistance_amount);
        $quota = app(\App\Services\AssistanceQuota::class);
        $this->assertSame(3, $quota->reserved(1));
        $this->assertSame(1, $quota->reserved(1, type: 'staples'));
    }

    public function test_package_uses_the_saved_staples_cost_instead_of_the_default(): void
    {
        $this->regularRequest();
        (require database_path('migrations/2026_12_15_000001_add_sembako_limits_to_assistance_policy.php'))->up();
        DB::table('assistance_policy')->update(['sembako_max_request_cost' => 85000]);
        $this->assertSame(85000.0, \App\Models\AssistanceRequest::findOrFail(1)->staplesPackageAmount());
        $this->assertSame('85000.00', $this->create()->assistance_amount);
    }

    public function test_staples_cannot_exceed_one_hundred_thousand(): void
    {
        $this->regularRequest();
        $this->expectException(ValidationException::class);
        $this->create(['assistance_amount' => 100001]);
    }

    public function test_staples_cannot_take_a_third_slot_during_distribution(): void
    {
        foreach ([2, 3] as $id) {
            DB::table('assistance_requests')->insert(['id' => $id, 'user_id' => 1, 'assistance_type' => 'staples',
                'status' => 'completed', 'quota_month' => now('Asia/Jakarta')->startOfMonth()->toDateString()]);
        }
        $this->expectException(ValidationException::class);
        $this->create();
    }

    public function test_staples_with_current_admin_exception_can_take_an_extra_slot(): void
    {
        foreach ([2, 3] as $id) {
            DB::table('assistance_requests')->insert(['id' => $id, 'user_id' => 1, 'assistance_type' => 'staples',
                'status' => 'completed', 'quota_month' => now('Asia/Jakarta')->startOfMonth()->toDateString()]);
        }
        DB::table('assistance_reviews')->where('id', 10)->update([
            'review_type' => 'quota_exception', 'exception_month' => now('Asia/Jakarta')->startOfMonth()->toDateString(),
        ]);
        $this->assertSame('preparing', $this->create()->status);
        $this->assertSame(3, app(\App\Services\AssistanceQuota::class)->used(1, type: 'staples'));
    }

    public function test_stale_staples_exception_cannot_bypass_this_month_limit(): void
    {
        DB::table('assistance_reviews')->where('id', 10)->update([
            'review_type' => 'quota_exception', 'exception_month' => now('Asia/Jakarta')->startOfMonth()->subMonth()->toDateString(),
        ]);
        $this->expectException(ValidationException::class);
        $this->create();
    }
    public function test_regular_request_cannot_bypass_monthly_quota(): void
    {
        $this->exhaustQuota();
        $this->expectException(ValidationException::class);
        $this->create();
    }

    public function test_current_admin_quota_exception_can_be_distributed(): void
    {
        $this->exhaustQuota();
        DB::table('assistance_reviews')->where('id', 10)->update([
            'review_type' => 'quota_exception', 'exception_month' => now('Asia/Jakarta')->startOfMonth()->toDateString(),
        ]);
        $this->assertSame('preparing', $this->create()->status);
    }

    public function test_goods_are_disbursed_and_completed_without_an_operator_photo(): void
    {
        $record = $this->create();
        DB::table('deliveries')->insert(['distribution_id' => $record->id, 'biteship_order_id' => 'test-order']);
        Livewire::test(EditDistribution::class, ['record' => $record->id])
            ->callAction('disburse')->assertHasNoActionErrors();
        $this->assertSame('disbursed', $record->fresh()->status);
        $this->assertNull($record->fresh()->operator_proof_path);
        $this->assertNotNull($record->fresh()->disbursed_at);
        Livewire::test(EditDistribution::class, ['record' => $record->id])->assertActionHidden('proof');
        app(DistributionService::class)->complete($record->fresh(), User::findOrFail(2));
        $this->assertSame('completed', $record->fresh()->status);
    }

    public function test_money_cannot_be_disbursed_without_transfer_proof(): void
    {
        $this->regularRequest();
        DB::table('assistance_requests')->where('id', 1)->update(['assistance_type' => 'money', 'fulfillment_method' => 'transfer', 'requested_amount' => 15000]);
        $record = $this->create(['assistance_amount' => 15000]);
        $this->expectException(ValidationException::class);
        app(DistributionService::class)->disburse($record, User::findOrFail(2));
    }
    public function test_legacy_preparing_record_can_upload_proof_without_reentering_ids(): void
    {
        $record = Distribution::create(['request_id' => 1, 'review_id' => 10, 'operator_id' => 2,
            'assistance_amount' => 30000, 'shipping_fee' => 0, 'transfer_fee' => 0, 'status' => 'preparing']);
        DB::table('deliveries')->insert(['distribution_id' => $record->id, 'biteship_order_id' => 'legacy-order']);
        app(DistributionService::class)->disburse($record, User::findOrFail(2), $this->proof($record));
        $this->assertSame('disbursed', $record->fresh()->status);
        $this->assertDatabaseHas('assistance_requests',['id' => 1, 'status' => 'processing']);
    }
    public function test_shipping_page_uses_admin_panel_and_keeps_quote_and_validation_feedback(): void
    {
        $record = $this->create();
        $url = \App\Filament\Pages\Shipping::getUrl(['distribution' => $record->id]);
        $this->get(route('admin.shipping.show', $record))->assertRedirect($url);
        $this->withSession(['_old_input' => ['origin_contact_name' => 'Pengirim Uji']])
            ->get($url)->assertOk()->assertSee('Manajemen Penyaluran')->assertSee('Kembali ke Penyaluran')
            ->assertSee('Pengirim Uji')->assertSee('Cek ongkir');
        $this->get(\App\Filament\Pages\Shipping::getUrl(['distribution' => 99999]))->assertNotFound();
        $this->actingAs(User::findOrFail(1))->get($url)->assertForbidden();
    }

    public function test_request_has_single_shipping_entry_and_approved_label_is_processing(): void
    {
        $page = new \App\Filament\Resources\AssistanceRequestResource\Pages\ViewAssistanceRequest;
        $method = new \ReflectionMethod($page, 'getHeaderActions');
        $actions = collect($method->invoke($page))->map(fn ($action) => $action->getName());
        $this->assertTrue($actions->contains('editDistribution'));
        $this->assertFalse($actions->contains('biteship'));
        $this->assertSame('Diproses', \App\Support\OperationalAlerts::status('approved')[0]);
        $this->assertArrayNotHasKey('disetujui', \App\Filament\Pages\ManageDistributions::STATES);
        $this->assertDatabaseHas('assistance_requests', ['id' => 1, 'status' => 'approved']);
    }
    public function test_receipt_panel_handles_empty_pending_reviewed_and_restricted_states(): void
    {
        DB::statement('CREATE TABLE receipt_submissions (id INTEGER PRIMARY KEY, distribution_id INTEGER, submitted_at TEXT, status TEXT, review_note TEXT, reviewed_at TEXT, reviewed_by INTEGER, updated_at TEXT, proof_path TEXT)');
        $record = $this->create();
        $url = \App\Filament\Pages\ReceiptReview::getUrl(['distribution' => $record->id]);
        $this->get(route('admin.receipts.show', $record))->assertRedirect($url);
        $this->get($url)->assertOk()->assertSee('Belum ada foto penerimaan')
            ->assertDontSee('Detail penyaluran')->assertDontSee('Detail pengajuan')->assertDontSee('Terima bukti');
        DB::table('receipt_submissions')->insert(['id' => 5, 'distribution_id' => $record->id, 'submitted_at' => now(),
            'proof_path' => 'internal-only.jpg', 'status' => 'pending']);
        $this->get($url)->assertOk()->assertSee(route('admin.receipts.photo', 5), false)
            ->assertDontSee('Detail penyaluran')->assertSee('Terima bukti')->assertSee('Minta perbaikan')->assertDontSee('internal-only.jpg');
        $action = route('admin.receipts.review', [$record, 5]);
        $this->from($url)->post($action, ['decision' => 'needs_revision'])->assertSessionHasErrors('note');
        $this->get($url)->assertOk()->assertSee('Tuliskan bagian foto');
        $this->post($action, ['decision' => 'needs_revision', 'note' => 'Foto kurang terang'])->assertRedirect($url);
        $this->get($url)->assertOk()->assertSee('Foto kurang terang')->assertDontSee('Terima bukti');
        DB::table('receipt_submissions')->insert(['id' => 6, 'distribution_id' => $record->id, 'submitted_at' => now(),
            'proof_path' => 'private.jpg', 'status' => 'pending']);
        $this->post(route('admin.receipts.review', [$record, 6]), ['decision' => 'accepted'])->assertRedirect($url);
        $this->get($url)->assertOk()->assertSee('Foto sebelumnya')->assertSee('Diterima')->assertDontSee('Terima bukti');
        $this->actingAs(User::findOrFail(1))->get($url)->assertForbidden();
    }

    public function test_shipping_quote_redirects_to_panel_and_shows_rates_without_booking(): void
    {
        $record = $this->create();
        $url = \App\Filament\Pages\Shipping::getUrl(['distribution' => $record->id]);
        $this->mock(\App\Services\Biteship::class, function ($mock) {
            $mock->shouldReceive('mode')->andReturn('test');
            $mock->shouldReceive('rates')->once()->andReturn([
                ['courier_code' => 'jne', 'courier_service_code' => 'reg', 'price' => 15000],
            ]);
            $mock->shouldNotReceive('book');
        });
        $this->post(route('admin.shipping.quote', $record), [
            'origin_contact_name' => 'Pengirim Uji', 'origin_contact_phone' => '0800000000',
            'origin_address' => 'Alamat pengirim uji', 'origin_postal_code' => '10110',
            'destination_postal_code' => '50111', 'weight' => 1500,
        ])->assertRedirect($url);
        $this->get($url)->assertOk()->assertSee('Pilih layanan penjemputan')->assertSee('15.000');
        $this->assertSame(0, DB::table('deliveries')->count());
        $this->from($url)->post(route('admin.shipping.quote', $record), [])->assertSessionHasErrors('origin_contact_name');
        $this->get($url)->assertOk()->assertSee('shipping-error', false);
    }
    public function test_money_request_can_be_prepared_from_detail_without_transferring_funds(): void
    {
        $this->regularRequest();
        DB::table('assistance_requests')->where('id', 1)->update([
            'assistance_type' => 'money', 'fulfillment_method' => 'transfer', 'requested_amount' => 20000,
        ]);
        \Illuminate\Support\Facades\Http::preventStrayRequests();
        Livewire::test(\App\Filament\Resources\AssistanceRequestResource\Pages\ViewAssistanceRequest::class, ['record' => 1])
            ->assertActionVisible('manageTransfer')->assertActionHidden('manageDistribution')
            ->callAction('manageTransfer', data: ['assistance_amount' => 20000, 'transfer_fee' => 0])
            ->assertHasNoActionErrors()->assertRedirect(DistributionResource::getUrl('edit', ['record' => Distribution::sole()->id]));
        $this->assertDatabaseHas('assistance_requests', ['id' => 1, 'status' => 'processing']);
        $this->assertDatabaseHas('distributions', ['request_id' => 1, 'assistance_amount' => 20000, 'transfer_fee' => 0, 'status' => 'preparing', 'disbursed_at' => null]);
        $this->assertSame(0, DB::table('deliveries')->count());
    }

    public function test_money_request_rejects_excess_amount_and_hides_action_after_preparation(): void
    {
        $this->regularRequest();
        DB::table('assistance_requests')->where('id', 1)->update([
            'assistance_type' => 'money', 'fulfillment_method' => 'transfer', 'requested_amount' => 20000,
        ]);
        Livewire::test(\App\Filament\Resources\AssistanceRequestResource\Pages\ViewAssistanceRequest::class, ['record' => 1])
            ->callAction('manageTransfer', data: ['assistance_amount' => 21000, 'transfer_fee' => 0])
            ->assertHasActionErrors(['assistance_amount']);
        $this->assertSame(0, Distribution::count());
        app(DistributionService::class)->create(auth()->user(), ['request_id' => 1, 'assistance_amount' => 20000, 'transfer_fee' => 2500]);
        Livewire::test(\App\Filament\Resources\AssistanceRequestResource\Pages\ViewAssistanceRequest::class, ['record' => 1])
            ->assertActionHidden('manageTransfer')->assertActionVisible('editDistribution');
        $this->assertSame(1, Distribution::count());
    }
    public function test_create_page_restores_summary_and_cost_details_without_shipping_inputs(): void
    {
        \Illuminate\Support\Facades\Http::preventStrayRequests();
        $this->get(DistributionResource::getUrl('create', ['request_id' => 1]))
            ->assertOk()->assertSee('Penerima dan kontak')->assertSee('Tujuan bantuan')
            ->assertSee('Metode penyaluran')->assertSee('Rincian penyaluran')->assertDontSee('Biaya transfer')
            ->assertDontSee('Nominal bantuan')->assertDontSee('Biaya pengiriman')->assertSee('Rp30.000')
            ->assertSee('Buat Penyaluran')->assertDontSee('Nama pengirim')->assertDontSee('Berat paket (gram)');
        Livewire::test(CreateDistribution::class)->fillForm(['request_id' => 1])->call('create')->assertHasNoFormErrors();
        $this->assertDatabaseHas('distributions', ['request_id' => 1, 'assistance_amount' => 30000, 'status' => 'preparing', 'disbursed_at' => null]);
        $this->assertSame(0, DB::table('deliveries')->count());
    }

    public function test_shared_create_form_keeps_entered_money_allocation_and_transfer_fee(): void
    {
        $this->regularRequest();
        DB::table('assistance_requests')->where('id', 1)->update([
            'assistance_type' => 'money', 'fulfillment_method' => 'transfer', 'requested_amount' => 20000,
        ]);
        $this->get(DistributionResource::getUrl('create', ['request_id' => 1]))->assertOk()->assertSee('Rincian penyaluran');
        Livewire::test(CreateDistribution::class)->fillForm(['request_id' => 1, 'assistance_amount' => 18000, 'transfer_fee' => 2500])
            ->call('create')->assertHasNoFormErrors();
        $this->assertDatabaseHas('distributions', ['request_id' => 1, 'assistance_amount' => 18000, 'transfer_fee' => 2500, 'shipping_fee' => 0]);
    }
}
