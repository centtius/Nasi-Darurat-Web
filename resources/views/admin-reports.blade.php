<x-filament-panels::page>
    @php
        $money = fn ($v) => \App\Support\ReportData::rp($v);
        $number = fn ($v) => number_format((int) $v, 0, ',', '.');
        $label = fn ($v) => \App\Support\ReportData::label($v);
        $date = fn ($v) => \App\Support\ReportData::date($v);
        $requestCount = array_sum(array_column($statuses, 'total'));
        $chartMax = max(1, ...array_column($trend, 'income'), ...array_column($trend, 'expense'));
        $cards = [
            ['Donasi terverifikasi', $money($summary['income']), $number($summary['donations']).' donasi · '.$number($summary['donors']).' donatur unik', 'heroicon-o-arrow-down-left', 'green'],
            ['Biaya penyaluran', $money($summary['expense']), 'Bantuan + ongkir + biaya transfer', 'heroicon-o-arrow-up-right', 'blue'],
            ['Pencairan bantuan', $number($summary['distributions']), $number($summary['recipients']).' penerima unik', 'heroicon-o-truck', 'yellow'],
            ['Pengajuan dibuat', $number($requestCount), 'Termasuk pengajuan yang diarsipkan', 'heroicon-o-document-text', 'neutral'],
        ];
    @endphp
    <style>
        .nr { color:#1d302f; display:grid; gap:22px; min-width:0; }
        .nr *, .nr *::before, .nr *::after { box-sizing:border-box; }
        .nr h2,.nr h3,.nr p { margin:0; }
        .nr button { font:inherit; cursor:pointer; }
        .nr button:disabled { opacity:.45; cursor:default; }
        .nr button:focus-visible,.nr input:focus-visible { outline:3px solid #77bce5; outline-offset:3px; }
        .nr-hero { display:flex; justify-content:space-between; align-items:center; gap:20px; flex-wrap:wrap; }
        .nr-eyebrow { font-size:11px; font-weight:800; letter-spacing:.15em; color:#007294; margin-bottom:8px!important; }
        .nr-hero h2 { font-size:clamp(24px,3vw,34px); line-height:1.15; font-weight:750; letter-spacing:-.04em; }
        .nr-muted { color:#60706a; font-size:13px; line-height:1.6; }
        .nr-period { margin-top:8px!important; font-size:14px; color:#576962; }
        .nr-actions { display:flex; gap:9px; flex-wrap:wrap; }
        .nr-btn { border:1px solid #dbe1dc; border-radius:12px; background:#fff; padding:11px 15px; font-size:13px!important; font-weight:650!important; display:inline-flex; align-items:center; justify-content:center; gap:8px; color:#24433d; }
        .nr-btn svg { width:17px; height:17px; }
        .nr-btn.primary { background:#00668f; border-color:#00668f; color:#fff; }
        .nr-btn:hover { filter:brightness(.97); }
        .nr-panel { background:white; border:1px solid #e8e8df; border-radius:22px; padding:24px; min-width:0; box-shadow:0 3px 10px #243b2e04; }
        .nr-filters { display:flex; flex-wrap:wrap; align-items:flex-end; gap:14px; }
        .nr-field { display:grid; gap:7px; flex:1 1 180px; }
        .nr-field label { font-size:13px; font-weight:650; }
        .nr-field input { width:100%; border:1px solid #dce1d9; border-radius:11px; min-height:44px; font-size:14px; background:#fcfcf9; color:#183732; }
        .nr-error { color:#b42318; font-size:12px; }
        .nr-presets { display:flex; align-items:center; gap:7px; flex-wrap:wrap; margin-top:16px; }
        .nr-presets span { font-size:12px; color:#67766f; margin-right:4px; }
        .nr-presets button { border:1px solid #e0e5dc; border-radius:999px; padding:6px 12px; font-size:12px; background:#fff; }
        .nr-note { background:#f3f8fb; border:1px solid #dcebf2; border-radius:14px; padding:14px 17px; font-size:12px; line-height:1.8; color:#3c5a66; }
        .nr-note strong { color:#244a5a; }
        .nr-cards { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:14px; }
        .nr-card { border-radius:20px; padding:21px; border:1px solid #e1e9e2; background:#fff; min-width:0; }
        .nr-card.green { background:#edf8f0; border-color:#d9ebdd; }
        .nr-card.blue { background:#edf5fc; border-color:#dce9f3; }
        .nr-card.yellow { background:#fff9de; border-color:#eee8cb; }
        .nr-card.neutral { background:#f4f2ec; border-color:#e9e5da; }
        .nr-card-top { display:flex; align-items:center; justify-content:space-between; gap:10px; color:#475f54; font-size:12px; font-weight:650; }
        .nr-card-top svg { width:19px; height:19px; flex-shrink:0; }
        .nr-value { font-size:clamp(21px,2.05vw,29px); font-weight:780; letter-spacing:-.04em; margin:18px 0 6px!important; overflow-wrap:anywhere; }
        .nr-card small { font-size:11px; color:#5a6b62; line-height:1.5; display:block; }
        .nr-grid { display:grid; grid-template-columns:1.1fr 1fr; gap:18px; align-items:start; }
        .nr-panel h3 { font-size:17px; font-weight:700; letter-spacing:-.02em; margin-bottom:5px; }
        .nr-costs { margin-top:19px; display:grid; gap:13px; }
        .nr-costs div { display:flex; justify-content:space-between; gap:16px; font-size:13px; }
        .nr-costs strong { white-space:nowrap; font-weight:650; }
        .nr-costs .total { border-top:1px solid #e6ebe5; padding-top:14px; font-weight:750; }
        .nr-types { display:grid; gap:8px; margin-top:20px; }
        .nr-type { display:flex; justify-content:space-between; align-items:center; gap:16px; padding:12px 14px; background:#faf9f4; border-radius:12px; font-size:12px; }
        .nr-type strong { display:block; margin-bottom:3px; font-size:13px; }
        .nr-status-list { display:grid; gap:15px; margin-top:21px; }
        .nr-status-row { display:flex; justify-content:space-between; gap:12px; font-size:12px; margin-bottom:7px; }
        .nr-status-bar { height:6px; border-radius:99px; background:#f0f1eb; overflow:hidden; }
        .nr-status-bar i { display:block; height:100%; border-radius:99px; background:#53a4bb; }
        .nr-status-item[data-status="completed"] i { background:#49a778; }
        .nr-status-item[data-status="rejected"] i,.nr-status-item[data-status="cancelled"] i { background:#d3957c; }
        .nr-legend { display:flex; gap:18px; flex-wrap:wrap; font-size:12px; color:#54685d; margin:17px 0; }
        .nr-legend span { display:inline-flex; gap:7px; align-items:center; }
        .nr-dot { width:9px; height:9px; border-radius:3px; display:inline-block; background:#438f78; }
        .nr-dot.expense { background:#247ba3; }
        .nr-scroll { overflow-x:auto; max-width:100%; }
        .nr-chart { display:flex; gap:20px; align-items:flex-end; min-height:170px; padding:10px 6px 0; }
        .nr-month { flex:1 0 80px; text-align:center; max-width:160px; }
        .nr-bars { display:flex; gap:6px; align-items:flex-end; justify-content:center; height:120px; border-bottom:1px solid #e4e9df; }
        .nr-bars i { display:block; width:23px; max-width:35%; border-radius:5px 5px 0 0; background:#438f78; }
        .nr-bars i.expense { background:#247ba3; }
        .nr-month span { font-size:11px; color:#607064; display:block; margin-top:10px; }
        .nr-chart-caption { font-size:11px; color:#66776a; margin-top:15px!important; }
        .nr-trend-table { width:100%; margin-top:20px; font-size:12px; border-collapse:collapse; }
        .nr-trend-table th,.nr-trend-table td { padding:10px 8px; border-top:1px solid #eef0e9; text-align:right; }
        .nr-trend-table th:first-child,.nr-trend-table td:first-child { text-align:left; }
        .nr-trend-table th { color:#5a6a61; font-weight:600; }
        .nr-tabs { display:flex; flex-wrap:wrap; gap:8px; margin:20px 0 15px; }
        .nr-tabs button { padding:9px 14px; border:1px solid #e2e6dd; border-radius:10px; font-size:12px; font-weight:600; }
        .nr-tabs button[aria-pressed="true"] { background:#eaf5fa; color:#00668f; border-color:#b5d7e5; }
        .nr-table { border-collapse:collapse; width:100%; min-width:690px; font-size:12px; }
        .nr-table th { text-align:left; padding:13px 12px; background:#f4f3eb; color:#536056; font-weight:650; white-space:nowrap; }
        .nr-table td { padding:15px 12px; border-bottom:1px solid #eeeee6; vertical-align:top; }
        .nr-table .numeric { text-align:right; white-space:nowrap; font-variant-numeric:tabular-nums; }
        .nr-table small { display:block; font-size:10px; color:#718076; margin-top:5px; }
        .nr-empty { text-align:center; padding:30px 16px; color:#65756b; font-size:13px; line-height:1.7; background:#fbfbf6; border:1px dashed #dce4d9; border-radius:14px; margin-top:17px; }
        .nr-empty strong { display:block; color:#354e42; font-size:14px; margin-bottom:5px; }
        .nr-pagination { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; margin-top:17px; }
        .nr-pagination .nr-btn { padding:7px 12px; }
        .nr-print-only { display:none; }
        .nr [wire\:loading] { font-size:12px; }
        @media(max-width:1100px) { .nr-cards { grid-template-columns:repeat(2,minmax(0,1fr)); } }
        @media(max-width:720px) { .nr-grid { grid-template-columns:1fr; } .nr-panel { padding:18px; } .nr-card { padding:17px; } .nr-hero { align-items:flex-start; } .nr-value { font-size:22px; } }
        @media(max-width:420px) { .nr-cards { grid-template-columns:1fr; } }
        @media print {
            @page { size:A4 landscape; margin:12mm; }
            body * { visibility:hidden; }
            .nr,.nr * { visibility:visible; }
            .nr { position:absolute; top:0; left:0; width:100%; display:block; color:#000; }
            .nr > * { margin-bottom:15px; }
            .nr .nr-no-print { display:none!important; }
            .nr .nr-print-only { display:block; }
            .nr .nr-panel,.nr .nr-card { box-shadow:none; break-inside:avoid; }
            .nr-cards { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); }
            .nr-grid { display:grid; grid-template-columns:1fr 1fr; }
            .nr-scroll { overflow:visible; }
            .nr-chart { display:none; }
            .nr-table { min-width:0; font-size:10px; }
            .nr-value { font-size:22px; }
            .nr th { background:#f0f0e8!important; print-color-adjust:exact; }
        }
    </style>

    <div class="nr" wire:loading.attr="aria-busy">
        <header class="nr-hero">
            <div>
                <p class="nr-eyebrow">TRANSPARANSI BANTUAN</p>
                <h2>Setiap bantuan, ada ceritanya.</h2>
                <p class="nr-period">Laporan Nasi Darurat · {{ $period }} · WIB</p>
            </div>
            <div class="nr-actions nr-no-print">
                <button type="button" class="nr-btn" x-on:click="window.print()"><x-filament::icon icon="heroicon-o-printer" /> Cetak / Simpan PDF</button>
                <button type="button" class="nr-btn primary" wire:click="exportCsv" wire:loading.attr="disabled" wire:target="exportCsv"><x-filament::icon icon="heroicon-o-arrow-down-tray" /> Unduh laporan CSV</button>
            </div>
        </header>

        <section class="nr-panel nr-no-print" aria-label="Filter periode laporan">
            <form wire:submit="applyFilters" class="nr-filters">
                <div class="nr-field"><label for="report-from">Tanggal mulai</label><input type="date" id="report-from" wire:model="draftFrom" min="2000-01-01" max="2100-12-31" required>@error('draftFrom')<span class="nr-error" role="alert">{{ $message }}</span>@enderror</div>
                <div class="nr-field"><label for="report-until">Tanggal akhir</label><input type="date" id="report-until" wire:model="draftUntil" min="2000-01-01" max="2100-12-31" required>@error('draftUntil')<span class="nr-error" role="alert">{{ $message }}</span>@enderror</div>
                <button type="submit" class="nr-btn primary" wire:loading.attr="disabled">Tampilkan laporan</button>
            </form>
            <div class="nr-presets"><span>Pilih cepat</span><button type="button" wire:click="preset('month')">Bulan ini</button><button type="button" wire:click="preset('previous')">Bulan lalu</button><button type="button" wire:click="preset('year')">Tahun ini</button><span wire:loading wire:target="applyFilters,preset,selectDetail,goTo">Memuat laporan…</span></div>
        </section>

        <div class="nr-note"><strong>Cara membaca:</strong> donasi dihitung saat <strong>diverifikasi</strong>; penyaluran saat <strong>dicairkan</strong>. Pengajuan dikelompokkan berdasarkan tanggal dibuat, dengan status saat laporan dibuka. Semua tanggal memakai WIB. Data uji/sandbox yang tersimpan dapat termasuk; angka ini bukan saldo rekening.</div>

        <div class="nr-cards">
            @foreach ($cards as [$title, $value, $hint, $icon, $tone])
                <article class="nr-card {{ $tone }}"><div class="nr-card-top"><span>{{ $title }}</span><x-filament::icon :icon="$icon" /></div><p class="nr-value">{{ $value }}</p><small>{{ $hint }}</small></article>
            @endforeach
        </div>

        <div class="nr-grid">
            <section class="nr-panel" aria-labelledby="report-expenses">
                <h3 id="report-expenses">Ke mana bantuan disalurkan?</h3><p class="nr-muted">Penyaluran untuk makan, sembako, dan obat pada periode terpilih.</p>
                <div class="nr-types">
                    @foreach ($needs as $need)
                        <div class="nr-type"><div><strong>{{ $need['label'] }}</strong><span>{{ $number($need['total']) }} bantuan dicairkan</span></div><strong>{{ $money($need['amount']) }}</strong></div>
                    @endforeach
                </div>
                <div class="nr-costs"><div class="total"><span>Total penyaluran</span><strong>{{ $money($summary['expense']) }}</strong></div></div>
                <p class="nr-muted" style="margin-top:16px;font-size:11px">Nominal termasuk ongkir dan biaya transfer yang tercatat. Pencairan yang pengirimannya dihentikan tetap dihitung; pengembalian dana belum menjadi pengurang.</p>
            </section>
            <section class="nr-panel" aria-labelledby="report-statuses">
                <h3 id="report-statuses">Perjalanan pengajuan</h3><p class="nr-muted">{{ $number($requestCount) }} pengajuan dibuat pada periode ini.</p>
                @if ($statuses)
                    <div class="nr-status-list">
                        @foreach ($statuses as $status)
                            <div class="nr-status-item" data-status="{{ $status->status }}"><div class="nr-status-row"><span>{{ $label($status->status) }}@if ($status->archived) <small> · {{ $number($status->archived) }} diarsipkan</small>@endif</span><strong>{{ $number($status->total) }}</strong></div><div class="nr-status-bar" aria-hidden="true"><i style="width:{{ $requestCount ? round($status->total / $requestCount * 100, 1) : 0 }}%"></i></div></div>
                        @endforeach
                    </div>
                @else
                    <div class="nr-empty"><strong>Belum ada pengajuan</strong>Coba pilih periode lain untuk melihat riwayat bantuan.</div>
                @endif
            </section>
        </div>

        <section class="nr-panel" aria-labelledby="report-trend">
            <h3 id="report-trend">Donasi & penyaluran per bulan</h3><p class="nr-muted">Bulan di awal dan akhir mengikuti batas tanggal yang kamu pilih.</p>
            <div class="nr-legend"><span><i class="nr-dot"></i>Donasi terverifikasi</span><span><i class="nr-dot expense"></i>Biaya penyaluran</span></div>
            @if ($summary['income'] > 0 || $summary['expense'] > 0)
                <div class="nr-scroll"><div class="nr-chart" aria-hidden="true">
                    @foreach ($trend as $month)
                        <div class="nr-month"><div class="nr-bars"><i style="height:{{ round($month['income'] / $chartMax * 120, 1) }}px"></i><i class="expense" style="height:{{ round($month['expense'] / $chartMax * 120, 1) }}px"></i></div><span>{{ $month['label'] }}</span></div>
                    @endforeach
                </div></div>
            @else
                <div class="nr-empty"><strong>Belum ada transaksi tercatat pada periode ini</strong>Donasi yang belum terverifikasi dan penyaluran yang belum dicairkan tidak masuk perhitungan.</div>
            @endif
            <div class="nr-scroll"><table class="nr-trend-table"><caption class="nr-print-only">Ringkasan bulanan (rupiah)</caption><thead><tr><th scope="col">Bulan</th><th scope="col">Donasi terverifikasi</th><th scope="col">Biaya penyaluran</th></tr></thead><tbody>@foreach ($trend as $month)<tr><th scope="row">{{ $month['label'] }}</th><td>{{ $money($month['income']) }}</td><td>{{ $money($month['expense']) }}</td></tr>@endforeach</tbody></table></div>
        </section>

        <section class="nr-panel" aria-labelledby="report-detail">
            <h3 id="report-detail">Rincian transaksi</h3><p class="nr-muted">Cocokkan angka ringkasan dengan transaksi sumbernya.</p>
            <div class="nr-tabs nr-no-print" role="group" aria-label="Jenis rincian"><button type="button" wire:click="selectDetail('donations')" aria-pressed="{{ $this->detail === 'donations' ? 'true' : 'false' }}">Donasi terverifikasi</button><button type="button" wire:click="selectDetail('distributions')" aria-pressed="{{ $this->detail === 'distributions' ? 'true' : 'false' }}">Penyaluran dicairkan</button></div>
            <p class="nr-print-only">{{ $this->detail === 'donations' ? 'Donasi terverifikasi' : 'Penyaluran dicairkan' }} · Halaman {{ $page }} dari {{ $last }}</p>
            @if ($rows->isEmpty())
                <div class="nr-empty"><strong>{{ $this->detail === 'donations' ? 'Belum ada donasi terverifikasi' : 'Belum ada penyaluran yang dicairkan' }}</strong>Tidak ada transaksi yang memenuhi periode terpilih.</div>
            @else
                <div class="nr-scroll"><table class="nr-table"><thead><tr><th scope="col">Referensi</th><th scope="col">Tanggal (WIB)</th><th scope="col">{{ $this->detail === 'donations' ? 'Donatur' : 'Penerima' }}</th><th scope="col">{{ $this->detail === 'donations' ? 'Saluran' : 'Jenis / status' }}</th>
                    @if ($this->detail === 'distributions')<th scope="col" class="numeric">Bantuan</th><th scope="col" class="numeric">Ongkir + transfer</th>@endif
                    <th scope="col" class="numeric">{{ $this->detail === 'donations' ? 'Nominal' : 'Total biaya' }}</th></tr></thead><tbody>
                    @foreach ($rows as $row)
                        <tr wire:key="report-{{ $this->detail }}-{{ $row->id }}"><td><strong>{{ $this->detail === 'donations' ? 'ND-DON-' : 'ND-DEL-' }}{{ $row->id }}</strong>@if ($this->detail === 'distributions')<small>ND-REQ-{{ $row->request_id }}</small>@endif</td><td>{{ $date($row->event_at) }}<small>{{ $this->detail === 'donations' ? 'Diverifikasi' : 'Dicairkan' }}</small></td><td>{{ $row->person }}</td>
                        @if ($this->detail === 'donations')<td>{{ $label($row->channel) }}<small>{{ $row->provider_name }}</small></td><td class="numeric">{{ $money($row->amount) }}</td>
                        @else<td>{{ $label($row->assistance_type) }}<small>{{ $label($row->status) }}</small></td><td class="numeric">{{ $money($row->assistance_amount) }}</td><td class="numeric">{{ $money($row->shipping_fee + $row->transfer_fee) }}</td><td class="numeric"><strong>{{ $money($row->assistance_amount + $row->shipping_fee + $row->transfer_fee) }}</strong></td>@endif</tr>
                    @endforeach
                </tbody></table></div>
            @endif
            <div class="nr-pagination"><p class="nr-muted">{{ $number($total) }} transaksi · Halaman {{ $page }} dari {{ $last }}</p><div class="nr-actions nr-no-print"><button type="button" class="nr-btn" wire:click="goTo({{ $page - 1 }})" @disabled($page <= 1)>Sebelumnya</button><button type="button" class="nr-btn" wire:click="goTo({{ $page + 1 }})" @disabled($page >= $last)>Berikutnya</button></div></div>
            <p class="nr-muted" style="font-size:11px;margin-top:16px">CSV berisi ringkasan dan seluruh rincian kedua jenis transaksi dalam periode terpilih. Cetak/PDF memuat ringkasan dan halaman rincian yang sedang tampil. Laporan tidak menyertakan NIK, foto KTP, nomor rekening, atau kata sandi.</p>
        </section>
    </div>
</x-filament-panels::page>
