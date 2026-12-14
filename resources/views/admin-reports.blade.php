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
            'approved' => 'Disetujui', 'pending' => 'Menunggu', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan',
        ];
        $statusText = fn ($v) => $statusLabels[$v] ?? $label($v);

        // Warna diagram lingkaran (mengikuti palet tema)
        $statusColors = [
            'approved' => '#339885', 'pending' => '#e8932a', 'processing' => '#f5e26b', 'dispatched' => '#77bce5',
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
            ['Alokasi Jumat Berkah 5%', $money($summary['friday_reserve']), 'Sisa '.$money($summary['friday_remaining']), 'heroicon-o-heart', 'orange'],
            [$summary['available_for_assistance'] >= 0 ? 'Sisa Dana Bantuan' : 'Kekurangan Dana Bantuan', $money(abs($summary['available_for_assistance'])), 'Tersedia untuk pengajuan baru', 'heroicon-o-arrow-down-left', 'blue'],
            ['Total Pengeluaran', $money($summary['total_expense']), 'Sudah dibayar, termasuk biaya', 'heroicon-o-truck', 'yellow'],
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
        .rp .us-table { min-width: 620px; font-variant-numeric: tabular-nums; }
        .rp .us-table td { overflow-wrap: anywhere; }
        .rp .us-table td:first-child { white-space: nowrap; }
        .rp .us-table td:nth-child(2) { min-width: 200px; }
        .rp .us-table td:nth-child(3) { max-width: 220px; }
        .rp .us-table .us-amt { font-size: .92rem; }
        .rp .us-amt.income { color: #087451; }
        .rp .us-amt.expense { color: #974411; }
        .rp summary { cursor: pointer; font-size: .85rem; color: #00668f; font-weight: 700; }
        .rp .rp-line { display: flex; flex-wrap: wrap; align-items: baseline; gap: .5rem 1.25rem; }
        .rp .rp-line > span { display: inline-flex; gap: .45rem; flex-wrap: wrap; }
        .rp .rp-reserve { display:flex; flex-wrap:wrap; align-items:baseline; gap:.5rem 1rem; margin:0 0 1.25rem; padding:.85rem 1rem; background:#fff6d0; border-radius:12px; color:#614700; font-size:.9rem; }
        .rp .rp-reserve a, .rp .rp-cost a { color:#00506f; font-weight:700; text-decoration:underline; }
        .rp .rp-cost { margin-top:.35rem; font-size:.83rem; }
        .rp .rp-cost li { border-top:1px solid #e7e3d9; padding:.5rem 0; }
        .rp .rp-cost li:first-child { margin-top:.5rem; }
        .rp .rp-form { margin-top:1rem; border-top:1px solid #e7e3d9; padding-top:1rem; }
        .rp .rp-form summary { font-size:.95rem; }
        .rp .rp-form[open] summary { margin-bottom:.7rem; }
        .rp .rp-head { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:.65rem; margin-bottom:1rem; }
        .rp .rp-head .rp-tabs { margin:0; }
        .rp .rp-totals { font-size:.88rem; margin:.5rem 0 1rem; }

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

        <p class="rp-muted">Periode laporan <strong>{{ $period }}</strong></p>
        <p class="rp-muted">
            @if ($published)
                Di aplikasi donatur · {{ $published['period']['from'] }} – {{ $published['period']['until'] }} · Masuk {{ $money($published['income']) }} · Pengeluaran {{ $money($published['paid']) }}
                @if ($published['period']['from'] !== $this->from || $published['period']['until'] !== $this->until
                    || $published['paid'] != $summary['total_expense'] || $published['income'] != $summary['income']
                    || $published['available'] != $summary['available_for_assistance'])
                    <strong>· Berbeda dari laporan ini</strong>
                @endif
            @else
                Belum ada laporan yang dikirim ke aplikasi donatur.
            @endif
        </p>
        @if (str_contains(strtolower((string) config('services.xendit.secret_key')), 'development'))
            <p class="rp-muted"><strong>Xendit mode uji</strong> · Donasi dapat mencakup pembayaran simulasi.</p>
        @endif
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

        @if ($summary['staples_count'])
            <aside class="rp-reserve">
                <span><strong>{{ $money($summary['staples_reserved']) }}</strong> disisihkan untuk {{ $number($summary['staples_count']) }} pengajuan Sembako yang sudah disetujui dan belum dibayar.</span>
                <a href="{{ \App\Filament\Pages\ManageDistributions::getUrl(['status' => 'proses']) }}">Lihat pengajuan →</a>
            </aside>
        @endif
        @if ($summary['operational_overrun'] > 0)
            <p class="rp-error">Belanja Jumat Berkah melebihi alokasi sebesar {{ $money($summary['operational_overrun']) }}. Selisihnya diambil dari dana bantuan.</p>
        @endif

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
                        <p class="rp-muted">Pengeluaran mencakup bantuan yang sudah cair, ongkir, biaya transfer, belanja Jumat Berkah dan biaya terdahulu.</p>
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
                    <ul class="rp-sr" aria-label="Dana masuk dan pengeluaran per bulan">
                        @foreach ($trend as $month)
                            <li>{{ $month['label'] }} · Dana masuk {{ $money($month['income']) }} · Pengeluaran {{ $money($month['total_expense']) }}</li>
                        @endforeach
                    </ul>
                @else
                    <div class="rp-empty"><strong>Belum ada transaksi pada periode ini</strong>Grafik hanya menampilkan donasi terverifikasi dan pengeluaran aktual.</div>
                @endif
            </section>
        </div>

        <section class="us-sec" aria-labelledby="report-detail">
            <div class="rp-head">
                <h3 id="report-detail">Rincian Transaksi</h3>
                <div class="rp-tabs" role="group" aria-label="Jenis transaksi">
                    @foreach (['all' => 'Semua', 'donations' => 'Dana masuk', 'distributions' => 'Pengeluaran'] as $key => $title)
                        <button type="button" wire:click="selectDetail('{{ $key }}')" aria-pressed="{{ $this->detail === $key ? 'true' : 'false' }}">{{ $title }}</button>
                    @endforeach
                </div>
            </div>
            @if ($this->detail !== 'donations' && $summary['total_expense'] > 0)
                <div class="rp-line rp-totals" aria-label="Pengeluaran per kategori untuk seluruh periode">
                    <strong>Pengeluaran periode ini</strong>
                    @foreach ($summary['expense_breakdown'] as $row)
                        @if ($row['paid'] > 0)
                            <span>{{ $row['label'] }} <b>{{ $money($row['paid']) }}</b></span>
                        @endif
                    @endforeach
                </div>
            @endif
            @if ($rows->isEmpty())
                <div class="rp-empty">Tidak ada transaksi yang sesuai dengan filter ini.</div>
            @else
                <div class="us-wrap">
                    <table class="us-table" aria-labelledby="report-detail">
                        <thead><tr>
                            <th scope="col">Tanggal (WIB)</th>
                            <th scope="col">Keterangan</th>
                            <th scope="col">Donatur / Penerima</th>
                            <th scope="col" class="num">Nominal</th>
                        </tr></thead>
                        <tbody>
                        @foreach ($rows as $row)
                            @php
                                $incoming = $row->kind === 'donation';
                                $program = $row->kind === 'program';
                                $ref = ($incoming ? 'ND-DON-' : ($program ? 'ND-OP-' : 'ND-DEL-')).$row->id;
                                $items = $costsByReference->get($ref);
                            @endphp
                            <tr wire:key="report-{{ $ref }}">
                                <td>{{ $date($row->event_at) }}<div class="us-sub">{{ $ref }}</div></td>
                                <td>
                                    @if ($incoming)
                                        <strong>Donasi</strong>
                                        <div class="us-sub">{{ $label($row->category) }} @if ($row->info) · {{ $row->info }} @endif</div>
                                    @elseif ($program)
                                        <strong>{{ \App\Support\ReportCosts::LABELS[$row->category] }}</strong>
                                    @else
                                        <strong>{{ $label($row->category) }}</strong>
                                        <div class="us-sub">{{ $statusText($row->info) }} · ND-REQ-{{ $row->request_id }}</div>
                                    @endif
                                    @if ($items)
                                        <details class="rp-cost" wire:key="cost-{{ $ref }}" wire:ignore.self>
                                            <summary>Rincian biaya</summary>
                                            <ul>
                                                @foreach ($items as $item)
                                                    <li>
                                                        <div>{{ $item['itemized'] ? $item['description'] : $item['category_label'] }} · <strong>{{ $money($item['amount']) }}</strong></div>
                                                        @if ($item['itemized'])
                                                            <div class="us-sub">{{ $item['quantity'] }} {{ $item['unit'] }} × {{ $money($item['unit_price']) }}</div>
                                                            @if ($item['proof_path'])
                                                                <a href="{{ route('admin.report-cost-proof', ['item' => $item['id']]) }}" target="_blank" rel="noopener">Lihat nota</a>
                                                            @else
                                                                <span class="us-sub">Nota belum dilampirkan</span>
                                                            @endif
                                                        @endif
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </details>
                                    @endif
                                </td>
                                <td>{{ $program ? '—' : $row->person }}</td>
                                <td class="num">
                                    <span class="us-amt {{ $incoming ? 'income' : 'expense' }}">{{ $incoming ? '+' : '−' }} {{ $money($row->amount) }}</span>
                                </td>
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
            @if ($costsReady)
                <details class="rp-form" wire:key="report-cost-draft" wire:ignore.self @if ($errors->any()) open @endif>
                    <summary>Isi rincian laporan</summary>
                    <p class="rp-muted">Rincian disimpan saat memilih Kirim ke Donatur. Uraian dan nota hanya terlihat oleh admin.</p>
                    {{ $this->form }}
                </details>
            @else
                <p class="rp-error">Jalankan migrasi rincian biaya pada server untuk mengaktifkan pencatatan.</p>
            @endif
        </section>
    </div>
</x-filament-panels::page>
