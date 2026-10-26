<div class="nd-login">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=Inter:wght@400;500;600;700;800&display=swap');

        /* ===== Reset layout bawaan Filament ===== */
        .fi-simple-layout { background: #faf8f1 !important; height: 100vh; height: 100dvh; overflow: hidden; }
        .fi-simple-main-ctn { display: block !important; padding: 0 !important; }
        .fi-simple-main {
            max-width: none !important; width: 100% !important;
            margin: 0 !important; padding: 0 !important;
            border-radius: 0 !important; background: transparent !important;
            box-shadow: none !important; --tw-ring-shadow: 0 0 #0000 !important;
        }

        /* ===== Palet sama dengan dashboard ===== */
        .nd-login {
            --cream:     #faf8f1;
            --field:     #f4f1e8;
            --butter:    #f5e26b;
            --butter-lt: #f9efb0;
            --blue:      #00668f;
            --blue-dk:   #00506f;
            --blue-lt:   #cfe8fb;
            --ink:       #1a1f1c;
            --muted:     #5b625e;

            font-family: 'Inter', system-ui, sans-serif;
            -webkit-font-smoothing: antialiased;
            color: var(--ink);
            display: grid; grid-template-columns: 1.15fr 1fr;
            height: 100vh; height: 100dvh; width: 100%;
            overflow: hidden; background: var(--cream);
        }

        /* ===== Kiri: foto penuh, tanpa bingkai ===== */
        .nd-photo {
            position: relative; min-height: 0;
            display: flex; flex-direction: column; justify-content: space-between;
            padding: clamp(1.25rem, 3.5vh, 2.25rem) clamp(1.5rem, 3.5vw, 3.5rem);
            color: #fff;
            background:
                linear-gradient(to top, rgba(0,50,72,.88) 0%, rgba(0,60,85,.45) 38%, rgba(0,60,85,.05) 65%, rgba(0,60,85,.25) 100%),
                url('https://res.cloudinary.com/uklf3y6w/image/upload/v1792468653/Nasi_Darurat_Community_Relief_Distribution.png') center 30% / cover no-repeat,
                var(--blue);
        }
        .nd-brand { display: inline-flex; align-items: center; gap: .6rem; font-weight: 800; font-size: 1.1rem; letter-spacing: -.02em; text-shadow: 0 1px 8px rgba(0,0,0,.35); }
        .nd-dot { width: 26px; height: 26px; border-radius: 50%; background: conic-gradient(var(--butter) 0 50%, #fff 50% 100%); box-shadow: 0 1px 6px rgba(0,0,0,.25); }

        .nd-copy h1 {
            font-family: 'Instrument Serif', Georgia, serif; font-weight: 400;
            font-size: clamp(2.6rem, min(5.2vw, 10vh), 5rem);
            line-height: 1; letter-spacing: -.02em; margin: 0 0 1rem;
            text-shadow: 0 2px 16px rgba(0,0,0,.3);
        }
        .nd-copy h1 em { font-style: italic; color: var(--butter); }
        .nd-copy p { max-width: 30rem; font-size: 1.02rem; line-height: 1.6; color: rgba(255,255,255,.9); margin: 0 0 1.1rem; }
        .nd-quote { display: inline-block; border-left: 3px solid var(--butter); padding-left: .85rem; font-family: 'Instrument Serif', serif; font-style: italic; font-size: 1.35rem; color: #fff; }

        .nd-stats { display: grid; grid-template-columns: repeat(3, auto); justify-content: start; gap: 2.5rem; margin-top: clamp(1rem, 3vh, 1.75rem); padding-top: 1rem; border-top: 1px solid rgba(255,255,255,.3); max-width: 34rem; }
        .nd-stat b { display: block; font-size: 1.9rem; font-weight: 800; letter-spacing: -.03em; line-height: 1; color: var(--butter); }
        .nd-stat span { display: block; margin-top: .35rem; font-size: .82rem; color: rgba(255,255,255,.85); }

        /* ===== Kanan: form di atas latar butter-krem ===== */
        .nd-right {
            position: relative; min-height: 0; overflow-y: auto;
            display: flex; align-items: center; justify-content: center;
            padding: 4.5rem clamp(1.25rem, 3.5vw, 3.5rem) 2rem;
            background: linear-gradient(160deg, var(--butter-lt) 0%, #fbf7e4 45%, #eaf3fa 100%);
        }
        .nd-pill { position: absolute; top: clamp(1.25rem, 3.5vh, 2.25rem); right: clamp(1.25rem, 3.5vw, 3.5rem); background: var(--butter); border-radius: 999px; padding: .4rem .95rem; font-size: .78rem; font-weight: 700; }

        /* Garis kuning berjalan mengelilingi bingkai kartu */
        @property --nd-angle { syntax: '<angle>'; inherits: false; initial-value: 0deg; }
        @keyframes nd-run { to { --nd-angle: 360deg; } }

        .nd-card {
            width: 100%; max-width: 480px;
            border: 3px solid transparent; border-radius: 22px;
            padding: clamp(1.4rem, 4vh, 2.4rem);
            background:
                linear-gradient(#fff, #fff) padding-box,
                conic-gradient(from var(--nd-angle),
                    rgba(0,102,143,.10) 0deg,
                    rgba(0,102,143,.10) 215deg,
                    rgba(245,226,107,.35) 255deg,
                    #f5e26b 310deg,
                    #f2c400 360deg) border-box;
            animation: nd-run 3.5s linear infinite;
            box-shadow: 0 12px 40px rgba(0,60,85,.12), 0 0 28px rgba(245,226,107,.35);
        }
        @media (prefers-reduced-motion: reduce) { .nd-card { animation: none; } }
        .nd-badge { display: inline-block; background: var(--blue-lt); color: var(--blue-dk); border-radius: 999px; padding: .3rem .85rem; font-size: .75rem; font-weight: 700; margin-bottom: 1.1rem; }
        .nd-card h2 { font-size: clamp(1.8rem, 4vh, 2.2rem); font-weight: 800; letter-spacing: -.03em; line-height: 1.1; margin: 0 0 .4rem; }
        .nd-card p.sub { font-size: .95rem; line-height: 1.55; color: var(--muted); margin: 0 0 1.5rem; }

        .nd-help { margin-top: 1.25rem; padding: .9rem; background: var(--cream); border-radius: 12px; font-size: .88rem; line-height: 1.6; color: var(--muted); text-align: center; }
        .nd-help a { color: var(--blue); font-weight: 700; text-decoration: none; }
        .nd-help a:hover { text-decoration: underline; }

        /* ===== Form Filament ===== */
        .nd-card .fi-fo-field-wrp-label span { font-weight: 600; font-size: .9rem; color: var(--ink); }
        .nd-card .fi-input-wrp { background: var(--field); border-radius: 10px; --tw-ring-color: rgba(0,0,0,.08); }
        .nd-card .fi-input-wrp:focus-within { --tw-ring-color: var(--blue) !important; background: #fff; }
        .nd-card .fi-input { font-size: 1rem; font-weight: 500; padding-block: .8rem; }
        .nd-card .fi-btn {
            background: var(--blue) !important; color: #fff !important;
            border-radius: 10px; font-weight: 700; font-size: 1rem; padding-block: .9rem;
            transition: background .15s;
        }
        .nd-card .fi-btn:hover { background: var(--blue-dk) !important; }
        .nd-card .fi-btn:focus-visible { outline: 3px solid var(--butter); outline-offset: 2px; }
        .nd-card .fi-fo-checkbox-label, .nd-card .fi-link { font-weight: 500; font-size: .9rem; }
        .nd-card .fi-link { color: var(--blue); }

        /* ===== Responsif ===== */
        @media (max-width: 860px) {
            .nd-login { grid-template-columns: 1fr; grid-template-rows: auto 1fr; overflow-y: auto; }
            .nd-photo { min-height: 230px; gap: 1.5rem; }
            .nd-copy h1 { font-size: 2.4rem; margin: 0; }
            .nd-copy p, .nd-quote, .nd-stats { display: none; }
            .nd-right { overflow: visible; padding-top: 4rem; }
        }
    </style>

    <section class="nd-photo">
        <div class="nd-brand"><span class="nd-dot"></span>Nasi Darurat</div>

        <div class="nd-copy">
            <h1>Selamat datang,<br><em>mari berbagi.</em></h1>
            <p>Pusat koordinasi dan distribusi gerakan komunitas Nasi Darurat.</p>
            <div class="nd-quote">“Seporsi nasi, seporsi kepedulian.”</div>

            <div class="nd-stats">
                <div class="nd-stat"><b>24/7</b><span>Siaga monitoring</span></div>
                <div class="nd-stat"><b>0</b><span>Donasi tersalurkan</span></div>
                <div class="nd-stat"><b>0</b><span>Pengguna terbantu</span></div>
            </div>
        </div>
    </section>

    <section class="nd-right">
        <span class="nd-pill">Emergency Relief</span>

        <div class="nd-card">
            <span class="nd-badge">Portal Super Admin</span>
            <h2>Masuk ke akun</h2>
            <p class="sub">Gunakan kredensial resmi yang terdaftar untuk mengelola.</p>

            <x-filament-panels::form id="form" wire:submit="authenticate">
                {{ $this->form }}

                <x-filament-panels::form.actions
                    :actions="$this->getCachedFormActions()"
                    :full-width="$this->hasFullWidthFormActions()"
                />
            </x-filament-panels::form>

            <div class="nd-help">
                Belum punya akses? Hubungi pusat.<br>
                <a href="mailto:admin@nasidarurat.id">Pusat Bantuan &amp; Otorisasi</a>
            </div>
        </div>
    </section>
</div>