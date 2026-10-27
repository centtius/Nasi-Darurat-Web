<x-filament-panels::page>
    @php
        $s = $this->stats();
        $t = $this->trend();
        $d = $this->distribution();
        $alerts = $this->anomalies();
        $n = fn ($v) => number_format((int) $v, 0, ',', '.');

        // 4 kartu ringkasan. Kolom terakhir: bilah progres opsional.
        $cards = [
            ['Total Donatur',  'heroicon-o-hand-raised', $n($s['donors']),                '+' . $n($s['donors_new']) . ' bln ini', 'beige',  false, null],
            ['Total Penerima', 'heroicon-o-user-group',  $n($s['recipients']),            $n($s['helped']) . ' Terbantu',          'yellow', false, null],
            ['Donasi Masuk',   'heroicon-o-wallet',      $this->rpShort($s['income']),    'Bulan Ini',                             'yellow', true,  null],
            ['Dana Tersalur',  'heroicon-o-check-badge', $this->rpShort($s['disbursed']), ($s['realization'] === null ? 'Belum ada donasi' : $s['realization'] . '% Realisasi'), 'blue', true, $s['realization']],
        ];
    @endphp

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');

        /* ---------- Lebar halaman (hanya halaman ini) ---------- */
        .fi-main:has(.ndd), .fi-page:has(.ndd) { max-width: none !important; width: 100% !important; margin-inline: 0 !important; }
        .fi-main:has(.ndd) { padding-inline: clamp(1.25rem, 3.2vw, 3rem) !important; }

        /* ---------- Skala tulisan (satu keluarga: Inter) ---------- */
        .fi-header-heading { font-family: 'Inter', sans-serif; font-size: 1.6rem; font-weight: 700; letter-spacing: -.01em; line-height: 1.3; overflow-wrap: anywhere; }
        .fi-header-subheading { font-family: 'Inter', sans-serif; font-size: .95rem; font-weight: 400; line-height: 1.6; color: #4a524d; max-width: none !important; }

        .ndd {
            --ink: #1a1f1c; --muted: #4a524d; --line: rgba(0,0,0,.07); --cream: #faf8f1;
            --blue: #00668f; --blue-dk: #00506f; --butter: #f5e26b;
            --shadow: 0 1px 2px rgba(26,31,28,.04), 0 6px 18px -8px rgba(26,31,28,.10);
            container-type: inline-size; font-family: 'Inter', system-ui, sans-serif; color: var(--ink);
            display: flex; flex-direction: column; gap: 1.25rem; -webkit-font-smoothing: antialiased;
            max-width: 1360px; margin-inline: auto; width: 100%;
        }

        /* ---------- Bilah judul bagian ---------- */
        .ndd-bar { display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap; }
        .ndd-sec { font-size: 1.25rem; font-weight: 700; line-height: 1.3; margin: 0; }
        .ndd-sync { display: inline-flex; align-items: center; gap: .5rem; background: var(--butter); color: #4d4000; border-radius: 999px; padding: .35rem 1rem; font-size: .88rem; font-weight: 600; }
        .ndd-sync::before { content: ''; width: .5rem; height: .5rem; border-radius: 50%; background: #0a7a3d; box-shadow: 0 0 0 3px rgba(10,122,61,.2); }

        /* ---------- 4 kartu ringkasan: satu baris ---------- */
        .ndd-cards { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 1rem; }
        .ndd-card {
            container-type: inline-size; min-width: 0; position: relative; overflow: hidden;
            border-radius: 16px; padding: .95rem 1.05rem; display: flex; flex-direction: column; gap: .4rem;
            border: 1px solid var(--line); box-shadow: var(--shadow); transition: transform .18s ease, box-shadow .18s ease;
        }
        .ndd-card:hover { transform: translateY(-2px); box-shadow: 0 10px 24px -10px rgba(26,31,28,.22); }
        .ndd-card::after { /* lingkaran dekoratif lembut di pojok */
            content: ''; position: absolute; right: -24px; bottom: -24px; width: 72px; height: 72px; border-radius: 50%;
            background: rgba(255,255,255,.35); pointer-events: none;
        }
        .ndd-card.beige { background: #f6f3ee; } .ndd-card.yellow { background: #fbf0b5; }
        .ndd-card.blue { background: #e4effa; }  .ndd-card.red { background: #fbeceb; }
        .ndd-card-top { display: flex; justify-content: space-between; align-items: center; gap: .5rem; font-size: .9rem; font-weight: 600; line-height: 1.3; color: #3a423d; position: relative; z-index: 1; }
        .ndd-ico { width: 34px; height: 34px; flex-shrink: 0; background: #fff; border-radius: 50%; padding: 8px; color: var(--blue); box-shadow: 0 1px 3px rgba(0,0,0,.08); }
        .red .ndd-ico { color: #b42318; }
        .ndd-val { font-weight: 800; letter-spacing: -.02em; line-height: 1.15; color: var(--ink); font-size: 1.9rem; white-space: nowrap; position: relative; z-index: 1; }
        .ndd-val.money { font-size: 1.6rem; }
        @supports (font-size: 1cqi) {
            .ndd-val { font-size: clamp(1.6rem, 14cqi, 2.1rem); }
            .ndd-val.money { font-size: clamp(1.3rem, 11cqi, 1.8rem); }
        }
        .ndd-tag { align-self: flex-start; margin-top: auto; font-size: .8rem; font-weight: 600; border-radius: 999px; padding: .22rem .75rem; max-width: 100%; position: relative; z-index: 1; }
        .beige .ndd-tag { background: #e8e3d8; color: var(--blue); } .yellow .ndd-tag { background: var(--butter); color: #4d4000; }
        .blue .ndd-tag { background: var(--blue); color: #fff; }     .red .ndd-tag { background: #fcd5d3; color: #b42318; }
        .ndd-prog { height: 6px; border-radius: 999px; background: rgba(0,102,143,.15); overflow: hidden; position: relative; z-index: 1; }
        .ndd-prog i { display: block; height: 100%; border-radius: inherit; background: var(--blue); }

        /* ---------- Panel ---------- */
        .ndd-row { display: grid; grid-template-columns: minmax(0, 1.5fr) minmax(0, 1fr); gap: 1.25rem; }
        .ndd-panel { background: #fff; border-radius: 16px; padding: 1.35rem; border: 1px solid var(--line); box-shadow: var(--shadow); min-width: 0; }
        .ndd-panel h3 { font-size: 1.25rem; font-weight: 700; line-height: 1.3; margin: 0; }
        .ndd-panel .sub { color: var(--muted); font-size: .92rem; font-weight: 400; line-height: 1.5; margin: .2rem 0 0; }
        .ndd-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; flex-wrap: wrap; }

        .ndd-toggle { display: inline-flex; background: #f4f1e8; border-radius: 999px; padding: 3px; }
        .ndd-toggle button { border: 0; background: transparent; padding: .4rem 1.05rem; border-radius: 999px; font-size: .9rem; font-weight: 600; color: var(--muted); cursor: pointer; transition: background .15s, color .15s; }
        .ndd-toggle button.on { background: var(--blue); color: #fff; }
        .ndd-toggle button:focus-visible { outline: 3px solid var(--butter); outline-offset: 2px; }

        .ndd-meta { display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap; margin: 1rem 0 .8rem; }
        .ndd-peak { font-size: 1.05rem; font-weight: 700; }
        .ndd-peak small { display: block; font-size: .82rem; font-weight: 500; color: var(--muted); }
        .ndd-chg { font-size: .9rem; font-weight: 700; border-radius: 999px; padding: .28rem .8rem; }
        .ndd-up { background: #e6f4ea; color: #0a7a3d; } .ndd-down { background: #fcd5d3; color: #b42318; } .ndd-flat { background: #f4f1e8; color: var(--muted); font-weight: 600; }

        .ndd-chart { position: relative; }
        .ndd-svg { width: 100%; height: auto; display: block; overflow: visible; }
        .ndd-tip { position: absolute; transform: translate(-100%, -170%); background: var(--ink); color: #fff; font-size: .82rem; font-weight: 700; padding: .25rem .65rem; border-radius: 999px; white-space: nowrap; pointer-events: none; }
        .ndd-empty-chart { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; text-align: center; font-size: .92rem; font-weight: 600; color: var(--muted); pointer-events: none; }
        .ndd-avg { display: flex; justify-content: space-between; gap: 1rem; flex-wrap: wrap; background: var(--cream); border-radius: 12px; padding: .8rem 1.1rem; font-size: 1rem; color: var(--muted); margin-top: .9rem; }
        .ndd-avg strong { font-weight: 700; color: var(--ink); }

        .ndd-axis { position: relative; height: 1.5rem; margin-top: .5rem; }
        .ndd-axis span { position: absolute; top: 0; transform: translateX(-50%); font-size: .9rem; font-weight: 500; color: var(--muted); white-space: nowrap; }
        .ndd-axis span.first { transform: none; }
        .ndd-axis span.last { transform: translateX(-100%); font-weight: 800; color: var(--blue); }

        .ndd-donut-box { position: relative; width: min(100%, 200px); aspect-ratio: 1; }
        .ndd-donut-box .center { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; padding: 0 2.2rem; }
        .ndd-donut-box .center b { font-size: 2.4rem; font-weight: 800; letter-spacing: -.02em; line-height: 1.1; }
        .ndd-donut-box .center span { font-size: .9rem; font-weight: 600; color: var(--muted); line-height: 1.3; }
        .ndd-donut-box .center.empty span { font-size: .88rem; }
        .ndd-donut-wrap { display: flex; justify-content: center; margin: 1.1rem 0; }
        .ndd-donut { width: 100%; height: 100%; display: block; }
        .ndd-legend { display: grid; grid-template-columns: 1fr 1fr; gap: .75rem; }
        .ndd-leg { background: var(--cream); border-radius: 12px; padding: .9rem; font-size: .95rem; font-weight: 600; min-width: 0; }
        .ndd-leg .dot { display: inline-block; width: 10px; height: 10px; border-radius: 50%; margin-right: .45rem; }
        .ndd-leg .pct { font-size: 1.9rem; font-weight: 800; letter-spacing: -.02em; line-height: 1.2; display: block; margin-top: .25rem; }
        .ndd-leg small { color: var(--muted); font-size: .85rem; font-weight: 400; line-height: 1.45; display: block; margin-top: .2rem; }

        /* ---------- Perlu perhatian ---------- */
        .ndd-alert-head { display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap; margin-bottom: .8rem; }
        .ndd-alert-title { display: flex; align-items: center; gap: .85rem; }
        .ndd-alert-title .ico { width: 42px; height: 42px; border-radius: 50%; background: #fcd5d3; color: #b42318; padding: 10px; flex-shrink: 0; }
        .ndd-need { background: #fcd5d3; color: #b42318; font-size: .85rem; font-weight: 600; padding: .3rem .85rem; border-radius: 999px; }
        .ndd-item { display: flex; align-items: center; gap: 1rem; background: var(--cream); border-radius: 14px; padding: .9rem 1.1rem; margin-top: .6rem; border-left: 4px solid var(--blue); }
        .ndd-item.t-red { border-left-color: #d92d20; } .ndd-item.t-yellow { border-left-color: #e0b400; } .ndd-item.t-blue { border-left-color: var(--blue); }
        .ndd-item .ico { width: 40px; height: 40px; background: #fff; border-radius: 50%; padding: 9px; color: var(--blue); flex-shrink: 0; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
        .ndd-item .body { flex: 1; min-width: 0; }
        .ndd-item .ttl { font-weight: 700; font-size: 1.02rem; line-height: 1.4; }
        .ndd-item .ttl span { font-size: .8rem; font-weight: 600; border-radius: 999px; padding: .15rem .6rem; margin-left: .45rem; vertical-align: 1px; white-space: nowrap; }
        .tone-blue { background: #cfe8fb; color: var(--blue-dk); } .tone-yellow { background: var(--butter); color: #4d4000; } .tone-red { background: #fcd5d3; color: #b42318; }
        .ndd-item .txt { font-size: .93rem; font-weight: 400; line-height: 1.55; color: var(--muted); margin-top: .2rem; }
        .ndd-btn { background: var(--blue); color: #fff !important; font-size: .93rem; font-weight: 600; padding: .55rem 1.15rem; border-radius: 999px; white-space: nowrap; text-decoration: none; transition: background .15s; }
        .ndd-btn:hover { background: var(--blue-dk); }
        .ndd-btn:focus-visible { outline: 3px solid var(--butter); outline-offset: 2px; }
        .ndd-ok { background: #e6f4ea; color: #0a7a3d; border-radius: 12px; padding: .9rem 1rem; font-size: .95rem; font-weight: 600; }

        /* ---------- Responsif mengikuti lebar area konten ---------- */
        @container (max-width: 1000px) { .ndd-cards { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @container (max-width: 860px)  { .ndd-row { grid-template-columns: 1fr; } }
        @container (max-width: 560px) {
            .ndd-panel { padding: 1.1rem; }
            .ndd-item { flex-wrap: wrap; }
            .ndd-legend { grid-template-columns: 1fr; }
            .fi-header-heading { font-size: 1.4rem; }
        }
        @container (max-width: 360px)  { .ndd-cards { grid-template-columns: minmax(0, 1fr); } }
        @media (prefers-reduced-motion: reduce) { .ndd-card { transition: none; } .ndd-card:hover { transform: none; } }
    </style>

    <div class="ndd" wire:poll.60s>
        <div class="ndd-bar">
            <h2 class="ndd-sec">Ringkasan</h2>
            <div class="ndd-sync">Sinkron {{ now('Asia/Jakarta')->format('H:i') }} WIB</div>
        </div>

        <div class="ndd-cards">
            @foreach ($cards as [$label, $icon, $value, $tag, $tone, $money, $bar])
                <div class="ndd-card {{ $tone }}">
                    <div class="ndd-card-top">
                        <span>{{ $label }}</span>
                        <x-filament::icon :icon="$icon" class="ndd-ico" />
                    </div>
                    <div class="ndd-val {{ $money ? 'money' : '' }}">{{ $value }}</div>
                    @if ($bar !== null)
                        <div class="ndd-prog" aria-hidden="true"><i style="width: {{ min(100, $bar) }}%"></i></div>
                    @endif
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
                    <div class="ndd-toggle" role="group" aria-label="Rentang waktu">
                        <button type="button" wire:click="setRange('harian')" class="{{ $range === 'harian' ? 'on' : '' }}">Harian</button>
                        <button type="button" wire:click="setRange('bulanan')" class="{{ $range === 'bulanan' ? 'on' : '' }}">Bulanan</button>
                    </div>
                </div>

                <div class="ndd-meta">
                    <div class="ndd-peak">
                        @if ($t['has_data'])
                            {{ $t['top_label'] }}<small>Batas atas grafik</small>
                        @else
                            Belum ada donasi<small>Dana terkonfirmasi akan muncul di sini</small>
                        @endif
                    </div>
                    @if ($t['change'] !== null)
                        <span class="ndd-chg {{ $t['change'] >= 0 ? 'ndd-up' : 'ndd-down' }}">
                            {{ $t['change'] >= 0 ? '↗ +' : '↘ ' }}{{ number_format($t['change'], 1, ',', '.') }}% {{ $t['change_text'] }}
                        </span>
                    @else
                        <span class="ndd-chg ndd-flat">Belum ada pembanding</span>
                    @endif
                </div>

                <div class="ndd-chart">
                    <svg viewBox="0 0 520 180" class="ndd-svg" role="img" aria-label="Grafik tren donasi">
                        <defs>
                            <linearGradient id="nddArea" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0" stop-color="#00668f" stop-opacity=".28" />
                                <stop offset="1" stop-color="#00668f" stop-opacity="0" />
                            </linearGradient>
                        </defs>
                        @foreach ($t['grid'] as $gy)
                            <line x1="0" x2="520" y1="{{ $gy }}" y2="{{ $gy }}" stroke="#e7e2d8" stroke-dasharray="4 4" />
                        @endforeach
                        @if ($t['has_data'])
                            <path d="{{ $t['area'] }}" fill="url(#nddArea)" />
                            <path d="{{ $t['line'] }}" fill="none" stroke="#00668f" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" />
                            <circle cx="{{ $t['last'][0] }}" cy="{{ $t['last'][1] }}" r="7" fill="#f5e26b" stroke="#00668f" stroke-width="3" />
                        @endif
                    </svg>
                    @if ($t['has_data'])
                        <span class="ndd-tip" style="left: {{ round($t['last'][0] / 520 * 100, 2) }}%; top: {{ round($t['last'][1] / 180 * 100, 2) }}%">
                            {{ $this->rpShort(end($t['values'])) }}
                        </span>
                    @else
                        <div class="ndd-empty-chart">Belum ada donasi terkonfirmasi pada periode ini</div>
                    @endif
                </div>

                <div class="ndd-axis">
                    @foreach ($t['labels'] as $i => $label)
                        @php
                            $cnt = count($t['labels']);
                            // Hapus teks tambahan seperti "(Hari Ini)"; hari ini dibedakan lewat warna
                            $label = trim(preg_replace('/\s*\(.*?\)/', '', $label));
                        @endphp
                        <span class="{{ $i === 0 ? 'first' : ($i === $cnt - 1 ? 'last' : '') }}"
                              style="left: {{ round($t['xs'][$i] / 520 * 100, 2) }}%">{{ $label }}</span>
                    @endforeach
                </div>

                <div class="ndd-avg"><span>{{ $t['avg_label'] }}</span> <strong>{{ $this->rpFull($t['avg']) }}</strong></div>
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
                        @if ($d['total'] > 0)
                            <div class="center"><b>{{ $n($d['total']) }}</b><span>Paket &amp; uang</span></div>
                        @else
                            <div class="center empty"><span>Belum ada penyaluran</span></div>
                        @endif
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
                <div class="ndd-item t-{{ $a['tone'] }}">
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