<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class Biteship
{
    private function call(string $method, string $path, array $payload = []): array
    {
        $key = config('services.biteship.key');
        if (blank($key)) {
            throw ValidationException::withMessages(['shipping' => 'Kunci Biteship belum diatur di server.']);
        }
        try {
            $client = Http::baseUrl('https://api.biteship.com/v1')->acceptJson()->withToken($key)->timeout(12);
            $response = $method === 'GET' ? $client->get($path) : $client->post($path, $payload);
        } catch (ConnectionException) {
            throw ValidationException::withMessages(['shipping' => 'Biteship belum merespons. Coba lagi menggunakan pengiriman yang sama.']);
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
                    40001001 => 'Kode pos belum dikenali Biteship. Cocokkan kode pos asal dan tujuan dengan kelurahan masing-masing.',
                    40001002 => 'Data cek ongkir belum lengkap. Minta pengelola memeriksa data paket dan konfigurasi kurir.',
                    40001007 => 'J&T Cargo memerlukan nilai barang. Periksa nilai paket bantuan.',
                    40001010 => 'Kurir yang dipilih belum melayani rute ini. Periksa rute atau gunakan kurir lain yang aktif.',
                    40001070 => 'Kurir belum aktif di akun Biteship. Cocokkan daftar kurir server dengan menu Integrasi Kurir di dashboard Biteship.',
                    42200000 => 'Kuota cek ongkir bulanan habis. Periksa kuota di dashboard Biteship.',
                    40200000 => 'Saldo Biteship tidak cukup untuk cek ongkir tambahan. Periksa kuota dan saldo akun tim.',
                    40000001, 40101001, 40101002, 40101003, 40301001, 40301002 => 'Autentikasi Biteship gagal. Minta pengelola memeriksa kunci API di server.',
                    default => match ($status) {
                        401, 403 => 'Akses cek ongkir ditolak. Minta pengelola memeriksa kunci dan izin API Biteship.',
                        429 => 'Terlalu banyak permintaan. Tunggu sebentar sebelum cek ongkir lagi.',
                        default => 'Tarif belum berhasil diperoleh. Sampaikan kode berikut kepada pengelola.',
                    },
                };
                $reference = $code === null ? "HTTP $status" : "Biteship $code";
                throw ValidationException::withMessages(['shipping' => "$message ($reference)"]);
            }
            throw ValidationException::withMessages(['shipping' => 'Biteship belum menyetujui permintaan. Periksa layanan, alamat, saldo, dan akses API pengiriman.']);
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
            throw ValidationException::withMessages(['shipping' => 'Biteship belum memberikan nomor pesanan. Ulangi untuk mencocokkan referensi.']);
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
        return [
            'status' => $data['status'] ?? $delivery->biteship_status,
            'courier' => $delivery->provider_name,
            'waybill' => $data['waybill_id'] ?? $data['courier']['waybill_id'] ?? $delivery->external_reference,
        ];
    }
}
