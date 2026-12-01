<x-filament-panels::page>
    @php
        $isDetail = (bool) $this->user;
        $s = $isDetail ? null : $this->stats();
        $l = $isDetail ? null : $this->listing();
        $d = $isDetail ? $this->detail() : null;
        $n = fn ($v) => number_format((int) $v, 0, ',', '.');

        $cards = $isDetail ? [] : [
            ['Total Pengguna',  'heroicon-o-user-group',        'blue',   $n($s['total']),      '+' . $n($s['new_week']) . ' pekan ini',                          'blue',  null],
            ['Pengguna Aktif',  'heroicon-o-shield-check',      'green',  $n($s['active']),     number_format($s['active_pct'], 1, ',', '.') . '% dari total',     'green',  $s['active_pct']],
            ['Baru Pekan Ini',  'heroicon-o-user-plus',         'yellow', $n($s['new_week']),   '7 hari terakhir',                                                 'yellow', null],
            ['Ditangguhkan',    'heroicon-o-shield-exclamation','red',    $n($s['blocked']),    $s['blocked'] > 0 ? 'Akun diblokir' : 'Tidak ada',                 'red',    null],
        ];
    @endphp

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');

        /* ---------- Lebar & padding halaman: sama dengan dashboard ---------- */
        .fi-main:has(.us), .fi-page:has(.us) { max-width: none !important; width: 100% !important; margin-inline: 0 !important; }
        .fi-main:has(.us) { padding-inline: clamp(1.25rem, 3.2vw, 3rem) !important; }
        .fi-header-heading { font-family: 'Inter', sans-serif; font-size: 1.75rem; font-weight: 700; letter-spacing: -.01em; line-height: 1.3; overflow-wrap: anywhere; }
        .fi-header-subheading { font-family: 'Inter', sans-serif; font-size: 1rem; line-height: 1.6; color: #4a524d; max-width: none !important; }

        .us {
            --ink: #1a1f1c; --muted: #4a524d; --line: rgba(0,0,0,.07); --cream: #faf8f1;
            --blue: #00668f; --blue-dk: #00506f; --butter: #f5e26b;
            --shadow: 0 1px 2px rgba(26,31,28,.04), 0 6px 18px -8px rgba(26,31,28,.10);
            container-type: inline-size; font-family: 'Inter', system-ui, sans-serif; color: var(--ink);
            display: flex; flex-direction: column; gap: 1.5rem; -webkit-font-smoothing: antialiased;
        }
        .us * { box-sizing: border-box; }

        /* ---------- Tombol ---------- */
        .us-top { display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap; }
        .us-back { display: inline-flex; align-items: center; gap: .4rem; color: var(--blue); font-weight: 600; font-size: .95rem; text-decoration: none; background: #fff; border: 1px solid var(--line); border-radius: 999px; padding: .45rem 1rem; box-shadow: var(--shadow); }
        .us-back:hover { background: var(--blue); color: #fff; }
        .us-btn { border: 0; border-radius: 999px; padding: .65rem 1.3rem; font-size: .95rem; font-weight: 600; cursor: pointer; display: inline-flex; gap: .45rem; align-items: center; text-decoration: none; transition: background .15s; }
        .us-btn svg { width: 18px; height: 18px; }
        .us-btn.primary { background: var(--blue); color: #fff !important; } .us-btn.primary:hover { background: var(--blue-dk); }
        .us-btn.danger { background: #fde4e4; color: #b42318; } .us-btn.danger:hover { background: #fbcfcf; }
        .us-btn.ghost { background: #f1eee7; color: var(--ink); }
        .us-btn:focus-visible, .us-back:focus-visible, .us-pg button:focus-visible, .us-eye:focus-visible { outline: 3px solid var(--butter); outline-offset: 2px; }

        /* ---------- Kartu statistik ---------- */
        .us-cards { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 1rem; }
        .us-card { position: relative; overflow: hidden; background: #fff; border: 1px solid var(--line); border-radius: 18px; padding: 1.1rem 1.2rem; box-shadow: var(--shadow); display: flex; flex-direction: column; gap: .55rem; min-width: 0; transition: transform .18s ease, box-shadow .18s ease; }
        .us-card:hover { transform: translateY(-2px); box-shadow: 0 10px 24px -10px rgba(26,31,28,.22); }
        .us-card .l { display: flex; justify-content: space-between; align-items: center; gap: .5rem; font-size: .95rem; font-weight: 600; color: #3a423d; }
        .us-chip { width: 38px; height: 38px; border-radius: 50%; display: grid; place-items: center; flex-shrink: 0; }
        .us-chip svg { width: 20px; height: 20px; }
        .us-chip.blue { background: #cfe8fb; color: var(--blue-dk); } .us-chip.green { background: #d6f0dd; color: #0a7a3d; }
        .us-chip.yellow { background: var(--butter); color: #4d3f00; } .us-chip.red { background: #fde4e4; color: #b42318; }
        .us-card .v { font-size: 2.3rem; font-weight: 800; letter-spacing: -.02em; line-height: 1.1; }
        .us-note { align-self: flex-start; font-size: .85rem; font-weight: 600; border-radius: 999px; padding: .25rem .8rem; }
        .us-note.green { background: #d6f0dd; color: #0a7a3d; } .us-note.yellow { background: #fbf0b5; color: #4d4000; } .us-note.red { background: #fde4e4; color: #b42318; }
        .us-note.blue { background: #cfe8fb; color: var(--blue-dk); }
        .us-prog { height: 6px; border-radius: 999px; background: #e9efe9; overflow: hidden; }
        .us-prog i { display: block; height: 100%; background: #0a7a3d; border-radius: inherit; }

        /* ---------- Panel daftar ---------- */
        .us-panel { background: #fff; border: 1px solid var(--line); border-radius: 18px; box-shadow: var(--shadow); overflow: hidden; }
        .us-bar { display: flex; flex-wrap: wrap; gap: .75rem; align-items: center; padding: 1.1rem 1.25rem; }
        .us-search { flex: 1; min-width: 220px; position: relative; }
        .us-search svg { position: absolute; left: .9rem; top: 50%; transform: translateY(-50%); width: 18px; color: #666; }
        .us-search input, .us-select, .us-in { width: 100%; border: 1px solid #e3dfd4; background: var(--cream); border-radius: 999px; padding: .7rem 1rem; font-size: .95rem; }
        .us-in { border-radius: 12px; }
        .us-search input { padding-left: 2.6rem; } .us-select { width: auto; min-width: 190px; }
        .us-search input:focus, .us-select:focus, .us-in:focus { outline: 2px solid var(--blue); background: #fff; }
        .us-pill { background: #ece8e0; border-radius: 999px; padding: .4rem .95rem; font-size: .85rem; font-weight: 700; color: #3a423d; white-space: nowrap; }
        .us-icon-btn { border: 0; background: #f4f1e8; border-radius: 50%; width: 40px; height: 40px; display: grid; place-items: center; cursor: pointer; color: var(--blue); }
        .us-icon-btn:hover { background: var(--blue); color: #fff; } .us-icon-btn svg { width: 20px; }
        .us-select {
            -webkit-appearance: none; -moz-appearance: none; appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='none' stroke='%23444' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m5 8 5 5 5-5'/%3E%3C/svg%3E");
            background-repeat: no-repeat; background-position: right .85rem center; background-size: 1rem; padding-right: 2.5rem;
        }
        .us-select:focus { background-color: #fff; }

        .us-wrap { overflow-x: auto; }
        .us-table { width: 100%; border-collapse: collapse; font-size: .95rem; }
        .us-table th { text-align: left; font-size: .8rem; font-weight: 700; color: #4a524d; background: #f4f1e8; padding: .85rem 1.1rem; white-space: nowrap; }
        .us-table td { padding: .85rem 1.1rem; vertical-align: middle; border-top: 1px solid #f0ece3; }
        .us-table tbody tr { transition: background .12s; } .us-table tbody tr:hover td { background: var(--cream); }
        .us-person { display: flex; align-items: center; gap: .85rem; min-width: 0; }
        .us-av { width: 42px; height: 42px; border-radius: 50%; font-weight: 700; font-size: .85rem; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .us-av.lg { width: 84px; height: 84px; font-size: 1.7rem; }
        .us-name { font-weight: 700; font-size: 1rem; } .us-sub { color: #5d655f; font-size: .8rem; margin-top: .1rem; font-variant-numeric: tabular-nums; }
        .us-tag { display: inline-flex; align-items: center; gap: .35rem; border-radius: 999px; padding: .25rem .75rem; font-size: .82rem; font-weight: 600; white-space: nowrap; }
        .us-tag::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
        .t-aktif, .t-green { background: #d6f0dd; color: #0a7a3d; } .t-yellow { background: var(--butter); color: #4d3f00; }
        .t-ditangguhkan, .t-red { background: #fde4e4; color: #b42318; } .t-blue { background: #cfe8fb; color: var(--blue-dk); } .t-gray { background: #ece8e0; color: #555; }
        .us-eye { display: inline-flex; align-items: center; gap: .35rem; color: var(--blue); font-weight: 600; font-size: .9rem; text-decoration: none; background: #e4effa; border-radius: 999px; padding: .4rem .9rem; white-space: nowrap; }
        .us-eye:hover { background: var(--blue); color: #fff; } .us-eye svg { width: 18px; }
        .us-empty { text-align: center; color: #666; padding: 2.5rem 1rem; }

        .us-foot { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: .75rem; padding: 1rem 1.25rem; background: var(--cream); font-size: .9rem; color: #3a423d; }
        .us-pg { display: flex; gap: .35rem; align-items: center; flex-wrap: wrap; }
        .us-pg button { border: 1px solid var(--line); background: #fff; min-width: 36px; height: 36px; border-radius: 999px; font-weight: 600; cursor: pointer; padding: 0 .8rem; }
        .us-pg button.on { background: var(--blue); color: #fff; border-color: var(--blue); } .us-pg button[disabled] { opacity: .4; cursor: default; } .us-pg span { color: #888; }

        /* ---------- Detail ---------- */
        .us-head { background: #fff; border: 1px solid var(--line); border-radius: 18px; padding: 1.5rem; box-shadow: var(--shadow); display: flex; gap: 1.25rem; align-items: center; flex-wrap: wrap; }
        .us-head .info { flex: 1; min-width: 260px; }
        .us-head h2 { margin: 0; font-size: 1.8rem; font-weight: 700; display: inline; margin-right: .6rem; }
        .us-meta { color: #4a524d; font-size: .95rem; margin-top: .6rem; display: flex; flex-wrap: wrap; gap: .4rem 1.25rem; }
        .us-meta span { display: inline-flex; gap: .4rem; align-items: center; } .us-meta svg { width: 18px; }
        .us-actions { display: flex; gap: .6rem; flex-wrap: wrap; }
        .us-avw { position: relative; display: inline-flex; flex-shrink: 0; }
        .us-chk { position: absolute; right: -4px; bottom: -4px; width: 28px; height: 28px; padding: 4px; border-radius: 50%; background: #0a7a3d; color: #fff; border: 3px solid #fff; }

        .us-info { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem; background: #fff; border: 1px solid var(--line); border-radius: 18px; padding: 1.1rem; box-shadow: var(--shadow); }
        .us-i { display: flex; gap: .9rem; align-items: center; background: #f6f3ee; border-radius: 14px; padding: .9rem; min-width: 0; }
        .us-i.wide { grid-column: 1 / -1; align-items: flex-start; }
        .us-i .ic { width: 42px; height: 42px; border-radius: 50%; background: var(--butter); color: var(--ink); padding: 10px; flex-shrink: 0; }
        .us-i .k { font-size: .8rem; font-weight: 700; color: #4a524d; }
        .us-i .val { font-size: 1.05rem; font-weight: 600; overflow-wrap: anywhere; line-height: 1.45; margin-top: .1rem; }
        .us-i .val.mono { font-variant-numeric: tabular-nums; letter-spacing: .02em; }
        .us-copy { margin-left: auto; border: 0; background: #fff; border-radius: 999px; cursor: pointer; color: var(--blue); width: 34px; height: 34px; display: grid; place-items: center; flex-shrink: 0; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
        .us-copy:hover { background: var(--blue); color: #fff; } .us-copy svg { width: 16px; }

        .us-form { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; width: 100%; margin-top: .5rem; }
        .us-form label { font-size: .9rem; font-weight: 600; display: block; margin-bottom: .3rem; }
        .us-err { color: #b42318; font-size: .85rem; margin-top: .25rem; }
        .us-sec { background: #fff; border: 1px solid var(--line); border-radius: 18px; padding: 1.5rem; box-shadow: var(--shadow); }
        .us-sec h3 { margin: 0; font-size: 1.3rem; font-weight: 700; } .us-sec p { margin: .2rem 0 1rem; color: #4a524d; font-size: .95rem; }
        .us-sec .us-wrap { border-radius: 12px; border: 1px solid #f0ece3; }
        .us-sec tbody tr:nth-child(even) td { background: var(--cream); }

        @container (max-width: 1000px) { .us-cards { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @container (max-width: 560px) { .us-cards, .us-form { grid-template-columns: minmax(0, 1fr); } .us-head h2 { font-size: 1.5rem; } }
        @media (prefers-reduced-motion: reduce) { .us-card { transition: none; } .us-card:hover { transform: none; } }
    </style>

    <div class="us" wire:poll.5s.visible>
    @if (! $isDetail)
        {{-- ============================ DAFTAR ============================ --}}
        <div class="us-cards">
            @foreach ($cards as [$label, $icon, $tone, $value, $note, $noteTone, $bar])
                <div class="us-card">
                    <div class="l"><span>{{ $label }}</span><span class="us-chip {{ $tone }}"><x-filament::icon :icon="$icon" /></span></div>
                    <div class="v">{{ $value }}</div>
                    @if ($bar !== null)<div class="us-prog" aria-hidden="true"><i style="width: {{ min(100, $bar) }}%"></i></div>@endif
                    <span class="us-note {{ $noteTone }}">{{ $note }}</span>
                </div>
            @endforeach
        </div>

        <div class="us-panel">
            <div class="us-bar">
                <div class="us-search">
                    <x-filament::icon icon="heroicon-o-magnifying-glass" />
                    <input type="search" wire:model.live.debounce.400ms="search" placeholder="Cari nama, email, telepon, atau NIK...">
                </div>
                <select class="us-select" wire:model.live="status" aria-label="Filter status">
                    <option value="all">Semua Status</option>
                    <option value="aktif">Aktif</option>
                    <option value="ditangguhkan">Ditangguhkan</option>
                </select>
                <span class="us-pill">Total: {{ $n($l['total']) }} Pengguna</span>
                <button type="button" class="us-icon-btn" wire:click="$refresh" title="Muat ulang" aria-label="Muat ulang"><x-filament::icon icon="heroicon-o-arrow-path" /></button>
            </div>

            <div class="us-wrap">
                <table class="us-table">
                    <thead><tr><th>Pengguna</th><th>Email</th><th>Nomor Telepon</th><th>Terdaftar</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                    @forelse ($l['rows'] as $r)
                        <tr wire:key="u-{{ $r['id'] }}">
                            <td>
                                <div class="us-person">
                                    <span class="us-av" style="background:{{ $r['bg'] }};color:{{ $r['fg'] }}">{{ $r['initials'] }}</span>
                                    <div><div class="us-name">{{ $r['name'] }}</div>@if ($r['donor_approved'])<div class="us-sub">Akses Donatur disetujui</div>@endif<div class="us-sub">ID: {{ $r['nik'] }}</div></div>
                                </div>
                            </td>
                            <td>{{ $r['email'] }}</td>
                            <td style="white-space:nowrap">{{ $r['phone'] }}</td>
                            <td style="white-space:nowrap">{{ $r['since'] }}</td>
                            <td><span class="us-tag t-{{ $r['state'] }}">{{ $r['state_label'] }}</span></td>
                            <td><a class="us-eye" href="{{ $r['url'] }}"><x-filament::icon icon="heroicon-o-eye" /> Lihat</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="us-empty">Tidak ada pengguna yang cocok.</td></tr>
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
        <div class="us-top"><a href="{{ $this->urlFor() }}" class="us-back">← Kembali ke Daftar Pengguna</a></div>
        <div class="us-sec"><h3>Pengguna tidak ditemukan</h3><p>Akun ini tidak ada, sudah dihapus, atau merupakan akun petugas.</p></div>
    @else
        {{-- ============================ DETAIL ============================ --}}
        <div class="us-top">
            <a href="{{ $this->urlFor() }}" class="us-back">← Kembali ke Daftar Pengguna</a>
            <span class="us-pill">ID Pengguna (NIK): <strong>{{ $d['code'] ?? 'Belum ada NIK' }}</strong></span>
        </div>

        <div class="us-head">
            <span class="us-avw">
                <span class="us-av lg" style="background:{{ $d['bg'] }};color:{{ $d['fg'] }}">{{ $d['initials'] }}</span>
                @if ($d['state'] === 'aktif')<x-filament::icon icon="heroicon-m-check" class="us-chk" />@endif
            </span>
            <div class="info">
                <h2>{{ $d['name'] }}</h2><span class="us-tag t-{{ $d['state'] }}">{{ $d['state_label'] }}</span>@if ($d['donor_approved'])<span class="us-pill">Akses Donatur disetujui</span>@endif
                <div class="us-meta">
                    <span><x-filament::icon icon="heroicon-o-clock" /> Terdaftar sejak {{ $d['since_l'] }}</span>
                    <span><x-filament::icon icon="heroicon-o-clipboard-document-list" /> {{ $d['count'] }} permintaan bantuan</span>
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

        <div class="us-info">
            <div class="us-i"><x-filament::icon icon="heroicon-o-envelope" class="ic" /><div><div class="k">Email</div><div class="val">{{ $d['email'] }}</div></div></div>
            <div class="us-i"><x-filament::icon icon="heroicon-o-phone" class="ic" /><div><div class="k">Nomor Telepon</div><div class="val">{{ $d['phone'] }}</div></div></div>
            <div class="us-i">
                <x-filament::icon icon="heroicon-o-identification" class="ic" />
                <div><div class="k">KTP (NIK)</div><div class="val mono">{{ $d['code'] ?? 'Belum ada NIK' }}</div></div>
                @if ($d['code'])
                    <button type="button" class="us-copy" title="Salin NIK" aria-label="Salin NIK" data-copy="{{ $d['code'] }}"
                            onclick="navigator.clipboard && navigator.clipboard.writeText(this.dataset.copy)">
                        <x-filament::icon icon="heroicon-o-clipboard" />
                    </button>
                @endif
            </div>
            @if ($d['has_job'])
                <div class="us-i"><x-filament::icon icon="heroicon-o-briefcase" class="ic" /><div><div class="k">Pekerjaan</div><div class="val">{{ $d['job'] }}</div></div></div>
            @endif
            <div class="us-i wide"><x-filament::icon icon="heroicon-o-map-pin" class="ic" /><div><div class="k">Alamat Terakhir</div><div class="val">{{ $d['address'] }}</div></div></div>
        </div>

        <div class="us-sec">
            <h3>Foto KTP</h3>
            @include('admin.identity_documents.preview', ['document' => $d['identity_document'] ?? null])
        </div>

        <div class="us-sec">
            <h3>Riwayat Permintaan</h3>
            <p>Catatan permohonan logistik dan bantuan darurat terkini{{ $d['count'] > count($d['requests']) ? ' (menampilkan ' . count($d['requests']) . ' dari ' . $d['count'] . ')' : '' }}.</p>
            <div class="us-wrap">
                <table class="us-table">
                    <thead><tr><th>Tanggal</th><th>Jenis Bantuan</th><th style="text-align:right">Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                    @forelse ($d['requests'] as $q)
                        <tr>
                            <td style="white-space:nowrap">{{ $q['date'] }}</td>
                            <td>{{ $q['type'] }}@if ($q['text']) <span style="color:#666"> — {{ $q['text'] }}</span>@endif</td>
                            <td style="text-align:right"><span class="us-tag t-{{ $q['tone'] }}">{{ $q['status'] }}</span></td><td><a class="us-eye" href="{{ $q['url'] }}">Detail Pengajuan</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="us-empty">Belum ada permintaan bantuan.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
    </div>
</x-filament-panels::page>
