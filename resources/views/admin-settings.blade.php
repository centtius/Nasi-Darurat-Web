<x-filament-panels::page>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');

        /* Page width & padding: same as User Management */
        .fi-main:has(.nds), .fi-page:has(.nds) { max-width:none !important; width:100% !important; margin-inline:0 !important; }
        .fi-main:has(.nds) { padding-inline:clamp(1.25rem, 3.2vw, 3rem) !important; }
        .fi-header-heading { font-family:'Inter',sans-serif; font-size:1.75rem; font-weight:700; letter-spacing:-.01em; line-height:1.3; overflow-wrap:anywhere; }
        .fi-header-subheading { font-family:'Inter',sans-serif; font-size:1rem; line-height:1.6; color:#4a524d; max-width:none !important; }

        .nds { --blue:#00668f; --blue-dark:#005474; --cream:#faf8f1; --butter:#f5e26b; --green:#e6f4ea; --ink:#1d302f; --muted:#63716c; display:grid; gap:24px; color:var(--ink); container-type:inline-size; font-family:'Inter',system-ui,sans-serif; -webkit-font-smoothing:antialiased; }
        .nds *, .nds *::before, .nds *::after { box-sizing:border-box; }
        .nds h2,.nds h3,.nds p { margin:0; }
        .nds button,.nds input { font:inherit; }

        /* Two balanced columns, uniform 24px gap */
        .nds-grid { display:grid; grid-template-columns:minmax(0,1fr) minmax(0,1fr); gap:24px; align-items:start; }
        .nds-col { display:grid; gap:24px; min-width:0; align-content:start; }

        .nds-card { min-width:0; padding:28px; background:#fff; border:1px solid #e9e6dd; border-radius:20px; box-shadow:0 4px 14px rgba(33,55,47,.045); }
        .nds-head { display:flex; align-items:flex-start; justify-content:space-between; gap:16px; margin-bottom:22px; }
        .nds-title { display:flex; gap:12px; align-items:center; min-width:0; }
        .nds-title-icon { display:grid; place-items:center; flex:0 0 40px; width:40px; height:40px; border-radius:12px; background:#e8f3f8; color:var(--blue); }
        .nds-title-icon.green { background:var(--green); color:#147247; }
        .nds-title-icon.yellow { background:#fff8cf; color:#776300; }
        .nds-title-icon svg { width:21px; height:21px; }
        .nds h2 { font-size:17px; font-weight:750; letter-spacing:-.02em; }
        .nds-sub { margin-top:4px!important; color:var(--muted); font-size:12px; line-height:1.5; }

        .nds-btn { border:0; border-radius:10px; min-height:40px; padding:9px 14px; display:inline-flex; align-items:center; justify-content:center; gap:8px; cursor:pointer; font-size:13px!important; font-weight:700!important; transition:filter .15s, transform .15s; }
        .nds-btn:hover { filter:brightness(.96); }
        .nds-btn:active { transform:scale(.98); }
        .nds-btn:focus-visible,.nds input:focus-visible,.nds-switch:focus-visible { outline:3px solid var(--butter); outline-offset:2px; }
        .nds-btn svg { width:17px; height:17px; }
        .nds-btn.primary { background:var(--blue); color:#fff; }
        .nds-btn.secondary { color:var(--blue-dark); background:#edf6fa; }
        .nds-btn.danger { color:#a42922; background:#fde9e7; }
        .nds-btn.ghost { color:#53645e; background:#f4f3ee; }

        .nds-profile { display:flex; align-items:center; gap:16px; padding:18px; border-radius:16px; background:var(--cream); }
        .nds-avatar { display:grid; place-items:center; flex:0 0 64px; width:64px; height:64px; border-radius:18px; background:var(--blue); color:#fff; font-size:20px; font-weight:800; box-shadow:0 6px 14px rgba(0,102,143,.18); }
        .nds-person { min-width:0; }
        .nds-person strong { font-size:16px; display:block; overflow-wrap:anywhere; }
        .nds-person span { display:block; color:var(--muted); font-size:12px; margin-top:4px; overflow-wrap:anywhere; }
        .nds-role { display:inline-flex!important; width:max-content; padding:4px 8px; border-radius:999px; background:#fff3a9; color:#594d00!important; font-weight:700; }

        .nds-fields { display:grid; gap:16px; }
        .nds-fields.two { grid-template-columns:1fr 1fr; }
        .nds-field { display:grid; gap:7px; min-width:0; }
        .nds-field.full { grid-column:1 / -1; }
        .nds-field label { font-size:12px; font-weight:700; color:#3f514b; }
        .nds-field input { width:100%; min-height:44px; padding:10px 12px; border:1px solid #d9dfda; border-radius:11px; background:#fdfdf9; color:var(--ink); font-size:13px; }
        .nds-error { color:#b42318; font-size:11px; line-height:1.4; }
        .nds-actions { display:flex; justify-content:flex-end; gap:9px; flex-wrap:wrap; margin-top:22px; }

        .nds-security-note { display:flex; gap:10px; padding:12px 14px; border-radius:12px; background:var(--green); color:#276044; font-size:11px; line-height:1.6; margin-bottom:20px; }
        .nds-security-note svg { flex:0 0 18px; width:18px; height:18px; margin-top:1px; }

        .nds-pref-list { display:grid; gap:0; }
        .nds-pref { display:flex; align-items:center; justify-content:space-between; gap:18px; padding:15px 0; border-bottom:1px solid #eeeee7; }
        .nds-pref:first-child { padding-top:0; }
        .nds-pref:last-child { border-bottom:0; }
        .nds-pref strong { display:block; font-size:13px; }
        .nds-pref span { display:block; margin-top:3px; font-size:11px; line-height:1.45; color:var(--muted); }
        .nds-switch { position:relative; flex:0 0 46px; width:46px; height:26px; padding:0; border:0; border-radius:999px; background:#ccd3ce; cursor:pointer; transition:background .18s; }
        .nds-switch[aria-checked="true"] { background:var(--blue); }
        .nds-switch::after { content:""; position:absolute; top:3px; left:3px; width:20px; height:20px; border-radius:50%; background:#fff; box-shadow:0 1px 4px #0003; transition:transform .18s; }
        .nds-switch[aria-checked="true"]::after { transform:translateX(20px); }
        .nds-migration { padding:11px 13px; border-radius:11px; margin-bottom:14px; background:#fff8cf; color:#665500; font-size:11px; line-height:1.6; }

        .nds-system { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:14px; }
        .nds-info { padding:16px 18px; border-radius:14px; background:var(--cream); min-width:0; }
        .nds-info span { display:block; color:var(--muted); font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:.08em; }
        .nds-info strong { display:flex; align-items:center; gap:7px; margin-top:8px; font-size:13px; overflow-wrap:anywhere; }
        .nds-dot { width:8px; height:8px; border-radius:50%; background:#40a66b; box-shadow:0 0 0 4px #dff2e5; flex:none; }
        .nds-dot.off { background:#c84a42; box-shadow:0 0 0 4px #f9dedb; }

        .nds-footer { display:flex; justify-content:space-between; align-items:center; gap:18px; flex-wrap:wrap; padding:22px 28px; border-radius:20px; background:#fff; border:1px solid #e9e6dd; box-shadow:0 4px 14px rgba(33,55,47,.045); }
        .nds-footer strong { display:block; font-size:14px; }
        .nds-footer span { display:block; margin-top:4px; color:var(--muted); font-size:11px; }

        .nds-modal-backdrop { position:fixed; z-index:60; inset:0; display:grid; place-items:center; padding:20px; background:rgba(14,33,31,.48); backdrop-filter:blur(2px); }
        .nds-modal { width:min(100%,420px); padding:25px; border-radius:20px; background:#fff; box-shadow:0 25px 70px #10241f40; }
        .nds-modal h3 { font-size:18px; }
        .nds-modal p { margin-top:8px; color:var(--muted); font-size:13px; line-height:1.6; }
        [x-cloak] { display:none!important; }

        @container (max-width:800px) { .nds-grid { grid-template-columns:1fr; } }
        @container (max-width:520px) { .nds-card { padding:20px; } .nds-fields.two,.nds-system { grid-template-columns:1fr; } .nds-head { flex-direction:column; } .nds-head > .nds-btn { width:100%; } .nds-profile { align-items:flex-start; } .nds-footer { align-items:flex-start; padding:20px; } .nds-footer .nds-btn { width:100%; } }
        @media (prefers-reduced-motion:reduce) { .nds-btn,.nds-switch,.nds-switch::after { transition:none; } }
    </style>

    <div class="nds" x-data="{ logoutOpen: false }">
        <div class="nds-grid">

            {{-- Left column: Profile + Notifications --}}
            <div class="nds-col">
                <section class="nds-card" aria-labelledby="profile-title">
                    <div class="nds-head">
                        <div class="nds-title">
                            <span class="nds-title-icon"><x-filament::icon icon="heroicon-o-user-circle" /></span>
                            <div><h2 id="profile-title">Profil Super Admin</h2><p class="nds-sub">Informasi akun administrator yang sedang aktif.</p></div>
                        </div>
                        @unless($editingProfile)
                            <button type="button" wire:click="startProfileEdit" class="nds-btn secondary"><x-filament::icon icon="heroicon-o-pencil-square" /> Edit Profil</button>
                        @endunless
                    </div>

                    @if($editingProfile)
                        <form wire:submit="saveProfile">
                            <div class="nds-fields two">
                                <div class="nds-field full"><label for="admin-name">Nama lengkap</label><input id="admin-name" type="text" wire:model="name" autocomplete="name">@error('name')<span class="nds-error">{{ $message }}</span>@enderror</div>
                                <div class="nds-field"><label for="admin-email">Email</label><input id="admin-email" type="email" wire:model="email" autocomplete="email">@error('email')<span class="nds-error">{{ $message }}</span>@enderror</div>
                                <div class="nds-field"><label for="admin-phone">Nomor telepon</label><input id="admin-phone" type="tel" wire:model="phone" autocomplete="tel">@error('phone')<span class="nds-error">{{ $message }}</span>@enderror</div>
                            </div>
                            <div class="nds-actions"><button type="button" wire:click="cancelProfileEdit" class="nds-btn ghost">Batal</button><button type="submit" class="nds-btn primary" wire:loading.attr="disabled" wire:target="saveProfile">Simpan Profil</button></div>
                        </form>
                    @else
                        <div class="nds-profile">
                            <div class="nds-avatar" aria-hidden="true">{{ $admin['initials'] }}</div>
                            <div class="nds-person"><strong>{{ $admin['name'] }}</strong><span>{{ $admin['email'] }}</span><span>{{ $admin['phone'] }}</span><span class="nds-role">{{ $admin['role'] }}</span></div>
                        </div>
                    @endif
                </section>

                <section class="nds-card" aria-labelledby="notification-title">
                    <div class="nds-head">
                        <div class="nds-title">
                            <span class="nds-title-icon yellow"><x-filament::icon icon="heroicon-o-bell" /></span>
                            <div><h2 id="notification-title">Preferensi Notifikasi</h2><p class="nds-sub">Pilih aktivitas yang perlu mendapat perhatian Anda.</p></div>
                        </div>
                    </div>
                    @unless($preferencesReady)<div class="nds-migration">Penyimpanan persisten belum aktif. Jalankan migration yang disertakan setelah meninjau perubahan database.</div>@endunless
                    <div class="nds-pref-list">
                        @foreach([
                            ['newDonorApplication','Pengajuan donatur baru','Pendaftaran donatur yang menunggu pemeriksaan.'],
                            ['incomingDonation','Donasi masuk','Donasi baru yang tercatat di sistem.'],
                            ['assistanceRequest','Permintaan bantuan','Pengajuan bantuan baru dari penerima.'],
                            ['aidDistribution','Penyaluran bantuan','Perubahan penting pada proses penyaluran.'],
                            ['incomingMessage','Pesan masuk','Pesan baru dari pengguna Nasi Darurat.'],
                        ] as [$property,$label,$description])
                            <div class="nds-pref"><div><strong>{{ $label }}</strong><span>{{ $description }}</span></div><button type="button" class="nds-switch" role="switch" aria-label="{{ $label }}" aria-checked="{{ $this->{$property} ? 'true' : 'false' }}" wire:click="$toggle('{{ $property }}')"></button></div>
                        @endforeach
                    </div>
                    <div class="nds-actions"><button type="button" wire:click="savePreferences" class="nds-btn primary" wire:loading.attr="disabled" wire:target="savePreferences"><x-filament::icon icon="heroicon-o-check" /> Simpan Preferensi</button></div>
                </section>
            </div>

            {{-- Right column: Security + System --}}
            <div class="nds-col">
                <section class="nds-card" aria-labelledby="security-title">
                    <div class="nds-head">
                        <div class="nds-title">
                            <span class="nds-title-icon green"><x-filament::icon icon="heroicon-o-shield-check" /></span>
                            <div><h2 id="security-title">Keamanan Akun</h2><p class="nds-sub">Gunakan password kuat yang tidak dipakai di layanan lain.</p></div>
                        </div>
                    </div>
                    <div class="nds-security-note"><x-filament::icon icon="heroicon-o-lock-closed" /><span>Password diproses secara aman dan tidak pernah ditampilkan atau disimpan dalam bentuk teks biasa.</span></div>
                    <form wire:submit="changePassword">
                        <div class="nds-fields">
                            <div class="nds-field"><label for="current-password">Password saat ini</label><input id="current-password" type="password" wire:model="currentPassword" autocomplete="current-password">@error('currentPassword')<span class="nds-error">{{ $message }}</span>@enderror</div>
                            <div class="nds-field"><label for="new-password">Password baru</label><input id="new-password" type="password" wire:model="newPassword" autocomplete="new-password">@error('newPassword')<span class="nds-error">{{ $message }}</span>@enderror</div>
                            <div class="nds-field"><label for="new-password-confirmation">Konfirmasi password baru</label><input id="new-password-confirmation" type="password" wire:model="newPasswordConfirmation" autocomplete="new-password">@error('newPasswordConfirmation')<span class="nds-error">{{ $message }}</span>@enderror</div>
                        </div>
                        <div class="nds-actions"><button type="submit" class="nds-btn primary" wire:loading.attr="disabled" wire:target="changePassword"><x-filament::icon icon="heroicon-o-check" /> Simpan Perubahan</button></div>
                    </form>
                </section>

                <section class="nds-card" aria-labelledby="assistance-policy-title">
                    <div class="nds-head">
                        <div class="nds-title">
                            <span class="nds-title-icon yellow"><x-filament::icon icon="heroicon-o-adjustments-horizontal" /></span>
                            <div><h2 id="assistance-policy-title">Aturan Kuota Bantuan</h2><p class="nds-sub">Batas berlaku untuk pengajuan baru dari APK dan pemeriksaan admin.</p></div>
                        </div>
                    </div>
                    <form wire:submit="saveAssistancePolicy">
                        <div class="nds-fields">
                            <div class="nds-field">
                                <label for="monthly-request-limit">Maksimal permintaan per penerima per bulan</label>
                                <input id="monthly-request-limit" type="number" min="1" max="100" step="1" wire:model="monthlyRequestLimit">
                                @error('monthlyRequestLimit')<span class="nds-error">{{ $message }}</span>@enderror
                            </div>
                            <div class="nds-field">
                                <label for="max-request-cost">Maksimal anggaran per permintaan (Rp)</label>
                                <input id="max-request-cost" type="number" min="1" step="0.01" wire:model="maxRequestCost">
                                @error('maxRequestCost')<span class="nds-error">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="nds-actions"><button type="submit" class="nds-btn primary" wire:loading.attr="disabled" wire:target="saveAssistancePolicy"><x-filament::icon icon="heroicon-o-check" /> Simpan Aturan</button></div>
                    </form>
                </section>

                <section class="nds-card" aria-labelledby="system-title">
                    <div class="nds-head">
                        <div class="nds-title">
                            <span class="nds-title-icon"><x-filament::icon icon="heroicon-o-server-stack" /></span>
                            <div><h2 id="system-title">Informasi Sistem</h2><p class="nds-sub">Ringkasan layanan tanpa menampilkan data sensitif.</p></div>
                        </div>
                    </div>
                    <div class="nds-system">
                        <div class="nds-info"><span>Nama aplikasi</span><strong>Nasi Darurat</strong></div>
                        <div class="nds-info"><span>Versi aplikasi</span><strong>{{ $appVersion }}</strong></div>
                        <div class="nds-info"><span>Database</span><strong><i class="nds-dot {{ $database['connected'] ? '' : 'off' }}"></i>{{ $database['label'] }} · {{ $database['detail'] }}</strong></div>
                        <div class="nds-info"><span>Status aplikasi</span><strong><i class="nds-dot"></i>Aktif</strong></div>
                        <div class="nds-info" style="grid-column:1/-1"><span>Terakhir diperbarui</span><strong>{{ $updatedAt }}</strong></div>
                    </div>
                </section>
            </div>
        </div>

        <section class="nds-footer">
            <div><strong>Keluar dari akun</strong><span>Sesi admin pada perangkat ini akan diakhiri dengan aman.</span></div>
            <button type="button" class="nds-btn danger" x-on:click="logoutOpen = true"><x-filament::icon icon="heroicon-o-arrow-right-on-rectangle" /> Logout</button>
        </section>

        <div x-cloak x-show="logoutOpen" x-on:keydown.escape.window="logoutOpen = false" class="nds-modal-backdrop" role="presentation">
            <div class="nds-modal" role="dialog" aria-modal="true" aria-labelledby="logout-title" x-on:click.outside="logoutOpen = false">
                <h3 id="logout-title">Keluar dari akun?</h3><p>Anda perlu masuk kembali untuk mengakses panel Super Admin.</p>
                <div class="nds-actions">
                    <button type="button" class="nds-btn ghost" x-on:click="logoutOpen = false">Batal</button>
                    <form method="POST" action="{{ route('filament.admin.auth.logout') }}">
                        @csrf
                        <button type="submit" class="nds-btn danger">Ya, Logout</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>