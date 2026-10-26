<x-filament-panels::page>
    @php $v = $this->vm(); @endphp

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');

        .fi-main:has(.ndr), .fi-page:has(.ndr) { max-width: none !important; width: 100% !important; margin-inline: 0 !important; }
        .fi-main:has(.ndr) { padding-inline: 1rem !important; }
        @media (min-width: 1024px) { .fi-main:has(.ndr) { padding-inline: 1.25rem !important; } }

        .ndr {
            --ink: #1a1f1c; --muted: #4a524d; --line: rgba(0,0,0,.07); --cream: #faf8f1;
            --blue: #00668f; --blue-dk: #00506f; --butter: #f5e26b; --red: #b42318; --red-lt: #fcd5d3;
            container-type: inline-size; font-family: 'Inter', system-ui, sans-serif; color: var(--ink);
            display: flex; flex-direction: column; gap: 1.5rem; -webkit-font-smoothing: antialiased;
        }
        .ndr a { text-decoration: none; }

        /* Bilah atas: kembali + navigasi antrean */
        .ndr-bar { display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap; }
        .ndr-back { color: var(--blue); font-weight: 600; font-size: 1rem; }
        .ndr-back:hover { text-decoration: underline; }
        .ndr-nav { display: flex; align-items: center; gap: .5rem; font-size: .95rem; font-weight: 600; color: var(--muted); }
        .ndr-nav a, .ndr-nav span.off { width: 38px; height: 38px; border-radius: 50%; border: 1px solid var(--line); background: #fff; color: var(--blue); display: grid; place-items: center; font-size: 1.1rem; font-weight: 700; }
        .ndr-nav a:hover { background: var(--blue); color: #fff; }
        .ndr-nav span.off { opacity: .35; }

        /* Banner kasus */
        .ndr-hero { background: #fbeceb; border: 1px solid rgba(180,35,24,.15); border-radius: 18px; padding: 1.25rem 1.5rem; display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap; }
        .ndr-hero h2 { font-size: 1.4rem; font-weight: 700; line-height: 1.3; margin: 0; }
        .ndr-hero p { margin: .25rem 0 0; color: var(--muted); font-size: 1rem; }
        .ndr-tag { display: inline-block; font-size: .9rem; font-weight: 600; border-radius: 999px; padding: .3rem .85rem; background: var(--red-lt); color: var(--red); }
        .ndr-tag.blue { background: #cfe8fb; color: var(--blue-dk); } .ndr-tag.yellow { background: var(--butter); color: #4d4000; }
        .ndr-tag.green { background: #dcf3e3; color: #0a7a3d; }  .ndr-tag.gray { background: #ece8e0; color: var(--muted); }

        .ndr-grid { display: grid; grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr); gap: 1.5rem; align-items: start; }
        .ndr-col { display: flex; flex-direction: column; gap: 1.5rem; min-width: 0; }
        .ndr-panel { background: #fff; border-radius: 18px; padding: 1.5rem; border: 1px solid var(--line); }
        .ndr-panel h3 { font-size: 1.3rem; font-weight: 700; line-height: 1.3; margin: 0 0 .25rem; }
        .ndr-panel .sub { color: var(--muted); font-size: 1rem; line-height: 1.5; margin: 0 0 1rem; }

        /* Dua pihak */
        .ndr-parties { display: grid; grid-template-columns: 1fr 1fr; gap: .9rem; }
        .ndr-party { background: var(--cream); border-radius: 14px; padding: 1rem; }
        .ndr-party .lbl { font-size: .9rem; font-weight: 600; color: var(--muted); margin-bottom: .6rem; }
        .ndr-who { display: flex; align-items: center; gap: .75rem; }
        .ndr-av { width: 44px; height: 44px; border-radius: 12px; background: #fff; color: var(--blue); font-weight: 700; display: grid; place-items: center; flex-shrink: 0; }
        .ndr-who b { display: block; font-size: 1.05rem; font-weight: 700; line-height: 1.3; }
        .ndr-who small { color: var(--muted); font-size: .9rem; }
        .ndr-meta { display: flex; gap: .4rem; flex-wrap: wrap; margin-top: .75rem; }
        .ndr-link { display: inline-block; margin-top: .75rem; color: var(--blue); font-weight: 600; font-size: .95rem; }
        .ndr-link:hover { text-decoration: underline; }

        .ndr-text { font-size: 1.05rem; line-height: 1.65; white-space: pre-line; margin: 0; }
        .ndr-ctx { margin-top: 1rem; font-size: .95rem; color: var(--muted); }
        .ndr-ctx a { color: var(--blue); font-weight: 600; }

        /* Bukti chat */
        .ndr-chat { display: flex; flex-direction: column; gap: .6rem; background: var(--cream); border-radius: 14px; padding: 1rem; margin-top: 1rem; }
        .ndr-msg { background: #fff; border-radius: 12px; padding: .7rem .95rem; border: 1px solid var(--line); max-width: 92%; }
        .ndr-msg b { font-size: .9rem; font-weight: 700; color: var(--blue-dk); }
        .ndr-msg p { margin: .2rem 0 0; font-size: 1rem; line-height: 1.5; white-space: pre-line; overflow-wrap: anywhere; }
        .ndr-msg small { display: block; margin-top: .25rem; color: var(--muted); font-size: .8rem; }
        .ndr-ev-title { margin-top: 1.25rem; font-weight: 700; font-size: 1.05rem; }

        .ndr-msg.target { background: #fdf0ef; border-color: rgba(180,35,24,.25); }
        .ndr-msg.reporter { background: #eef5fb; margin-left: auto; }
        .ndr-msg.target b { color: var(--red); }

        /* Pilih akun yang ditindak (laporan pengajuan) */
        .ndr-pick { display: grid; gap: .5rem; margin-bottom: 1.1rem; }
        .ndr-opt { display: flex; align-items: center; gap: .75rem; background: var(--cream); border: 2px solid transparent; border-radius: 12px; padding: .7rem .9rem; cursor: pointer; transition: border-color .15s, background .15s; }
        .ndr-opt:hover { background: #f4f1e8; }
        .ndr-opt.on { border-color: var(--blue); background: #eef5fb; }
        .ndr-opt input { accent-color: var(--blue); width: 18px; height: 18px; flex-shrink: 0; }
        .ndr-opt b { display: block; font-size: 1rem; line-height: 1.3; } .ndr-opt small { color: var(--muted); font-size: .88rem; }
        .ndr-result { border-radius: 12px; padding: 1rem; background: #ece8e0; }
        .ndr-result b { display: block; font-size: 1.05rem; margin-bottom: .3rem; }
        .ndr-result p { margin: .3rem 0 0; white-space: pre-line; color: var(--muted); }

        /* Keputusan */
        .ndr-hint { background: #fbf0b5; border-radius: 12px; padding: .85rem 1rem; font-size: .95rem; line-height: 1.5; margin-bottom: 1rem; }
        .ndr label.f { display: block; font-size: .95rem; font-weight: 600; margin-bottom: .4rem; }
        .ndr textarea { width: 100%; min-height: 120px; border: 1px solid var(--line); background: #f4f1e8; border-radius: 12px; padding: .8rem 1rem; font: inherit; font-size: 1rem; line-height: 1.5; color: var(--ink); resize: vertical; box-sizing: border-box; }
        .ndr textarea:focus { outline: 3px solid var(--blue); outline-offset: 0; background: #fff; }
        .ndr-tpl { display: flex; flex-wrap: wrap; gap: .5rem; margin: .75rem 0 1.25rem; }
        .ndr-tpl button { border: 1px solid var(--line); background: #fff; color: var(--blue-dk); font: inherit; font-size: .88rem; font-weight: 600; border-radius: 999px; padding: .4rem .85rem; cursor: pointer; transition: background .15s; }
        .ndr-tpl button:hover { background: #e4effa; }
        .ndr-acts { display: grid; gap: .6rem; }
        .ndr-btn { border: 0; font: inherit; font-size: 1rem; font-weight: 700; border-radius: 12px; padding: .85rem 1.2rem; cursor: pointer; text-align: center; transition: background .15s, transform .1s; display: block; }
        .ndr-btn:active { transform: scale(.99); }
        .ndr-btn:focus-visible { outline: 3px solid var(--butter); outline-offset: 2px; }
        .ndr-btn[disabled] { opacity: .55; cursor: not-allowed; }
        .ndr-btn.ghost { background: #f4f1e8; color: var(--ink); } .ndr-btn.ghost:hover { background: #ece8e0; }
        .ndr-btn.warn  { background: var(--butter); color: #4d4000; } .ndr-btn.warn:hover { background: #efd851; }
        .ndr-btn.danger { background: var(--red); color: #fff; } .ndr-btn.danger:hover { background: #8f1c12; }
        .ndr-btn.primary { background: var(--blue); color: #fff; } .ndr-btn.primary:hover { background: var(--blue-dk); }
        .ndr-recommend { outline: 3px solid rgba(0,102,143,.35); outline-offset: 2px; }
        .ndr-closed { background: #ece8e0; border-radius: 12px; padding: 1rem; font-weight: 600; color: var(--muted); }

        /* Riwayat */
        .ndr-hist + .ndr-hist { margin-top: .6rem; }
        .ndr-h { display: flex; justify-content: space-between; gap: .75rem; align-items: center; background: var(--cream); border-radius: 12px; padding: .75rem 1rem; font-size: .95rem; }
        .ndr-h b { font-weight: 600; display: block; } .ndr-h small { color: var(--muted); }
        .ndr-empty { text-align: center; padding: 3rem 1.5rem; }
        .ndr-empty h3 { font-size: 1.4rem; }

        @container (max-width: 900px) { .ndr-grid { grid-template-columns: 1fr; } }
        @container (max-width: 560px) { .ndr-parties { grid-template-columns: 1fr; } .ndr-panel { padding: 1.15rem; } }
    </style>

    <div class="ndr">
        @if (! $v)
            <div class="ndr-panel ndr-empty">
                <h3>Tidak ada laporan yang menunggu</h3>
                <p class="sub">Semua laporan perilaku sudah ditinjau.</p>
                <a href="{{ $this->dashboardUrl() }}" class="ndr-btn primary" style="display:inline-block">Kembali ke Dashboard</a>
            </div>
        @else
            <div class="ndr-bar">
                <a href="{{ $this->dashboardUrl() }}" class="ndr-back">← Kembali ke Dashboard</a>
                @if ($v['in_queue'])
                    <div class="ndr-nav">
                        @if ($v['prev']) <a href="{{ $this->urlFor($v['prev']) }}" aria-label="Laporan sebelumnya">‹</a> @else <span class="off">‹</span> @endif
                        <span>Laporan {{ $v['index'] }} dari {{ $v['count'] }}</span>
                        @if ($v['next']) <a href="{{ $this->urlFor($v['next']) }}" aria-label="Laporan berikutnya">›</a> @else <span class="off">›</span> @endif
                    </div>
                @endif
            </div>

            <div class="ndr-hero">
                <div>
                    <span class="ndr-tag">{{ $v['kind'] === 'request' ? 'Laporan pengajuan' : 'Laporan akun' }}</span>
                    <h2 style="margin-top:.6rem">
                        @if ($v['kind'] === 'request')
                            Laporan pada pengajuan #{{ $v['request']['id'] }}
                        @else
                            Laporan terhadap {{ $v['target']['name'] }}
                        @endif
                    </h2>
                    <p>{{ $v['code'] }} · dikirim {{ $v['created'] }} oleh {{ $v['reporter']['name'] }}</p>
                </div>
                @unless ($v['is_open'])
                    <span class="ndr-tag gray">Sudah ditinjau</span>
                @endunless
            </div>

            <div class="ndr-grid">
                {{-- Kiri: isi laporan --}}
                <div class="ndr-col">
                    <div class="ndr-panel">
                        <h3>Pihak terkait</h3>
                        <p class="sub">{{ $v['kind'] === 'request' ? 'Pelapor dan pengajuan yang dilaporkan.' : 'Siapa yang melapor dan siapa yang dilaporkan.' }}</p>
                        <div class="ndr-parties">
                            @php
                                $cards = [['Pelapor', $v['reporter']]];
                                if ($v['kind'] === 'user') { $cards[] = ['Dilaporkan', $v['target']]; }
                            @endphp
                            @foreach ($cards as [$label, $p])
                                <div class="ndr-party">
                                    <div class="lbl">{{ $label }}</div>
                                    <div class="ndr-who">
                                        <div class="ndr-av">{{ $p['initials'] }}</div>
                                        <div><b>{{ $p['name'] }}</b><small>{{ $p['code'] }}</small></div>
                                    </div>
                                    <div class="ndr-meta">
                                        <span class="ndr-tag blue">{{ $p['role'] }}</span>
                                        <span class="ndr-tag {{ $p['blocked'] ? '' : 'green' }}">{{ $p['status'] }}</span>
                                    </div>
                                    <a href="{{ $p['profile'] }}" class="ndr-link">Lihat profil</a>
                                </div>
                            @endforeach

                            @if ($v['kind'] === 'request')
                                <div class="ndr-party">
                                    <div class="lbl">Pengajuan</div>
                                    <div class="ndr-who">
                                        <div class="ndr-av">#</div>
                                        <div><b>{{ $v['request']['type'] }}</b><small>Pengajuan #{{ $v['request']['id'] }}</small></div>
                                    </div>
                                    <p style="margin:.75rem 0 0;font-size:.95rem;line-height:1.5;color:var(--muted)">{{ $v['request']['text'] }}</p>
                                    @if ($v['request']['url']) <a href="{{ $v['request']['url'] }}" class="ndr-link">Lihat pengajuan</a> @endif
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="ndr-panel">
                        <h3>Isi laporan</h3>
                        <p class="sub">Alasan dari pelapor.</p>
                        <p class="ndr-text">{{ $v['reason'] }}</p>

                        <div class="ndr-ev-title">
                            {{ $v['kind'] === 'request' ? 'Percakapan pada pengajuan ini' : 'Pesan terbaru dari akun yang dilaporkan' }}
                        </div>
                        @if (count($v['messages']))
                            <div class="ndr-chat">
                                @foreach ($v['messages'] as $m)
                                    <div class="ndr-msg {{ $m['who'] }}">
                                        <b>{{ $m['sender'] }}</b>
                                        <p>{{ $m['text'] }}</p>
                                        <small>{{ $m['when'] }}</small>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="ndr-closed" style="margin-top:.75rem">Tidak ada pesan chat yang terkait dengan laporan ini.</div>
                        @endif
                    </div>
                </div>

                {{-- Kanan: keputusan + riwayat --}}
                <div class="ndr-col">
                    <div class="ndr-panel">
                        <h3>Keputusan</h3>
                        <p class="sub">Tulis alasan, lalu pilih tindak lanjut.</p>

                        @if ($v['is_open'])
                            @if ($v['kind'] === 'request')
                                <label class="f">Akun yang ditindak</label>
                                @if (count($v['candidates']))
                                    <div class="ndr-pick">
                                        @foreach ($v['candidates'] as $c)
                                            <label class="ndr-opt {{ $v['target'] && $v['target']['id'] === $c['id'] ? 'on' : '' }}">
                                                <input type="radio" name="target" wire:model.live="target" value="{{ $c['id'] }}"
                                                       @checked($v['target'] && $v['target']['id'] === $c['id'])>
                                                <div><b>{{ $c['name'] }}</b><small>{{ $c['role'] }} · {{ $c['code'] }}</small></div>
                                            </label>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="ndr-hint">Belum ada pihak lain di percakapan ini, jadi hanya bisa ditutup sebagai tidak terbukti.</div>
                                @endif
                            @endif

                            @if ($v['warned'] > 0)
                                <div class="ndr-hint">Akun ini sudah pernah diperingatkan {{ $v['warned'] }} kali. Pertimbangkan memblokir bila pelanggaran terbukti.</div>
                            @elseif ($v['total_prior'] > 0)
                                <div class="ndr-hint">Ada {{ $v['total_prior'] }} laporan lain terhadap akun ini. Periksa riwayat di bawah.</div>
                            @endif

                            <label class="f" for="note">Catatan keputusan (wajib)</label>
                            <textarea id="note" wire:model="note" placeholder="Jelaskan dasar keputusan Anda."></textarea>

                            <div class="ndr-tpl">
                                <button type="button" wire:click="addTemplate(0)">Bukti kurang</button>
                                <button type="button" wire:click="addTemplate(1)">Terbukti, beri peringatan</button>
                                <button type="button" wire:click="addTemplate(2)">Pelanggaran berat</button>
                            </div>

                            <div class="ndr-acts">
                                <button type="button" class="ndr-btn warn {{ $v['suggest'] === 'warned' ? 'ndr-recommend' : '' }}"
                                        wire:click="decide('warned')" wire:loading.attr="disabled" @disabled(! $v['target'])>Beri peringatan</button>
                                <button type="button" class="ndr-btn danger {{ $v['suggest'] === 'blocked' ? 'ndr-recommend' : '' }}"
                                        wire:click="decide('blocked')"
                                        wire:confirm="Blokir akun {{ $v['target']['name'] ?? '' }}? Akun tidak bisa masuk sampai dibuka lagi lewat Manajemen Pengguna."
                                        wire:loading.attr="disabled" @disabled(! $v['target'])>Blokir akun</button>
                                <button type="button" class="ndr-btn ghost"
                                        wire:click="decide('dismissed')" wire:loading.attr="disabled">Tidak terbukti, tutup laporan</button>
                            </div>
                        @else
                            <div class="ndr-result">
                                <b>{{ $v['closed']['result'] }}</b>
                                <span style="color:var(--muted);font-size:.95rem">oleh {{ $v['closed']['by'] }} · {{ $v['closed']['when'] }}</span>
                                @if ($v['closed']['note']) <p>{{ $v['closed']['note'] }}</p> @endif
                            </div>
                        @endif
                    </div>

                    <div class="ndr-panel">
                        <h3>Riwayat laporan akun ini</h3>
                        <p class="sub">Laporan lain terhadap {{ $v['target']['name'] ?? 'akun ini' }}.</p>
                        @forelse ($v['history'] as $h)
                            <div class="ndr-hist">
                                <div class="ndr-h">
                                    <div><b>Laporan akun</b><small>{{ $h['when'] }}</small></div>
                                    <span class="ndr-tag {{ $h['result'] === 'Diblokir' ? '' : ($h['result'] === 'Diperingatkan' ? 'yellow' : 'gray') }}">{{ $h['result'] }}</span>
                                </div>
                            </div>
                        @empty
                            <div class="ndr-closed">Belum ada laporan lain. Ini laporan pertama.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>