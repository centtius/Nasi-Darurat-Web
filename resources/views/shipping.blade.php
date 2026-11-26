<!doctype html>
<html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pengiriman Sembako · Nasi Darurat</title>
<style>body{font:1rem/1.55 system-ui;background:#f6f7f5;color:#172e37;margin:0}main{max-width:36rem;margin:2rem auto;background:white;padding:2rem;border-radius:1rem}label{display:block;margin:1rem 0}input,select,button{font:inherit;box-sizing:border-box;padding:.7rem;width:100%}button{background:#065873;color:white;border:0;border-radius:.5rem;cursor:pointer}a{color:#065873}.error{color:#942b20}</style>
<main><a href="{{ \App\Filament\Resources\DistributionResource::getUrl('index') }}">← Penyaluran</a>
<h1>Pengiriman paket bantuan</h1><p>{{ $destination->recipient_name }}<br>{{ $destination->delivery_address }}</p>
@foreach($errors->all() as $error)<p class="error" role="alert">{{ $error }}</p>@endforeach
@if($delivery)
<h2>Pengiriman tercatat</h2><p>Kurir {{ $delivery->provider_name }} · Resi {{ session('tracking.waybill') ?: ($delivery->external_reference ?: 'belum terbit') }}</p>
@if($delivery->biteship_order_id)
<p>Status Biteship: {{ session('tracking.status') ?: $delivery->biteship_status }}</p>
<form method="post" action="{{ route('admin.shipping.track', $distribution) }}">@csrf<button>Perbarui status pengiriman</button></form>
@endif
@else
<form method="post" action="{{ route('admin.shipping.quote', $distribution) }}">@csrf
@foreach(['origin_contact_name'=>'Nama pengirim','origin_contact_phone'=>'Telepon pengirim','origin_address'=>'Alamat penjemputan','origin_postal_code'=>'Kode pos asal','destination_postal_code'=>'Kode pos penerima','weight'=>'Berat paket (gram)'] as $key=>$label)
<label>{{ $label }}<input required name="{{ $key }}" value="{{ old($key, $key === 'weight' ? data_get($quote,'parcel.items.0.weight') : data_get($quote,'parcel.'.$key)) }}"></label>
@endforeach<button>Cek ongkir</button></form>
@if($quote && $quote['expires'] >= now()->timestamp)
<h2>Pilih layanan penjemputan</h2>
<form method="post" action="{{ route('admin.shipping.book', $distribution) }}">@csrf<input type="hidden" name="nonce" value="{{ $quote['nonce'] }}">
<label>Layanan dan ongkir<select name="service">@foreach($quote['rates'] as $i=>$rate)<option value="{{ $i }}">{{ $rate['courier_name'] ?? $rate['courier_code'] }} {{ $rate['courier_service_name'] ?? $rate['courier_service_code'] }} · Rp {{ number_format($rate['price'],0,',','.') }}</option>@endforeach</select></label>
<p>Kurir akan menjemput paket di {{ $quote['parcel']['origin_address'] }}. Pemesanan menggunakan saldo pengiriman tim sesuai mode akun Biteship.</p><button>Konfirmasi dan pesan kurir</button></form>
@endif
@endif</main></html>
