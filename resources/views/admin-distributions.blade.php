<x-filament-panels::page>
    @include('admin-people-styles')

    @php
        $md = \App\Filament\Pages\ManageDistributions::class;
        $okPct = $s->total > 0 ? round($s->selesai / $s->total * 100, 1) : 0;
    @endphp

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');

        .fi-main:has(.ds), .fi-page:has(.ds) { max-width: none !important; width: 100% !important; margin-inline: 0 !important; }
        .fi-main:has(.ds) { padding-inline: clamp(1.25rem, 3.2vw, 3rem) !important; }
        .fi-header-heading { font-family: 'Inter', sans-serif; font-size: 1.75rem; font-weight: 700; letter-spacing: -.01em; line-height: 1.3; overflow-wrap: anywhere; }
        .fi-header-subheading { font-family: 'Inter', sans-serif; font-size: 1rem; line-height: 1.6; color: #4a524d; max-width: none !important; }
        .fi-header .fi-btn[style*="#00668f"]:hover { background:#00506f !important; }

        .ds { --ink:#1a1f1c; --mut:#4a524d; --line:rgba(0,0,0,.07); --blue:#00668f; --blue-dk:#00506f; --butter:#f5e26b;
              --shadow:0 1px 2px rgba(26,31,28,.04), 0 6px 18px -8px rgba(26,31,28,.10);
              font-family:'Inter',system-ui,sans-serif; color:var(--ink); -webkit-font-smoothing:antialiased; }
        .ds svg { width:1.15rem; height:1.15rem; flex:none; }
        .ds-stack { display:flex; flex-direction:column; gap:1.5rem; }

        /* Kartu ringkasan */
        .ds-cards { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:1rem; }
        .ds-card { background:#fff; border:1px solid var(--line); border-radius:18px; padding:1.1rem 1.2rem; box-shadow:var(--shadow); display:flex; flex-direction:column; gap:.55rem; min-width:0; }
        .ds-card .l { display:flex; justify-content:space-between; align-items:center; gap:.5rem; font-size:.95rem; font-weight:600; color:#3a423d; }
        .ds-chip { width:38px; height:38px; border-radius:50%; display:grid; place-items:center; flex-shrink:0; }
        .ds-chip svg { width:20px; height:20px; }
        .ds-chip.blue { background:#cfe8fb; color:var(--blue-dk); } .ds-chip.green { background:#d6f0dd; color:#0a7a3d; }
        .ds-chip.yellow { background:var(--butter); color:#4d3f00; } .ds-chip.red { background:#fde4e4; color:#b42318; }
        .ds-card .v { font-size:2.3rem; font-weight:800; letter-spacing:-.02em; line-height:1.1; }
        .ds-note { align-self:flex-start; font-size:.85rem; font-weight:600; border-radius:999px; padding:.25rem .8rem; }
        .ds-note.blue { background:#cfe8fb; color:var(--blue-dk); } .ds-note.green { background:#d6f0dd; color:#0a7a3d; }
        .ds-note.yellow { background:#fbf0b5; color:#4d4000; } .ds-note.red { background:#fde4e4; color:#b42318; }

        /* Filter */
        .ds-panel { display:flex; flex-direction:column; }
        .ds-bar { display:flex; flex-wrap:wrap; gap:.75rem; align-items:center; padding:1.1rem 1.25rem; background:#fff; border:1px solid var(--line); border-bottom:0; border-radius:18px 18px 0 0; box-shadow:var(--shadow); }
        .ds-search { flex:1; min-width:220px; position:relative; }
        .ds-search svg { position:absolute; left:.9rem; top:50%; transform:translateY(-50%); width:18px; height:18px; color:#666; }
        .ds-search input, .ds-select { border:1px solid #e3dfd4; background:#faf8f1; border-radius:999px; padding:.7rem 1rem; font-size:.95rem; color:var(--ink); font-family:inherit; }
        .ds-search input { width:100%; padding-left:2.6rem; }
        .ds-select { width:auto; min-width:190px; padding-right:2.5rem; cursor:pointer;
            -webkit-appearance:none; -moz-appearance:none; appearance:none;
            background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='none' stroke='%23444' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m5 8 5 5 5-5'/%3E%3C/svg%3E");
            background-repeat:no-repeat; background-position:right .85rem center; background-size:1rem; }
        .ds-search input:focus, .ds-select:focus { outline:2px solid var(--blue); background-color:#fff; }
        .ds-pill-total { background:#ece8e0; border-radius:999px; padding:.4rem .95rem; font-size:.85rem; font-weight:700; color:#3a423d; white-space:nowrap; }
        .ds-icon-btn { border:0; background:#f4f1e8; border-radius:50%; width:40px; height:40px; display:grid; place-items:center; cursor:pointer; color:var(--blue); }
        .ds-icon-btn:hover { background:var(--blue); color:#fff; }
        .ds-icon-btn svg { width:20px; height:20px; }

        /* Tabel: lebar kolom tetap, rata kiri kecuali Status & Aksi */
        .ds-tbl-w { background:#fff; border:1px solid var(--line); border-top:0; border-radius:0 0 18px 18px; box-shadow:var(--shadow); overflow:hidden; }
        .ds-scroll { overflow-x:auto; }
        .ds table { width:100%; border-collapse:collapse; table-layout:fixed; min-width:960px; }
        .ds th { background:#f4f1e8; text-align:left; font-size:.78rem; font-weight:700; color:#4a524d; padding:.85rem 1.1rem; white-space:nowrap; text-transform:uppercase; letter-spacing:.03em; }
        .ds td { padding:1rem 1.1rem; border-top:1px solid #f0ece3; vertical-align:middle; font-size:.84rem; text-align:left; }
        .ds th.c, .ds td.c { text-align:center; }
        .ds tr:hover td { background:#faf8f1; }
        .ds tr.is-new td { background:#fffbea; }
        .ds tr.is-new:hover td { background:#fff6d0; }
        .ds-date b { display:block; font-weight:600; font-size:.84rem; }
        .ds-date span { color:var(--mut); font-size:.74rem; }
        .ds-name { font-size:.98rem; font-weight:700; letter-spacing:-.01em; line-height:1.25; }
        .ds-addr { margin-top:.15rem; color:var(--mut); font-size:.76rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .ds-type b { display:block; font-weight:700; font-size:.84rem; }
        .ds-type span { display:block; color:var(--mut); font-size:.76rem; margin-top:.1rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .ds-meth b { display:block; font-weight:600; font-size:.82rem; }
        .ds-meth span { color:var(--mut); font-size:.78rem; }
        .ds-pill { display:inline-flex; align-items:center; gap:.4rem; border-radius:999px; padding:.4rem .8rem; font-size:.74rem; font-weight:700; line-height:1.15; white-space:nowrap; }
        .ds-pill::before { content:""; width:.42rem; height:.42rem; border-radius:99px; background:currentColor; }
        .ds-pill-ok { background:#c9f1d5; color:#0a6b35; }
        .ds-pill-info { background:#cfe8fb; color:#00506f; }
        .ds-pill-warn { background:#f5e26b; color:#5a4a00; }
        .ds-pill-bad { background:#fde2e2; color:#b42318; }
        .ds-pill-mute { background:#ece8e0; color:#555; }
        .ds-sub { margin-top:.35rem; font-size:.72rem; color:var(--mut); }
        .ds-acts { display:flex; align-items:center; justify-content:center; gap:.375rem; }
        .ds-act { display:inline-flex; align-items:center; justify-content:center; min-height:36px; min-width:36px; color:var(--blue); background:#eef9fd; border:1px solid #c5e4f0; border-radius:10px; font-weight:700; font-size:.82rem; }
        .ds-acts a.ds-act { padding:0 .8rem; }
        .ds-act:hover, .ds-act:focus-visible { background:var(--blue); color:white; }
        .ds-act svg { width:20px; height:20px; }
        .ds-name, .ds-meth { overflow-wrap:anywhere; }
        .ds-muted { color:var(--mut); font-size:.76rem; }
        .ds-empty { text-align:center !important; color:var(--mut); padding:2.5rem 1rem !important; }

        .ds-foot { display:flex; justify-content:space-between; align-items:center; gap:1rem; flex-wrap:wrap; padding:1rem 1.25rem; background:#faf8f1; border-top:1px solid #f0ece3; font-size:.9rem; color:#3a423d; }
        .ds-pg { display:flex; align-items:center; gap:.35rem; flex-wrap:wrap; }
        .ds-pg button { border:1px solid var(--line); background:#fff; min-width:36px; height:36px; padding:0 .8rem; border-radius:999px; font-size:.85rem; font-weight:600; color:#3a423d; cursor:pointer; }
        .ds-pg button:hover:not(:disabled) { background:#f4f1e8; }
        .ds-pg button:disabled { opacity:.4; cursor:default; }
        .ds-pg button.on { background:var(--blue); color:#fff; border-color:var(--blue); }
        .ds-pg i { font-style:normal; color:#888; }

        @media (max-width:1100px) { .ds-cards { grid-template-columns:repeat(2,minmax(0,1fr)); } }
        @media (max-width:560px) { .ds-cards { grid-template-columns:1fr; } }
    </style>

    <div class="ds ds-stack" wire:poll.5s.visible>
        <div class="ds-cards">
            <div class="ds-card">
                <div class="l"><span>Permintaan Masuk</span><span class="ds-chip yellow"><x-filament::icon icon="heroicon-o-inbox-arrow-down" /></span></div>
                <div class="v">{{ number_format($s->masuk, 0, ',', '.') }}</div>
                <span class="ds-note yellow">{{ $s->masuk > 0 ? 'Menunggu ditinjau' : 'Tidak ada antrean' }}</span>
            </div>
            <div class="ds-card">
                <div class="l"><span>Sedang Diproses</span><span class="ds-chip blue"><x-filament::icon icon="heroicon-o-truck" /></span></div>
                <div class="v">{{ number_format($s->aktif, 0, ',', '.') }}</div>
                <span class="ds-note blue">dari {{ number_format($s->total, 0, ',', '.') }} pengajuan</span>
            </div>
            <div class="ds-card">
                <div class="l"><span>Tersalurkan</span><span class="ds-chip green"><x-filament::icon icon="heroicon-o-check-badge" /></span></div>
                <div class="v">{{ number_format($s->selesai, 0, ',', '.') }}</div>
                <span class="ds-note green">{{ str_replace('.', ',', (string) $okPct) }}% tingkat sukses</span>
            </div>
            <div class="ds-card">
                <div class="l"><span>Dibatalkan</span><span class="ds-chip red"><x-filament::icon icon="heroicon-o-x-circle" /></span></div>
                <div class="v">{{ number_format($s->batal, 0, ',', '.') }}</div>
                <span class="ds-note red">dari {{ number_format($s->total, 0, ',', '.') }} pengajuan</span>
            </div>
        </div>

        <div class="ds-panel">
            <div class="ds-bar">
                <div class="ds-search">
                    <x-filament::icon icon="heroicon-o-magnifying-glass" />
                    <input type="search" wire:model.live.debounce.400ms="search" placeholder="Cari nama penerima, alamat, atau ID…">
                </div>
                <select class="ds-select" wire:model.live="method" aria-label="Filter metode">
                    <option value="">Semua Metode</option>
                    @foreach ($methods as $m)
                        <option value="{{ $m }}">{{ $md::methodLabel($m) }}</option>
                    @endforeach
                </select>
                <select class="ds-select" wire:model.live="status" aria-label="Filter status">
                    <option value="">Semua Status</option>
                    @foreach ($md::STATES as $key => [$label])
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
                <span class="ds-pill-total">Total: {{ number_format($l['total'], 0, ',', '.') }} Pengajuan</span>
                <button type="button" class="ds-icon-btn" wire:click="$refresh" title="Muat ulang" aria-label="Muat ulang"><x-filament::icon icon="heroicon-o-arrow-path" /></button>
            </div>

            <div class="ds-tbl-w">
                <div class="ds-scroll">
                    <table>
                        <colgroup>
                            <col style="width:12%"><col style="width:22%"><col style="width:15%">
                            <col style="width:17%"><col style="width:17%"><col style="width:17%">
                        </colgroup>
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Penerima</th>
                                <th>Bantuan</th>
                                <th>Metode &amp; Nominal</th>
                                <th class="c">Status</th>
                                <th class="c">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($l['rows'] as $r)
                                @php
                                    [$stLabel, $stClass] = $md::STATES[$r->state];
                                    $time = $md::timeInfo($r);
                                    $money = $md::isMoney($r);
                                    $paid = $md::paidAmount($r);
                                    $amount = $paid ?? $r->assistance_amount ?? $r->request_amount;
                                    $stage = $paid !== null ? 'Dibayar' : ($r->assistance_amount !== null ? 'Rencana' : 'Diminta');
                                    $canDisburse = $r->dist_status === 'preparing' && ($money || $r->fulfillment_method !== 'external_delivery' || $r->courier_booked);
                                    $receipt = ! $money && $r->state === 'selesai' && $r->dist_id;
                                    $shipping = ! $money && $r->dist_id && $r->fulfillment_method === 'external_delivery' && $r->state === 'proses';
                                    $detail = \App\Filament\Resources\AssistanceRequestResource::getUrl('view', ['record' => $r->request_id]);
                                    $proof = $money && $r->operator_proof_path && $r->dist_id ? route('admin.distribution-proof', $r->dist_id) : null;
                                    $requested = \Illuminate\Support\Carbon::parse($r->requested_at)->locale('id');
                                @endphp
                                <tr wire:key="req-{{ $r->request_id }}" @class(['is-new' => $r->state === 'masuk'])>
                                    <td class="ds-date">
                                        <b>{{ $requested->isoFormat('D MMM YYYY') }}</b>
                                        <span>{{ $requested->format('H.i') }}</span>
                                    </td>
                                    <td>
                                        <div class="ds-name">{{ $r->name }}</div>
                                        <div class="ds-addr" title="{{ $r->delivery_address }}">{{ $r->delivery_address ?: '—' }}</div>
                                    </td>
                                    <td class="ds-type">
                                        <b>{{ $md::typeLabel($r->assistance_type) }}</b>
                                        @if ($r->need_description)<span title="{{ $r->need_description }}">{{ $r->need_description }}</span>@endif
                                    </td>
                                    <td class="ds-meth">
                                        <b>{{ $md::methodLabel($r->fulfillment_method) }}</b>
                                        @if ($money)
                                            <span>{{ $amount !== null ? $stage.' '.$md::rp($amount) : '—' }}</span>
                                        @elseif ($r->assistance_type === 'staples' && $r->dist_id)
                                            <span>Paket {{ $md::rp($r->assistance_amount) }}</span>
                                            @if ($r->courier_booked)
                                                <span>Ongkir {{ $md::rp($r->shipping_fee) }}</span>
                                            @endif
                                        @endif
                                    </td>
                                    <td class="c">
                                        <span class="ds-pill ds-pill-{{ $stClass }}">{{ $stLabel }}</span>
                                        @if ($time)<div class="ds-sub">{{ $time }}</div>@endif
                                    </td>
                                    <td class="c">
                                        <div class="ds-acts">
                                            <a class="ds-act" href="{{ $detail }}">Detail</a>

                                            @if ($proof || $canDisburse || $receipt || $shipping)
                                                <x-filament::dropdown placement="bottom-end" teleport shift wire:key="actions-{{ $r->request_id }}">
                                                    <x-slot name="trigger">
                                                        <button type="button" class="ds-act" aria-label="Aksi lainnya untuk pengajuan {{ $r->request_id }}" title="Aksi lainnya">
                                                            <x-heroicon-m-ellipsis-horizontal />
                                                        </button>
                                                    </x-slot>
                                                    <x-filament::dropdown.list>
                                                        @if ($shipping)
                                                            <x-filament::dropdown.list.item tag="a" :href="\App\Filament\Pages\Shipping::getUrl(['distribution' => $r->dist_id])" icon="heroicon-o-truck">
                                                                {{ $r->courier_booked ? 'Lacak' : 'Pesan kurir' }}
                                                            </x-filament::dropdown.list.item>
                                                        @endif
                                                        @if ($proof)
                                                            <x-filament::dropdown.list.item tag="a" :href="$proof" target="_blank" rel="noopener" icon="heroicon-o-document-text">
                                                                Bukti Transfer
                                                            </x-filament::dropdown.list.item>
                                                        @elseif ($canDisburse)
                                                            <x-filament::dropdown.list.item tag="a" :href="\App\Filament\Resources\DistributionResource::getUrl('edit', ['record' => $r->dist_id, 'action' => 'disburse'])" :icon="$money ? 'heroicon-o-arrow-up-tray' : 'heroicon-o-clipboard-document-check'">
                                                                {{ $money ? 'Unggah Bukti Transfer' : 'Catat Penyaluran' }}
                                                            </x-filament::dropdown.list.item>
                                                        @endif
                                                        @if ($receipt)
                                                            <x-filament::dropdown.list.item tag="a" :href="\App\Filament\Pages\ReceiptReview::getUrl(['distribution' => $r->dist_id])" icon="heroicon-o-check-badge">
                                                                Bukti Penerimaan
                                                            </x-filament::dropdown.list.item>
                                                        @endif
                                                    </x-filament::dropdown.list>
                                                </x-filament::dropdown>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="ds-empty">Tidak ada pengajuan yang cocok.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="ds-foot">
                    <div>Menampilkan <b>{{ $l['from'] }}–{{ $l['to'] }}</b> dari <b>{{ number_format($l['total'], 0, ',', '.') }}</b> pengajuan</div>
                    <div class="ds-pg">
                        <button type="button" wire:click="goTo({{ $l['page'] - 1 }})" @disabled($l['page'] <= 1)>‹ Sebelumnya</button>
                        @foreach ($l['pages'] as $p)
                            @if ($p === '...')
                                <i>…</i>
                            @else
                                <button type="button" wire:click="goTo({{ $p }})" class="{{ $p === $l['page'] ? 'on' : '' }}">{{ $p }}</button>
                            @endif
                        @endforeach
                        <button type="button" wire:click="goTo({{ $l['page'] + 1 }})" @disabled($l['page'] >= $l['last'])>Berikutnya ›</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>
