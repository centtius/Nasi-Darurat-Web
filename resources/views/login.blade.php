<div class="nd-login">
    <style>
        .fi-simple-layout { background: #fff !important; height: 100vh; height: 100dvh; overflow: hidden; }
        .fi-simple-main-ctn { display: block !important; padding: 0 !important; }
        .fi-simple-main {
            max-width: none !important; width: 100% !important;
            margin: 0 !important; padding: 0 !important;
            border-radius: 0 !important; background: transparent !important;
            box-shadow: none !important; --tw-ring-shadow: 0 0 #0000 !important;
        }

        .nd-login { font-feature-settings: "ss01", "cv11"; -webkit-font-smoothing: antialiased; color: #1a1f1c; }

        /* Satu layar penuh, tanpa scroll: tinggi dikunci, bagian gambar yang menyesuaikan sisa ruang */
        .nd-login { display: grid; grid-template-columns: 1.15fr 1fr; height: 100vh; height: 100dvh; width: 100%; overflow: hidden; }

        .nd-left {
            background: linear-gradient(160deg, #f6eec8 0%, #f7f4ee 40%, #eef2f6 100%);
            padding: clamp(1rem, 3.5vh, 2.5rem) 3.5rem; display: flex; flex-direction: column; min-height: 0;
        }
        .nd-top { display: flex; justify-content: space-between; align-items: center; }
        .nd-brand { display: flex; align-items: center; gap: .75rem; font-weight: 700; font-size: 1.05rem; letter-spacing: -.01em; }
        .nd-pill { background: #f5e26b; border-radius: 999px; padding: .35rem .9rem; font-size: .68rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; }

        .nd-left h1 { font-size: clamp(1.9rem, min(3.4vw, 5.5vh), 3.1rem); font-weight: 800; letter-spacing: -.035em; line-height: 1.06; margin: clamp(.6rem, 3vh, 2.5rem) 0 clamp(.4rem, 1vh, .75rem); }
        .nd-left p.sub { color: #555; font-size: 1rem; font-weight: 400; line-height: 1.6; margin: 0 0 clamp(.6rem, 2vh, 1.5rem); }

        /* gambar mengisi sisa tinggi layar, dipotong rapi (object-fit) bukan memanjang */
        .nd-illus { position: relative; flex: 1 1 0; min-height: 110px; background: #fff; border-radius: 16px; box-shadow: 0 1px 4px rgba(0,0,0,.08); }
        .nd-illus img { position: absolute; inset: .9rem; width: calc(100% - 1.8rem); height: calc(100% - 1.8rem); object-fit: cover; object-position: center 35%; border-radius: 10px; display: block; }

        .nd-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: .75rem; margin-top: clamp(.5rem, 1.5vh, 1.1rem); }
        .nd-stat { background: #fff; border-radius: 10px; padding: clamp(.5rem, 1.2vh, .8rem) 1rem; box-shadow: 0 1px 3px rgba(0,0,0,.06); }
        .nd-stat b { display: block; font-size: 1.3rem; font-weight: 800; letter-spacing: -.025em; line-height: 1.15; }
        .nd-stat span { display: block; margin-top: .2rem; font-size: .7rem; color: #666; font-weight: 500; letter-spacing: .01em; }

        .nd-quote { margin-top: clamp(.5rem, 1.5vh, 1rem); padding: 0 0 0 .75rem; border-left: 2px solid #00668f; font-style: italic; font-weight: 500; color: #444; font-size: .95rem; line-height: 1.5; }

        .nd-right { padding: 2rem 3.5rem; display: flex; align-items: center; background: #fff; overflow-y: auto; min-height: 0; }
        .nd-right-inner { width: 100%; max-width: 420px; margin: 0 auto; }

        .nd-badge { display: inline-block; background: #cfe8fb; color: #00506f; border-radius: 999px; padding: .32rem .85rem; font-size: .68rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; margin-bottom: 1.75rem; }
        .nd-right h2 { font-size: 2.1rem; font-weight: 800; letter-spacing: -.03em; line-height: 1.1; margin: 0 0 .5rem; }
        .nd-right p.sub { color: #555; font-size: .95rem; font-weight: 400; line-height: 1.6; margin: 0 0 1.75rem; }

        .nd-help { margin-top: 1.75rem; background: #f7f4ee; border-radius: 10px; padding: 1.1rem; text-align: center; font-size: .85rem; font-weight: 400; line-height: 1.6; color: #555; }
        .nd-help a { color: #00668f; font-weight: 700; display: inline-block; margin-top: .35rem; }

        /* Form Filament */
        .nd-right .fi-fo-field-wrp-label span { font-weight: 600; font-size: .82rem; letter-spacing: .005em; color: #2a2f2c; }
        .nd-right .fi-input-wrp { background: #f7f4ee; }
        .nd-right .fi-input { font-size: .92rem; font-weight: 500; }
        .nd-right .fi-btn { font-weight: 700; font-size: .92rem; letter-spacing: .005em; }
        .nd-right .fi-fo-checkbox-label, .nd-right .fi-link { font-weight: 500; font-size: .85rem; }

        @media (max-width: 900px) {
            .nd-login { grid-template-columns: 1fr; }
            .nd-left { display: none; }
            .nd-right { padding: 2rem 1.5rem; }
            .nd-right h2 { font-size: 1.8rem; }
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
            <img src="https://res.cloudinary.com/uklf3y6w/image/upload/v1792468653/Nasi_Darurat_Community_Relief_Distribution.png" alt="Posko bantuan">
        </div>

        <div class="nd-stats">
            <div class="nd-stat"><b>Siaga 24/7</b><span>Sistem Monitoring</span></div>
            <div class="nd-stat"><b>0</b><span>Donasi Tersalurkan</span></div>
            <div class="nd-stat"><b>0</b><span>Pengguna Terbantu</span></div>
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