<x-filament-panels::page>
    @include('admin-people-styles')

    @php
        $md = \App\Filament\Pages\ManageDistributions::class;
        $okPct = $s->total > 0 ? round($s->selesai / $s->total * 100, 1) : 0;
    @endphp

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');

        /* ---------- Lebar & padding halaman: sama dengan halaman Pengguna ---------- */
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

        /* ---------- Kartu ringkasan ---------- */
        .ds-cards { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:1rem; }
        .ds-card { position:relative; overflow:hidden; background:#fff; border:1px solid var(--line); border-radius:18px; padding:1.1rem 1.2rem; box-shadow:var(--shadow); display:flex; flex-direction:column; gap:.55rem; min-width:0; transition:transform .18s ease, box-shadow .18s ease; }
        .ds-card:hover { transform:translateY(-2px); box-shadow:0 10px 24px -10px rgba(26,31,28,.22); }
        .ds-card .l { display:flex; justify-content:space-between; align-items:center; gap:.5rem; font-size:.95rem; font-weight:600; color:#3a423d; }
        .ds-chip { width:38px; height:38px; border-radius:50%; display:grid; place-items:center; flex-shrink:0; }
        .ds-chip svg { width:20px; height:20px; }
        .ds-chip.blue { background:#cfe8fb; color:var(--blue-dk); } .ds-chip.green { background:#d6f0dd; color:#0a7a3d; }
        .ds-chip.yellow { background:var(--butter); color:#4d3f00; } .ds-chip.red { background:#fde4e4; color:#b42318; }
        .ds-card .v { font-size:2.3rem; font-weight:800; letter-spacing:-.02em; line-height:1.1; }
        .ds-note { align-self:flex-start; font-size:.85rem; font-weight:600; border-radius:999px; padding:.25rem .8rem; }
        .ds-note.blue { background:#cfe8fb; color:var(--blue-dk); } .ds-note.green { background:#d6f0dd; color:#0a7a3d; }
        .ds-note.yellow { background:#fbf0b5; color:#4d4000; } .ds-note.red { background:#fde4e4; color:#b42318; }
        .ds-prog { height:6px; border-radius:999px; background:#e9efe9; overflow:hidden; }
        .ds-prog i { display:block; height:100%; background:#0a7a3d; border-radius:inherit; }

        /* ---------- Filter (disamakan dengan halaman Pengguna) ---------- */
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

        /* ---------- Tabel (label & isi rata tengah) ---------- */
        .ds-tbl-w { background:#fff; border:1px solid var(--line); border-top:0; border-radius:0 0 18px 18px; box-shadow:var(--shadow); overflow:hidden; }
        .ds-scroll { overflow-x:auto; }
        .ds table { width:100%; border-collapse:collapse; min-width:860px; }
        .ds th { background:#f4f1e8; text-align:center; font-size:.8rem; font-weight:700; color:#4a524d; padding:.85rem 1.1rem; white-space:nowrap; }
        .ds td { padding:1rem 1.1rem; border-top:1px solid #f0ece3; vertical-align:middle; font-size:.84rem; text-align:center; }
        .ds tr:hover td { background:#faf8f1; }
        .ds-name { font-size:1.05rem; font-weight:700; letter-spacing:-.015em; color:var(--ink); line-height:1.2; }
        .ds-id { margin-top:.2rem; font-family:ui-monospace,SFMono-Regular,Menlo,monospace; font-size:.68rem; font-weight:700; color:var(--blue); }
        .ds-addr { margin:.15rem auto 0; color:var(--mut); font-size:.76rem; max-width:240px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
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
        .ds-acts { display:flex; flex-direction:column; align-items:center; gap:.35rem; }
        .ds-act { display:inline-flex; align-items:center; justify-content:center; gap:.4rem; font-weight:700; font-size:.82rem; color:var(--blue); text-decoration:none; }
        .ds-act:hover { text-decoration:underline; }
        .ds-act-bad { color:#b42318; }
        .ds-empty { text-align:center; color:var(--mut); padding:2.5rem 1rem !important; }

        .ds-foot { display:flex; justify-content:space-between; align-items:center; gap:1rem; flex-wrap:wrap; padding:1rem 1.25rem; background:#faf8f1; border-top:1px solid #f0ece3; font-size:.9rem; color:#3a423d; }
        .ds-foot b { font-weight:800; }
        .ds-pg { display:flex; align-items:center; gap:.35rem; flex-wrap:wrap; }
        .ds-pg button { border:1px solid var(--line); background:#fff; min-width:36px; height:36px; padding:0 .8rem; border-radius:999px; font-size:.85rem; font-weight:600; color:#3a423d; cursor:pointer; }
        .ds-pg button:hover:not(:disabled) { background:#f4f1e8; }
        .ds-pg button:disabled { opacity:.4; cursor:default; }
        .ds-pg button.on { background:var(--blue); color:#fff; border-color:var(--blue); }
        .ds-pg i { font-style:normal; color:#888; }

        @media (prefers-reduced-motion:reduce) { .ds-card { transition:none; } .ds-card:hover { transform:none; } }
        @media (max-width:1100px) { .ds-cards { grid-template-columns:repeat(2,minmax(0,1fr)); } }
        @media (max-width:560px) { .ds-cards { grid-template-columns:1fr; } }
    </style>

    <div class="ds ds-stack" wire:poll.5s.visible>
        {{-- Kartu ringkasan --}}
        <div class="ds-cards">
            <div class="ds-card">
                <div class="l"><span>Total Penyaluran</span><span class="ds-chip blue"><x-filament::icon icon="heroicon-o-truck" /></span></div>
                <div class="v">{{ number_format($s->total, 0, ',', '.') }}</div>
                <span class="ds-note blue">+{{ $s->minggu }} pekan ini</span>
            </div>

            <div class="ds-card">
                <div class="l"><span>Dalam Pengantaran</span><span class="ds-chip yellow"><x-filament::icon icon="heroicon-o-map-pin" /></span></div>
                <div class="v">{{ number_format($s->jalan, 0, ',', '.') }}</div>
                <span class="ds-note yellow">{{ $s->siap }} sedang disiapkan</span>
            </div>

            <div class="ds-card">
                <div class="l"><span>Berhasil Diterima</span><span class="ds-chip green"><x-filament::icon icon="heroicon-o-check-badge" /></span></div>
                <div class="v">{{ number_format($s->selesai, 0, ',', '.') }}</div>
                <div class="ds-prog" aria-hidden="true"><i style="width: {{ min(100, $okPct) }}%"></i></div>
                <span class="ds-note green">{{ str_replace('.', ',', (string) $okPct) }}% tingkat sukses</span>
            </div>

            <div class="ds-card">
                <div class="l"><span>Terkendala / Gagal</span><span class="ds-chip red"><x-filament::icon icon="heroicon-o-exclamation-triangle" /></span></div>
                <div class="v">{{ number_format($s->gagal, 0, ',', '.') }}</div>
                <span class="ds-note red">{{ $s->gagal > 0 ? 'Perlu tindak lanjut' : 'Tidak ada kendala' }}</span>
            </div>
        </div>

        <section class="ds-panel" style="padding:20px;margin-bottom:20px" aria-label="Permintaan bantuan masuk">
            <h3 style="font-size:18px;font-weight:700">Permintaan Bantuan Masuk</h3>
            <p>Permintaan reguler langsung dapat diatur penyalurannya tanpa tahap ACC. Tinjauan khusus tetap berlaku jika kuota habis.</p>
            @forelse ($incoming as $request)
                <div style="display:flex;align-items:center;gap:16px;justify-content:space-between;padding:12px 0;border-bottom:1px solid #eee">
                    <div><strong>{{ $request['name'] }} · #{{ $request['id'] }}</strong><p>{{ \Illuminate\Support\Str::limit($request['need'], 100) }}</p></div>
                    <a class="ds-act" href="{{ $request['url'] }}">{{ $request['over'] ? 'Tinjau Batas Permintaan' : 'Atur Penyaluran' }}</a>
                </div>
            @empty
                <p>Belum ada permintaan yang menunggu pengaturan penyaluran.</p>
            @endforelse
        </section>
        {{-- Filter + Tabel dalam satu panel --}}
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
                <span class="ds-pill-total">Total: {{ number_format($l['total'], 0, ',', '.') }} Pengiriman</span>
                <button type="button" class="ds-icon-btn" wire:click="$refresh" title="Muat ulang" aria-label="Muat ulang"><x-filament::icon icon="heroicon-o-arrow-path" /></button>
            </div>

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
                                <th>Aksi / Lacak</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($l['rows'] as $r)
                                @php
                                    [$stLabel, $stClass] = $md::STATES[$r->state];
                                    [$tLabel, $tText] = $md::timeInfo($r);
                                    $fee = (float) $r->shipping_fee + (float) $r->transfer_fee;
                                    $edit = \App\Filament\Resources\DistributionResource::getUrl('edit', ['record' => $r->id]);
                                    $proof = $r->operator_proof_path ? route('admin.distribution-proof', $r->id) : null;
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
                                    <td>
                                        <div class="ds-acts">
                                            @if (in_array($r->assistance_type, ['money', 'cash'], true) || $r->fulfillment_method === 'transfer')
                                                @if ($proof)
                                                    <a class="ds-act" href="{{ $proof }}" target="_blank" rel="noopener">Bukti pengiriman dana</a>
                                                @elseif ($r->status === 'preparing')
                                                    <a class="ds-act" href="{{ \App\Filament\Resources\DistributionResource::getUrl('edit', ['record' => $r->id, 'action' => 'disburse']) }}">Unggah bukti pengiriman dana</a>
                                                @else
                                                    <span>Bukti pengiriman dana belum tersedia</span>
                                                @endif
                                            @else
                                                <a class="ds-act" href="{{ \App\Filament\Resources\AssistanceRequestResource::getUrl('view', ['record' => $r->request_id]) }}">Detail Pengajuan</a>
                                                @if ($proof)<a class="ds-act" href="{{ $proof }}" target="_blank" rel="noopener">Bukti Penyaluran</a>@endif
                                                @if ($r->fulfillment_method === 'external_delivery')
                                                    <a class="ds-act" href="{{ route('admin.shipping.show', $r->id) }}">Pengiriman Biteship</a>
                                                @endif
                                                <a class="ds-act" href="{{ route('admin.receipts.show', $r->id) }}">Bukti penerimaan</a>
                                                @if ($r->state === 'selesai' && ! $proof)
                                                    <a class="ds-act" href="{{ $proof ?: $edit }}" @if($proof) target="_blank" @endif>Lihat Bukti <x-filament::icon icon="heroicon-o-arrow-top-right-on-square" /></a>
                                                @elseif ($r->state === 'gagal')
                                                    <a class="ds-act ds-act-bad" href="{{ $edit }}">Tindak Lanjuti <x-filament::icon icon="heroicon-o-arrow-right" /></a>
                                                @else
                                                    <a class="ds-act" href="{{ $edit }}">Lacak Status <x-filament::icon icon="heroicon-o-arrow-top-right-on-square" /></a>
                                                @endif
                                            @endif
                                        </div>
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