<div class="nd-login">
    <style>
        /* Reset layout Filament */
        .fi-simple-layout { background: #f6f3ea !important; min-height: 100dvh; }
        .fi-simple-main-ctn { display: block !important; padding: 0 !important; }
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
        .fi-simple-header { display: none !important; }

        /* Layout: kartu di tengah */
        .nd-login {
            --field: #f8fbfc;
            --butter: #f5e26b;
            --blue: #00668f;
            --blue-dk: #00506f;
            --ink: #102f43;
            --muted: #556978;

            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            min-height: 100dvh;
            padding: 1.5rem 1rem;
            overflow: hidden;
            background: radial-gradient(ellipse at 50% 0%, #e0f7ff, transparent 65%), #fdfaf1;
            color: var(--ink);
            font-family: 'Inter', sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        .nd-login *, .nd-login *::before, .nd-login *::after { box-sizing: border-box; }

        /* Garis lantai */
        .nd-login::after {
            content: '';
            position: absolute;
            left: 3%;
            right: 3%;
            bottom: 12%;
            height: 1px;
            background: rgba(0,102,143,.22);
        }

        /* Ilustrasi kiri & kanan */
        .nd-art {
            position: absolute;
            bottom: 12%;
            width: min(360px, calc((100% - 480px) / 2));
            height: auto;
            z-index: 1;
            pointer-events: none;
        }
        .nd-art--left  { left: 3%; }
        .nd-art--right { right: 3%; }

        .nd-card {
            position: relative;
            z-index: 2;
            width: 100%;
            max-width: 440px;
            border: 1px solid #dcebf1;
            border-radius: 26px;
            padding: 2.25rem 2rem 1.75rem;
            background: #fff;
            box-shadow: 0 20px 60px -20px #08456133, 0 4px 12px #08456108;
        }

        .nd-login-brand {
            display: inline-flex;
            align-items: center;
            gap: .55rem;
            margin-bottom: 1.3rem;
            font-size: 1.1rem;
            font-weight: 700;
            letter-spacing: -.03em;
            color: var(--blue);
        }
        .nd-login-brand img { width: 38px; height: 38px; }
        .nd-card-head { text-align: center; margin-bottom: 1.5rem; }
        .nd-card-head h2 {
            margin: 0;
            font-size: 1.6rem;
            font-weight: 800;
            letter-spacing: -.03em;
        }
        .nd-card-head p {
            margin: .5rem 0 0;
            font-size: .875rem;
            line-height: 1.55;
            color: var(--muted);
        }

        /* Form Filament */
        .nd-card .fi-fo-component-ctn { gap: 1.05rem; }
        .nd-card .fi-fo-field-wrp { gap: .4rem; }
        .nd-card .fi-fo-field-wrp-label span { font-weight: 600; font-size: .84rem; color: var(--ink); }
        .nd-card .fi-input-wrp {
            background: var(--field);
            border-radius: 11px;
            --tw-ring-color: #d6e3e9;
            transition: box-shadow .15s, background .15s;
        }
        .nd-card .fi-input-wrp:not(.fi-invalid):focus-within {
            background: #fff;
            box-shadow: 0 0 0 1px var(--blue), 0 0 0 4px rgba(0,102,143,.09);
        }
        .nd-card .fi-input { font-size: 1rem; font-weight: 500; padding-block: .78rem; }
        .nd-card .fi-btn {
            background: var(--blue) !important;
            color: #fff !important;
            border-radius: 11px;
            font-weight: 700;
            font-size: .93rem;
            padding-block: .9rem;
            box-shadow: 0 5px 12px #00668f24;
            transition: background-color .18s;
        }
        .nd-card .fi-btn:hover { background: var(--blue-dk) !important; }
        .nd-card .fi-btn:focus-visible { outline: 3px solid var(--butter); outline-offset: 2px; }
        .nd-card .fi-fo-checkbox-label, .nd-card .fi-link { font-weight: 500; font-size: .82rem; }
        .nd-card .fi-link { color: var(--blue); }

        .nd-help {
            margin: 1.25rem 0 0;
            text-align: center;
            font-size: .82rem;
            color: var(--muted);
        }
        .nd-help a { color: var(--blue); font-weight: 700; text-decoration: none; }
        .nd-help a:hover { text-decoration: underline; }

        /* Animasi */
        .nd-art { animation: nd-enter .8s ease-out both; }
        .nd-float { animation: nd-float 4s ease-in-out infinite; }
        .nd-steam { opacity: 0; animation: nd-steam 3s ease-in-out infinite; }
        .nd-bike  { animation: nd-bounce .5s ease-in-out infinite alternate; }
        .nd-wheel { transform-box: fill-box; transform-origin: center; animation: nd-spin 1s linear infinite; }
        .nd-speed { animation: nd-speed .9s ease-out infinite; }

        @keyframes nd-enter  { from { opacity: 0; transform: translateY(24px); } }
        @keyframes nd-float  { 50% { transform: translateY(-10px); } }
        @keyframes nd-steam  { 0% { opacity: 0; transform: translateY(12px); } 50% { opacity: .6; } 100% { opacity: 0; transform: translateY(-16px); } }
        @keyframes nd-bounce { to { transform: translateY(-4px); } }
        @keyframes nd-spin   { to { transform: rotate(-360deg); } }
        @keyframes nd-speed  { 0% { opacity: 0; transform: translateX(-10px); } 40% { opacity: .6; } 100% { opacity: 0; transform: translateX(22px); } }

        /* Layar sempit: ilustrasi disembunyikan */
        @media (max-width: 900px) {
            .nd-art, .nd-login::after { display: none; }
        }

        @media (max-width: 420px) {
            .nd-card { padding: 1.5rem 1.1rem 1.25rem; border-radius: 20px; }
        }

        @media (prefers-reduced-motion: reduce) {
            .nd-card, .nd-art, .nd-art * { animation: none !important; }
            .nd-steam { opacity: .55; }
        }
    </style>

    <!-- ILUSTRASI KIRI: semangkuk nasi hangat -->
    <svg class="nd-art nd-art--left" viewBox="0 0 360 420" aria-hidden="true"
         fill="none" stroke="#1a1f1c" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
        <!-- coretan -->
        <path class="nd-float" d="M30 70c20-30 45-30 40-8s18 22 42 2 36-12 44-4" opacity=".6"/>
        <!-- balok bintik -->
        <rect x="20" y="270" width="64" height="150" fill="#f9df7b" stroke="none"/>
        <g fill="#1a1f1c" stroke="none">
            <circle cx="34" cy="290" r="4"/><circle cx="63" cy="304" r="4"/><circle cx="41" cy="327" r="4"/>
            <circle cx="70" cy="346" r="4"/><circle cx="33" cy="365" r="4"/><circle cx="57" cy="388" r="4"/>
            <circle cx="37" cy="408" r="4"/>
        </g>
        <!-- meja -->
        <rect x="110" y="300" width="170" height="120" fill="#fff"/>
        <!-- nasi -->
        <path d="M128 250c2-34 34-42 46-30 8-26 52-24 56 2 20-8 38 8 32 28z" fill="#fff"/>
        <path d="M158 236l8-4M192 222l6 6M220 238l9-3M182 242l8 2"/>
        <!-- mangkuk -->
        <path d="M118 250h154c-4 34-34 50-77 50s-73-16-77-50z" fill="#00668f"/>
        <path d="M135 268c30 12 90 12 120 0" stroke="#f5e26b" stroke-width="5"/>
        <!-- uap -->
        <path class="nd-steam" d="M170 196c-12-14 10-22 0-38"/>
        <path class="nd-steam" style="animation-delay:-1s" d="M198 188c-12-14 10-24 0-42"/>
        <path class="nd-steam" style="animation-delay:-2s" d="M226 198c-12-14 10-22 0-38"/>
    </svg>

    <!-- ILUSTRASI KANAN: motor pengantar nasi kotak -->
    <svg class="nd-art nd-art--right" viewBox="0 0 360 420" aria-hidden="true"
         fill="none" stroke="#1a1f1c" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
        <!-- catatan -->
        <g class="nd-float" style="animation-delay:-2s"><rect x="36" y="56" width="76" height="52" fill="#fff"/><path d="M50 74h48M50 90h32"/></g>
        <path class="nd-float" d="M250 62c16-24 36-20 32-4s18 20 46-6" opacity=".6"/>
        <!-- balok bintik -->
        <rect x="282" y="300" width="60" height="120" fill="#9fcbe0" stroke="none"/>
        <g fill="#1a1f1c" stroke="none">
            <circle cx="296" cy="318" r="4"/><circle cx="324" cy="336" r="4"/><circle cx="302" cy="360" r="4"/>
            <circle cx="330" cy="384" r="4"/><circle cx="298" cy="402" r="4"/>
        </g>
        <!-- motor pengantar -->
        <g transform="translate(-40 0)">
        <g class="nd-speed" opacity=".55"><path d="M262 312h32M270 334h44M262 356h24"/></g>
        <g class="nd-bike">
            <!-- boks antar -->
            <rect x="182" y="232" width="88" height="80" rx="8" fill="#00668f"/>
            <path d="M182 252h88" stroke="#f5e26b" stroke-width="5"/>
            <g stroke="#fff" stroke-width="2.5">
                <path d="M210 282h32c-2 16-30 16-32 0z" fill="#fff"/>
                <path d="M218 276q-3-3 0-8m8 8q-3-5 0-11m8 11q-3-3 0-8"/>
            </g>
            <!-- badan motor -->
            <path d="M92 376c0-30 14-52 30-58l12 4-8 46h50c4-30 22-48 52-48h26c18 8 24 28 22 48h-30c-4-20-44-20-48 4H96z" fill="#f5e26b"/>
            <path d="M168 318h66c8 0 8 12 0 12h-60c-10 0-14-12-6-12z" fill="#1a1f1c"/>
            <path d="M122 320l-12-48h-20M110 272l14-8"/>
            <circle cx="112" cy="292" r="9" fill="#fff"/>
            <path d="M94 376l28-52"/>
        </g>
        <!-- roda -->
        <g class="nd-wheel"><circle cx="98" cy="388" r="30" fill="#1a1f1c"/><circle cx="98" cy="388" r="13" fill="#fff"/><path d="M98 375v26M85 388h26"/></g>
        <g class="nd-wheel"><circle cx="238" cy="388" r="30" fill="#1a1f1c"/><circle cx="238" cy="388" r="13" fill="#fff"/><path d="M238 375v26M225 388h26"/></g>
        </g>
    </svg>

    <!-- KARTU LOGIN -->
    <div class="nd-card">
        <div class="nd-card-head">
            <a class="nd-login-brand" href="{{ url('/') }}" aria-label="Beranda Nasi Darurat">
                <img src="{{ asset('brand/nasi-darurat.svg') }}" alt="">
                Nasi Darurat
            </a>
            <h2>Selamat datang, Admin</h2>
            <p>Gunakan email dan kata sandi yang terdaftar.</p>
        </div>

        <x-filament-panels::form id="form" wire:submit="authenticate">
            {{ $this->form }}

            <x-filament-panels::form.actions
                :actions="$this->getCachedFormActions()"
                :full-width="$this->hasFullWidthFormActions()"
            />
        </x-filament-panels::form>

        <p class="nd-help">
            Belum punya akses?
            <a href="mailto:admin@nasidarurat.id">Hubungi Pusat</a>
        </p>
    </div>
</div>
