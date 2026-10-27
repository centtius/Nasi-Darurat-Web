<div class="nd-login">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=Inter:wght@400;500;600;700;800&family=Fredoka:wght@600&display=swap');

        /* ===== Reset layout bawaan Filament ===== */
        .fi-simple-layout {
            background: #faf8f1 !important;
            height: 100vh;
            height: 100dvh;
            overflow: hidden;
        }

        .fi-simple-main-ctn {
            display: block !important;
            padding: 0 !important;
        }

        .fi-simple-main {
            max-width: none !important;
            width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
            border-radius: 0 !important;
            background: transparent !important;
            box-shadow: none !important;
            --tw-ring-shadow: 0 0 #0000 !important;
        }

        /* ===== Palet warna Nasi Darurat ===== */
        .nd-login {
            --cream: #faf8f1;
            --field: #f4f1e8;
            --butter: #f5e26b;
            --butter-lt: #f9efb0;
            --blue: #00668f;
            --blue-dk: #00506f;
            --blue-lt: #cfe8fb;
            --ink: #1a1f1c;
            --muted: #5b625e;

            font-family: 'Inter', system-ui, sans-serif;
            -webkit-font-smoothing: antialiased;
            color: var(--ink);

            display: grid;
            grid-template-columns: 1.15fr 1fr;

            width: 100%;
            height: 100vh;
            height: 100dvh;
            overflow: hidden;
            background: var(--cream);
        }

        .nd-login *,
        .nd-login *::before,
        .nd-login *::after {
            box-sizing: border-box;
        }

        /* ===== KIRI: FOTO DAN INFORMASI ===== */
        .nd-photo {
            position: relative;
            min-width: 0;
            min-height: 0;

            display: flex;
            flex-direction: column;
            /* Versi web: logo sudah pindah ke panel kanan, teks sambutan menempel di bawah */
            justify-content: flex-end;

            padding:
                clamp(1.25rem, 3.5vh, 2.25rem)
                clamp(1.5rem, 3.5vw, 3.5rem);

            color: #fff;

            background:
                linear-gradient(
                    to top,
                    rgba(0, 50, 72, .88) 0%,
                    rgba(0, 60, 85, .45) 38%,
                    rgba(0, 60, 85, .05) 65%,
                    rgba(0, 60, 85, .25) 100%
                ),
                url('https://res.cloudinary.com/uklf3y6w/image/upload/v1792468653/Nasi_Darurat_Community_Relief_Distribution.png')
                center 30% / cover no-repeat,
                var(--blue);
        }

        /* ===== LOGO (wordmark) ===== */
        .nd-brand {
            display: inline-flex;
            align-items: center;
            gap: .65rem;

            font-family: 'Fredoka', 'Inter', system-ui, sans-serif;
            font-weight: 600;
            font-size: 1.4rem;
            line-height: 1;
            letter-spacing: .005em;
        }

        .nd-logo {
            flex-shrink: 0;
            display: block;
            width: 40px;
            height: 40px;
            border-radius: 11px;
            object-fit: contain;
        }

        /* Logo versi web: di pojok kiri atas area kuning (panel kanan) */
        .nd-brand--panel {
            position: absolute;
            top: 1rem;
            left: clamp(1rem, 2.5vw, 2rem);
            color: var(--blue);
        }

        .nd-brand--panel .nd-logo {
            box-shadow: 0 2px 8px rgba(0, 60, 85, .15);
        }

        /* Logo versi HP: tetap di atas foto, putih. Disembunyikan di web */
        .nd-brand--photo {
            display: none;
            color: #fff;
            text-shadow: 0 2px 12px rgba(0, 0, 0, .35);
        }

        .nd-brand--photo .nd-logo {
            box-shadow: 0 2px 10px rgba(0, 0, 0, .25);
        }

        .nd-copy h1 {
            font-family: 'Instrument Serif', Georgia, serif;
            font-weight: 400;

            font-size: clamp(
                2.6rem,
                min(5.2vw, 10vh),
                5rem
            );

            line-height: 1;
            letter-spacing: -.02em;
            margin: 0 0 1rem;

            text-shadow: 0 2px 16px rgba(0, 0, 0, .3);
        }

        .nd-copy h1 em {
            font-style: italic;
            color: var(--butter);
        }

        /* Deskripsi dibuat satu baris */
        .nd-copy p {
            max-width: none;
            white-space: nowrap;
            font-size: clamp(.86rem, 1.3vw, 1.02rem);
            line-height: 1.6;
            color: rgba(255, 255, 255, .9);
            margin: 0 0 1.1rem;
        }

        .nd-quote {
            display: inline-block;
            border-left: 3px solid var(--butter);
            padding-left: .85rem;

            font-family: 'Instrument Serif', serif;
            font-style: italic;
            font-size: 1.35rem;
            color: #fff;
        }

        .nd-stats {
            display: grid;
            grid-template-columns: repeat(3, auto);
            justify-content: start;
            gap: 2.5rem;

            margin-top: clamp(1rem, 3vh, 1.75rem);
            padding-top: 1rem;

            border-top: 1px solid rgba(255, 255, 255, .3);
            max-width: 34rem;
        }

        .nd-stat b {
            display: block;
            font-size: 1.9rem;
            font-weight: 800;
            letter-spacing: -.03em;
            line-height: 1;
            color: var(--butter);
        }

        .nd-stat span {
            display: block;
            margin-top: .35rem;
            font-size: .82rem;
            color: rgba(255, 255, 255, .85);
        }

        /* ===== KANAN: AREA LOGIN ===== */
        .nd-right {
            position: relative;
            min-width: 0;
            min-height: 0;
            overflow-y: auto;

            display: flex;
            align-items: center;
            justify-content: center;

            padding: 4rem clamp(1rem, 2.5vw, 2rem) 1.5rem;

            background: linear-gradient(
                160deg,
                var(--butter-lt) 0%,
                #fbf7e4 45%,
                #eaf3fa 100%
            );
        }

        .nd-pill {
            position: absolute;
            top: 1.25rem;
            right: clamp(1rem, 2.5vw, 2rem);

            background: var(--butter);
            border-radius: 999px;
            padding: .35rem .8rem;

            font-size: .72rem;
            font-weight: 700;
        }

        /* ===== ANIMASI BINGKAI KARTU ===== */
        @property --nd-angle {
            syntax: '<angle>';
            inherits: false;
            initial-value: 0deg;
        }

        @keyframes nd-run {
            to {
                --nd-angle: 360deg;
            }
        }

        /* ===== KARTU LOGIN ===== */
        .nd-card {
            width: 100%;
            max-width: 430px;

            border: 2px solid transparent;
            border-radius: 22px;
            padding: 1.75rem 1.75rem 1.5rem;

            /* Bingkai tipis dengan satu garis kuning yang berputar halus */
            background:
                linear-gradient(#fff, #fff) padding-box,
                conic-gradient(
                    from var(--nd-angle),
                    rgba(0, 102, 143, .12) 0deg,
                    rgba(0, 102, 143, .12) 240deg,
                    rgba(245, 226, 107, .6) 300deg,
                    #f2c400 340deg,
                    rgba(0, 102, 143, .12) 360deg
                ) border-box;

            animation: nd-run 4s linear infinite;

            box-shadow:
                0 18px 40px -12px rgba(0, 60, 85, .18),
                0 2px 6px rgba(0, 60, 85, .06);
        }

        @media (prefers-reduced-motion: reduce) {
            .nd-card {
                animation: none;
            }
        }

        /* Kepala kartu: judul + subjudul */
        .nd-card-head {
            display: flex;
            align-items: center;
            gap: .9rem;

            margin-bottom: 1.25rem;
            padding-bottom: 1.15rem;
            border-bottom: 1px solid rgba(0, 0, 0, .07);
        }

        .nd-card-head h2 {
            font-size: 1.4rem;
            font-weight: 800;
            letter-spacing: -.03em;
            line-height: 1.2;
            margin: 0;
            color: var(--ink);
        }

        .nd-card-head p {
            font-size: .83rem;
            line-height: 1.4;
            color: var(--muted);
            margin: .2rem 0 0;
        }

        /* ===== FORM FILAMENT ===== */
        .nd-card .fi-fo-component-ctn {
            gap: 1.05rem;
        }

        .nd-card .fi-fo-field-wrp {
            gap: .4rem;
        }

        .nd-card .fi-fo-field-wrp-label span {
            font-weight: 600;
            font-size: .84rem;
            color: var(--ink);
        }

        .nd-card .fi-input-wrp {
            background: var(--field);
            border-radius: 11px;
            --tw-ring-color: rgba(0, 0, 0, .08);
            transition: box-shadow .15s, background .15s;
        }

        .nd-card .fi-input-wrp:focus-within {
            --tw-ring-color: var(--blue) !important;
            background: #fff;
            box-shadow: 0 0 0 4px rgba(0, 102, 143, .12);
        }

        .nd-card .fi-input {
            font-size: .92rem;
            font-weight: 500;
            padding-block: .7rem;
        }

        .nd-card .fi-btn {
            background: var(--blue) !important;
            color: #fff !important;

            border-radius: 11px;
            font-weight: 700;
            font-size: .93rem;
            padding-block: .8rem;

            transition: background .15s, transform .15s;
        }

        .nd-card .fi-btn:hover {
            background: var(--blue-dk) !important;
            transform: translateY(-1px);
        }

        .nd-card .fi-btn:focus-visible {
            outline: 3px solid var(--butter);
            outline-offset: 2px;
        }

        .nd-card .fi-fo-checkbox-label,
        .nd-card .fi-link {
            font-weight: 500;
            font-size: .82rem;
        }

        .nd-card .fi-link {
            color: var(--blue);
        }

        .nd-card .fi-form-actions {
            margin-top: .6rem;
        }

        .nd-help {
            margin-top: 1.1rem;
            padding: .8rem;

            background: var(--cream);
            border: 1px dashed rgba(0, 0, 0, .12);
            border-radius: 12px;

            font-size: .82rem;
            line-height: 1.5;
            color: var(--muted);
            text-align: center;
        }

        .nd-help a {
            color: var(--blue);
            font-weight: 700;
            text-decoration: none;
        }

        .nd-help a:hover {
            text-decoration: underline;
        }

        /* ===== LAYAR SEDANG: deskripsi boleh turun baris agar tidak terpotong ===== */
        @media (max-width: 1100px) {
            .nd-copy p {
                white-space: normal;
            }
        }

        /* ===== RESPONSIF: TABLET DAN HP ===== */
        @media (max-width: 860px) {
            .fi-simple-layout {
                height: auto;
                min-height: 100dvh;
                overflow: auto;
            }

            .nd-login {
                grid-template-columns: 1fr;
                grid-template-rows: auto auto;

                height: auto;
                min-height: 100dvh;
                overflow: visible;
            }

            .nd-photo {
                min-height: 230px;
                gap: 1.5rem;
                justify-content: space-between;
            }

            /* Di HP: logo kembali ke atas foto */
            .nd-brand--photo {
                display: inline-flex;
            }

            .nd-brand--panel {
                display: none;
            }

            .nd-copy h1 {
                font-size: 2.4rem;
                margin: 0;
            }

            .nd-copy p,
            .nd-quote,
            .nd-stats {
                display: none;
            }

            .nd-right {
                min-height: 450px;
                overflow: visible;
                padding: 4rem 1.25rem 2rem;
            }

            .nd-card {
                max-width: 420px;
                padding: 1.5rem 1.25rem 1.25rem;
            }
        }

        /* ===== LAPTOP DENGAN TINGGI LAYAR PENDEK ===== */
        @media (min-width: 861px) and (max-height: 760px) {
            .nd-right {
                padding-top: 4rem;
                padding-bottom: 1rem;
            }

            .nd-brand--panel {
                top: .85rem;
            }

            .nd-card {
                padding: 1.3rem 1.5rem 1.2rem;
            }

            .nd-card-head {
                margin-bottom: 1rem;
                padding-bottom: .9rem;
            }

            .nd-card .fi-fo-component-ctn {
                gap: .85rem;
            }
        }

        /* ===== HP KECIL ===== */
        @media (max-width: 420px) {
            .nd-photo {
                min-height: 200px;
                padding: 1.25rem;
            }

            .nd-brand {
                font-size: 1.25rem;
            }

            .nd-logo {
                width: 36px;
                height: 36px;
            }

            .nd-copy h1 {
                font-size: 2.1rem;
            }

            .nd-right {
                padding: 3.5rem 1rem 1.5rem;
            }

            .nd-card {
                padding: 1.2rem 1rem 1.1rem;
                border-radius: 18px;
            }

            .nd-card-head h2 {
                font-size: 1.25rem;
            }

            .nd-card-head p {
                font-size: .78rem;
            }
        }
    </style>

    <!-- ===== BAGIAN KIRI ===== -->
    <section class="nd-photo">
        <!-- Logo khusus HP (disembunyikan di web) -->
        <div class="nd-brand nd-brand--photo">
            <img
                class="nd-logo"
                src="https://res.cloudinary.com/uklf3y6w/image/upload/v1793025807/nasi-darurat-ikon-biru.svg"
                alt="Logo Nasi Darurat"
            >
            <span>Nasi Darurat</span>
        </div>

        <div class="nd-copy">
            <h1>
                Selamat datang,<br>
                <em>mari berbagi.</em>
            </h1>

            <p>
                Pusat koordinasi dan distribusi gerakan komunitas Nasi Darurat.
            </p>

            <div class="nd-quote">
                “Seporsi nasi, seporsi kepedulian.”
            </div>

            <div class="nd-stats">
                <div class="nd-stat">
                    <b>24/7</b>
                    <span>Siaga monitoring</span>
                </div>

                <div class="nd-stat">
                    <b>0</b>
                    <span>Donasi tersalurkan</span>
                </div>

                <div class="nd-stat">
                    <b>0</b>
                    <span>Pengguna terbantu</span>
                </div>
            </div>
        </div>
    </section>

    <!-- ===== BAGIAN KANAN ===== -->
    <section class="nd-right">
        <!-- Logo versi web: pojok kiri atas area kuning -->
        <div class="nd-brand nd-brand--panel">
            <img
                class="nd-logo"
                src="https://res.cloudinary.com/uklf3y6w/image/upload/v1793025807/nasi-darurat-ikon-biru.svg"
                alt="Logo Nasi Darurat"
            >
            <span>Nasi Darurat</span>
        </div>

        <span class="nd-pill">Emergency Relief</span>

        <div class="nd-card">

            <div class="nd-card-head">
                <div>
                    <h2>Masuk ke akun</h2>
                    <p>Gunakan email dan kata sandi yang terdaftar.</p>
                </div>
            </div>

            <!-- Form autentikasi Filament tetap dipertahankan -->
            <x-filament-panels::form
                id="form"
                wire:submit="authenticate"
            >
                {{ $this->form }}

                <x-filament-panels::form.actions
                    :actions="$this->getCachedFormActions()"
                    :full-width="$this->hasFullWidthFormActions()"
                />
            </x-filament-panels::form>

            <!-- Bantuan akses -->
            <div class="nd-help">
                Belum punya akses? Hubungi pusat.<br>

                <a href="mailto:admin@nasidarurat.id">
                    Pusat Bantuan &amp; Otorisasi
                </a>
            </div>
        </div>
    </section>
</div>