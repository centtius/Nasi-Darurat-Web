<?php

namespace Tests\Unit;

use App\Services\Biteship;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BiteshipRatesTest extends TestCase
{
    private const PARCEL = [
        'origin_postal_code' => '50111',
        'destination_postal_code' => '50112',
        'items' => [['name' => 'Sembako', 'quantity' => 1, 'value' => 30000, 'weight' => 700]],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.biteship.key' => 'fixture', 'logging.default' => 'null']);
        Http::preventStrayRequests();
    }

    public function test_valid_form_sends_numeric_postal_codes_and_returns_pickup_services(): void
    {
        $rate = ['courier_code' => 'jne', 'courier_service_code' => 'reg', 'price' => 15000];
        Http::fake(['*/rates/couriers' => Http::response(['success' => true, 'pricing' => [$rate]])]);
        $this->assertSame([$rate], (new Biteship())->rates(self::PARCEL));
        Http::assertSent(fn (Request $request) =>
            $request['origin_postal_code'] === 50111 && $request['destination_postal_code'] === 50112
        );
    }

    public static function rateErrors(): array
    {
        return [
            [400, '40001001', 'Kode pos', 'Kode 40001001'],
            [400, 40001070, 'Kurir belum aktif', 'Kode 40001070'],
            [402, 40200000, 'Saldo', 'Kode 40200000'],
            [422, 42200000, 'Kuota', 'Kode 42200000'],
            [403, null, 'Akses', 'HTTP 403'],
            [502, null, 'Tarif', 'HTTP 502'],
        ];
    }

    #[DataProvider('rateErrors')]
    public function test_rejected_quote_gives_safe_action_and_reference(int $status, int|string|null $code, string $action, string $reference): void
    {
        Http::fake(['*/rates/couriers' => Http::response(['success' => false, 'code' => $code, 'error' => 'private upstream detail'], $status)]);
        try {
            (new Biteship())->rates(self::PARCEL);
            $this->fail('Penolakan tarif semestinya menghasilkan pesan pada formulir.');
        } catch (ValidationException $exception) {
            $message = $exception->errors()['shipping'][0];
            $this->assertStringNotContainsStringIgnoringCase('biteship', $message);
            $this->assertStringContainsString($action, $message);
            $this->assertStringContainsString($reference, $message);
            $this->assertStringNotContainsString('private upstream detail', $message);
        }
    }
}
