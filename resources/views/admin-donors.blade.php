<x-filament-panels::page>
    @php
        $isDetail = (bool) $this->donor;
        $s = $isDetail ? null : $this->stats();
        $l = $isDetail ? null : $this->listing();
        $f = $isDetail ? [] : $this->forms();
        $sandbox = $isDetail ? false : $this->sandbox();
        $d = $isDetail ? $this->detail() : null;
        $n = fn ($v) => number_format((int) $v, 0, ',', '.');
    @endphp

    @include('admin-people-styles')

    <style>
        /* ---- bentuk donasi ---- */
        .us-bentuk-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; flex-wrap: wrap; padding: 1.25rem 1.25rem 0; }
        .us-bentuk-head h3 { margin: 0; font-size: 1.3rem; font-weight: 700; }
        .us-bentuk-head p { margin: .2rem 0 0; color: #4a524d; font-size: .95rem; }
        .us-bentuk { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 1rem; padding: 1.1rem 1.25rem 1.25rem; }
        .us-bentuk-card { background: #faf8f1; border-radius: 14px; padding: 1rem; display: flex; flex-direction: column; gap: .4rem; min-width: 0; }
        .us-bentuk-card .top { display: flex; justify-content: space-between; align-items: center; }
        .us-bentuk-card .pct { font-size: 1.5rem; font-weight: 800; letter-spacing: -.02em; }
        .us-bentuk-card .nm { font-weight: 700; font-size: 1rem; margin-top: .25rem; }
        .us-bentuk-card .amt { font-size: .95rem; color: #3a423d; font-weight: 600; }
        .us-bentuk-card .hint { font-size: .85rem; color: #4a524d; }
        .us-bentuk-empty { padding: 1.25rem; color: #4a524d; font-size: .95rem; }
        .us-sbx { display: inline-block; margin-left: .35rem; background: #f5e26b; color: #4d3f00; border-radius: 999px; padding: .05rem .5rem; font-size: .7rem; font-weight: 700; vertical-align: 1px; }
        .us-sandbox-note { display: flex; align-items: center; gap: .6rem; margin: 1rem 1.25rem 0; background: #fbf0b5; color: #4d4000; border-radius: 12px; padding: .7rem 1rem; font-size: .9rem; line-height: 1.45; }
        .us-sandbox-note svg { width: 20px; height: 20px; flex-shrink: 0; }
        .us-ftag { display: inline-flex; align-items: center; background: #f4f1e8; color: #3a423d; border-radius: 999px; padding: .2rem .65rem; font-size: .8rem; font-weight: 600; white-space: nowrap; }
        .us-ftags { display: flex; flex-wrap: wrap; gap: .3rem; }
        .us-via { display: inline-flex; align-items: center; gap: .55rem; font-weight: 600; }
        .us-via .us-chip { width: 32px; height: 32px; }
        .us-via .us-chip svg { width: 17px; height: 17px; }
        .us-via small { display: block; font-weight: 500; color: #5d655f; font-size: .8rem; }
    </style>

    <div class="us">
    @if (! $isDetail)
        {{-- ============================ DAFTAR ============================ --}}
        <div class="us-cards">
            <div class="us-card"><div class="l"><span>Total Donatur</span><span class="us-chip blue"><x-filament::icon icon="heroicon-o-user-group" /></span></div>
                <div class="v">{{ $n($s['total']) }}<small class="pill"><x-filament::icon icon="heroicon-m-arrow-trending-up" style="width:12px;height:12px;display:inline;vertical-align:-1px;margin-right:.15rem" />+{{ $n($s['new_month']) }} bln ini</small></div></div>
            <div class="us-card"><div class="l"><span>Donatur Aktif / Rutin</span><span class="us-chip yellow"><x-filament::icon icon="heroicon-o-arrow-path-rounded-square" /></span></div>
                <div class="v">{{ $n($s['active']) }}<small class="pill">{{ $s['active_pct'] }}% retensi</small></div>
                <div class="us-bar-prog"><i style="width:{{ $s['active_pct'] }}%"></i></div>
                <div class="hint">Ada donasi terverifikasi dalam {{ \App\Filament\Pages\ManageDonors::ACTIVE_DAYS }} hari terakhir</div></div>
            <div class="us-card"><div class="l"><span>Dana Terkumpul</span><span class="us-chip gray"><x-filament::icon icon="heroicon-o-banknotes" /></span></div>
                <div class="v money">{{ $this->rpShort($s['raised']) }}</div>
                <div class="hint">{{ $n($s['donations']) }} donasi terverifikasi</div></div>
            <div class="us-card"><div class="l"><span>Menunggu Verifikasi</span><span class="us-chip gray"><x-filament::icon icon="heroicon-o-clock" /></span></div>
                <div class="v">{{ $n($s['pending']) }}@if ($s['pending'] > 0)<em>Donasi</em>@endif</div>
                <div class="hint">{{ $s['applicants'] > 0 ? $n($s['applicants']) . ' pendaftaran donatur baru' : 'Tidak ada pendaftaran baru' }}</div></div>
        </div>

        {{-- Bentuk donasi: saluran pembayaran dari tabel payment_destinations --}}
        <div class="us-panel">
            <div class="us-bentuk-head">
                <div>
                    <h3>Bentuk Donasi</h3>
                    <p>Saluran pembayaran donasi yang sudah terverifikasi</p>
                </div>
                <span class="us-pill">{{ $n(array_sum(array_column($f, 'cnt'))) }} donasi</span>
            </div>
            @if ($sandbox)
                <div class="us-sandbox-note"><x-filament::icon icon="heroicon-o-beaker" />
                    <span><strong>Mode sandbox.</strong> Pembayaran donatur lewat payment gateway uji coba, jadi semua transaksi di sini bukan uang sungguhan.</span></div>
            @endif
            @if ($f)
                <div class="us-bentuk">
                    @foreach ($f as $x)
                        <div class="us-bentuk-card">
                            <div class="top">
                                <span class="us-chip {{ $x['tone'] }}"><x-filament::icon :icon="$x['icon']" /></span>
                                <span class="pct">{{ $x['pct'] }}%</span>
                            </div>
                            <div class="nm">{{ $x['label'] }}</div>
                            <div class="amt">{{ $x['total_text'] }}</div>
                            <div class="us-bar-prog" aria-hidden="true"><i style="width:{{ $x['pct'] }}%"></i></div>
                            <div class="hint">{{ $n($x['cnt']) }} donasi</div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="us-bentuk-empty">Belum ada donasi terverifikasi.</div>
            @endif
        </div>

        <div class="us-panel">
            <div class="us-bar">
                <div class="us-search">
                    <x-filament::icon icon="heroicon-o-magnifying-glass" />
                    <input type="search" wire:model.live.debounce.400ms="search" placeholder="Cari nama, email, atau nomor telepon donatur...">
                </div>
                <select class="us-select" wire:model.live="status" aria-label="Filter status">
                    <option value="all">Status: Semua</option>
                    <option value="rutin">Rutin Bulanan</option>
                    <option value="aktif">Aktif</option>
                    <option value="baru">Baru</option>
                    <option value="tidak_aktif">Tidak Aktif</option>
                    <option value="ditangguhkan">Ditangguhkan</option>
                </select>
                <span class="us-pill">Total: {{ $n($l['total']) }} Donatur</span>
                <button type="button" class="us-icon-btn" wire:click="$refresh" title="Muat ulang" aria-label="Muat ulang"><x-filament::icon icon="heroicon-o-arrow-path" /></button>
            </div>

            <div class="us-wrap">
                <table class="us-table">
                    <thead><tr><th>Avatar</th><th>Nama Lengkap &amp; ID</th><th>Email</th><th>Nomor Telepon</th><th>Bentuk Donasi</th><th>Total Donasi Diberikan</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                    @forelse ($l['rows'] as $r)
                        <tr wire:key="d-{{ $r['id'] }}">
                            <td><span class="us-av" style="background:{{ $r['bg'] }};color:{{ $r['fg'] }}">{{ $r['initials'] }}</span></td>
                            <td><div class="us-name">{{ $r['name'] }}</div><div class="us-sub">{{ $r['code'] }}</div></td>
                            <td>{{ $r['email'] }}</td>
                            <td style="white-space:nowrap">{{ $r['phone'] }}</td>
                            <td>
                                @if ($r['forms'])
                                    <div class="us-ftags">@foreach ($r['forms'] as $form)<span class="us-ftag">{{ $form }}</span>@endforeach</div>
                                @else
                                    <span style="color:#777">—</span>
                                @endif
                            </td>
                            <td><span class="us-amt"><x-filament::icon icon="heroicon-o-banknotes" style="width:16px;vertical-align:middle;color:#0a7a3d;margin-right:.3rem" />{{ $r['total_text'] }}@if ($r['cnt'] > 0)<small>({{ $r['cnt'] }}×)</small>@endif</span></td>
                            <td><span class="us-tag t-{{ $r['state'] }}">{{ $r['state_label'] }}</span></td>
                            <td><a class="us-eye" href="{{ $r['url'] }}" title="Lihat profil"><x-filament::icon icon="heroicon-o-eye" /></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="us-empty">Tidak ada donatur yang cocok.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <div class="us-foot">
                <span>Menampilkan <strong>{{ $l['from'] }}–{{ $l['to'] }}</strong> dari <strong>{{ $n($l['total']) }}</strong> donatur</span>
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
        <div class="us-top"><a href="{{ $this->urlFor() }}" class="us-back">← Kembali ke Daftar Donatur</a></div>
        <div class="us-sec"><h3>Donatur tidak ditemukan</h3><p>Akun ini bukan donatur yang disetujui, sudah dihapus, atau merupakan akun petugas.</p></div>
    @else
        {{-- ============================ PROFIL DONOR ============================ --}}
        <div class="us-top">
            <a href="{{ $this->urlFor() }}" class="us-back">← Kembali ke Daftar Donatur</a>
            <span class="us-pill">ID DONATUR: <strong>{{ $d['code'] }}</strong>
                <button type="button" class="us-copy" title="Salin ID" x-data="{ ok: false }"
                        x-on:click="navigator.clipboard.writeText('{{ $d['code'] }}'); ok = true; setTimeout(() => ok = false, 1500)">
                    <span x-show="ok" x-cloak style="font-size:.7rem">Disalin</span><x-filament::icon icon="heroicon-o-clipboard-document" />
                </button>
            </span>
        </div>

        <div class="us-head">
            <span class="us-av lg" style="background:{{ $d['bg'] }};color:{{ $d['fg'] }}">{{ $d['initials'] }}</span>
            <div class="info">
                <h2>{{ $d['name'] }}</h2><span class="us-tag t-{{ $d['state'] }}">{{ $d['state'] === 'rutin' ? 'Donatur Rutin' : $d['state_label'] }}</span>
                <div class="us-meta">
                    <span><x-filament::icon icon="heroicon-o-clock" /> Donatur sejak {{ $d['since_l'] }}</span>
                    @if ($d['last'])<span><x-filament::icon icon="heroicon-o-banknotes" /> Donasi terakhir {{ $d['last'] }}</span>@endif
                </div>
            </div>
            <div class="us-actions">
                @if (! $editing)
                    <button type="button" class="us-btn primary" wire:click="startEdit"><x-filament::icon icon="heroicon-o-pencil-square" /> Edit Profil</button>
                    <a class="us-btn ghost" href="{{ $d['account'] }}">Kelola Akun</a>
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

        @if ($d['state'] === 'ditangguhkan')
            <div class="us-flag"><span><strong>Akun ditangguhkan.</strong> Donatur tidak dapat masuk dan berdonasi sampai akunnya diaktifkan kembali di Manajemen Pengguna.</span>
                <a class="us-btn primary" href="{{ $d['account'] }}">Kelola Akun →</a></div>
        @endif

        <div class="us-info">
            <div class="us-i"><x-filament::icon icon="heroicon-o-envelope" class="ic" /><div><div class="k">Email</div><div class="val">{{ $d['email'] }}</div></div></div>
            <div class="us-i"><x-filament::icon icon="heroicon-o-phone" class="ic" /><div><div class="k">Nomor Telepon</div><div class="val">{{ $d['phone'] }}</div></div></div>
            <div class="us-i"><x-filament::icon icon="heroicon-o-banknotes" class="ic" /><div><div class="k">Total Donasi Terverifikasi</div><div class="val">{{ $d['total_text'] }}@if ($d['cnt'] > 0) ({{ $d['cnt'] }}×)@endif</div></div></div>
            <div class="us-i"><x-filament::icon icon="heroicon-o-credit-card" class="ic" /><div><div class="k">Bentuk Donasi</div><div class="val">{{ $d['forms_text'] }}</div></div></div>
        </div>

        <div class="us-sec">
            <h3>Riwayat Donasi</h3>
            <p>Catatan kontribusi dana beserta bentuk pembayarannya.</p>
            <div class="us-wrap">
                <table class="us-table">
                    <thead><tr><th>Tanggal</th><th>Bentuk Donasi</th><th>Jumlah</th><th style="text-align:right">Status</th></tr></thead>
                    <tbody>
                    @forelse ($d['rows'] as $q)
                        <tr>
                            <td style="white-space:nowrap;font-weight:600">{{ $q['date'] }}</td>
                            <td>
                                <span class="us-via">
                                    <span class="us-chip {{ $q['form_tone'] }}"><x-filament::icon :icon="$q['icon']" /></span>
                                    <span>{{ $q['form'] }}@if ($q['sandbox'])<span class="us-sbx">Sandbox</span>@endif@if ($q['provider'])<small>{{ $q['provider'] }}</small>@endif</span>
                                </span>
                            </td>
                            <td style="font-weight:600;white-space:nowrap">{{ $q['amount'] }}</td>
                            <td style="text-align:right"><span class="us-tag t-{{ $q['tone'] }}">{{ $q['status'] }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="us-empty">Belum ada donasi.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.75rem;margin-top:1rem;font-size:.9rem;color:#4a524d">
                <span>Menampilkan {{ $d['tx_shown'] }} dari {{ $d['tx_count'] }} transaksi</span>
                @if ($d['tx_count'] > 5)
                    <button type="button" class="us-link-all" wire:click="toggleAll">{{ $showAll ? 'Tampilkan lebih sedikit' : 'Lihat semua riwayat donasi (' . $d['tx_count'] . ' transaksi) →' }}</button>
                @endif
            </div>
            <div class="us-note" style="margin-top:1rem">Dana donasi dikumpulkan bersama dan tidak dikaitkan ke satu penerima, sehingga status penyaluran per donasi tidak ditampilkan.</div>
        </div>
    @endif
    </div>
</x-filament-panels::page>