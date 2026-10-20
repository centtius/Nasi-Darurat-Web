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
        /* ---------- Tipografi ----------
           Pola: angka dan judul sangat tebal (800) + rapat, label sedang (600), keterangan tipis (400).
           Ukuran dinaikkan; angka kartu menyesuaikan lebar kartu (cqi) supaya tidak terpotong. */
        .fi-header-heading { font-size: 2rem; font-weight: 800; letter-spacing: -.03em; line-height: 1.1; }
        .fi-header-subheading { font-size: 1rem; font-weight: 400; color: #555; max-width: none !important; }

        .ndd { display: flex; flex-direction: column; gap: 1.5rem; -webkit-font-smoothing: antialiased; }
        .ndd-sync { align-self: flex-end; background: #ece8e0; color: #555; border-radius: 999px; padding: .3rem .9rem; font-size: .78rem; font-weight: 600; margin-bottom: -.75rem; }

        .ndd-cards { display: grid; grid-template-columns: repeat(6, 1fr); gap: 1rem; }
        .ndd-card { container-type: inline-size; border-radius: 12px; padding: 1rem; display: flex; flex-direction: column; justify-content: space-between; gap: .6rem; min-height: 176px; box-shadow: 0 1px 3px rgba(0,0,0,.06); }
        .ndd-card.beige { background: #f6f3ee; } .ndd-card.yellow { background: #faf1c4; }
        .ndd-card.blue { background: #eaf1f7; }  .ndd-card.red { background: #f6f3ee; }
        .ndd-card-top { display: flex; justify-content: space-between; align-items: flex-start; gap: .4rem; font-size: .8rem; font-weight: 600; line-height: 1.25; color: #555; }
        .ndd-ico { width: 28px; height: 28px; flex-shrink: 0; background: #fff; border-radius: 8px; padding: 6px; color: #00668f; }

        .ndd-val { font-size: 2.2rem; font-weight: 800; letter-spacing: -.03em; line-height: 1.05; color: #1a1a1a; }
        .ndd-val.money { font-size: 1.5rem; }
        @supports (font-size: 1cqi) {
            .ndd-val { font-size: clamp(1.6rem, 27cqi, 2.6rem); }
            .ndd-val.money { font-size: clamp(1.05rem, 17cqi, 1.7rem); }
        }

        .ndd-tag { align-self: flex-start; font-size: .72rem; font-weight: 700; letter-spacing: .01em; border-radius: 5px; padding: .2rem .55rem; }
        .beige .ndd-tag { background: #ece8e0; color: #00668f; } .yellow .ndd-tag { background: #f5e26b; color: #5a4b00; }
        .blue .ndd-tag { background: #00668f; color: #fff; }     .red .ndd-tag { background: #fde4e4; color: #b42318; }
        .blue:nth-child(6) .ndd-tag { background: #bfe3f8; color: #00506f; }

        .ndd-row { display: grid; grid-template-columns: 1.55fr 1fr; gap: 1.5rem; }
        .ndd-panel { background: #fff; border-radius: 14px; padding: 1.5rem; box-shadow: 0 1px 3px rgba(0,0,0,.06); }
        .ndd-panel h3 { font-size: 1.3rem; font-weight: 800; letter-spacing: -.02em; line-height: 1.2; margin: 0; color: #1a1a1a; }
        .ndd-panel .sub { color: #666; font-size: .9rem; font-weight: 400; line-height: 1.5; margin: .2rem 0 0; }
        .ndd-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; }

        .ndd-toggle { display: inline-flex; background: #f1eee7; border-radius: 8px; padding: 3px; }
        .ndd-toggle button { border: 0; background: transparent; padding: .38rem .95rem; border-radius: 6px; font-size: .82rem; font-weight: 600; color: #555; cursor: pointer; }
        .ndd-toggle button.on { background: #00668f; color: #fff; font-weight: 700; }

        .ndd-meta { display: flex; justify-content: space-between; font-size: .85rem; font-weight: 500; margin: 1.25rem 0 .35rem; color: #555; }
        .ndd-up { color: #0a7a3d; font-weight: 700; } .ndd-down { color: #b42318; font-weight: 700; }
        .ndd-svg { width: 100%; height: auto; display: block; overflow: visible; }
        .ndd-avg { background: #f6f3ee; border-radius: 8px; padding: .75rem 1rem; font-size: .92rem; font-weight: 400; color: #444; margin-top: 1rem; }
        .ndd-avg strong { font-weight: 800; color: #1a1a1a; }

        .ndd-donut-wrap { display: flex; justify-content: center; margin: 1rem 0; }
        .ndd-donut { width: 200px; height: 200px; }
        .ndd-legend { display: grid; grid-template-columns: 1fr 1fr; gap: .75rem; }
        .ndd-leg { background: #f6f3ee; border-radius: 8px; padding: .85rem; font-size: .85rem; font-weight: 600; }
        .ndd-leg .dot { display: inline-block; width: 9px; height: 9px; border-radius: 50%; margin-right: .4rem; }
        .ndd-leg .pct { font-size: 1.7rem; font-weight: 800; letter-spacing: -.02em; line-height: 1.15; display: block; margin-top: .15rem; }
        .ndd-leg small { color: #666; font-size: .8rem; font-weight: 400; display: block; }

        .ndd-alert-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; }
        .ndd-alert-title { display: flex; align-items: center; gap: .75rem; }
        .ndd-alert-title .ico { width: 38px; height: 38px; border-radius: 8px; background: #fde4e4; color: #b42318; padding: 8px; }
        .ndd-need { background: #fde4e4; color: #b42318; font-size: .75rem; font-weight: 700; letter-spacing: .02em; padding: .25rem .65rem; border-radius: 5px; }
        .ndd-item { display: flex; align-items: center; gap: 1rem; background: #f6f3ee; border-radius: 10px; padding: 1rem; margin-top: .65rem; }
        .ndd-item .ico { width: 40px; height: 40px; background: #fff; border-radius: 8px; padding: 8px; color: #00668f; flex-shrink: 0; }
        .ndd-item .body { flex: 1; min-width: 0; }
        .ndd-item .ttl { font-weight: 700; font-size: 1rem; line-height: 1.3; color: #1a1a1a; }
        .ndd-item .ttl span { font-size: .7rem; font-weight: 700; letter-spacing: .02em; border-radius: 5px; padding: .12rem .5rem; margin-left: .4rem; vertical-align: 1px; }
        .tone-blue { background: #cfe8fb; color: #00506f; } .tone-yellow { background: #f5e26b; color: #5a4b00; } .tone-red { background: #fde4e4; color: #b42318; }
        .ndd-item .txt { font-size: .9rem; font-weight: 400; line-height: 1.5; color: #555; margin-top: .2rem; }
        .ndd-btn { background: #00668f; color: #fff !important; font-size: .88rem; font-weight: 700; padding: .6rem 1.1rem; border-radius: 8px; white-space: nowrap; text-decoration: none; }
        .ndd-btn:hover { background: #00506f; }
        .ndd-ok { background: #e6f4ea; color: #0a7a3d; border-radius: 10px; padding: 1rem; font-size: .95rem; font-weight: 600; }

        @media (max-width: 1280px) { .ndd-cards { grid-template-columns: repeat(3, 1fr); } }
        @media (max-width: 1024px) { .ndd-row { grid-template-columns: 1fr; } }
        @media (max-width: 640px)  { .ndd-cards { grid-template-columns: repeat(2, 1fr); } .ndd-item { flex-wrap: wrap; } }
    </style>

    <div class="ndd" wire:poll.60s>
        <div class="ndd-sync">Sinkron {{ now('Asia/Jakarta')->format('H:i') }} WIB</div>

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

                <svg viewBox="0 0 520 205" class="ndd-svg" role="img" aria-label="Grafik tren donasi">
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
                    <path d="{{ $t['line'] }}" fill="none" stroke="#00668f" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
                    <circle cx="{{ $t['last'][0] }}" cy="{{ $t['last'][1] }}" r="6" fill="#f5e26b" stroke="#00668f" stroke-width="2.5" />
                    @foreach ($t['labels'] as $i => $label)
                        @php
                            $isFirst = $i === 0;
                            $isLast = $i === count($t['labels']) - 1;
                        @endphp
                        <text x="{{ $t['xs'][$i] }}" y="199" font-size="13" font-weight="{{ $isLast ? 800 : 500 }}"
                              fill="{{ $isLast ? '#00668f' : '#555' }}"
                              text-anchor="{{ $isFirst ? 'start' : ($isLast ? 'end' : 'middle') }}">{{ $label }}</text>
                    @endforeach
                </svg>

                <div class="ndd-avg">{{ $t['avg_label'] }}: <strong>{{ $this->rpFull($t['avg']) }}</strong></div>
            </div>

            {{-- Distribusi bentuk bantuan: paket makanan vs uang --}}
            <div class="ndd-panel">
                <h3>Distribusi Bentuk Donasi</h3>
                <p class="sub">Proporsi alokasi bantuan darurat</p>

                <div class="ndd-donut-wrap">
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
                        <text x="100" y="106" text-anchor="middle" font-size="40" font-weight="800" fill="#1a1a1a">{{ $n($d['total']) }}</text>
                        <text x="100" y="127" text-anchor="middle" font-size="11.5" font-weight="700" letter-spacing="1" fill="#555">PAKET &amp; UANG</text>
                    </svg>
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
                        <p class="sub">Indikasi anomali operasional membutuhkan validasi</p>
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