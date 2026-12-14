<button type="button" class="us-btn ghost us-proof-btn" x-on:click="open = true">
    {{ $invoice['paid'] ? 'Lihat Bukti Pembayaran' : 'Lihat Invoice' }}
</button>
<template x-teleport="body">
    <div x-show="open" x-cloak x-on:keydown.escape.window="open = false" class="us-modal-bg">
        <div class="us-modal" x-on:click.outside="open = false" role="dialog" aria-modal="true" aria-labelledby="invoice-title-{{ $donationId }}">
            <h3 id="invoice-title-{{ $donationId }}">{{ $invoice['paid'] ? 'Bukti Pembayaran' : 'Invoice Donasi' }}</h3>
            <p class="sub">{{ $invoice['paid'] ? 'Pembayaran telah terkonfirmasi pada sistem.' : 'Tagihan ini bukan bukti pembayaran. Status mengikuti konfirmasi pembayaran dari server.' }}</p>
            <dl>
                <dt>Order ID</dt><dd>{{ $invoice['order_id'] ?: '—' }}</dd>
                <dt>ID Tagihan</dt><dd>{{ $invoice['trx_id'] ?: '—' }}</dd>
                <dt>Status</dt><dd>{{ $invoice['status'] }}</dd>
                <dt>Nominal</dt><dd>{{ $invoice['amount'] }}</dd>
                <dt>Metode</dt><dd>{{ $invoice['method'] ?: 'Belum tercatat' }}</dd>
                @if ($invoice['paid'])
                    <dt>Dibayar</dt><dd>{{ $invoice['paid_at'] ?: 'Belum tercatat' }}</dd>
                @else
                    <dt>Batas pembayaran</dt><dd>{{ $invoice['expires_at'] ?: 'Belum tersedia' }}</dd>
                @endif
            </dl>
            @if (!$invoice['url'])
                <p class="sub" style="margin-top:1rem">Tautan invoice belum tersedia. Periksa transaksi bersama pengelola sebelum membuat tagihan baru.</p>
            @endif
            <div class="foot">
                @if ($invoice['url'])
                    <a class="us-btn ghost" href="{{ $invoice['url'] }}" target="_blank" rel="noopener noreferrer">{{ $invoice['paid'] ? 'Lihat transaksi' : 'Buka tagihan' }}</a>
                @endif
                <button type="button" class="us-btn primary" x-on:click="open = false">Tutup</button>
            </div>
        </div>
    </div>
</template>
