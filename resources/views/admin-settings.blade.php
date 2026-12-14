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

        /* Two columns of equal height. The last card in each column stretches,
           so the shorter column never leaves an empty gap at the bottom. */
        .nds-grid { display:grid; grid-template-columns:minmax(0,1fr) minmax(0,1fr); gap:24px; align-items:stretch; }
        .nds-col { display:grid; grid-template-rows:auto 1fr; gap:24px; min-width:0; }

        .nds-card { min-width:0; padding:28px; background:#fff; border:1px solid #e9e6dd; border-radius:20px; box-shadow:0 4px 14px rgba(33,55,47,.045); display:flex; flex-direction:column; }
        .nds-card > form { display:flex; flex-direction:column; flex:1; }
        .nds-card .nds-actions { margin-top:auto; padding-top:22px; }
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
        .nds-btn.ghost { color:#53645e; background:#f4f3ee; }

        .nds-profile { display:flex; align-items:center; gap:16px; padding:18px; border-radius:16px; background:var(--cream); }
        .nds-avatar { display:grid; place-items:center; flex:0 0 64px; width:64px; height:64px; border-radius:18px; background:var(--blue); color:#fff; font-size:20px; font-weight:800; box-shadow:0 6px 14px rgba(0,102,143,.18); }
        .nds-person { min-width:0; }
        .nds-person strong { font-size:16px; display:block; overflow-wrap:anywhere; }
        .nds-person span { display:block; color:var(--muted); font-size:12px; margin-top:4px; overflow-wrap:anywhere; }
        .nds-role { display:inline-flex!important; width:max-content; padding:4px 8px; border-radius:999px; background:#fff3a9; color:#594d00!important; font-weight:700; }

        .nds-fields { display:grid; gap:16px; }
        .nds-fields.two { grid-template-columns:1fr 1fr; }
        .nds-field { display:grid; gap:7px; min-width:0; align-content:end; }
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

        [x-cloak] { display:none!important; }

        @container (max-width:800px) {
            .nds-grid { grid-template-columns:1fr; }
            .nds-col { grid-template-rows:none; }
        }
        @container (max-width:520px) { .nds-card { padding:20px; } .nds-fields.two { grid-template-columns:1fr; } .nds-head { flex-direction:column; } .nds-head > .nds-btn { width:100%; } .nds-profile { align-items:flex-start; } }
        @media (prefers-reduced-motion:reduce) { .nds-btn,.nds-switch,.nds-switch::after { transition:none; } }
    </style>

    <div class="nds">
        <div class="nds-grid">

            {{-- Kolom kiri: Profil + Kuota Bantuan --}}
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

                <section class="nds-card" aria-labelledby="assistance-policy-title">
                    <div class="nds-head">
                        <div class="nds-title">
                            <span class="nds-title-icon yellow"><x-filament::icon icon="heroicon-o-adjustments-horizontal" /></span>
                            <div><h2 id="assistance-policy-title">Aturan Kuota Bantuan</h2></div>
                        </div>
                    </div>
                    <form wire:submit="saveAssistancePolicy">
                        <div class="nds-fields">
                            <div class="nds-field">
                                <label for="monthly-request-limit">Permintaan makan &amp; obat per bulan</label>
                                <input id="monthly-request-limit" type="number" min="1" max="100" step="1" wire:model="monthlyRequestLimit">
                                @error('monthlyRequestLimit')<span class="nds-error">{{ $message }}</span>@enderror
                            </div>
                            <div class="nds-field">
                                <label for="max-request-cost">Anggaran makan &amp; obat per permintaan (Rp)</label>
                                <input id="max-request-cost" type="number" min="1" step="0.01" wire:model="maxRequestCost">
                                @error('maxRequestCost')<span class="nds-error">{{ $message }}</span>@enderror
                            </div>
                            <div class="nds-field">
                                <label for="sembako-monthly-request-limit">Permintaan sembako per bulan</label>
                                <input id="sembako-monthly-request-limit" type="number" min="1" max="100" step="1" wire:model="sembakoMonthlyRequestLimit">
                                @error('sembakoMonthlyRequestLimit')<span class="nds-error">{{ $message }}</span>@enderror
                            </div>
                            <div class="nds-field">
                                <label for="sembako-max-request-cost">Anggaran sembako per permintaan (Rp)</label>
                                <input id="sembako-max-request-cost" type="number" min="1" step="0.01" wire:model="sembakoMaxRequestCost">
                                @error('sembakoMaxRequestCost')<span class="nds-error">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="nds-actions"><button type="submit" class="nds-btn primary" wire:loading.attr="disabled" wire:target="saveAssistancePolicy"><x-filament::icon icon="heroicon-o-check" /> Simpan Aturan</button></div>
                    </form>
                </section>
            </div>

            {{-- Kolom kanan: Keamanan + Notifikasi --}}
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
                            ['assistanceRequest','Tinjauan batas kuota','Notifikasi pengajuan tambahan setelah kuota bulanan habis.'],
                            ['incomingMessage','Pesan masuk','Pesan baru dari pengguna Nasi Darurat.'],
                        ] as [$property,$label,$description])
                            <div class="nds-pref"><div><strong>{{ $label }}</strong><span>{{ $description }}</span></div><button type="button" class="nds-switch" role="switch" aria-label="{{ $label }}" aria-checked="{{ $this->{$property} ? 'true' : 'false' }}" wire:click="$toggle('{{ $property }}')"></button></div>
                        @endforeach
                    </div>
                    <div class="nds-actions"><button type="button" wire:click="savePreferences" class="nds-btn primary" wire:loading.attr="disabled" wire:target="savePreferences"><x-filament::icon icon="heroicon-o-check" /> Simpan Preferensi</button></div>
                </section>
            </div>
        </div>
    </div>
</x-filament-panels::page>