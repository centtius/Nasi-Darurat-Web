<x-filament-panels::page>
    @include('admin-people-styles')

    @php
        $md = \App\Filament\Pages\ManageDistributions::class;
        $okPct = $s->total > 0 ? round($s->selesai / $s->total * 100, 1) : 0;
    @endphp

    <style>
        .ds { --ink:#1a1f1c; --mut:#6b6f6c; --line:#ece7dc; --blue:#00668f; }
        .ds svg { width:1.15rem; height:1.15rem; flex:none; }

        /* kartu ringkasan */
        .ds-cards { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:1rem; }
        .ds-card { container-type:inline-size; background:#fff; border-radius:16px; padding:1.1rem 1.2rem 1.15rem; box-shadow:0 1px 3px rgba(0,0,0,.06); }
        .ds-card-h { display:flex; justify-content:space-between; align-items:center; gap:.5rem; }
        .ds-lbl { font-size:.68rem; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:#3a3f3c; }
        .ds-chip { width:2.25rem; height:2.25rem; border-radius:10px; display:grid; place-items:center; }
        .ds-chip svg { width:1.2rem; height:1.2rem; }
        .ds-chip-gray { background:#ece7dc; color:#4a4f4c; }
        .ds-chip-yellow { background:#f5e26b; color:#5a4a00; }
        .ds-chip-blue { background:#cfe8fb; color:#00506f; }
        .ds-chip-red { background:#fde2e2; color:#b42318; }
        .ds-num { margin-top:.9rem; font-size:clamp(1.9rem,24cqi,2.7rem); font-weight:800; letter-spacing:-.035em; line-height:1; color:var(--ink); }
        .ds-sub { margin-top:.6rem; font-size:.74rem; font-weight:500; color:var(--mut); display:flex; align-items:center; gap:.35rem; }
        .ds-sub b { font-weight:800; }
        .ds-sub svg { width:.95rem; height:.95rem; }
        .ds-up { color:#0a7a3d; } .ds-up span { color:var(--mut); }
        .ds-dot { width:.5rem; height:.5rem; border-radius:99px; background:#c9a400; display:inline-block; }
        .ds-bad { color:#b42318; }

        /* filter */
        .ds-bar { display:flex; align-items:center; gap:.75rem; flex-wrap:wrap; background:#fff; border-radius:16px; padding:.8rem 1rem; box-shadow:0 1px 3px rgba(0,0,0,.06); }
        .ds-search { position:relative; flex:1 1 240px; min-width:200px; }
        .ds-search svg { position:absolute; left:.8rem; top:50%; transform:translateY(-50%); color:#6b6f6c; width:1.1rem; height:1.1rem; }
        .ds-input, .ds-select { width:100%; height:2.5rem; border:1px solid transparent; background:#f4f1ea; border-radius:10px; font-size:.85rem; font-weight:500; color:var(--ink); outline:none; }
        .ds-input { padding:0 .9rem 0 2.4rem; }
        .ds-select { padding:0 2rem 0 .85rem; appearance:none; -webkit-appearance:none; cursor:pointer;
            background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='%236b6f6c'%3E%3Cpath fill-rule='evenodd' d='M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.17l3.71-3.94a.75.75 0 1 1 1.08 1.04l-4.25 4.5a.75.75 0 0 1-1.08 0l-4.25-4.5a.75.75 0 0 1 .02-1.06Z' clip-rule='evenodd'/%3E%3C/svg%3E");
            background-repeat:no-repeat; background-position:right .6rem center; background-size:1rem; }
        .ds-input:focus, .ds-select:focus { border-color:var(--blue); background-color:#fff; }
        .ds-sel-w { flex:0 1 190px; min-width:150px; }
        .ds-total { margin-left:auto; display:flex; align-items:center; gap:.6rem; font-size:.8rem; color:#3a3f3c; }
        .ds-total b { font-weight:800; }
        .ds-refresh { border:0; background:transparent; cursor:pointer; color:#3a3f3c; padding:.3rem; border-radius:8px; display:grid; }
        .ds-refresh:hover { background:#f4f1ea; }

        /* tabel */
        .ds-tbl-w { background:#fff; border-radius:16px; box-shadow:0 1px 3px rgba(0,0,0,.06); overflow:hidden; }
        .ds-scroll { overflow-x:auto; }
        .ds table { width:100%; border-collapse:collapse; min-width:860px; }
        .ds th { background:#f4f1ea; text-align:left; font-size:.68rem; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:#3a3f3c; padding:.9rem 1.1rem; }
        .ds td { padding:1rem 1.1rem; border-top:1px solid var(--line); vertical-align:middle; font-size:.84rem; }
        .ds tr:hover td { background:#fdfbf6; }
        .ds-name { font-size:1.05rem; font-weight:700; letter-spacing:-.015em; color:var(--ink); line-height:1.2; }
        .ds-id { margin-top:.2rem; font-family:ui-monospace,SFMono-Regular,Menlo,monospace; font-size:.68rem; font-weight:700; color:var(--blue); }
        .ds-addr { margin-top:.15rem; color:var(--mut); font-size:.76rem; max-width:240px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .ds-type { display:inline-block; background:#f4f1ea; border-radius:8px; padding:.5rem .75rem; font-weight:600; font-size:.8rem; line-height:1.3; }
        .ds-type small { display:block; font-weight:400; color:var(--mut); font-size:.72rem; margin-top:.1rem; max-width:200px; }
        .ds-meth b { display:block; font-weight:700; font-size:.82rem; }
        .ds-meth span { color:var(--mut); font-size:.72rem; font-family:ui-monospace,SFMono-Regular,Menlo,monospace; }
        .ds-pill { display:inline-flex; align-items:center; gap:.4rem; border-radius:999px; padding:.4rem .8rem; font-size:.74rem; font-weight:700; line-height:1.15; white-space:nowrap; }
        .ds-pill::before { content:""; width:.42rem; height:.42rem; border-radius:99px; background:currentColor; }
        .ds-pill-ok { background:#c9f1d5; color:#0a6b35; }
        .ds-pill-info { background:#cfe8fb; color:#00506f; }
        .ds-pill-warn { background:#f5e26b; color:#5a4a00; }
        .ds-pill-bad { background:#fde2e2; color:#b42318; }
        .ds-eta b { display:block; font-weight:600; font-size:.8rem; color:var(--ink); }
        .ds-eta span { font-size:.74rem; color:var(--mut); }
        .ds-act { display:inline-flex; align-items:center; gap:.4rem; font-weight:700; font-size:.82rem; color:var(--blue); text-decoration:none; }
        .ds-act:hover { text-decoration:underline; }
        .ds-act-bad { color:#b42318; }
        .ds-empty { text-align:center; color:var(--mut); padding:2.5rem 1rem !important; }

        .ds-foot { display:flex; justify-content:space-between; align-items:center; gap:1rem; flex-wrap:wrap; padding:1rem 1.2rem; border-top:1px solid var(--line); font-size:.8rem; color:#3a3f3c; }
        .ds-foot b { font-weight:800; }
        .ds-pg { display:flex; align-items:center; gap:.35rem; }
        .ds-pg button { border:0; background:transparent; min-width:2rem; height:2rem; padding:0 .55rem; border-radius:8px; font-size:.8rem; font-weight:600; color:#3a3f3c; cursor:pointer; }
        .ds-pg button:hover:not(:disabled) { background:#f4f1ea; }
        .ds-pg button:disabled { color:#b5b8b5; cursor:default; }
        .ds-pg button.on { background:var(--blue); color:#fff; }
        .ds-pg i { font-style:normal; color:#9a9d9a; }

        .ds-stack { display:flex; flex-direction:column; gap:1rem; }

        @media (max-width:1100px) { .ds-cards { grid-template-columns:repeat(2,minmax(0,1fr)); } }
        @media (max-width:560px) { .ds-cards { grid-template-columns:1fr; } .ds-total { margin-left:0; } }
    </style>

    <div class="ds ds-stack">
        {{-- Kartu ringkasan --}}
        <div class="ds-cards">
            <div class="ds-card">
                <div class="ds-card-h"><span class="ds-lbl">Total Penyaluran</span><span class="ds-chip ds-chip-gray"><x-filament::icon icon="heroicon-o-truck" /></span></div>
                <div class="ds-num">{{ number_format($s->total, 0, ',', '.') }}</div>
                <div class="ds-sub ds-up"><x-filament::icon icon="heroicon-m-arrow-trending-up" /><b>+{{ $s->minggu }}</b> <span>pekan ini</span></div>
            </div>

            <div class="ds-card">
                <div class="ds-card-h"><span class="ds-lbl">Dalam Pengantaran</span><span class="ds-chip ds-chip-yellow"><x-filament::icon icon="heroicon-o-map-pin" /></span></div>
                <div class="ds-num">{{ number_format($s->jalan, 0, ',', '.') }}</div>
                <div class="ds-sub"><span class="ds-dot"></span><b>{{ $s->siap }}</b> sedang disiapkan</div>
            </div>

            <div class="ds-card">
                <div class="ds-card-h"><span class="ds-lbl">Berhasil Diterima</span><span class="ds-chip ds-chip-blue"><x-filament::icon icon="heroicon-o-check-badge" /></span></div>
                <div class="ds-num">{{ number_format($s->selesai, 0, ',', '.') }}</div>
                <div class="ds-sub"><b class="ds-up">{{ str_replace('.', ',', (string) $okPct) }}%</b> tingkat sukses</div>
            </div>

            <div class="ds-card">
                <div class="ds-card-h"><span class="ds-lbl">Terkendala / Gagal</span><span class="ds-chip ds-chip-red"><x-filament::icon icon="heroicon-o-exclamation-triangle" /></span></div>
                <div class="ds-num">{{ number_format($s->gagal, 0, ',', '.') }}</div>
                <div class="ds-sub ds-bad"><b>{{ $s->gagal > 0 ? 'Perlu tindak lanjut' : 'Tidak ada kendala' }}</b></div>
            </div>
        </div>

        {{-- Filter --}}
        <div class="ds-bar">
            <div class="ds-search">
                <x-filament::icon icon="heroicon-o-magnifying-glass" />
                <input type="text" class="ds-input" placeholder="Cari nama penerima, alamat, atau ID…" wire:model.live.debounce.400ms="search">
            </div>
            <div class="ds-sel-w">
                <select class="ds-select" wire:model.live="method">
                    <option value="">Semua Metode</option>
                    @foreach ($methods as $m)
                        <option value="{{ $m }}">{{ $md::methodLabel($m) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="ds-sel-w">
                <select class="ds-select" wire:model.live="status">
                    <option value="">Semua Status</option>
                    @foreach ($md::STATES as $key => [$label])
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="ds-total">
                <span>Total: <b>{{ number_format($l['total'], 0, ',', '.') }}</b> Pengiriman</span>
                <button type="button" class="ds-refresh" wire:click="$refresh" title="Muat ulang"><x-filament::icon icon="heroicon-o-arrow-path" /></button>
            </div>
        </div>

        {{-- Tabel --}}
        <div class="ds-tbl-w">
            <div class="ds-scroll">
                <table>
                    <thead>
                        <tr>
                            <th>Penerima &amp; ID</th>
                            <th>Bantuan</th>
                            <th>Metode &amp; Biaya</th>
                            <th>Status</th>
                            <th>Waktu</th>
                            <th style="text-align:right">Aksi / Lacak</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($l['rows'] as $r)
                            @php
                                [$stLabel, $stClass] = $md::STATES[$r->state];
                                [$tLabel, $tText] = $md::timeInfo($r);
                                $fee = (float) $r->shipping_fee + (float) $r->transfer_fee;
                                $edit = \App\Filament\Resources\DistributionResource::getUrl('edit', ['record' => $r->id]);
                                $proof = $r->operator_proof_path ? \Illuminate\Support\Facades\Storage::url($r->operator_proof_path) : null;
                            @endphp
                            <tr wire:key="dist-{{ $r->id }}">
                                <td>
                                    <div class="ds-name">{{ $r->name }}</div>
                                    <div class="ds-id">{{ $md::code($r->id) }}</div>
                                    <div class="ds-addr" title="{{ $r->delivery_address }}">{{ $r->delivery_address ?: '—' }}</div>
                                </td>
                                <td>
                                    <span class="ds-type">{{ $md::typeLabel($r->assistance_type) }}
                                        @if ($r->need_description)<small>{{ \Illuminate\Support\Str::limit($r->need_description, 38) }}</small>@endif
                                    </span>
                                </td>
                                <td class="ds-meth">
                                    <b>{{ $md::methodLabel($r->fulfillment_method) }}</b>
                                    <span>{{ $r->assistance_amount > 0 ? $md::rp($r->assistance_amount) : ($fee > 0 ? 'Biaya ' . $md::rp($fee) : 'Tanpa biaya') }}</span>
                                </td>
                                <td><span class="ds-pill ds-pill-{{ $stClass }}">{{ $stLabel }}</span></td>
                                <td class="ds-eta"><b>{{ $tLabel }}</b><span>{{ $tText }}</span></td>
                                <td style="text-align:right">
                                    @if ($r->state === 'selesai')
                                        <a class="ds-act" href="{{ $proof ?: $edit }}" @if($proof) target="_blank" @endif>Lihat Bukti <x-filament::icon icon="heroicon-o-arrow-top-right-on-square" /></a>
                                    @elseif ($r->state === 'gagal')
                                        <a class="ds-act ds-act-bad" href="{{ $edit }}">Tindak Lanjuti <x-filament::icon icon="heroicon-o-arrow-right" /></a>
                                    @else
                                        <a class="ds-act" href="{{ $edit }}">Lacak Status <x-filament::icon icon="heroicon-o-arrow-top-right-on-square" /></a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="ds-empty">Tidak ada penyaluran yang cocok.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="ds-foot">
                <div>Menampilkan <b>{{ $l['from'] }}–{{ $l['to'] }}</b> dari <b>{{ number_format($l['total'], 0, ',', '.') }}</b> pengiriman</div>
                <div class="ds-pg">
                    <button type="button" wire:click="goTo({{ $l['page'] - 1 }})" @disabled($l['page'] <= 1)>Sebelumnya</button>
                    @foreach ($l['pages'] as $p)
                        @if ($p === '...')
                            <i>…</i>
                        @else
                            <button type="button" wire:click="goTo({{ $p }})" class="{{ $p === $l['page'] ? 'on' : '' }}">{{ $p }}</button>
                        @endif
                    @endforeach
                    <button type="button" wire:click="goTo({{ $l['page'] + 1 }})" @disabled($l['page'] >= $l['last'])>Berikutnya</button>
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>