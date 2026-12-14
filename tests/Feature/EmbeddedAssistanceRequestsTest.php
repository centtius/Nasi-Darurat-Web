<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageDistributions;
use App\Filament\Resources\AssistanceRequestResource;
use App\Livewire\AssistanceRequestsTable;
use App\Models\AssistanceRequest;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class EmbeddedAssistanceRequestsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'embedded_requests_test', 'database.connections.embedded_requests_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ], 'firebase.enabled' => false]);
        foreach ([
            'CREATE TABLE users (id INTEGER PRIMARY KEY,email TEXT,password TEXT,staff_role TEXT,app_role TEXT,account_status TEXT,deleted_at TEXT,remember_token TEXT,created_at TEXT,updated_at TEXT)',
            'CREATE TABLE profiles (user_id INTEGER,full_name TEXT)',
            'CREATE TABLE deliveries (id INTEGER PRIMARY KEY,distribution_id INTEGER,biteship_order_id TEXT)',
            'CREATE TABLE assistance_policy (id INTEGER PRIMARY KEY,monthly_request_limit INTEGER,max_request_cost REAL)',
            'CREATE TABLE assistance_requests (id INTEGER PRIMARY KEY,user_id INTEGER,recipient_name TEXT,contact_phone TEXT,assistance_type TEXT,need_description TEXT,requested_amount REAL,status TEXT,quota_month TEXT,deleted_at TEXT,cancelled_at TEXT,delivery_address TEXT,fulfillment_method TEXT,created_at TEXT,updated_at TEXT)',
            'CREATE TABLE assistance_reviews (id INTEGER PRIMARY KEY,request_id INTEGER,is_current INTEGER,decision TEXT,review_type TEXT,reviewed_at TEXT,exception_month TEXT)',
            'CREATE TABLE distributions (id INTEGER PRIMARY KEY,request_id INTEGER,assistance_amount REAL,shipping_fee REAL,transfer_fee REAL,status TEXT,operator_proof_path TEXT,stopped_at TEXT,completed_at TEXT,disbursed_at TEXT,created_at TEXT)',
        ] as $sql) {
            DB::statement($sql);
        }
        DB::table('users')->insert([
            ['id' => 1, 'email' => 'recipient@example.test', 'staff_role' => null, 'app_role' => 'recipient', 'account_status' => 'active'],
            ['id' => 2, 'email' => 'admin@example.test', 'staff_role' => 'super_admin', 'app_role' => 'recipient', 'account_status' => 'active'],
        ]);
        DB::table('assistance_policy')->insert(['id' => 1, 'monthly_request_limit' => 3, 'max_request_cost' => 30000]);
        for ($id = 1; $id <= 26; $id++) {
            DB::table('assistance_requests')->insert(['id' => $id, 'user_id' => 1,
                'recipient_name' => $id === 1 ? 'Penerima Khusus' : 'Penerima '.$id, 'contact_phone' => '0800000'.$id,
                'assistance_type' => $id % 2 === 0 ? 'money' : 'staples', 'need_description' => 'Kebutuhan '.$id,
                'requested_amount' => 15000, 'status' => $id === 2 ? 'processing' : ($id === 3 ? 'cancelled' : 'pending'),
                'created_at' => sprintf('2026-12-01 00:00:%02d', $id)]);
        }
        $this->actingAs(User::findOrFail(2));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_management_page_lists_incoming_requests_with_detail_links(): void
    {
        $response = $this->get(ManageDistributions::getUrl())->assertOk()
            ->assertDontSee('Permintaan Bantuan Masuk')
            ->assertSee('Penerima 26')->assertSee('Kebutuhan 26')
            ->assertSee(AssistanceRequestResource::getUrl('view', ['record' => 26]), false);
        foreach (['Tanggal', 'Penerima', 'Bantuan', 'Metode & Nominal', 'Status', 'Aksi', 'Detail'] as $column) {
            $response->assertSee($column);
        }
        $actions = (new \ReflectionMethod(ManageDistributions::class, 'getHeaderActions'))->invoke(new ManageDistributions);
        $this->assertNull(collect($actions)->first(fn ($a) => $a->getName() === 'requests'));
    }

    public function test_distribution_actions_and_actual_payment_are_scoped_to_the_row(): void
    {
        DB::table('assistance_requests')->where('id', 1)->update(['fulfillment_method' => 'external_delivery']);
        DB::table('distributions')->insert(['id' => 1, 'request_id' => 1, 'status' => 'preparing',
            'assistance_amount' => 12000, 'shipping_fee' => 2500]);
        DB::table('deliveries')->insert(['distribution_id' => 1, 'biteship_order_id' => 'order-test']);
        $url = ManageDistributions::getUrl(['status' => 'proses']);
        $this->get($url)->assertOk()->assertSee('Aksi lainnya untuk pengajuan 1')
            ->assertSee('Lacak Biteship')->assertSee('Catat Penyaluran')->assertDontSee('Bukti Penerimaan')
            ->assertDontSee('Unggah Bukti')->assertDontSee('Rencana Rp 12.000');
        DB::table('distributions')->where('id', 1)->update(['operator_proof_path' => 'internal.jpg',
            'disbursed_at' => now(), 'completed_at' => now(), 'status' => 'completed']);
        $this->get(ManageDistributions::getUrl(['status' => 'selesai']))->assertOk()
            ->assertDontSee('Dibayar Rp 14.500')->assertDontSee('Bukti Penyaluran')->assertSee('Bukti Penerimaan')
            ->assertDontSee('Lacak Biteship')->assertDontSee('internal.jpg');
        DB::table('assistance_requests')->where('id', 1)->update(['assistance_type' => 'money', 'fulfillment_method' => 'transfer']);
        DB::table('distributions')->where('id', 1)->update(['shipping_fee' => 0, 'transfer_fee' => 2500]);
        $this->get(ManageDistributions::getUrl(['status' => 'selesai']))->assertOk()
            ->assertSee('Dibayar Rp 14.500')->assertSee('Bukti Transfer')
            ->assertDontSee('Bukti Penerimaan')->assertDontSee('Lacak Biteship');
    }

    public function test_export_matches_filters_and_never_counts_a_plan_as_money_paid(): void
    {
        DB::table('distributions')->insert([
            ['id' => 1, 'request_id' => 1, 'assistance_amount' => 12500, 'shipping_fee' => 1000, 'disbursed_at' => null],
            ['id' => 2, 'request_id' => 2, 'assistance_amount' => 12000, 'shipping_fee' => 2500, 'disbursed_at' => now()],
        ]);
        $page = new ManageDistributions();
        $page->status = 'proses';
        ob_start();
        $page->export()->sendContent();
        $csv = ob_get_clean();
        $rows = array_map(fn ($line) => str_getcsv($line, ';', '"', ''), explode("\n", trim($csv)));
        $this->assertCount(3, $rows);
        $this->assertSame(['15000', '12500', '', '', '', '', ''], array_slice($rows[2], 5));
        $this->assertSame(['12000', '2500', '', '14500'], array_slice($rows[1], 8));
        $this->assertStringNotContainsString('Penerima Khusus', $csv);
        $page->status = '';
        ob_start();
        $page->export()->sendContent();
        $this->assertCount(27, explode("\n", trim(ob_get_clean())));
    }

    public function test_search_filters_and_pagination_use_the_full_request_list(): void
    {
        $component = Livewire::test(AssistanceRequestsTable::class);
        $component->assertSee('Jatah Bulanan');
        $this->assertSame(26, $component->instance()->getFilteredTableQuery()->count());
        $component->searchTable('Penerima Khusus')->assertCanSeeTableRecords([AssistanceRequest::findOrFail(1)])
            ->assertCanNotSeeTableRecords([AssistanceRequest::findOrFail(2)]);
        $component->searchTable('')->filterTable('status', 'processing')
            ->assertCanSeeTableRecords([AssistanceRequest::findOrFail(2)])
            ->assertCanNotSeeTableRecords([AssistanceRequest::findOrFail(1)]);
        $component->resetTableFilters()->filterTable('assistance_type', 'staples');
        $this->assertSame(13, $component->instance()->getFilteredTableQuery()->count());
        $component->resetTableFilters()->set('tableRecordsPerPage', 10)->call('gotoPage', 3, 'requestsPage')
            ->assertCanSeeTableRecords([AssistanceRequest::findOrFail(1)]);
    }

    public function test_detail_links_to_the_existing_request_page(): void
    {
        Livewire::test(AssistanceRequestsTable::class)->searchTable('Penerima Khusus')
            ->assertSee(AssistanceRequestResource::getUrl('view', ['record' => 1]), false);
    }

    public function test_recipient_cannot_mount_the_table(): void
    {
        $this->actingAs(User::findOrFail(1));
        Livewire::test(AssistanceRequestsTable::class)->assertForbidden();
    }
}
