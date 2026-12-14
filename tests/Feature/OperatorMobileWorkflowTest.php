<?php
namespace Tests\Feature;
use App\Models\User;
use App\Models\AssistanceRequest;
use App\Models\Distribution;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OperatorMobileWorkflowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'operator_test', 'database.connections.operator_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
        ]]);
        \DB::purge('operator_test');
        // Run only the schemas used by this flow, on the dedicated in-memory connection.
        foreach (glob(database_path('migrations/*.php')) as $file) {
            if (str_contains($file, 'create_admin_case_actions') || str_contains($file, 'harden_abuse_reports')) continue;
            (require $file)->up();
        }
    }
    private function operator(): User { return User::factory()->create(['staff_role' => 'operator', 'password' => 'Operator!12345']); }
    private function requestFixture(string $method = 'external_delivery'): AssistanceRequest
    {
        return AssistanceRequest::forceCreate(['user_id' => User::factory()->create()->id, 'assistance_type' => $method === 'transfer' ? 'money' : 'staples',
            'aid_category' => $method === 'transfer' ? 'food_funds' : 'staples', 'status' => 'pending', 'reason' => 'Pengujian', 'need_description' => 'Beras uji',
            'recipient_name' => 'Penerima Uji', 'contact_phone' => '081234567890', 'fulfillment_method' => $method,
            'requested_amount' => $method === 'transfer' ? 10000 : null, 'delivery_address' => 'Alamat tujuan pengujian', 'requested_provider' => 'Biteship']);
    }
    public function test_web_admin_and_operator_can_log_in_but_inactive_accounts_are_denied(): void
    {
        $operator = $this->operator();
        $this->postJson('/api/login', ['email' => $operator->email, 'password' => 'Operator!12345'])->assertOk()->assertJsonPath('user.staff_role', 'operator');
        $operator->forceFill(['account_status' => 'inactive'])->save();
        $this->postJson('/api/login', ['email' => $operator->email, 'password' => 'Operator!12345'])->assertForbidden();
        $admin = User::factory()->create(['staff_role' => 'super_admin', 'password' => 'Operator!12345']);
        $this->postJson('/api/login', ['email' => $admin->email, 'password' => 'Operator!12345'])->assertOk()->assertJsonPath('user.staff_role', 'super_admin');
    }
    public function test_web_admin_credentials_open_only_operator_features_in_the_mobile_api(): void
    {
        $admin = User::factory()->create(['staff_role' => 'super_admin', 'password' => 'Admin!SamePassword123']);
        $originalHash = $admin->password;
        $item = $this->requestFixture('transfer');
        \App\Models\SupportMessage::create(['user_id' => $item->user_id, 'sender_id' => $item->user_id,
            'channel' => 'recipient', 'body' => 'Pesan uji dari penerima']);
        $this->post(route('admin.login.submit'), ['email' => $admin->email, 'password' => 'Admin!SamePassword123'])->assertRedirect();
        $this->assertAuthenticatedAs($admin, 'web');
        $this->post(route('web-admin.logout'))->assertRedirect();
        $this->assertGuest('web');
        $this->app['auth']->forgetGuards();
        $login = $this->postJson('/api/login', ['email' => $admin->email, 'password' => 'Admin!SamePassword123'])
            ->assertOk()->assertJsonPath('user.id', $admin->id)->assertJsonPath('user.staff_role', 'super_admin');
        $token = $login->json('token');
        $this->withToken($token)->getJson('/api/me')->assertOk()->assertJsonPath('id', $admin->id);
        $this->getJson('/api/operator/distributions')->assertOk()->assertJsonCount(1, 'data');
        $this->postJson('/api/operator/distributions', ['request_id' => $item->id, 'assistance_amount' => 10000])->assertCreated();
        $this->getJson('/api/support-inbox')->assertOk()->assertJsonCount(1, 'data');
        $this->postJson('/api/support-inbox/'.$item->user_id.'/recipient', ['body' => 'Balasan admin uji'])->assertCreated();
        foreach (['/api/donations', '/api/profile', '/api/published-reports', '/api/donor-applications', '/api/identity-document', '/api/assistance-requests'] as $path) {
            $this->getJson($path)->assertForbidden();
        }
        $this->postJson('/api/role', ['role' => 'recipient'])->assertForbidden();
        $this->assertSame('super_admin', $admin->fresh()->staff_role);
        $this->assertSame($originalHash, $admin->fresh()->password);
        $this->assertTrue($admin->fresh()->canAccessPanel(\Filament\Facades\Filament::getPanel('admin')));

    }
    public function test_operator_access_is_restricted_and_recipient_cannot_access_management(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/operator/distributions')->assertForbidden();
        Sanctum::actingAs($this->operator());
        $this->getJson('/api/me')->assertOk();
        $this->getJson('/api/donations')->assertForbidden();
        $this->postJson('/api/assistance-requests', [])->assertForbidden();
        $this->getJson('/api/support-inbox')->assertOk();
        $this->getJson('/api/operator/distributions')->assertOk();
    }
    public function test_real_quote_and_booking_flow_is_mocked_and_idempotent(): void
    {
        Storage::fake('local');
        Http::preventStrayRequests();
        config(['services.biteship.key' => 'biteship_test.fixture']);
        Http::fake(['*/trackings/tracking-test' => Http::response(['success' => true, 'id' => 'tracking-test',
            'order_id' => 'order-test', 'status' => 'delivered', 'waybill_id' => null]),
            '*/orders/order-test' => Http::response(['success' => true, 'id' => 'order-test', 'status' => 'picked',
            'courier' => ['tracking_id' => 'tracking-test', 'waybill_id' => 'resi-test']]),
            '*/rates/couriers' => Http::response(['success' => true, 'pricing' => [['courier_code' => 'jne', 'courier_service_code' => 'reg', 'price' => 7000]]]),
            '*/orders' => Http::response(['success' => true, 'id' => 'order-test', 'price' => 8500, 'status' => 'confirmed', 'courier' => ['company' => 'jne']])]);
        Sanctum::actingAs($this->operator());
        $item = $this->requestFixture();
        $today = \Carbon\CarbonImmutable::now('Asia/Jakarta');
        $report = new \App\Support\ReportData($today->subDay(), $today->addDay());
        $initial = $report->summary()['available_for_assistance'];
        $this->getJson('/api/operator/distributions')->assertOk()->assertJsonPath('data.0.package_amount', 100000);
        $this->postJson('/api/operator/distributions', ['request_id' => $item->id])->assertCreated();
        $this->assertSame($initial - 100000, $report->summary()['available_for_assistance']);
        $d = Distribution::where('request_id', $item->id)->sole();
        $path = '/api/operator/distributions/'.$d->id.'/shipping';
        $this->postJson($path.'/quote', ['origin_contact_name' => 'Pengirim', 'origin_contact_phone' => '081234567890',
            'origin_address' => 'Alamat asal pengujian', 'origin_postal_code' => '50111', 'destination_postal_code' => '50112', 'weight' => 500])
            ->assertOk()->assertJsonPath('data.mode', 'test');
        Http::assertSentCount(1);
        $quote = $this->postJson($path.'/quote', ['origin_contact_name' => 'Pengirim', 'origin_contact_phone' => '081234567890',
            'origin_address' => 'Alamat asal pengujian', 'origin_postal_code' => '50111', 'destination_postal_code' => '50112', 'weight' => 500])->json('data');
        $body = ['nonce' => $quote['nonce'], 'service' => 0, 'mode' => 'test', 'confirmed' => true];
        $this->postJson($path.'/book', [...$body, 'mode' => 'live'])->assertConflict();
        $this->postJson($path.'/book', [...$body, 'nonce' => 'wrong'])->assertUnprocessable();
        $this->postJson($path.'/book', $body)->assertOk()->assertJsonPath('data.delivery.order_id', 'order-test');
        $this->postJson($path.'/book', $body)->assertOk();
        $this->assertSame($initial - 108500, $report->summary()['available_for_assistance']);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/orders') && $request['items'][0]['value'] === 100000);
        Http::assertSentCount(3);
        $this->getJson($path.'/track')->assertOk()->assertJsonPath('data.waybill', 'resi-test');
        $this->assertDatabaseHas('deliveries', ['distribution_id' => $d->id, 'biteship_status' => 'picked',
            'biteship_tracking_id' => 'tracking-test', 'external_reference' => 'resi-test']);
        $this->artisan('deliveries:sync')->assertSuccessful();
        $this->artisan('deliveries:sync')->assertSuccessful();
        Http::assertSentCount(5);
        $this->assertDatabaseHas('deliveries', ['distribution_id' => $d->id, 'biteship_status' => 'delivered',
            'external_reference' => 'resi-test']);
        $this->assertSame(8500, (int) $d->fresh()->shipping_fee);
        $this->assertSame(1, \DB::table('deliveries')->where('distribution_id', $d->id)->count());
        $this->postJson('/api/operator/distributions/'.$d->id.'/disburse')->assertOk()
            ->assertJsonPath('data.distribution.status', 'disbursed');
        $this->assertNull($d->fresh()->operator_proof_path);
        $this->assertSame($initial - 108500, $report->summary()['available_for_assistance']);
        $this->assertSame(108500.0, $report->summary()['total_expense']);
        $this->assertSame(0.0, $report->summary()['staples_reserved']);
        Sanctum::actingAs(User::findOrFail($item->user_id));
        $this->postJson('/api/assistance-requests/'.$item->id.'/receipt', [
            'photo' => UploadedFile::fake()->createWithContent('receipt.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jXioAAAAASUVORK5CYII=')),
        ])->assertCreated();
    }
    public function test_goods_cannot_be_disbursed_without_a_booked_courier(): void
    {
        Sanctum::actingAs($this->operator());
        $item = $this->requestFixture();
        $this->postJson('/api/operator/distributions', ['request_id' => $item->id, 'assistance_amount' => 10000, 'shipping_fee' => 9000, 'transfer_fee' => 800])->assertCreated();
        $this->assertDatabaseHas('distributions', ['request_id' => $item->id, 'assistance_amount' => 100000, 'shipping_fee' => 0, 'transfer_fee' => 0]);
        $d = Distribution::where('request_id', $item->id)->sole();
        $this->postJson('/api/operator/distributions/'.$d->id.'/disburse')->assertUnprocessable();
        $this->assertSame('preparing', $d->fresh()->status);
        $this->assertNull($d->fresh()->disbursed_at);
    }
    public function test_money_proof_and_completion_use_existing_distribution_rules(): void
    {
        Storage::fake('local');
        Sanctum::actingAs($this->operator());
        $item = $this->requestFixture('transfer');
        $this->postJson('/api/operator/distributions', ['request_id' => $item->id])->assertUnprocessable()->assertJsonValidationErrors('assistance_amount');
        $this->postJson('/api/operator/distributions', ['request_id' => $item->id, 'assistance_amount' => 10000, 'transfer_fee' => 0])->assertCreated();
        $d = Distribution::where('request_id', $item->id)->sole();
        $path = '/api/operator/distributions/'.$d->id;
        $this->postJson($path.'/complete')->assertConflict();
        $this->postJson($path.'/disburse')->assertUnprocessable()->assertJsonValidationErrors('proof');
        $this->postJson($path.'/disburse', ['proof' => UploadedFile::fake()->createWithContent('proof.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jXioAAAAASUVORK5CYII='))])->assertOk();
        $this->postJson($path.'/complete')->assertOk()->assertJsonPath('data.status', 'completed');
        $this->getJson('/api/operator/distributions?status=completed')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('summary.completed', 1);
    }
}


