<x-filament-panels::page>
    @php
        $s = $this->stats();
        $t = $this->trend();
        $d = $this->distribution();
        $alerts = $this->anomalies();
        $n = fn ($v) => number_format((int) $v, 0, ',', '.');

        $cards = [
            ['Total Donatur', 'heroicon-o-hand-raised', $n($s['donors']), '+' . $n($s['donors_new']) . ' bln ini', 'beige', false],
            ['Total Penerima', 'heroicon-o-user-group', $n($s['recipients']), $n($s['helped']) . ' Terbantu', 'yellow', false],
            ['Relawan Aktif', 'heroicon-o-shield-check', $n($s['rangers']), 'Siaga Lapangan', 'blue', false],
            ['Menunggu', 'heroicon-o-clipboard-document-check', $n($s['pending']), '! Perlu Review', 'red', false],
            ['Donasi Masuk', 'heroicon-o-wallet', $this->rpShort($s['income']), 'Bulan Ini', 'yellow', true],
            ['Dana Tersalur', 'heroicon-o-check-badge', $this->rpShort($s['disbursed']), ($s['realization'] === null ? 'Belum ada donasi' : $s['realization'] . '% Realisasi'), 'blue', true],
        ];
    @endphp

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');

        /* ---------- Lebar halaman (hanya halaman ini) ---------- */
        .fi-main:has(.ndd), .fi-page:has(.ndd) { max-width: none !important; width: 100% !important; margin-inline: 0 !important; }
        .fi-main:has(.ndd) { padding-inline: 1rem !important; }
        @media (min-width: 1024px) { .fi-main:has(.ndd) { padding-inline: 1.25rem !important; } }

        /* ---------- Skala tulisan (satu keluarga: Inter) ----------
           Judul halaman 1.75 | judul panel 1.2 | angka kartu 2.4 | isi 1 | keterangan .9 | tag .85
           Berat: 800 hanya untuk angka, 700 untuk judul, 600 untuk label, 400 untuk keterangan. */
        .fi-header-heading { font-family: 'Inter', sans-serif; font-size: 1.75rem; font-weight: 700; letter-spacing: -.01em; line-height: 1.3; overflow-wrap: anywhere; }
        .fi-header-subheading { font-family: 'Inter', sans-serif; font-size: 1rem; font-weight: 400; line-height: 1.6; color: #4a524d; max-width: none !important; }

        .ndd {
            --ink: #1a1f1c; --muted: #4a524d; --line: rgba(0,0,0,.07); --cream: #faf8f1;
            --blue: #00668f; --blue-dk: #00506f; --butter: #f5e26b;
            container-type: inline-size; font-family: 'Inter', system-ui, sans-serif; color: var(--ink);
            display: flex; flex-direction: column; gap: 1.5rem; -webkit-font-smoothing: antialiased;
        }

        /* ---------- Bilah judul bagian: "Ringkasan" kiri, sinkron + panah kanan ---------- */
        .ndd-bar { display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap; }
        .ndd-sec { font-size: 1.4rem; font-weight: 700; line-height: 1.3; margin: 0; }
        .ndd-tools { display: flex; align-items: center; gap: .5rem; }
        .ndd-sync { background: var(--butter); color: #4d4000; border-radius: 999px; padding: .4rem 1.05rem; font-size: .95rem; font-weight: 600; margin-right: .35rem; }
        .ndd-nav { width: 38px; height: 38px; border-radius: 50%; border: 1px solid var(--line); background: #fff; color: var(--blue); display: grid; place-items: center; cursor: pointer; transition: background .15s, color .15s; }
        .ndd-nav:hover { background: var(--blue); color: #fff; }
        .ndd-nav:focus-visible { outline: 3px solid var(--butter); outline-offset: 2px; }
        .ndd-nav svg { width: 18px; height: 18px; }

        /* ---------- Kartu ringkasan (slider) ---------- */
        .ndd-cards {
            display: flex; gap: 1rem; overflow-x: auto; overscroll-behavior-x: contain;
            scroll-snap-type: x mandatory; padding: 4px 2px 12px; margin: -4px -2px -8px;
            scrollbar-width: thin; scrollbar-color: #d9d3c2 transparent;
        }
        .ndd-cards::-webkit-scrollbar { height: 8px; }
        .ndd-cards::-webkit-scrollbar-thumb { background: #d9d3c2; border-radius: 999px; }
        .ndd-card { flex: 0 0 clamp(210px, 23%, 280px); scroll-snap-align: start; container-type: inline-size; border-radius: 18px; padding: 1.25rem; display: flex; flex-direction: column; gap: .75rem; border: 1px solid var(--line); }
        .ndd-card.beige { background: #f6f3ee; } .ndd-card.yellow { background: #fbf0b5; }
        .ndd-card.blue { background: #e4effa; }  .ndd-card.red { background: #fbeceb; }
        .ndd-card-top { display: flex; justify-content: space-between; align-items: center; gap: .5rem; font-size: 1rem; font-weight: 600; line-height: 1.3; color: #3a423d; }
        .ndd-ico { width: 36px; height: 36px; flex-shrink: 0; background: #fff; border-radius: 10px; padding: 8px; color: var(--blue); }
        .ndd-val { font-weight: 800; letter-spacing: -.02em; line-height: 1.15; color: var(--ink); font-size: 2.4rem; white-space: nowrap; margin-top: .25rem; }
        .ndd-val.money { font-size: 1.8rem; }
        @supports (font-size: 1cqi) {
            .ndd-val { font-size: clamp(1.9rem, 20cqi, 2.6rem); }
            .ndd-val.money { font-size: clamp(1.45rem, 13cqi, 2rem); }
        }
        .ndd-tag { align-self: flex-start; margin-top: auto; font-size: .9rem; font-weight: 600; border-radius: 999px; padding: .3rem .85rem; }
        .beige .ndd-tag { background: #e8e3d8; color: var(--blue); } .yellow .ndd-tag { background: var(--butter); color: #4d4000; }
        .blue .ndd-tag { background: var(--blue); color: #fff; }     .red .ndd-tag { background: #fcd5d3; color: #b42318; }
        .blue:nth-child(6) .ndd-tag { background: #bfe3f8; color: var(--blue-dk); }

        /* ---------- Panel ---------- */
        .ndd-row { display: grid; grid-template-columns: minmax(0, 1.5fr) minmax(0, 1fr); gap: 1.5rem; }
        .ndd-panel { background: #fff; border-radius: 18px; padding: 1.5rem; border: 1px solid var(--line); }
        .ndd-panel h3 { font-size: 1.4rem; font-weight: 700; line-height: 1.3; margin: 0; }
        .ndd-panel .sub { color: var(--muted); font-size: 1rem; font-weight: 400; line-height: 1.5; margin: .25rem 0 0; }
        .ndd-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; flex-wrap: wrap; }

        .ndd-toggle { display: inline-flex; background: #f4f1e8; border-radius: 10px; padding: 3px; }
        .ndd-toggle button { border: 0; background: transparent; padding: .5rem 1.1rem; border-radius: 8px; font-size: .95rem; font-weight: 600; color: var(--muted); cursor: pointer; transition: background .15s, color .15s; }
        .ndd-toggle button.on { background: var(--blue); color: #fff; }

        .ndd-meta { display: flex; justify-content: space-between; align-items: baseline; gap: 1rem; flex-wrap: wrap; font-size: 1.1rem; font-weight: 600; margin: 1.5rem 0 1rem; }
        .ndd-up { color: #0a7a3d; font-weight: 700; } .ndd-down { color: #b42318; font-weight: 700; }
        .ndd-svg { width: 100%; height: auto; display: block; overflow: visible; }
        .ndd-avg { background: var(--cream); border-radius: 12px; padding: .9rem 1.15rem; font-size: 1.05rem; color: var(--muted); margin-top: 1rem; }
        .ndd-avg strong { font-weight: 700; color: var(--ink); }

        .ndd-axis { position: relative; height: 1.6rem; margin-top: .6rem; }
        .ndd-axis span { position: absolute; top: 0; transform: translateX(-50%); font-size: 1rem; font-weight: 500; color: var(--muted); white-space: nowrap; }
        .ndd-axis span.first { transform: none; }
        .ndd-axis span.last { transform: translateX(-100%); font-weight: 800; color: var(--blue); }
        .ndd-donut-box { position: relative; width: 220px; height: 220px; }
        .ndd-donut-box .center { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; }
        .ndd-donut-box .center b { font-size: 2.6rem; font-weight: 800; letter-spacing: -.02em; line-height: 1.1; }
        .ndd-donut-box .center span { font-size: 1rem; font-weight: 600; color: var(--muted); }
        .ndd-donut-wrap { display: flex; justify-content: center; margin: 1.25rem 0; }
        .ndd-donut { width: 100%; height: 100%; display: block; }
        .ndd-legend { display: grid; grid-template-columns: 1fr 1fr; gap: .75rem; }
        .ndd-leg { background: var(--cream); border-radius: 12px; padding: 1.1rem; font-size: 1rem; font-weight: 600; }
        .ndd-leg .dot { display: inline-block; width: 10px; height: 10px; border-radius: 50%; margin-right: .45rem; }
        .ndd-leg .pct { font-size: 2.2rem; font-weight: 800; letter-spacing: -.02em; line-height: 1.2; display: block; margin-top: .3rem; }
        .ndd-leg small { color: var(--muted); font-size: .95rem; font-weight: 400; line-height: 1.45; display: block; margin-top: .2rem; }

        /* ---------- Perlu perhatian ---------- */
        .ndd-alert-head { display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap; margin-bottom: 1rem; }
        .ndd-alert-title { display: flex; align-items: center; gap: .9rem; }
        .ndd-alert-title .ico { width: 44px; height: 44px; border-radius: 12px; background: #fcd5d3; color: #b42318; padding: 10px; flex-shrink: 0; }
        .ndd-need { background: #fcd5d3; color: #b42318; font-size: .9rem; font-weight: 600; padding: .35rem .9rem; border-radius: 999px; }
        .ndd-item { display: flex; align-items: center; gap: 1rem; background: var(--cream); border-radius: 14px; padding: 1rem 1.15rem; margin-top: .65rem; }
        .ndd-item .ico { width: 42px; height: 42px; background: #fff; border-radius: 10px; padding: 9px; color: var(--blue); flex-shrink: 0; }
        .ndd-item .body { flex: 1; min-width: 0; }
        .ndd-item .ttl { font-weight: 700; font-size: 1.15rem; line-height: 1.4; }
        .ndd-item .ttl span { font-size: .85rem; font-weight: 600; border-radius: 999px; padding: .15rem .6rem; margin-left: .45rem; vertical-align: 1px; }
        .tone-blue { background: #cfe8fb; color: var(--blue-dk); } .tone-yellow { background: var(--butter); color: #4d4000; } .tone-red { background: #fcd5d3; color: #b42318; }
        .ndd-item .txt { font-size: 1rem; font-weight: 400; line-height: 1.55; color: var(--muted); margin-top: .25rem; }
        .ndd-btn { background: var(--blue); color: #fff !important; font-size: 1rem; font-weight: 600; padding: .7rem 1.3rem; border-radius: 10px; white-space: nowrap; text-decoration: none; transition: background .15s; }
        .ndd-btn:hover { background: var(--blue-dk); }
        .ndd-btn:focus-visible { outline: 3px solid var(--butter); outline-offset: 2px; }
        .ndd-ok { background: #e6f4ea; color: #0a7a3d; border-radius: 12px; padding: 1rem; font-size: 1rem; font-weight: 600; }

        /* ---------- Responsif mengikuti lebar area konten ---------- */
        @container (max-width: 860px) { .ndd-row { grid-template-columns: 1fr; } }
        @container (max-width: 560px) {
            .ndd-card { flex-basis: 70%; }
            .ndd-panel { padding: 1.15rem; }
            .ndd-item { flex-wrap: wrap; }
            .ndd-legend { grid-template-columns: 1fr; }
            .fi-header-heading { font-size: 1.45rem; }
        }
    </style>

    <div class="ndd" wire:poll.60s>
        <div class="ndd-bar">
            <h2 class="ndd-sec">Ringkasan</h2>
            <div class="ndd-tools">
                <div class="ndd-sync">Sinkron {{ now('Asia/Jakarta')->format('H:i') }} WIB</div>
                <button type="button" class="ndd-nav" aria-label="Geser ke kiri"
                        onclick="var c=this.closest('.ndd').querySelector('.ndd-cards');c.scrollBy({left:-c.clientWidth*.8,behavior:'smooth'})">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg>
                </button>
                <button type="button" class="ndd-nav" aria-label="Geser ke kanan"
                        onclick="var c=this.closest('.ndd').querySelector('.ndd-cards');c.scrollBy({left:c.clientWidth*.8,behavior:'smooth'})">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18l6-6-6-6"/></svg>
                </button>
            </div>
        </div>

        <div class="ndd-cards">
            @foreach ($cards as [$label, $icon, $value, $tag, $tone, $money])
                <div class="ndd-card {{ $tone }}">
                    <div class="ndd-card-top">
                        <span>{{ $label }}</span>
                        <x-filament::icon :icon="$icon" class="ndd-ico" />
                    </div>
                    <div class="ndd-val {{ $money ? 'money' : '' }}">{{ $value }}</div>
                    <span class="ndd-tag">{{ $tag }}</span>
                </div>
            @endforeach
        </div>

        <div class="ndd-row">
            {{-- Tren donasi --}}
            <div class="ndd-panel">
                <div class="ndd-head">
                    <div>
                        <h3>Tren Donasi</h3>
                        <p class="sub">Fluktuasi donasi masuk darurat</p>
                    </div>
                    <div class="ndd-toggle">
                        <button type="button" wire:click="setRange('harian')" class="{{ $range === 'harian' ? 'on' : '' }}">Harian</button>
                        <button type="button" wire:click="setRange('bulanan')" class="{{ $range === 'bulanan' ? 'on' : '' }}">Bulanan</button>
                    </div>
                </div>

                <div class="ndd-meta">
                    <span>{{ $t['top_label'] }}</span>
                    @if ($t['change'] !== null)
                        <span class="{{ $t['change'] >= 0 ? 'ndd-up' : 'ndd-down' }}">
                            {{ $t['change'] >= 0 ? '↗ +' : '↘ ' }}{{ number_format($t['change'], 1, ',', '.') }}% {{ $t['change_text'] }}
                        </span>
                    @else
                        <span>Belum ada pembanding</span>
                    @endif
                </div>

                <svg viewBox="0 0 520 180" class="ndd-svg" role="img" aria-label="Grafik tren donasi">
                    <defs>
                        <linearGradient id="nddArea" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0" stop-color="#00668f" stop-opacity=".22" />
                            <stop offset="1" stop-color="#00668f" stop-opacity="0" />
                        </linearGradient>
                    </defs>
                    @foreach ($t['grid'] as $gy)
                        <line x1="0" x2="520" y1="{{ $gy }}" y2="{{ $gy }}" stroke="#e7e2d8" stroke-dasharray="4 4" />
                    @endforeach
                    <path d="{{ $t['area'] }}" fill="url(#nddArea)" />
                    <path d="{{ $t['line'] }}" fill="none" stroke="#00668f" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" />
                    <circle cx="{{ $t['last'][0] }}" cy="{{ $t['last'][1] }}" r="7" fill="#f5e26b" stroke="#00668f" stroke-width="3" />
                </svg>

                <div class="ndd-axis">
                    @foreach ($t['labels'] as $i => $label)
                        @php
                            $cnt = count($t['labels']);
                            // Hapus teks tambahan seperti "(Hari Ini)"; hari ini cukup dibedakan lewat warna
                            $label = trim(preg_replace('/\s*\(.*?\)/', '', $label));
                        @endphp
                        <span class="{{ $i === 0 ? 'first' : ($i === $cnt - 1 ? 'last' : '') }}"
                              style="left: {{ round($t['xs'][$i] / 520 * 100, 2) }}%">{{ $label }}</span>
                    @endforeach
                </div>

                <div class="ndd-avg">{{ $t['avg_label'] }}: <strong>{{ $this->rpFull($t['avg']) }}</strong></div>
            </div>

            {{-- Distribusi bentuk bantuan: paket makanan vs uang --}}
            <div class="ndd-panel">
                <h3>Distribusi Bentuk Donasi</h3>
                <p class="sub">Proporsi alokasi bantuan darurat</p>

                <div class="ndd-donut-wrap">
                    <div class="ndd-donut-box">
                    <svg viewBox="0 0 200 200" class="ndd-donut" role="img" aria-label="Distribusi bentuk bantuan">
                        <circle cx="100" cy="100" r="70" fill="none" stroke="#eee9df" stroke-width="26" />
                        @if ($d['total'] > 0)
                            <circle cx="100" cy="100" r="70" fill="none" stroke="#00668f" stroke-width="26"
                                    stroke-dasharray="{{ $d['paket_len'] }} {{ $d['circ'] - $d['paket_len'] }}"
                                    transform="rotate(-90 100 100)" />
                            <circle cx="100" cy="100" r="70" fill="none" stroke="#f5e26b" stroke-width="26"
                                    stroke-dasharray="{{ $d['uang_len'] }} {{ $d['circ'] - $d['uang_len'] }}"
                                    stroke-dashoffset="-{{ $d['paket_len'] }}"
                                    transform="rotate(-90 100 100)" />
                        @endif
                    </svg>
                    <div class="center"><b>{{ $n($d['total']) }}</b><span>Paket &amp; uang</span></div>
                    </div>
                </div>

                <div class="ndd-legend">
                    <div class="ndd-leg">
                        <span><span class="dot" style="background:#00668f"></span>Paket Makanan</span>
                        <span class="pct" style="color:#00668f">{{ $d['paket_pct'] }}%</span>
                        <small>{{ $n($d['paket_count']) }} Paket · {{ $this->rpShort($d['paket_nominal']) }}</small>
                    </div>
                    <div class="ndd-leg">
                        <span><span class="dot" style="background:#f5e26b"></span>Uang</span>
                        <span class="pct" style="color:#8a7400">{{ $d['uang_pct'] }}%</span>
                        <small>{{ $n($d['uang_count']) }} Penyaluran · {{ $this->rpShort($d['uang_nominal']) }}</small>
                    </div>
                </div>
            </div>
        </div>

        {{-- Perlu perhatian segera --}}
        <div class="ndd-panel">
            <div class="ndd-alert-head">
                <div class="ndd-alert-title">
                    <x-filament::icon icon="heroicon-o-exclamation-triangle" class="ico" />
                    <div>
                        <h3>Perlu Perhatian Segera</h3>
                    </div>
                </div>
                @if (count($alerts))
                    <span class="ndd-need">Tindakan Diperlukan</span>
                @endif
            </div>

            @forelse ($alerts as $a)
                <div class="ndd-item">
                    <x-filament::icon :icon="$a['icon']" class="ico" />
                    <div class="body">
                        <div class="ttl">{{ $a['title'] }} <span class="tone-{{ $a['tone'] }}">{{ $a['tag'] }}</span></div>
                        <div class="txt">{{ $a['text'] }}</div>
                    </div>
                    <a href="{{ $a['url'] }}" class="ndd-btn">{{ $a['button'] }} →</a>
                </div>
            @empty
                <div class="ndd-ok">Tidak ada anomali terdeteksi saat ini.</div>
            @endforelse
        </div>
    </div>
</x-filament-panels::page>