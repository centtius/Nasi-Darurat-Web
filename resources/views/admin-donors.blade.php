<x-filament-panels::page>
    @php
        $isDetail = (bool) $this->donor;
        $s = $isDetail ? null : $this->stats();
        $l = $isDetail ? null : $this->listing();
        $d = $isDetail ? $this->detail() : null;
        $n = fn ($v) => number_format((int) $v, 0, ',', '.');
    @endphp

    @include('admin-people-styles')

    <style>
        /* ---- warna ikon tambahan ---- */
        .us-chip.green { background: #d6f0dd; color: #0a7a3d; }
        .us-chip.orange { background: #fdeab0; color: #8a6200; }

        /* ---- kartu statistik (rapi & sejajar) ---- */
        .dn-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 1rem; margin-bottom: 1.25rem; }
        .dn-card { background: #fff; border: 1px solid rgba(0, 0, 0, .07); border-radius: 20px; padding: 1.25rem 1.4rem; display: flex; flex-direction: column; gap: .9rem; box-shadow: 0 1px 2px rgba(26, 31, 28, .04), 0 6px 18px -8px rgba(26, 31, 28, .10); min-width: 0; transition: transform .18s ease, box-shadow .18s ease; }
        .dn-card:hover { transform: translateY(-2px); box-shadow: 0 10px 24px -10px rgba(26, 31, 28, .22); }
        @media (prefers-reduced-motion: reduce) { .dn-card { transition: none; } .dn-card:hover { transform: none; } }
        .dn-card .top { display: flex; align-items: center; justify-content: space-between; gap: .75rem; }
        .dn-card .lbl { font-size: .95rem; font-weight: 600; color: #2b312d; }
        .dn-card .ico { width: 40px; height: 40px; border-radius: 50%; display: grid; place-items: center; flex-shrink: 0; }
        .dn-card .ico svg { width: 20px; height: 20px; }
        .dn-card .ico.blue { background: #d6e8f7; color: #0a6a93; }
        .dn-card .ico.yellow { background: #f5e26b; color: #4d3f00; }
        .dn-card .ico.green { background: #d6f0dd; color: #0a7a3d; }
        .dn-card .ico.orange { background: #fdeab0; color: #8a6200; }
        .dn-card .val { font-size: 2.3rem; font-weight: 800; letter-spacing: -.03em; line-height: 1.05; color: #111; white-space: nowrap; }
        .dn-card .foot { margin-top: auto; }
        .dn-pill { display: inline-flex; align-items: center; gap: .3rem; border-radius: 999px; padding: .28rem .8rem; font-size: .8rem; font-weight: 700; line-height: 1.2; white-space: nowrap; }
        .dn-pill svg { width: 13px; height: 13px; }
        .dn-pill.green { background: #d6f0dd; color: #0a7a3d; }
        .dn-pill.blue { background: #d6e8f7; color: #0a6a93; }
        .dn-pill.yellow { background: #fdeab0; color: #7a5a00; }
        .dn-pill.orange { background: #fde1c4; color: #9a4a00; }
        .dn-pill.gray { background: #ece8e0; color: #4a524d; }

        .us-ftag { display: inline-flex; align-items: center; background: #f4f1e8; color: #3a423d; border-radius: 999px; padding: .2rem .65rem; font-size: .8rem; font-weight: 600; white-space: nowrap; }
        .us-ftags { display: flex; flex-wrap: wrap; gap: .3rem; }
        .us-via { display: inline-flex; align-items: center; gap: .55rem; font-weight: 600; }
        .us-via .us-chip { width: 32px; height: 32px; }
        .us-via .us-chip svg { width: 17px; height: 17px; }
        .us-via small { display: block; font-weight: 500; color: #5d655f; font-size: .8rem; }

        /* ---- bukti pembayaran ---- */
        .us-proof-btn { padding: .3rem .8rem; font-size: .82rem; white-space: nowrap; }
        .us-modal-bg { position: fixed; inset: 0; background: rgba(0, 0, 0, .45); z-index: 60; display: flex; align-items: center; justify-content: center; padding: 1rem; }
        .us-modal { background: #fff; border-radius: 16px; padding: 1.5rem; width: 100%; max-width: 440px; max-height: 90vh; overflow-y: auto; box-shadow: 0 20px 50px rgba(0, 0, 0, .25); text-align: left; white-space: normal; }
        .us-modal h3 { margin: 0 0 .25rem; font-size: 1.15rem; font-weight: 700; }
        .us-modal .sub { margin: 0 0 1rem; color: #4a524d; font-size: .9rem; }
        .us-modal dl { display: grid; grid-template-columns: auto 1fr; gap: .55rem 1rem; margin: 0; font-size: .92rem; }
        .us-modal dt { color: #5d655f; }
        .us-modal dd { margin: 0; font-weight: 600; overflow-wrap: anywhere; }
        .us-modal .foot { display: flex; gap: .5rem; margin-top: 1.25rem; justify-content: flex-end; flex-wrap: wrap; }
    </style>

    <div class="us" wire:poll.5s.visible>
    @if (! $isDetail)
        {{-- ============================ DAFTAR ============================ --}}
        <div class="dn-cards">
            <div class="dn-card">
                <div class="top"><span class="lbl">Total Donatur</span><span class="ico blue"><x-filament::icon icon="heroicon-o-user-group" /></span></div>
                <div class="val">{{ $n($s['total']) }}</div>
                <div class="foot"><span class="dn-pill blue"><x-filament::icon icon="heroicon-m-arrow-trending-up" />+{{ $n($s['new_month']) }} bulan ini</span></div>
            </div>
            <div class="dn-card">
                <div class="top"><span class="lbl">Total Donasi Pangan</span><span class="ico yellow"><x-filament::icon icon="heroicon-o-shopping-bag" /></span></div>
                <div class="val">{{ $n($s['goods']['cnt']) }}</div>
                <div class="foot"><span class="dn-pill yellow">{{ count($s['goods']['items']) }} jenis barang</span></div>
            </div>
            <div class="dn-card">
                <div class="top"><span class="lbl">Dana Terkumpul</span><span class="ico green"><x-filament::icon icon="heroicon-o-banknotes" /></span></div>
                <div class="val">{{ $this->rpShort($s['raised']) }}</div>
                <div class="foot"><span class="dn-pill green">{{ $n($s['donations']) }} donasi terverifikasi</span></div>
            </div>
            <div class="dn-card">
                <div class="top"><span class="lbl">Menunggu Verifikasi</span><span class="ico orange"><x-filament::icon icon="heroicon-o-clock" /></span></div>
                <div class="val">{{ $n($s['pending']) }}</div>
                <div class="foot"><span class="dn-pill {{ $s['applicants'] > 0 ? 'orange' : 'gray' }}">{{ $s['applicants'] > 0 ? $n($s['applicants']) . ' pendaftar baru' : 'Tidak ada pendaftar baru' }}</span></div>
            </div>
        </div>

        <div class="us-panel">
            <div class="us-bar">
                <div class="us-search">
                    <x-filament::icon icon="heroicon-o-magnifying-glass" />
                    <input type="search" wire:model.live.debounce.400ms="search" placeholder="Cari nama, NIK, email, atau nomor telepon donatur...">
                </div>
                <select class="us-select" wire:model.live="status" aria-label="Filter status">
                    <option value="all">Status: Semua</option>
                    <option value="aktif">Aktif</option>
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
                            <td><div class="us-name">{{ $r['name'] }}</div><div class="us-sub">{{ $r['code_masked'] }}</div></td>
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
                <h2>{{ $d['name'] }}</h2><span class="us-tag t-{{ $d['state'] }}">{{ $d['state_label'] }}</span>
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
            <div class="us-i"><x-filament::icon icon="heroicon-o-shopping-bag" class="ic" /><div><div class="k">Bentuk Donasi</div><div class="val">{{ $d['forms_text'] }}</div></div></div>
        </div>

        <div class="us-sec">
            <h3>Riwayat Donasi</h3>
            <p>Catatan kontribusi uang dan bahan pangan beserta statusnya.</p>
            <div class="us-wrap">
                <table class="us-table">
                    <thead><tr><th>Tanggal</th><th>Bentuk Donasi</th><th>Jumlah / Barang</th><th>Invoice / Bukti</th><th style="text-align:right">Status</th></tr></thead>
                    <tbody>
                    @forelse ($d['rows'] as $q)
                        <tr wire:key="tx-{{ $q['id'] }}">
                            <td style="white-space:nowrap;font-weight:600">{{ $q['date'] }}</td>
                            <td>
                                <span class="us-via">
                                    <span class="us-chip {{ $q['form_tone'] }}"><x-filament::icon :icon="$q['icon']" /></span>
                                    <span>{{ $q['form'] }}@if ($q['provider'])<small>{{ $q['provider'] }}</small>@endif</span>
                                </span>
                            </td>
                            <td style="font-weight:600">{{ $q['amount'] }}</td>
                            <td x-data="{ open: false }">
                                @if ($q['invoice'])
                                    @include('admin.donations.invoice', ['invoice' => $q['invoice'], 'donationId' => $q['id']])
                                @elseif ($q['proof'])
                                    <button type="button" class="us-btn ghost us-proof-btn" x-on:click="open = true">Lihat Bukti</button>
                                    <template x-teleport="body">
                                        <div x-show="open" x-cloak x-on:keydown.escape.window="open = false" class="us-modal-bg">
                                            <div class="us-modal" x-on:click.outside="open = false" role="dialog" aria-modal="true">
                                                <h3>Bukti Pembayaran</h3>
                                                <p class="sub">Data transaksi dari Xendit.</p>
                                                <dl>
                                                    <dt>Order ID</dt><dd>{{ $q['proof']['order_id'] ?? '—' }}</dd>
                                                    <dt>ID Transaksi</dt><dd>{{ $q['proof']['trx_id'] ?? '—' }}</dd>
                                                    <dt>Metode</dt><dd>{{ $q['proof']['method'] ?? '—' }}</dd>
                                                    <dt>Dibayar</dt><dd>{{ $q['proof']['paid_at'] ?? '—' }}</dd>
                                                    <dt>Nominal</dt><dd>{{ $q['proof']['amount'] }}</dd>
                                                </dl>
                                                <div class="foot">
                                                    @if ($q['proof']['url'])
                                                        <a class="us-btn ghost" href="{{ $q['proof']['url'] }}" target="_blank" rel="noopener">Buka Invoice</a>
                                                    @endif
                                                    <button type="button" class="us-btn primary" x-on:click="open = false">Tutup</button>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                @else
                                    <span style="color:#777">—</span>
                                @endif
                            </td>
                            <td style="text-align:right"><span class="us-tag t-{{ $q['tone'] }}">{{ $q['status'] }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="us-empty">Belum ada donasi.</td></tr>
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
