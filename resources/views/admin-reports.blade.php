<x-filament-panels::page>
    @php
        $money = fn ($v) => \App\Support\ReportData::rp($v);
        $number = fn ($v) => number_format((int) $v, 0, ',', '.');
        $label = fn ($v) => \App\Support\ReportData::label($v);
        $date = fn ($v) => \App\Support\ReportData::date($v);

        // Status pengajuan sesuai UserSeeder: completed, dispatched, processing, pending, rejected, cancelled
        $statusLabels = [
            'completed' => 'Selesai', 'dispatched' => 'Dikirim', 'processing' => 'Diproses',
            'pending' => 'Menunggu', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan',
        ];
        $statusText = fn ($v) => $statusLabels[$v] ?? $label($v);

        $requestCount = array_sum(array_column($statuses, 'total'));
        $chartMax = max(1, ...array_column($trend, 'income'), ...array_column($trend, 'expense'));
        $cards = [
            ['Donasi Terverifikasi', $money($summary['income']), $number($summary['donations']).' donasi · '.$number($summary['donors']).' donatur unik', 'heroicon-o-banknotes', 'green'],
            ['Biaya Penyaluran', $money($summary['expense']), 'Bantuan + ongkir + biaya transfer', 'heroicon-o-arrow-up-right', 'blue'],
            ['Pencairan Bantuan', $number($summary['distributions']), $number($summary['recipients']).' penerima unik', 'heroicon-o-truck', 'yellow'],
            ['Pengajuan Dibuat', $number($requestCount), 'Termasuk yang diarsipkan', 'heroicon-o-document-text', 'orange'],
        ];
    @endphp

    @include('admin-people-styles')

    <style>
        /* ---- kartu statistik (sama dengan halaman Donatur) ---- */
        .dn-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 1rem; margin-bottom: 1.25rem; }
        .dn-card { background: #fff; border: 1px solid rgba(0, 0, 0, .07); border-radius: 20px; padding: 1.25rem 1.4rem; display: flex; flex-direction: column; gap: .9rem; box-shadow: 0 1px 2px rgba(26, 31, 28, .04), 0 6px 18px -8px rgba(26, 31, 28, .10); min-width: 0; }
        .dn-card .top { display: flex; align-items: center; justify-content: space-between; gap: .75rem; }
        .dn-card .lbl { font-size: .95rem; font-weight: 600; color: #2b312d; }
        .dn-card .ico { width: 40px; height: 40px; border-radius: 50%; display: grid; place-items: center; flex-shrink: 0; }
        .dn-card .ico svg { width: 20px; height: 20px; }
        .dn-card .ico.blue { background: #d6e8f7; color: #0a6a93; }
        .dn-card .ico.yellow { background: #f5e26b; color: #4d3f00; }
        .dn-card .ico.green { background: #d6f0dd; color: #0a7a3d; }
        .dn-card .ico.orange { background: #fdeab0; color: #8a6200; }
        .dn-card .val { font-size: clamp(1.5rem, 2.3vw, 2.1rem); font-weight: 800; letter-spacing: -.03em; line-height: 1.1; color: #111; overflow-wrap: anywhere; }
        .dn-card .foot { margin-top: auto; }
        .dn-pill { display: inline-flex; align-items: center; border-radius: 999px; padding: .28rem .8rem; font-size: .8rem; font-weight: 700; line-height: 1.3; }
        .dn-pill.green { background: #d6f0dd; color: #0a7a3d; }
        .dn-pill.blue { background: #d6e8f7; color: #0a6a93; }
        .dn-pill.yellow { background: #fdeab0; color: #7a5a00; }
        .dn-pill.gray { background: #ece8e0; color: #4a524d; }

        /* ---- laporan ---- */
        .rp { min-width: 0; }
        .rp *, .rp *::before, .rp *::after { box-sizing: border-box; }
        .rp .us-sec, .rp .us-panel, .rp .us-note { margin-bottom: 1.25rem; }
        .rp-muted { color: #4a524d; font-size: .9rem; margin: 0; }
        .rp-grid { display: grid; grid-template-columns: 1.1fr 1fr; gap: 1.25rem; align-items: start; }
        .rp-grid > .us-sec { margin-bottom: 0; }
        .rp-grid, .rp .dn-cards { margin-bottom: 1.25rem; }

        .rp-filters { display: flex; flex-wrap: wrap; align-items: flex-end; gap: .9rem; }
        .rp-field { display: grid; gap: .4rem; flex: 1 1 180px; }
        .rp-field label { font-size: .85rem; font-weight: 600; color: #2b312d; }
        .rp-field input { width: 100%; }
        .rp-error { color: #b42318; font-size: .8rem; }
        .rp-presets { display: flex; align-items: center; gap: .4rem; flex-wrap: wrap; margin-top: 1rem; }
        .rp-presets > span { font-size: .82rem; color: #5d655f; margin-right: .25rem; }
        .rp-presets button { border: 1px solid rgba(0, 0, 0, .1); border-radius: 999px; padding: .3rem .8rem; font-size: .82rem; font-weight: 600; background: #fff; color: #3a423d; cursor: pointer; }
        .rp-presets button:hover { background: #f4f1e8; }
        .rp button:disabled { opacity: .45; cursor: default; }
        .rp button:focus-visible, .rp input:focus-visible { outline: 3px solid #77bce5; outline-offset: 2px; }

        .rp-types { display: grid; gap: .5rem; margin-top: 1rem; }
        .rp-type { display: flex; justify-content: space-between; align-items: center; gap: 1rem; padding: .75rem .95rem; background: #f4f1e8; border-radius: 12px; font-size: .85rem; color: #4a524d; }
        .rp-type strong { display: block; color: #111; font-size: .92rem; margin-bottom: .1rem; }
        .rp-total { display: flex; justify-content: space-between; gap: 1rem; border-top: 1px solid rgba(0, 0, 0, .08); margin-top: 1rem; padding-top: .9rem; font-weight: 800; color: #111; }

        .rp-status-list { display: grid; gap: .9rem; margin-top: 1rem; }
        .rp-status-row { display: flex; justify-content: space-between; gap: .75rem; font-size: .85rem; margin-bottom: .4rem; color: #2b312d; font-weight: 600; }
        .rp-status-row small { color: #5d655f; font-weight: 500; }
        .rp-bar { height: 8px; border-radius: 99px; background: #ece8e0; overflow: hidden; }
        .rp-bar i { display: block; height: 100%; border-radius: 99px; background: #0a6a93; }
        .rp-status-item[data-status="completed"] .rp-bar i { background: #0a7a3d; }
        .rp-status-item[data-status="dispatched"] .rp-bar i { background: #0a6a93; }
        .rp-status-item[data-status="processing"] .rp-bar i { background: #e0b400; }
        .rp-status-item[data-status="pending"] .rp-bar i { background: #e8932a; }
        .rp-status-item[data-status="rejected"] .rp-bar i { background: #c8553d; }
        .rp-status-item[data-status="cancelled"] .rp-bar i { background: #9aa09b; }

        .rp-legend { display: flex; gap: 1.1rem; flex-wrap: wrap; font-size: .85rem; color: #4a524d; margin: 1rem 0; }
        .rp-legend span { display: inline-flex; gap: .45rem; align-items: center; }
        .rp-dot { width: 10px; height: 10px; border-radius: 3px; display: inline-block; background: #0a7a3d; }
        .rp-dot.expense { background: #0a6a93; }
        .rp-scroll { overflow-x: auto; max-width: 100%; }
        .rp-chart { display: flex; gap: 1.25rem; align-items: flex-end; min-height: 170px; padding: .6rem .4rem 0; }
        .rp-month { flex: 1 0 80px; text-align: center; max-width: 160px; }
        .rp-bars { display: flex; gap: 6px; align-items: flex-end; justify-content: center; height: 120px; border-bottom: 1px solid rgba(0, 0, 0, .1); }
        .rp-bars i { display: block; width: 23px; max-width: 35%; border-radius: 6px 6px 0 0; background: #0a7a3d; }
        .rp-bars i.expense { background: #0a6a93; }
        .rp-month span { font-size: .78rem; color: #5d655f; display: block; margin-top: .6rem; font-weight: 600; }

        .rp-empty { text-align: center; padding: 1.75rem 1rem; color: #4a524d; font-size: .9rem; line-height: 1.7; background: #faf8f1; border: 1px dashed rgba(0, 0, 0, .12); border-radius: 14px; margin-top: 1rem; }
        .rp-empty strong { display: block; color: #111; margin-bottom: .2rem; }

        .rp-tabs { display: flex; flex-wrap: wrap; gap: .4rem; margin: 1rem 0; }
        .rp-tabs button { padding: .45rem .95rem; border: 1px solid rgba(0, 0, 0, .1); border-radius: 999px; font-size: .85rem; font-weight: 600; background: #fff; color: #3a423d; cursor: pointer; }
        .rp-tabs button[aria-pressed="true"] { background: #d6e8f7; color: #0a6a93; border-color: #b5d7e5; }
        .rp .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .rp .us-table { min-width: 690px; }

        @media (max-width: 720px) { .rp-grid { grid-template-columns: 1fr; } }

    </style>

    <div class="us rp" wire:poll.5s.visible wire:loading.attr="aria-busy">
        <section class="us-sec" aria-label="Filter periode laporan">
            <form wire:submit="applyFilters" class="rp-filters">
                <div class="rp-field"><label for="report-from">Tanggal mulai</label><input class="us-in" type="date" id="report-from" wire:model="draftFrom" min="2000-01-01" max="2100-12-31" required>@error('draftFrom')<span class="rp-error" role="alert">{{ $message }}</span>@enderror</div>
                <div class="rp-field"><label for="report-until">Tanggal akhir</label><input class="us-in" type="date" id="report-until" wire:model="draftUntil" min="2000-01-01" max="2100-12-31" required>@error('draftUntil')<span class="rp-error" role="alert">{{ $message }}</span>@enderror</div>
                <button type="submit" class="us-btn primary" wire:loading.attr="disabled">Tampilkan Laporan</button>
            </form>
            <div class="rp-presets">
                <span>Pilih cepat</span>
                <button type="button" wire:click="preset('month')">Bulan ini</button>
                <button type="button" wire:click="preset('previous')">Bulan lalu</button>
                <button type="button" wire:click="preset('quarter')">3 bulan terakhir</button>
                <button type="button" wire:click="preset('year')">Tahun ini</button>
                <span wire:loading wire:target="applyFilters,preset,selectDetail,goTo">Memuat laporan…</span>
            </div>
        </section>

        <div class="dn-cards">
            @foreach ($cards as [$title, $value, $hint, $icon, $tone])
                <div class="dn-card">
                    <div class="top"><span class="lbl">{{ $title }}</span><span class="ico {{ $tone }}"><x-filament::icon :icon="$icon" /></span></div>
                    <div class="val">{{ $value }}</div>
                    <div class="foot"><span class="dn-pill {{ $tone === 'orange' ? 'gray' : $tone }}">{{ $hint }}</span></div>
                </div>
            @endforeach
        </div>

        <div class="us-note"><strong>Cara membaca:</strong> donasi uang dihitung saat pembayaran gateway terkonfirmasi atau diverifikasi manual; donasi yang masih menunggu pembayaran, kedaluwarsa, atau berupa barang tidak dihitung sebagai dana masuk. Penyaluran dihitung saat dicairkan. Pengajuan dikelompokkan berdasarkan tanggal dibuat, dengan status saat laporan dibuka. Semua tanggal memakai WIB. Data uji/sandbox yang tersimpan dapat termasuk; angka ini bukan saldo rekening.</div>

        <div class="rp-grid">
            <section class="us-sec" aria-labelledby="report-expenses">
                <h3 id="report-expenses">Ke mana bantuan disalurkan?</h3>
                <p class="rp-muted">Penyaluran makanan, bahan pokok, dan bantuan uang pada periode terpilih.</p>
                @if (count($needs))
                    <div class="rp-types">
                        @foreach ($needs as $need)
                            <div class="rp-type"><div><strong>{{ $need['label'] }}</strong><span>{{ $number($need['total']) }} bantuan dicairkan</span></div><strong>{{ $money($need['amount']) }}</strong></div>
                        @endforeach
                    </div>
                @else
                    <div class="rp-empty"><strong>Belum ada bantuan dicairkan</strong>Pengajuan yang masih diproses atau menunggu belum masuk perhitungan.</div>
                @endif
                <div class="rp-total"><span>Total penyaluran</span><span>{{ $money($summary['expense']) }}</span></div>
                <p class="rp-muted" style="margin-top:1rem;font-size:.8rem">Nominal termasuk ongkir dan biaya transfer yang tercatat. Pencairan yang pengirimannya dihentikan tetap dihitung; pengembalian dana belum menjadi pengurang.</p>
            </section>

            <section class="us-sec" aria-labelledby="report-statuses">
                <h3 id="report-statuses">Perjalanan pengajuan</h3>
                <p class="rp-muted">{{ $number($requestCount) }} pengajuan dibuat pada periode ini.</p>
                @if ($statuses)
                    <div class="rp-status-list">
                        @foreach ($statuses as $status)
                            <div class="rp-status-item" data-status="{{ $status->status }}">
                                <div class="rp-status-row"><span>{{ $statusText($status->status) }}@if ($status->archived) <small>· {{ $number($status->archived) }} diarsipkan</small>@endif</span><strong>{{ $number($status->total) }}</strong></div>
                                <div class="rp-bar" aria-hidden="true"><i style="width:{{ $requestCount ? round($status->total / $requestCount * 100, 1) : 0 }}%"></i></div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="rp-empty"><strong>Belum ada pengajuan</strong>Coba pilih periode lain untuk melihat riwayat bantuan.</div>
                @endif
            </section>
        </div>

        <section class="us-sec" aria-labelledby="report-trend">
            <h3 id="report-trend">Donasi &amp; penyaluran per bulan</h3>
            <p class="rp-muted">Bulan di awal dan akhir mengikuti batas tanggal yang kamu pilih.</p>
            <div class="rp-legend"><span><i class="rp-dot"></i>Donasi terverifikasi</span><span><i class="rp-dot expense"></i>Biaya penyaluran</span></div>
            @if ($summary['income'] > 0 || $summary['expense'] > 0)
                <div class="rp-scroll"><div class="rp-chart" aria-hidden="true">
                    @foreach ($trend as $month)
                        <div class="rp-month"><div class="rp-bars"><i style="height:{{ round($month['income'] / $chartMax * 120, 1) }}px"></i><i class="expense" style="height:{{ round($month['expense'] / $chartMax * 120, 1) }}px"></i></div><span>{{ $month['label'] }}</span></div>
                    @endforeach
                </div></div>
            @else
                <div class="rp-empty"><strong>Belum ada transaksi tercatat pada periode ini</strong>Donasi yang belum terverifikasi dan penyaluran yang belum dicairkan tidak masuk perhitungan.</div>
            @endif
            <div class="us-wrap" style="margin-top:1rem">
                <table class="us-table">
                    
                    <thead><tr><th scope="col">Bulan</th><th scope="col" class="num">Donasi terverifikasi</th><th scope="col" class="num">Biaya penyaluran</th></tr></thead>
                    <tbody>
                    @foreach ($trend as $month)
                        <tr><td style="font-weight:600">{{ $month['label'] }}</td><td class="num">{{ $money($month['income']) }}</td><td class="num">{{ $money($month['expense']) }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="us-sec" aria-labelledby="report-detail">
            <h3 id="report-detail">Rincian transaksi</h3>
            <p class="rp-muted">Cocokkan angka ringkasan dengan transaksi sumbernya.</p>
            <div class="rp-tabs" role="group" aria-label="Jenis rincian">
                <button type="button" wire:click="selectDetail('donations')" aria-pressed="{{ $this->detail === 'donations' ? 'true' : 'false' }}">Donasi terverifikasi</button>
                <button type="button" wire:click="selectDetail('distributions')" aria-pressed="{{ $this->detail === 'distributions' ? 'true' : 'false' }}">Penyaluran dicairkan</button>
            </div>

            @if ($rows->isEmpty())
                <div class="rp-empty"><strong>{{ $this->detail === 'donations' ? 'Belum ada donasi terverifikasi' : 'Belum ada penyaluran yang dicairkan' }}</strong>Tidak ada transaksi yang memenuhi periode terpilih.</div>
            @else
                <div class="us-wrap">
                    <table class="us-table">
                        <thead><tr>
                            <th scope="col">Referensi</th>
                            <th scope="col">Tanggal (WIB)</th>
                            <th scope="col">{{ $this->detail === 'donations' ? 'Donatur' : 'Penerima' }}</th>
                            <th scope="col">{{ $this->detail === 'donations' ? 'Saluran' : 'Jenis / status' }}</th>
                            @if ($this->detail === 'distributions')<th scope="col" class="num">Bantuan</th><th scope="col" class="num">Ongkir + transfer</th>@endif
                            <th scope="col" class="num">{{ $this->detail === 'donations' ? 'Nominal' : 'Total biaya' }}</th>
                        </tr></thead>
                        <tbody>
                        @foreach ($rows as $row)
                            <tr wire:key="report-{{ $this->detail }}-{{ $row->id }}">
                                <td><div class="us-name">{{ $this->detail === 'donations' ? 'ND-DON-' : 'ND-DEL-' }}{{ $row->id }}</div>@if ($this->detail === 'distributions')<div class="us-sub">ND-REQ-{{ $row->request_id }}</div>@endif</td>
                                <td>{{ $date($row->event_at) }}<div class="us-sub">{{ $this->detail === 'donations' ? 'Pembayaran / verifikasi' : 'Dicairkan' }}</div></td>
                                <td>{{ $row->person }}</td>
                                @if ($this->detail === 'donations')
                                    <td>{{ $label($row->channel) }}<div class="us-sub">{{ $row->provider_name }}</div></td>
                                    <td class="num"><span class="us-amt">{{ $money($row->amount) }}</span></td>
                                @else
                                    <td>{{ $label($row->assistance_type) }}<div class="us-sub">{{ $statusText($row->status) }}</div></td>
                                    <td class="num">{{ $money($row->assistance_amount) }}</td>
                                    <td class="num">{{ $money($row->shipping_fee + $row->transfer_fee) }}</td>
                                    <td class="num"><span class="us-amt">{{ $money($row->assistance_amount + $row->shipping_fee + $row->transfer_fee) }}</span></td>
                                @endif
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <div class="us-foot">
                <span>{{ $number($total) }} transaksi · Halaman <strong>{{ $page }}</strong> dari <strong>{{ $last }}</strong></span>
                <div class="us-pg">
                    <button type="button" wire:click="goTo({{ $page - 1 }})" {{ $page <= 1 ? 'disabled' : '' }}>‹ Sebelumnya</button>
                    <button type="button" wire:click="goTo({{ $page + 1 }})" {{ $page >= $last ? 'disabled' : '' }}>Berikutnya ›</button>
                </div>
            </div>
            <p class="rp-muted" style="font-size:.8rem;margin-top:1rem">Tombol Kirim ke Donatur di kanan atas mengirim laporan ke aplikasi donatur: ringkasan, penyaluran, perjalanan pengajuan, dan grafik bulanan. Rincian transaksi tidak ikut terkirim demi privasi dan hanya terlihat oleh admin. Laporan tidak menyertakan NIK, foto KTP, nomor rekening, atau kata sandi.</p>
        </section>
    </div>
</x-filament-panels::page>
