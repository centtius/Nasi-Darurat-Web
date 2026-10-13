<div class="nd-login">
    <style>
        .fi-simple-layout { background: #fff !important; }
        .fi-simple-main-ctn { display: block !important; padding: 0 !important; }
        .fi-simple-main {
            max-width: none !important; width: 100% !important;
            margin: 0 !important; padding: 0 !important;
            border-radius: 0 !important; background: transparent !important;
            box-shadow: none !important; --tw-ring-shadow: 0 0 #0000 !important;
        }

        .nd-login { display: grid; grid-template-columns: 1.15fr 1fr; min-height: 100vh; width: 100%; }

        .nd-left {
            background: linear-gradient(160deg, #f6eec8 0%, #f7f4ee 40%, #eef2f6 100%);
            padding: 2.5rem 3.5rem; display: flex; flex-direction: column;
        }
        .nd-top { display: flex; justify-content: space-between; align-items: center; }
        .nd-brand { display: flex; align-items: center; gap: .75rem; font-weight: 600; font-size: 1.1rem; }
        .nd-pill { background: #f5e26b; border-radius: 999px; padding: .35rem .9rem; font-size: .8rem; font-weight: 600; }
        .nd-left h1 { font-size: 2.4rem; font-weight: 700; margin: 2.5rem 0 .4rem; line-height: 1.1; }
        .nd-left p.sub { color: #555; margin: 0 0 1.25rem; }
        .nd-illus { background: #fff; border-radius: 16px; padding: .9rem; box-shadow: 0 1px 4px rgba(0,0,0,.08); }
        .nd-illus img { width: 100%; height: auto; border-radius: 10px; display: block; }
        .nd-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: .75rem; margin-top: 1.1rem; }
        .nd-stat { background: #fff; border-radius: 10px; padding: .75rem 1rem; box-shadow: 0 1px 3px rgba(0,0,0,.06); }
        .nd-stat b { display: block; font-size: 1.05rem; }
        .nd-stat span { font-size: .72rem; color: #555; font-weight: 600; }
        .nd-quote { margin-top: auto; padding: 1.5rem 0 0 .75rem; border-left: 2px solid #00668f; font-style: italic; color: #444; font-size: .9rem; }

        .nd-right { padding: 2.5rem 3.5rem; display: flex; align-items: center; background: #fff; }
        .nd-right-inner { width: 100%; max-width: 420px; margin: 0 auto; }
        .nd-badge { display: inline-block; background: #cfe8fb; color: #00506f; border-radius: 999px; padding: .3rem .8rem; font-size: .72rem; font-weight: 700; letter-spacing: .04em; margin-bottom: 2rem; }
        .nd-right h2 { font-size: 1.9rem; font-weight: 700; margin: 0 0 .25rem; }
        .nd-right p.sub { color: #555; margin: 0 0 1.75rem; font-size: .95rem; }
        .nd-help { margin-top: 1.75rem; background: #f7f4ee; border-radius: 10px; padding: 1.1rem; text-align: center; font-size: .9rem; color: #444; }
        .nd-help a { color: #00668f; font-weight: 600; display: inline-block; margin-top: .35rem; }

        .nd-right .fi-fo-field-wrp-label span { font-weight: 600; }
        .nd-right .fi-input-wrp { background: #f7f4ee; }

        @media (max-width: 900px) {
            .nd-login { grid-template-columns: 1fr; }
            .nd-left { display: none; }
            .nd-right { padding: 2rem 1.5rem; }
        }
    </style>

    <section class="nd-left">
        <div class="nd-top">
            <div class="nd-brand">
                <span>Nasi Darurat</span>
            </div>
            <span class="nd-pill">● Emergency Relief</span>
        </div>

        <h1>Selamat Datang . . .</h1>
        <p class="sub">Pusat koordinasi dan distribusi gerakan komunitas Nasi Darurat</p>

        <div class="nd-illus">
            <img src="{{ asset('images/posko-bantuan.svg') }}" alt="Posko bantuan">
        </div>

        <div class="nd-stats">
            <div class="nd-stat"><b>Siaga 24/7</b><span>Sistem Monitoring</span></div>
            <div class="nd-stat"><b>1.240+</b><span>Donasi Tersalurkan</span></div>
            <div class="nd-stat"><b>184</b><span>Pengguna Terbantu</span></div>
        </div>

        <div class="nd-quote">“Seporsi nasi, Seporsi kepedulian.”</div>
    </section>

    <section class="nd-right">
        <div class="nd-right-inner">
            <span class="nd-badge">PORTAL SUPER ADMIN</span>
            <h2>Masuk ke Akun</h2>
            <p class="sub">Gunakan kredensial resmi terdaftar untuk mengelola.</p>

            <x-filament-panels::form id="form" wire:submit="authenticate">
                {{ $this->form }}

                <x-filament-panels::form.actions
                    :actions="$this->getCachedFormActions()"
                    :full-width="$this->hasFullWidthFormActions()"
                />
            </x-filament-panels::form>

            <div class="nd-help">
                Belum memiliki akses akun resmi? Hubungi Pusat!<br>
                <a href="mailto:admin@nasidarurat.id">Pusat Bantuan &amp; Otorisasi ↗</a>
            </div>
        </div>
    </section>
</div>