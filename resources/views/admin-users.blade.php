<x-filament-panels::page>
    @php
        $isDetail = (bool) $this->user;
        $s = $isDetail ? null : $this->stats();
        $l = $isDetail ? null : $this->listing();
        $d = $isDetail ? $this->detail() : null;
        $n = fn ($v) => number_format((int) $v, 0, ',', '.');
    @endphp

    <style>
        .us { display: flex; flex-direction: column; gap: 1.25rem; }
        .us-top { display: flex; justify-content: space-between; align-items: center; gap: 1rem; }
        .us-back { color: #00668f; font-weight: 600; font-size: .85rem; text-decoration: none; }
        .us-back:hover { text-decoration: underline; }
        .us-btn { border: 0; border-radius: 8px; padding: .6rem 1.1rem; font-size: .85rem; font-weight: 600; cursor: pointer; display: inline-flex; gap: .45rem; align-items: center; text-decoration: none; }
        .us-btn svg { width: 16px; height: 16px; }
        .us-btn.white { background: #fff; color: #1a1a1a; box-shadow: 0 1px 2px rgba(0,0,0,.08); }
        .us-btn.primary { background: #00668f; color: #fff !important; } .us-btn.primary:hover { background: #00506f; }
        .us-btn.danger { background: #fde4e4; color: #b42318; } .us-btn.ghost { background: #f1eee7; color: #1a1a1a; }

        .us-cards { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem; }
        .us-card { background: #fff; border-radius: 12px; padding: 1rem 1.15rem; box-shadow: 0 1px 3px rgba(0,0,0,.06); }
        .us-card .l { display: flex; justify-content: space-between; align-items: center; font-size: .7rem; font-weight: 700; letter-spacing: .05em; color: #444; text-transform: uppercase; }
        .us-card .l svg { width: 20px; height: 20px; color: #00668f; }
        .us-card .v { font-size: 2.1rem; font-weight: 700; margin-top: .5rem; line-height: 1; color: #1a1a1a; }
        .us-card .v small { font-size: .72rem; font-weight: 700; margin-left: .4rem; color: #0a7a3d; }
        .us-card .v em { font-style: normal; font-size: .72rem; font-weight: 700; margin-left: .4rem; background: #f5e26b; color: #4d3f00; border-radius: 999px; padding: .1rem .55rem; }

        .us-panel { background: #fff; border-radius: 14px; box-shadow: 0 1px 3px rgba(0,0,0,.06); overflow: hidden; }
        .us-bar { display: flex; flex-wrap: wrap; gap: .75rem; align-items: center; padding: 1rem 1.1rem; }
        .us-search { flex: 1; min-width: 220px; position: relative; }
        .us-search svg { position: absolute; left: .8rem; top: 50%; transform: translateY(-50%); width: 18px; color: #666; }
        .us-search input, .us-select, .us-in { width: 100%; border: 1px solid #e3dfd4; background: #f7f4ee; border-radius: 8px; padding: .65rem .8rem; font-size: .88rem; }
        .us-search input { padding-left: 2.4rem; } .us-select { width: auto; min-width: 190px; }
        .us-search input:focus, .us-select:focus, .us-in:focus { outline: 2px solid #00668f; background: #fff; }
        .us-pill { background: #ece8e0; border-radius: 999px; padding: .35rem .85rem; font-size: .75rem; font-weight: 700; color: #444; white-space: nowrap; }
        .us-icon-btn { border: 0; background: transparent; cursor: pointer; padding: .4rem; color: #444; } .us-icon-btn svg { width: 20px; }

        .us-wrap { overflow-x: auto; }
        .us-table { width: 100%; border-collapse: collapse; font-size: .85rem; }
        .us-table th { text-align: left; font-size: .7rem; letter-spacing: .05em; color: #444; background: #f1eee7; padding: .8rem 1rem; text-transform: uppercase; white-space: nowrap; }
        .us-table td { padding: .8rem 1rem; vertical-align: middle; border-top: 1px solid #f0ece3; }
        .us-av { width: 38px; height: 38px; border-radius: 10px; font-weight: 700; font-size: .8rem; display: inline-flex; align-items: center; justify-content: center; }
        .us-av.lg { width: 80px; height: 80px; border-radius: 14px; font-size: 1.6rem; }
        .us-name { font-weight: 600; font-size: .92rem; } .us-sub { color: #666; font-size: .72rem; margin-top: .15rem; font-family: ui-monospace, Menlo, Consolas, monospace; }
        .us-tag { display: inline-flex; align-items: center; gap: .35rem; border-radius: 999px; padding: .2rem .65rem; font-size: .72rem; font-weight: 600; white-space: nowrap; }
        .us-tag::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
        .t-aktif, .t-green { background: #d6f0dd; color: #0a7a3d; } .t-menunggu, .t-yellow { background: #f5e26b; color: #4d3f00; }
        .t-ditangguhkan, .t-red { background: #fde4e4; color: #b42318; } .t-blue { background: #cfe8fb; color: #00506f; } .t-gray { background: #ece8e0; color: #555; }
        .us-eye { color: #00668f; } .us-eye svg { width: 20px; }
        .us-empty { text-align: center; color: #666; padding: 2rem 1rem; }

        .us-foot { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: .75rem; padding: 1rem 1.1rem; background: #f7f4ee; font-size: .82rem; color: #444; }
        .us-pg { display: flex; gap: .35rem; align-items: center; }
        .us-pg button { border: 0; background: #fff; min-width: 34px; height: 34px; border-radius: 8px; font-weight: 600; cursor: pointer; padding: 0 .6rem; }
        .us-pg button.on { background: #00668f; color: #fff; } .us-pg button[disabled] { opacity: .4; cursor: default; } .us-pg span { color: #888; }

        .us-head { background: #fff; border-radius: 14px; padding: 1.4rem 1.5rem; box-shadow: 0 1px 3px rgba(0,0,0,.06); display: flex; gap: 1.25rem; align-items: center; flex-wrap: wrap; }
        .us-head .info { flex: 1; min-width: 260px; }
        .us-head h2 { margin: 0; font-size: 1.8rem; font-weight: 700; display: inline; margin-right: .6rem; }
        .us-meta { color: #555; font-size: .85rem; margin-top: .5rem; display: flex; flex-wrap: wrap; gap: .4rem 1.1rem; }
        .us-meta span { display: inline-flex; gap: .35rem; align-items: center; } .us-meta svg { width: 16px; }
        .us-actions { display: flex; gap: .6rem; flex-wrap: wrap; }
        .us-info { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; background: #fff; border-radius: 14px; padding: 1rem; box-shadow: 0 1px 3px rgba(0,0,0,.06); }
        .us-i { display: flex; gap: .8rem; align-items: center; background: #f6f3ee; border-radius: 8px; padding: .75rem; min-width: 0; }
        .us-i .ic { width: 38px; height: 38px; border-radius: 8px; background: #f5e26b; color: #1a1a1a; padding: 9px; flex-shrink: 0; }
        .us-i .k { font-size: .66rem; font-weight: 700; letter-spacing: .05em; color: #555; text-transform: uppercase; }
        .us-i .val { font-size: .95rem; font-weight: 500; word-break: break-all; }
        .us-form { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; width: 100%; margin-top: .5rem; }
        .us-form label { font-size: .78rem; font-weight: 600; display: block; margin-bottom: .3rem; }
        .us-err { color: #b42318; font-size: .75rem; margin-top: .25rem; }
        .us-flag { background: #fdf1b0; border-radius: 10px; padding: .85rem 1.1rem; display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap; font-size: .88rem; }
        .us-sec { background: #fff; border-radius: 14px; padding: 1.4rem 1.5rem; box-shadow: 0 1px 3px rgba(0,0,0,.06); }
        .us-sec h3 { margin: 0; font-size: 1.2rem; font-weight: 700; } .us-sec p { margin: .2rem 0 1rem; color: #666; font-size: .85rem; }
        .us-sec .us-table td, .us-sec .us-table th { padding: .85rem 1rem; } .us-sec tbody tr:nth-child(even) td { background: #f7f4ee; }

        .us-avw { position: relative; display: inline-flex; flex-shrink: 0; }
        .us-chk { position: absolute; right: -6px; bottom: -6px; width: 26px; height: 26px; padding: 4px; border-radius: 50%; background: #0a7a3d; color: #fff; border: 3px solid #fff; box-sizing: border-box; }
        .us-tag.t-aktif { background: #b9f0c8; }

        /* dropdown status: matikan panah ganda bawaan browser/Filament, pakai satu chevron */
        .us-select {
            -webkit-appearance: none; -moz-appearance: none; appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='none' stroke='%23444' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m5 8 5 5 5-5'/%3E%3C/svg%3E");
            background-repeat: no-repeat; background-position: right .75rem center; background-size: 1rem;
            padding-right: 2.4rem;
        }
        .us-select:focus { background-color: #fff; }

        /* subjudul halaman satu baris seperti di Figma */
        .fi-header-subheading { max-width: none !important; }

        @media (max-width: 1100px) { .us-cards { grid-template-columns: 1fr 1fr; } .us-info { grid-template-columns: 1fr; } }
        @media (max-width: 640px) { .us-cards, .us-form { grid-template-columns: 1fr; } }
    </style>

    <div class="us">
    @if (! $isDetail)
        {{-- ============================ DAFTAR ============================ --}}
        <div class="us-cards">
            <div class="us-card"><div class="l"><span>Total Penerima</span><x-filament::icon icon="heroicon-o-user-group" /></div>
                <div class="v">{{ $n($s['total']) }}<small>↑+{{ $n($s['new_week']) }} pekan ini</small></div></div>
            <div class="us-card"><div class="l"><span>Penerima Aktif</span><x-filament::icon icon="heroicon-o-shield-check" /></div>
                <div class="v">{{ $n($s['active']) }}<small style="color:#444">{{ number_format($s['active_pct'], 1, ',', '.') }}% kuota</small></div></div>
            <div class="us-card"><div class="l"><span>Menunggu Verifikasi</span><x-filament::icon icon="heroicon-o-clipboard-document-check" /></div>
                <div class="v">{{ $n($s['waiting']) }}@if ($s['waiting'] > 0)<em>{{ $s['waiting_high'] ? 'Tinggi' : 'Perlu tinjauan' }}</em>@endif</div></div>
            <div class="us-card"><div class="l"><span>Ditangguhkan</span><x-filament::icon icon="heroicon-o-shield-exclamation" style="color:#b42318" /></div>
                <div class="v">{{ $n($s['blocked']) }}<small style="color:#444">Audit duplikasi</small></div></div>
        </div>

        <div class="us-panel">
            <div class="us-bar">
                <div class="us-search">
                    <x-filament::icon icon="heroicon-o-magnifying-glass" />
                    <input type="search" wire:model.live.debounce.400ms="search" placeholder="Cari nama, email, atau telepon...">
                </div>
                <select class="us-select" wire:model.live="status">
                    <option value="all">Semua Status</option>
                    <option value="aktif">Aktif</option>
                    <option value="menunggu">Menunggu Verifikasi</option>
                    <option value="ditangguhkan">Ditangguhkan</option>
                </select>
                <span class="us-pill">Total: {{ $n($l['total']) }} Pengguna</span>
                <button type="button" class="us-icon-btn" wire:click="$refresh" title="Muat ulang"><x-filament::icon icon="heroicon-o-arrow-path" /></button>
            </div>

            <div class="us-wrap">
                <table class="us-table">
                    <thead><tr><th>Avatar</th><th>Nama Lengkap &amp; NIK</th><th>Email</th><th>Nomor Telepon</th><th>Wilayah / Posko</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                    @forelse ($l['rows'] as $r)
                        <tr wire:key="u-{{ $r['id'] }}">
                            <td><span class="us-av" style="background:{{ $r['bg'] }};color:{{ $r['fg'] }}">{{ $r['initials'] }}</span></td>
                            <td><div class="us-name">{{ $r['name'] }}</div><div class="us-sub">ID: {{ $r['nik'] }}</div></td>
                            <td>{{ $r['email'] }}</td>
                            <td style="white-space:nowrap">{{ $r['phone'] }}</td>
                            <td style="max-width:220px">{{ $r['address'] }}</td>
                            <td><span class="us-tag t-{{ $r['state'] }}">{{ $r['state_label'] }}</span></td>
                            <td><a class="us-eye" href="{{ $r['url'] }}" title="Lihat profil"><x-filament::icon icon="heroicon-o-eye" /></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="us-empty">Tidak ada pengguna yang cocok.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <div class="us-foot">
                <span>Menampilkan <strong>{{ $l['from'] }}–{{ $l['to'] }}</strong> dari <strong>{{ $n($l['total']) }}</strong> pengguna</span>
                @if ($l['last'] > 1)
                    <div class="us-pg">
                        <button type="button" wire:click="goTo({{ $l['page'] - 1 }})" {{ $l['page'] <= 1 ? 'disabled' : '' }}>‹ Sebelumnya</button>
                        @foreach ($l['pages'] as $p)
                            @if ($p === '…') <span>…</span>
                            @else <button type="button" wire:click="goTo({{ $p }})" class="{{ $p === $l['page'] ? 'on' : '' }}">{{ $p }}</button> @endif
                        @endforeach
                        <button type="button" wire:click="goTo({{ $l['page'] + 1 }})" {{ $l['page'] >= $l['last'] ? 'disabled' : '' }}>Berikutnya ›</button>
                    </div>
                @endif
            </div>
        </div>
    @elseif ($d['missing'])
        {{-- ============================ TIDAK ADA ============================ --}}
        <a href="{{ $this->urlFor() }}" class="us-back">← Kembali ke Daftar Pengguna</a>
        <div class="us-sec"><h3>Pengguna tidak ditemukan</h3><p>Akun ini tidak ada, sudah dihapus, atau merupakan akun petugas.</p></div>
    @else
        {{-- ============================ DETAIL ============================ --}}
        <div class="us-top">
            <a href="{{ $this->urlFor() }}" class="us-back">← Kembali ke Daftar Pengguna</a>
            <span class="us-pill">ID Penerima: <strong>{{ $d['code'] }}</strong></span>
        </div>

        <div class="us-head">
            <span class="us-avw">
                <span class="us-av lg" style="background:{{ $d['bg'] }};color:{{ $d['fg'] }}">{{ $d['initials'] }}</span>
                @if ($d['state'] === 'aktif')<x-filament::icon icon="heroicon-m-check" class="us-chk" />@endif
            </span>
            <div class="info">
                <h2>{{ $d['name'] }}</h2><span class="us-tag t-{{ $d['state'] }}">{{ $d['state_label'] }}</span>
                <div class="us-meta">
                    <span><x-filament::icon icon="heroicon-o-clock" /> Terdaftar sejak {{ $d['since_l'] }}</span>
                    <span><x-filament::icon icon="heroicon-o-map-pin" /> {{ $d['address'] }}</span>
                </div>
            </div>
            <div class="us-actions">
                @if (! $editing)
                    <button type="button" class="us-btn primary" wire:click="startEdit"><x-filament::icon icon="heroicon-o-pencil-square" /> Edit Profil</button>
                    <button type="button" class="us-btn {{ $d['blocked'] ? 'ghost' : 'danger' }}" wire:click="toggleSuspend"
                            wire:confirm="{{ $d['confirm'] }}">
                        {{ $d['blocked'] ? 'Aktifkan Kembali' : 'Tangguhkan Akun' }}
                    </button>
                @endif
            </div>

            @if ($editing)
                <div class="us-form">
                    <div><label>Nama Lengkap</label><input class="us-in" type="text" wire:model="editName">@error('editName')<div class="us-err">{{ $message }}</div>@enderror</div>
                    <div><label>Nomor Telepon</label><input class="us-in" type="text" wire:model="editPhone">@error('editPhone')<div class="us-err">{{ $message }}</div>@enderror</div>
                    <div class="us-actions" style="grid-column:1/-1">
                        <button type="button" class="us-btn primary" wire:click="saveProfile">Simpan Perubahan</button>
                        <button type="button" class="us-btn ghost" wire:click="cancelEdit">Batal</button>
                    </div>
                </div>
            @endif
        </div>

        @if ($d['in_case'])
            <div class="us-flag">
                <span><strong>{{ $d['blocked'] ? 'Ditangguhkan, menunggu keputusan akhir:' : 'Menunggu verifikasi:' }}</strong> akun ini masuk antrean tinjauan duplikasi (kontak, alamat, atau NIK cocok dengan akun lain).</span>
                <a class="us-btn primary" href="{{ $d['review'] }}">Tinjau Akun →</a>
            </div>
        @endif

        <div class="us-info">
            <div class="us-i"><x-filament::icon icon="heroicon-o-envelope" class="ic" /><div><div class="k">Email</div><div class="val">{{ $d['email'] }}</div></div></div>
            <div class="us-i"><x-filament::icon icon="heroicon-o-phone" class="ic" /><div><div class="k">Nomor Telepon</div><div class="val">{{ $d['phone'] }}</div></div></div>
            @if ($d['has_job'])
                <div class="us-i"><x-filament::icon icon="heroicon-o-briefcase" class="ic" /><div><div class="k">Pekerjaan</div><div class="val">{{ $d['job'] }}</div></div></div>
            @else
                <div class="us-i"><x-filament::icon icon="heroicon-o-identification" class="ic" /><div><div class="k">NIK</div><div class="val">{{ $d['nik'] }}</div></div></div>
            @endif
        </div>

        <div class="us-sec">
            <h3>Riwayat Permintaan</h3>
            <p>Catatan permohonan logistik dan bantuan darurat terkini{{ $d['count'] > count($d['requests']) ? ' (menampilkan ' . count($d['requests']) . ' dari ' . $d['count'] . ')' : '' }}.</p>
            <div class="us-wrap">
                <table class="us-table">
                    <thead><tr><th>Tanggal</th><th>Jenis Bantuan</th><th style="text-align:right">Status</th></tr></thead>
                    <tbody>
                    @forelse ($d['requests'] as $q)
                        <tr>
                            <td style="white-space:nowrap">{{ $q['date'] }}</td>
                            <td>{{ $q['type'] }}@if ($q['text']) <span style="color:#666"> — {{ $q['text'] }}</span>@endif</td>
                            <td style="text-align:right"><span class="us-tag t-{{ $q['tone'] }}">{{ $q['status'] }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="us-empty">Belum ada permintaan bantuan.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
    </div>
</x-filament-panels::page>