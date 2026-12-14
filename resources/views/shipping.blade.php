<x-filament-panels::page>
    @include('admin-detail-styles')
    <style>
        .shipping-card { background:#fff;border:1px solid #e8e7e2;border-radius:18px;padding:clamp(20px,3vw,32px);box-shadow:0 4px 16px #1a1f1c08; }
        .shipping-card label { display:block;margin:20px 0;font-weight:600; }
        .shipping-card input,.shipping-card select { display:block;width:100%;box-sizing:border-box;margin-top:8px;padding:12px 16px;border:1px solid #e1ddd2;border-radius:24px;background:#faf8f1;color:#172e37;font:inherit; }
        .shipping-card button { padding:12px 22px;border:0;border-radius:24px;background:#00668f;color:#fff;font:inherit;font-weight:600;cursor:pointer; }
        .shipping-card button:focus-visible,.shipping-card input:focus-visible,.shipping-card select:focus-visible { outline:3px solid #f5e26b;outline-offset:2px; }
        .shipping-card h2 { margin:24px 0 12px;font-size:1.2rem;font-weight:700; }
        .shipping-card p { margin:12px 0;line-height:1.6; }
        .shipping-card .shipping-error { color:#a42922;background:#fde9e7;padding:12px 16px;border-radius:12px; }
    </style>
    <section class="shipping-card" aria-label="Pengiriman paket bantuan">
@if ($destination->assistance_type === 'staples')
    <p><strong>Paket Sembako · Rp{{ number_format($distribution->assistance_amount, 0, ',', '.') }}</strong></p>
    @if ($delivery?->biteship_order_id)
        <p>Ongkir Rp{{ number_format($distribution->shipping_fee, 0, ',', '.') }} · Total Rp{{ number_format($distribution->assistance_amount + $distribution->shipping_fee, 0, ',', '.') }}</p>
    @endif
@endif
<p>{{ $destination->recipient_name }}<br>{{ $destination->delivery_address }}</p>
@foreach($errors->all() as $error)<p class="shipping-error" role="alert">{{ $error }}</p>@endforeach
@if($delivery)
<h2>Pengiriman tercatat</h2><p>@if ($courier = \App\Support\ServiceLabel::display($delivery->provider_name))Kurir {{ $courier }} · @endif Resi {{ $delivery->external_reference ?: 'belum terbit' }}</p>
@if($delivery->biteship_order_id)
<p>Status pengiriman: {{ $delivery->biteship_status }}</p>
<form method="post" action="{{ route('admin.shipping.track', $distribution) }}">@csrf<button>Perbarui status pengiriman</button></form>
@endif
@else
<p>Cek ongkir dapat dikenai biaya, termasuk dalam mode uji.</p>
<form method="post" action="{{ route('admin.shipping.quote', $distribution) }}">@csrf
@foreach(['origin_contact_name'=>'Nama pengirim','origin_contact_phone'=>'Telepon pengirim','origin_address'=>'Alamat penjemputan','origin_postal_code'=>'Kode pos asal','destination_postal_code'=>'Kode pos penerima','weight'=>'Berat paket (gram)'] as $key=>$label)
<label>{{ $label }}<input required name="{{ $key }}" value="{{ old($key, $key === 'weight' ? data_get($quote,'parcel.items.0.weight') : data_get($quote,'parcel.'.$key)) }}"></label>
@endforeach<button>Cek ongkir</button></form>
@if($quote && $quote['expires'] >= now()->timestamp)
<h2>Pilih layanan penjemputan</h2>
<form method="post" action="{{ route('admin.shipping.book', $distribution) }}">@csrf<input type="hidden" name="nonce" value="{{ $quote['nonce'] }}">
<label>Layanan dan ongkir<select name="service">@foreach($quote['rates'] as $i=>$rate)<option value="{{ $i }}">{{ $rate['courier_name'] ?? $rate['courier_code'] }} {{ $rate['courier_service_name'] ?? $rate['courier_service_code'] }} · Rp {{ number_format($rate['price'],0,',','.') }}</option>@endforeach</select></label>
@if(($quote['mode'] ?? null) === 'test')
<p><strong>Mode uji.</strong> Pesanan simulasi ini tidak memanggil kurir.</p>
<button>Simulasikan pesanan kurir</button>
@elseif(($quote['mode'] ?? null) === 'live')
<label><input style="display:inline;width:auto" type="checkbox" name="confirmed" value="1" required>
Saya setuju menggunakan saldo tim untuk pengiriman nyata dari {{ $quote['parcel']['origin_address'] }}.</label>
<button>Konfirmasi dan pesan kurir</button>
@else
<p class="shipping-error">Mode pengiriman belum dikenali. Hubungi pengelola, lalu cek ongkir kembali.</p>
@endif
</form>
@endif
@endif</section>
</x-filament-panels::page>
