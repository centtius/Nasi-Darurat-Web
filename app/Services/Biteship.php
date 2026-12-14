<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class Biteship
{
    public function mode(): string
    {
        $key = (string) config('services.biteship.key');
        return str_starts_with($key, 'biteship_test.') ? 'test' : (str_starts_with($key, 'biteship_live.') ? 'live' : 'unknown');
    }

    private function call(string $method, string $path, array $payload = []): array
    {
        $key = config('services.biteship.key');
        if (blank($key)) {
            throw ValidationException::withMessages(['shipping' => 'Pengiriman belum tersedia. Hubungi pengelola.']);
        }
        try {
            $client = Http::baseUrl('https://api.biteship.com/v1')->acceptJson()->withToken($key)->withoutRedirecting()->timeout(12);
            $response = $method === 'GET' ? $client->get($path) : $client->post($path, $payload);
        } catch (ConnectionException) {
            throw ValidationException::withMessages(['shipping' => 'Layanan pengiriman belum merespons. Coba lagi menggunakan pengiriman yang sama.']);
        }
        $data = $response->json();
        if ($path === 'orders' && ($data['code'] ?? null) == 40002060 &&
            filled($data['details']['order_id'] ?? null)) {
            $order = $this->order($data['details']['order_id']);
            if (($order['reference_id'] ?? null) === $payload['reference_id']) {
                return $order;
            }
        }
        if (! $response->successful() || ($data['success'] ?? false) !== true) {
            if ($path === 'rates/couriers') {
                $status = $response->status();
                $code = filter_var($data['code'] ?? null, FILTER_VALIDATE_INT) ?: null;
                Log::warning('Biteship menolak cek ongkir.', ['http_status' => $status, 'code' => $code]);
                $message = match ($code) {
                    40001001 => 'Kode pos belum dikenali. Cocokkan kode pos asal dan tujuan dengan kelurahan masing-masing.',
                    40001002 => 'Data cek ongkir belum lengkap. Minta pengelola memeriksa data paket dan konfigurasi kurir.',
                    40001007 => 'J&T Cargo memerlukan nilai barang. Periksa nilai paket bantuan.',
                    40001010 => 'Kurir yang dipilih belum melayani rute ini. Periksa rute atau gunakan kurir lain yang aktif.',
                    40001070 => 'Kurir belum aktif. Pilih kurir lain atau hubungi pengelola.',
                    42200000 => 'Kuota cek ongkir bulanan habis. Hubungi pengelola.',
                    40200000 => 'Saldo tim tidak cukup untuk cek ongkir tambahan.',
                    40000001, 40101001, 40101002, 40101003, 40301001, 40301002 => 'Akses pengiriman gagal. Hubungi pengelola.',
                    default => match ($status) {
                        401, 403 => 'Akses cek ongkir ditolak. Hubungi pengelola.',
                        429 => 'Terlalu banyak permintaan. Tunggu sebentar sebelum cek ongkir lagi.',
                        default => 'Tarif belum berhasil diperoleh. Sampaikan kode berikut kepada pengelola.',
                    },
                };
                $reference = $code === null ? "HTTP $status" : "Kode $code";
                throw ValidationException::withMessages(['shipping' => "$message ($reference)"]);
            }
            throw ValidationException::withMessages(['shipping' => 'Pengiriman belum berhasil. Periksa layanan, alamat, dan saldo tim.']);
        }
        return $data;
    }

    public function rates(array $parcel): array
    {
        $data = $this->call('POST', 'rates/couriers', [
            'origin_postal_code' => (int) $parcel['origin_postal_code'],
            'destination_postal_code' => (int) $parcel['destination_postal_code'],
            'couriers' => config('services.biteship.couriers'),
            'items' => $parcel['items'],
        ]);
        return collect($data['pricing'] ?? [])->filter(fn ($rate) =>
            filled($rate['courier_code'] ?? null) && filled($rate['courier_service_code'] ?? null)
            && is_numeric($rate['price'] ?? null)
            && in_array('pickup', $rate['available_collection_method'] ?? ['pickup'], true)
        )->values()->all();
    }

    public function book(array $payload): array
    {
        $payload['origin_postal_code'] = (int) $payload['origin_postal_code'];
        $payload['destination_postal_code'] = (int) $payload['destination_postal_code'];
        $order = $this->call('POST', 'orders', $payload);
        if (blank($order['id'] ?? null)) {
            throw ValidationException::withMessages(['shipping' => 'Nomor pesanan belum tersedia. Periksa status pesanan sebelum mencoba lagi.']);
        }
        return $order;
    }

    public function order(string $id): array
    {
        return $this->call('GET', 'orders/'.rawurlencode($id));
    }

    public function tracking(object $delivery): array
    {
        $data = $delivery->biteship_tracking_id
            ? $this->call('GET', 'trackings/'.rawurlencode($delivery->biteship_tracking_id))
            : $this->order($delivery->biteship_order_id);
        $expected = $delivery->biteship_tracking_id ?: $delivery->biteship_order_id;
        if ((isset($data['id']) && $data['id'] !== $expected)
            || (isset($data['order_id']) && $data['order_id'] !== $delivery->biteship_order_id)
            || blank($data['status'] ?? null)) {
            throw ValidationException::withMessages(['shipping' => 'Status pengiriman belum dapat dicocokkan dengan pesanan.']);
        }
        $waybill = $data['waybill_id'] ?? $data['courier']['waybill_id'] ?? null;
        $trackingId = $delivery->biteship_tracking_id ?: ($data['courier']['tracking_id'] ?? null);

        // The courier status is shared. Receipt approval remains a separate admin decision.
        $delivery = DB::transaction(function () use ($delivery, $data, $waybill, $trackingId) {
            $row = DB::table('deliveries')->where('id', $delivery->id)
                ->where('biteship_order_id', $delivery->biteship_order_id)->lockForUpdate()->firstOrFail();
            if ($row->biteship_status !== $delivery->biteship_status && $row->biteship_status !== $data['status']) {
                return $row;
            }
            $changes = [
                'biteship_status' => $data['status'],
                'external_reference' => filled($waybill) ? $waybill : $row->external_reference,
                'biteship_tracking_id' => $row->biteship_tracking_id ?: $trackingId,
                'updated_at' => now(),
            ];
            DB::table('deliveries')->where('id', $row->id)->update($changes);
            return (object) array_merge((array) $row, $changes);
        });
        return [
            'status' => $delivery->biteship_status,
            'courier' => \App\Support\ServiceLabel::display($delivery->provider_name, 'Belum tersedia'),
            'waybill' => $delivery->external_reference,
        ];
    }
}
