<x-filament-panels::page>
    @if ($errors->any())
        <div class="rp-error" role="alert" style="border:1px solid #efb4b4;border-radius:12px;padding:16px">
            <strong>Laporan belum terkirim. Perbaiki rincian berikut, lalu klik Kirim ke Donatur kembali.</strong>
            <ul style="list-style:disc;padding-left:20px;margin-top:8px">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif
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

        // Warna diagram lingkaran (mengikuti palet tema)
        $statusColors = [
            'pending' => '#e8932a', 'processing' => '#f5e26b', 'dispatched' => '#77bce5',
            'completed' => '#00668f', 'cancelled' => '#9aa09b',
        ];
        $statusOrder = array_keys($statusColors);

        // Status "Ditolak" tidak ditampilkan pada diagram
        $visibleStatuses = collect($statuses)
            ->reject(fn ($s) => $s->status === 'rejected')
            ->sortBy(fn ($s) => ($i = array_search($s->status, $statusOrder, true)) === false ? 99 : $i)
            ->values();
        $requestCount = (int) $visibleStatuses->sum('total');

        $pieStops = [];
        $acc = 0.0;
        foreach ($visibleStatuses as $s) {
            $share = $requestCount ? $s->total / $requestCount * 100 : 0;
            $pieStops[] = ($statusColors[$s->status] ?? '#9aa09b').' '.round($acc, 2).'% '.round($acc + $share, 2).'%';
            $acc += $share;
        }
        $pie = implode(', ', $pieStops);

        $chartMax = max(1, ...array_column($trend, 'income'), ...array_column($trend, 'total_expense'));

        // [judul, nilai, keterangan, ikon, warna]
        $cards = [
            ['Donasi Terverifikasi', $money($summary['income']), $number($summary['donations']).' donasi dari '.$number($summary['donors']).' donatur', 'heroicon-o-banknotes', 'green'],
            ['Alokasi Operasional 5%', $money($summary['operational_reserve']), 'Disisihkan otomatis dari donasi terverifikasi', 'heroicon-o-cog-6-tooth', 'orange'],
            [$summary['available_for_assistance'] >= 0 ? 'Sisa Dana Bantuan' : 'Kekurangan Dana Bantuan', $money(abs($summary['available_for_assistance'])), 'Setelah alokasi 5% dan biaya penyaluran', 'heroicon-o-arrow-down-left', 'blue'],
            ['Total Pengeluaran', $money($summary['total_expense']), $number($summary['distributions']).' pencairan kepada '.$number($summary['recipients']).' penerima', 'heroicon-o-truck', 'yellow'],
        ];
    @endphp

    @include('admin-people-styles')

    <style>
        /*
         * Palet mengikuti tema: biru #00668f · kuning #f5e26b · tinta #1a1f1c · redup #4a524d · krem #fbf8f1
         */

        /* ---- kartu statistik (gaya sama dengan dashboard) ---- */
        .dn-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 1rem; margin-bottom: 1.25rem; }
        .dn-card { background: #fff; border: 1px solid rgba(0, 0, 0, .07); border-radius: 20px; padding: 1.25rem 1.4rem; display: flex; flex-direction: column; gap: .9rem; box-shadow: 0 1px 2px rgba(26, 31, 28, .04), 0 6px 18px -8px rgba(26, 31, 28, .10); min-width: 0; transition: transform .18s ease, box-shadow .18s ease; }
        .dn-card:hover { transform: translateY(-2px); box-shadow: 0 10px 24px -10px rgba(26, 31, 28, .22); }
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
        .dn-pill.orange { background: #fdeab0; color: #7a5a00; }

        /* ---- laporan ---- */
        .rp { min-width: 0; color: #1a1f1c; }
        .rp *, .rp *::before, .rp *::after { box-sizing: border-box; }
        .rp .us-sec, .rp .us-panel { margin-bottom: 1.25rem; }
        .rp-muted { color: #4a524d; font-size: .9rem; margin: 0; }

        /* baris grafik: diagram lingkaran + grafik batang berdampingan */
        .rp-charts { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.25rem; align-items: stretch; margin-bottom: 1.25rem; }
        .rp-charts > .us-sec { margin-bottom: 0; display: flex; flex-direction: column; min-width: 0; }

        .rp-filters { display: flex; flex-wrap: wrap; align-items: flex-end; gap: .9rem; }
        .rp-field { display: grid; gap: .4rem; flex: 1 1 180px; }
        .rp-field label { font-size: .85rem; font-weight: 600; color: #1a1f1c; }
        .rp-field input { width: 100%; }
        .rp-error { color: #b42318; font-size: .8rem; }
        .rp-presets { display: flex; align-items: center; gap: .4rem; flex-wrap: wrap; margin-top: 1rem; }
        .rp-presets > span { font-size: .82rem; color: #4a524d; margin-right: .25rem; }
        .rp-presets button { border: 1px solid rgba(0, 0, 0, .1); border-radius: 999px; padding: .3rem .8rem; font-size: .82rem; font-weight: 600; background: #fff; color: #1a1f1c; cursor: pointer; transition: background .2s; }
        .rp-presets button:hover { background: rgba(245, 226, 107, .35); }
        .rp button:disabled { opacity: .45; cursor: default; }
        .rp button:focus-visible, .rp input:focus-visible { outline: 2px solid #00668f; outline-offset: 2px; }

        /* grafik batang */
        .rp-chart-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; flex-wrap: wrap; }
        .rp-legend { display: flex; gap: 1rem; flex-wrap: wrap; font-size: .82rem; color: #4a524d; }
        .rp-legend span { display: inline-flex; gap: .4rem; align-items: center; }
        .rp-dot { width: 10px; height: 10px; border-radius: 3px; display: inline-block; background: #00668f; }
        .rp-scroll { overflow-x: auto; max-width: 100%; margin-top: auto; padding-top: 1rem; }
        .rp-chart { display: flex; gap: 1.1rem; align-items: flex-end; min-height: 190px; padding: 0 .4rem; }
        .rp-month { flex: 1 0 70px; text-align: center; max-width: 140px; }
        .rp-bars { display: flex; gap: 6px; align-items: flex-end; justify-content: center; height: 150px; border-bottom: 1px solid rgba(0, 0, 0, .1); background: repeating-linear-gradient(to top, transparent 0, transparent 49px, rgba(0, 0, 0, .05) 49px, rgba(0, 0, 0, .05) 50px); }
        .rp-dot.expense { background: #f5e26b; box-shadow: inset 0 0 0 1px rgba(0, 0, 0, .12); }
        .rp-bars i { display: block; width: 24px; max-width: 38%; min-height: 2px; border-radius: 6px 6px 0 0; background: #00668f; }
        .rp-bars i.expense { background: #f5e26b; box-shadow: inset 0 0 0 1px rgba(0, 0, 0, .1); }
        .rp-month span { font-size: .78rem; color: #4a524d; display: block; margin-top: .6rem; font-weight: 600; }
        .rp-month small { display: block; font-size: .72rem; color: #00668f; font-weight: 700; margin-top: .15rem; }
        .rp-sr { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; }

        /* diagram lingkaran status pengajuan */
        .rp-pie-wrap { display: flex; align-items: center; justify-content: center; gap: 1.75rem; flex-wrap: wrap; margin-top: auto; padding-top: 1rem; }
        .rp-pie { width: 190px; height: 190px; border-radius: 50%; flex-shrink: 0; box-shadow: 0 0 0 4px #fff, 0 0 0 5px rgba(0, 0, 0, .08); }
        .rp-pie-list { list-style: none; margin: 0; padding: 0; display: grid; gap: .55rem; min-width: 210px; flex: 1 1 210px; max-width: 320px; }
        .rp-pie-list li { display: flex; align-items: center; gap: .65rem; font-size: .9rem; color: #1a1f1c; }
        .rp-pie-list .sw { width: 12px; height: 12px; border-radius: 4px; flex-shrink: 0; box-shadow: inset 0 0 0 1px rgba(0, 0, 0, .12); }
        .rp-pie-list .nm { font-weight: 600; }
        .rp-pie-list .nm small { color: #4a524d; font-weight: 500; }
        .rp-pie-list .ct { margin-left: auto; font-variant-numeric: tabular-nums; font-weight: 700; }
        .rp-pie-list .pc { width: 3.2rem; text-align: right; color: #4a524d; font-variant-numeric: tabular-nums; }

        .rp-empty { text-align: center; padding: 1.75rem 1rem; color: #4a524d; font-size: .9rem; line-height: 1.7; background: #fbf8f1; border: 1px dashed rgba(0, 0, 0, .12); border-radius: 14px; margin-top: 1rem; }
        .rp-empty strong { display: block; color: #1a1f1c; margin-bottom: .2rem; }

        .rp-tabs { display: flex; flex-wrap: wrap; gap: .4rem; margin: 1rem 0; }
        .rp-tabs button { padding: .45rem .95rem; border: 1px solid rgba(0, 0, 0, .1); border-radius: 999px; font-size: .85rem; font-weight: 600; background: #fff; color: #1a1f1c; cursor: pointer; transition: background .2s; }
        .rp-tabs button:hover { background: rgba(245, 226, 107, .35); }
        .rp-tabs button[aria-pressed="true"] { background: #f5e26b; color: #1a1a1a; border-color: #f5e26b; }
        .rp .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .rp .us-table { min-width: 690px; }

        @media (max-width: 1000px) { .rp-charts { grid-template-columns: 1fr; } }
        @media (prefers-reduced-motion: reduce) { .rp-presets button, .rp-tabs button, .dn-card { transition: none; } .dn-card:hover { transform: none; } }
    </style>

    <div class="us rp" @if (empty($mountedActions) && empty($costDraft['add_distribution']) && empty($costDraft['add_operational'])) wire:poll.5s.visible="refreshReport" @endif wire:loading.attr="aria-busy" wire:target="applyFilters,preset,selectDetail,goTo">
        <section class="us-sec" aria-label="Filter periode laporan">
            <form wire:submit="applyFilters" class="rp-filters">
                <div class="rp-field"><label for="report-from">Tanggal mulai</label><input class="us-in" type="date" id="report-from" wire:model="draftFrom" min="2000-01-01" max="2100-12-31" required>@error('draftFrom')<span class="rp-error" role="alert">{{ $message }}</span>@enderror</div>
                <div class="rp-field"><label for="report-until">Tanggal akhir</label><input class="us-in" type="date" id="report-until" wire:model="draftUntil" min="2000-01-01" max="2100-12-31" required>@error('draftUntil')<span class="rp-error" role="alert">{{ $message }}</span>@enderror</div>
                <button type="submit" class="us-btn primary" wire:loading.attr="disabled" wire:target="applyFilters">Tampilkan Laporan</button>
            </form>
            <div class="rp-presets">
                <span>Pilihan cepat</span>
                <button type="button" wire:click="preset('all')">Semua periode</button>
                <button type="button" wire:click="preset('month')">Bulan ini</button>
                <button type="button" wire:click="preset('previous')">Bulan lalu</button>
                <button type="button" wire:click="preset('quarter')">Tiga bulan terakhir</button>
                <button type="button" wire:click="preset('year')">Tahun ini</button>
                <span wire:loading wire:target="applyFilters,preset,selectDetail,goTo">Memuat laporan…</span>
            </div>
        </section>

        <p class="rp-muted">Periode laporan: <strong>{{ $period }}</strong>. Angka mengikuti rentang tanggal yang dipilih.</p>
        {{-- Baris atas: kartu ringkasan --}}
        <div class="dn-cards">
            @foreach ($cards as [$title, $value, $hint, $icon, $tone])
                <div class="dn-card">
                    <div class="top"><span class="lbl">{{ $title }}</span><span class="ico {{ $tone }}"><x-filament::icon :icon="$icon" /></span></div>
                    <div class="val">{{ $value }}</div>
                    <div class="foot"><span class="dn-pill {{ $tone }}">{{ $hint }}</span></div>
                </div>
            @endforeach
        </div>

        {{-- Baris grafik: status pengajuan (kiri) + dana masuk dan pengeluaran per bulan (kanan) --}}
        <div class="rp-charts">
            <section class="us-sec" aria-labelledby="report-statuses">
                <h3 id="report-statuses">Status Pengajuan Bantuan</h3>
                <p class="rp-muted">Sebaran {{ $number($requestCount) }} pengajuan yang dibuat pada periode ini, tidak termasuk pengajuan yang ditolak.</p>
                @if ($requestCount > 0)
                    <div class="rp-pie-wrap">
                        <div class="rp-pie" style="background: conic-gradient({{ $pie }})" role="img" aria-label="Diagram lingkaran status pengajuan bantuan"></div>
                        <ul class="rp-pie-list">
                            @foreach ($visibleStatuses as $status)
                                <li>
                                    <i class="sw" style="background: {{ $statusColors[$status->status] ?? '#9aa09b' }}"></i>
                                    <span class="nm">{{ $statusText($status->status) }}@if ($status->archived) <small>· {{ $number($status->archived) }} diarsipkan</small>@endif</span>
                                    <span class="ct">{{ $number($status->total) }}</span>
                                    <span class="pc">{{ round($status->total / $requestCount * 100) }}%</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @else
                    <div class="rp-empty"><strong>Belum ada pengajuan</strong>Silakan pilih periode lain untuk melihat riwayat pengajuan bantuan.</div>
                @endif
            </section>

            <section class="us-sec" aria-labelledby="report-trend">
                <div class="rp-chart-head">
                    <div>
                        <h3 id="report-trend">Dana Masuk dan Pengeluaran per Bulan</h3>
                        <p class="rp-muted">Pengeluaran meliputi bantuan yang dicairkan, kurir, transfer, dan operasional aktual. Cadangan 5% tidak dianggap sebagai belanja.</p>
                    </div>
                    <div class="rp-legend"><span><i class="rp-dot"></i>Dana masuk</span><span><i class="rp-dot expense"></i>Pengeluaran</span></div>
                </div>
                @if ($summary['income'] > 0 || $summary['total_expense'] > 0)
                    <div class="rp-scroll"><div class="rp-chart" aria-hidden="true">
                        @foreach ($trend as $month)
                            <div class="rp-month" title="{{ $month['label'] }}: dana masuk {{ $money($month['income']) }}, pengeluaran {{ $money($month['total_expense']) }}">
                                <div class="rp-bars"><i style="height:{{ round($month['income'] / $chartMax * 150, 1) }}px"></i><i class="expense" style="height:{{ round($month['total_expense'] / $chartMax * 150, 1) }}px"></i></div>
                                <span>{{ $month['label'] }}</span>
                                <small>{{ $money($month['income']) }}</small>
                            </div>
                        @endforeach
                    </div></div>
                    <table class="rp-sr">
                        <caption>Dana masuk dan pengeluaran per bulan</caption>
                        <thead><tr><th scope="col">Bulan</th><th scope="col">Donasi terverifikasi</th><th scope="col">Biaya operasional</th><th scope="col">Alokasi bantuan 95%</th><th scope="col">Total pengeluaran</th></tr></thead>
                        <tbody>
                        @foreach ($trend as $month)
                            <tr><td>{{ $month['label'] }}</td><td>{{ $money($month['income']) }}</td><td>{{ $money($month['operational']) }}</td><td>{{ $money($month['net']) }}</td><td>{{ $money($month['total_expense']) }}</td></tr>
                        @endforeach
                        </tbody>
                    </table>
                @else
                    <div class="rp-empty"><strong>Belum ada transaksi pada periode ini</strong>Donasi yang belum terverifikasi dan penyaluran yang belum dicairkan tidak termasuk dalam perhitungan.</div>
                @endif
            </section>
        </div>

        <section class="us-sec" aria-label="Rincian penggunaan dana">
            <h3>Rincian Penggunaan Dana</h3>
            <p class="rp-muted">Biaya penyaluran dijelaskan tanpa dihitung dua kali. Data lama yang belum memiliki jumlah dan harga satuan ditandai belum dirinci.</p>
            <p class="rp-muted">Sebanyak 5% donasi terverifikasi dialokasikan untuk operasional dan 95% untuk bantuan. Pengeluaran operasional memakai alokasi ini, sehingga tidak dipotong dua kali. Angka mengikuti periode laporan, bukan saldo rekening.</p>
            <dl style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;margin:16px 0">
                <div><dt>Alokasi bantuan 95%</dt><dd><strong>{{ $money($summary['assistance_budget']) }}</strong></dd></div>
                <div><dt>Operasional terpakai</dt><dd><strong>{{ $money($summary['operational']) }}</strong></dd></div>
                <div><dt>Sisa alokasi operasional</dt><dd><strong>{{ $money($summary['operational_remaining']) }}</strong></dd></div>
                <div><dt>Sisa dana setelah pengeluaran aktual</dt><dd><strong>{{ $money($summary['remaining']) }}</strong></dd></div>
            </dl>
            @if ($summary['operational_overrun'] > 0)<p class="rp-error">Operasional melebihi alokasi 5% sebesar {{ $money($summary['operational_overrun']) }}. Kelebihan ini juga mengurangi dana bantuan.</p>@endif
            @unless ($costsReady)<p class="rp-error">Jalankan migrasi rincian biaya pada server untuk mengaktifkan pencatatan.</p>@endunless
            @if ($costsReady)
                <div style="margin:20px 0" wire:key="report-cost-draft">
                    <h4 style="font-weight:700;margin-bottom:8px">Isi rincian laporan</h4>
                    <p class="rp-muted" style="margin-bottom:16px">Aktifkan bagian yang ingin diisi. Isian disimpan saat Kirim ke Donatur. Ekspor Data hanya mengunduh catatan yang sudah tersimpan. Uraian dan nota akan dilihat donatur; tutupi informasi pribadi.</p>
                    {{ $this->form }}
                </div>
            @endif
            <h4 style="font-weight:700;margin:16px 0">Pengeluaran yang sudah tersimpan</h4>
            <div class="us-table-wrap"><table class="us-table">
                <thead><tr><th>Tanggal / Referensi</th><th>Kategori / Uraian</th><th>Jumlah</th><th>Harga satuan</th><th>Total</th><th>Bukti</th></tr></thead>
                <tbody>
                @forelse ($costItems as $item)
                    <tr><td>{{ $item['date'] }}<div class="us-sub">{{ $item['reference'] }}</div></td>
                        <td><strong>{{ $item['category_label'] }}</strong><div>{{ $item['description'] }}</div></td>
                        <td>{{ $item['itemized'] ? $item['quantity'].' '.$item['unit'] : 'Belum dirinci' }}</td>
                        <td>{{ $item['itemized'] ? $money($item['unit_price']) : '—' }}</td><td>{{ $money($item['amount']) }}</td>
                        <td>@if (!empty($item['proof_path']))<a href="{{ route('admin.report-cost-proof', ['item' => $item['id']]) }}" target="_blank" rel="noopener">Lihat nota</a>@else Belum dilampirkan @endif</td>
                    </tr>
                @empty <tr><td colspan="6">Belum ada pengeluaran tercatat pada periode ini.</td></tr>
                @endforelse
                </tbody>
                <tfoot><tr><th colspan="4">Total pengeluaran</th><th>{{ $money($summary['total_expense']) }}</th><th></th></tr></tfoot>
            </table></div>
        </section>
        <section class="us-sec" aria-labelledby="report-detail">
            <h3 id="report-detail">Rincian Transaksi</h3>
            <p class="rp-muted">Rincian berikut digunakan untuk mencocokkan angka ringkasan dengan transaksi sumbernya. Nominal donasi ditampilkan utuh; operasional aktual dirinci sebagai pengeluaran tersendiri.</p>
            <div class="rp-tabs" role="group" aria-label="Jenis rincian">
                <button type="button" wire:click="selectDetail('donations')" aria-pressed="{{ $this->detail === 'donations' ? 'true' : 'false' }}">Donasi Terverifikasi</button>
                <button type="button" wire:click="selectDetail('distributions')" aria-pressed="{{ $this->detail === 'distributions' ? 'true' : 'false' }}">Penyaluran Dicairkan</button>
            </div>

            @if ($rows->isEmpty())
                <div class="rp-empty"><strong>{{ $this->detail === 'donations' ? 'Belum ada donasi terverifikasi' : 'Belum ada penyaluran yang dicairkan' }}</strong>Tidak terdapat transaksi pada periode yang dipilih.</div>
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
        </section>
    </div>
</x-filament-panels::page>