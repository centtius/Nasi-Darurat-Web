<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Distribution;
use App\Services\Biteship;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShippingController extends Controller
{
    private function destination(Distribution $distribution): object
    {
        return DB::table('assistance_requests')->where('id', $distribution->request_id)
            ->whereNull('deleted_at')->where('fulfillment_method', 'external_delivery')->firstOrFail();
    }

    private function quoteKey(Distribution $distribution): string
    {
        return 'shipping_quote_'.$distribution->id;
    }

    public function show(Request $request, Distribution $distribution)
    {
        $destination = $this->destination($distribution);
        $delivery = DB::table('deliveries')->where('distribution_id', $distribution->id)->first();
        $quote = $request->session()->get($this->quoteKey($distribution));
        return view('shipping', compact('distribution', 'destination', 'delivery', 'quote'));
    }

    public function quote(Request $request, Distribution $distribution, Biteship $api)
    {
        $destination = $this->destination($distribution);
        $this->assertOpen($distribution, $destination);
        $request->session()->forget($this->quoteKey($distribution));
        $form = $request->validate([
            'origin_contact_name' => 'required|string|max:100', 'origin_contact_phone' => 'required|regex:/^\+?[0-9]{8,16}$/',
            'origin_address' => 'required|string|min:8|max:500', 'origin_postal_code' => 'required|digits:5',
            'destination_postal_code' => 'required|digits:5', 'weight' => 'required|integer|min:1|max:100000',
        ]);
        $parcel = collect($form)->except('weight')->all();
        $parcel['items'] = [['name' => 'Paket bantuan', 'value' => (int) $distribution->assistance_amount,
            'quantity' => 1, 'weight' => (int) $form['weight']]];
        $rates = $api->rates($parcel);
        if (! $rates) {
            throw ValidationException::withMessages(['shipping' => 'Tidak tersedia layanan jemput untuk rute dan berat ini.']);
        }
        $request->session()->put($this->quoteKey($distribution), ['parcel' => $parcel, 'rates' => $rates,
            'expires' => now()->addMinutes(10)->timestamp, 'nonce' => (string) \Illuminate\Support\Str::uuid()]);
        return redirect()->route('admin.shipping.show', $distribution);
    }

    private function assertOpen(Distribution $distribution, object $destination): void
    {
        abort_unless(in_array($destination->status, ['approved', 'processing'], true)
            && in_array($distribution->status, ['preparing', 'disbursed'], true), 409, 'Penyaluran sudah ditutup atau belum disetujui.');
    }

    public function book(Request $request, Distribution $distribution, Biteship $api)
    {
        $request->validate(['nonce' => 'required|string', 'service' => 'required|integer|min:0']);
        DB::transaction(function () use ($request, $distribution, $api) {
            $locked = Distribution::lockForUpdate()->findOrFail($distribution->id);
            $existing = DB::table('deliveries')->where('distribution_id', $locked->id)->first();
            if ($existing?->biteship_order_id) {
                return;
            }
            abort_if($existing, 409, 'Pengiriman lain sudah tercatat untuk penyaluran ini.');
            $dest = $this->destination($locked);
            $this->assertOpen($locked, $dest);
            $quote = $request->session()->get($this->quoteKey($locked));
            if (! $quote || $quote['nonce'] !== $request->input('nonce') || $quote['expires'] < now()->timestamp ||
                ! isset($quote['rates'][$request->integer('service')])) {
                throw ValidationException::withMessages(['shipping' => 'Cek ongkir kembali sebelum memesan.']);
            }
            $rate = $quote['rates'][$request->integer('service')];
            $order = $api->book([...$quote['parcel'], 'destination_contact_name' => $dest->recipient_name,
                'destination_contact_phone' => $dest->contact_phone, 'destination_address' => $dest->delivery_address,
                'courier_company' => $rate['courier_code'], 'courier_type' => $rate['courier_service_code'],
                'delivery_type' => 'now', 'origin_collection_method' => 'pickup', 'reference_id' => 'nasi-darurat-distribution-'.$locked->id]);
            DB::table('deliveries')->insert(['distribution_id' => $locked->id, 'created_by' => $request->user()->id,
                'method' => 'external_delivery', 'provider_name' => $order['courier']['company'] ?? $rate['courier_code'],
                'external_reference' => $order['courier']['waybill_id'] ?? null, 'biteship_order_id' => $order['id'],
                'biteship_tracking_id' => $order['courier']['tracking_id'] ?? null, 'biteship_status' => $order['status'] ?? 'confirmed',
                'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
            $locked->forceFill(['shipping_fee' => $order['price'] ?? $rate['price']])->save();
        });
        $request->session()->forget($this->quoteKey($distribution));
        return redirect()->route('admin.shipping.show', $distribution);
    }

    public function track(Distribution $distribution, Biteship $api)
    {
        $delivery = DB::table('deliveries')->where('distribution_id', $distribution->id)->whereNotNull('biteship_order_id')->firstOrFail();
        $tracking = $api->tracking($delivery);
        return redirect()->route('admin.shipping.show', $distribution)->with('tracking', $tracking);
    }
}
