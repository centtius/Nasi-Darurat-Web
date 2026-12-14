<x-filament-panels::page>
    @php
        $md = \App\Filament\Pages\ManageMessages::class;
        $quick = ['Konfirmasi Titik Serah' => 'Mohon konfirmasi titik serah paket di lokasi Anda.', 'Hubungi Ranger' => 'Kami hubungkan Anda dengan ranger lapangan terdekat.', 'Permintaan Tambahan' => 'Apakah ada kebutuhan tambahan yang perlu kami siapkan?'];
        if ($owner) $quick = $channel === 'donor'
            ? ['Cek Donasi' => 'Mohon kirim nomor transaksi donasi yang ingin diperiksa.', 'Kendala Donasi' => 'Boleh ceritakan kendala donasi yang Anda alami?']
            : ['Cek Pengajuan' => 'Mohon sebutkan nomor pengajuan yang ingin ditanyakan.', 'Kebutuhan Bantuan' => 'Boleh ceritakan kebutuhan bantuan Anda?'];
        $tone = ['warn' => '#f5e26b', 'info' => '#cfe8fb', 'ok' => '#c9f1d5', 'bad' => '#fde2e2', 'gray' => '#ece7dc'];
        $toneInk = ['warn' => '#5a4a00', 'info' => '#00506f', 'ok' => '#0a6b35', 'bad' => '#b42318', 'gray' => '#4a4f4c'];
    @endphp

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');

        /* Judul halaman "Pesan" disembunyikan */
        .fi-page:has(.ms-wrap) .fi-header { display:none !important; }

        /* Lebar & padding halaman: sama dengan Manajemen Pengguna */
        .fi-main:has(.ms-wrap), .fi-page:has(.ms-wrap) { max-width: none !important; width: 100% !important; margin-inline: 0 !important; }
        .fi-main:has(.ms-wrap) { padding-inline: clamp(1.25rem, 3.2vw, 3rem) !important; }

        .ms-wrap { container-type: inline-size; font-family: 'Inter', system-ui, sans-serif; -webkit-font-smoothing: antialiased; }
        .ms {
            --blue:#00668f; --blue-dk:#00506f; --ink:#1a1f1c; --mut:#6b6f6c; --line:rgba(0,0,0,.07); --cream:#faf8f1; --butter:#f5e26b;
            --shadow: 0 1px 2px rgba(26,31,28,.04), 0 6px 18px -8px rgba(26,31,28,.10);
            position:relative;
            display:grid; grid-template-columns:320px minmax(0,1fr); gap:1.25rem;
            height:calc(100dvh - 4rem); min-height:560px; color:var(--ink);
        }
        @media (max-width:1023px) { .ms { height:calc(100dvh - 7.5rem); } }
        .ms.info-on { grid-template-columns:320px minmax(0,1fr) 290px; }
        .ms *, .ms *::before, .ms *::after { box-sizing:border-box; }
        .ms svg { width:1.15rem; height:1.15rem; flex:none; }
        .ms-list, .ms-chat, .ms-info { background:#fff; border:1px solid var(--line); border-radius:18px; box-shadow:var(--shadow); min-height:0; display:flex; flex-direction:column; overflow:hidden; }

        /* ---------- Daftar kanal ---------- */
        .ms-list-h { padding:1.1rem 1rem .8rem; }
        .ms-ttl { display:flex; justify-content:space-between; align-items:center; margin:0 .2rem .85rem; }
        .ms-ttl b { font-size:1.2rem; font-weight:800; letter-spacing:-.02em; }
        .ms-ttl span { font-size:.72rem; font-weight:700; background:#ece8e0; color:#3a423d; border-radius:999px; padding:.2rem .65rem; }
        .ms-search { position:relative; }
        .ms-search svg { position:absolute; left:.85rem; top:50%; transform:translateY(-50%); color:#777; width:1rem; height:1rem; }
        .ms-search input { width:100%; height:2.65rem; border:1px solid #e3dfd4; background:var(--cream); border-radius:999px; padding:0 1rem 0 2.5rem; font-size:.85rem; font-weight:500; font-family:inherit; outline:none; transition:.15s; }
        .ms-search input:focus { border-color:var(--blue); background:#fff; box-shadow:0 0 0 3px rgba(0,102,143,.12); }
        .ms-tabs { display:flex; gap:.4rem; margin-top:.8rem; }
        .ms-tab { border:0; cursor:pointer; background:#f4f1e8; color:#3a423d; border-radius:999px; padding:.42rem .8rem; font-size:.72rem; font-weight:700; font-family:inherit; transition:.15s; white-space:nowrap; }
        .ms-tab:hover { background:#ebe6d9; }
        .ms-tab.on { background:var(--blue); color:#fff; }
        .ms-items { overflow-y:auto; padding:.2rem .6rem .8rem; flex:1; display:flex; flex-direction:column; gap:.2rem; }
        .ms-item { display:flex; gap:.75rem; width:100%; text-align:left; border:0; background:transparent; cursor:pointer; padding:.75rem; border-radius:14px; font-family:inherit; transition:background .15s; }
        .ms-item:hover { background:var(--cream); }
        .ms-item.on { background:#f6f1de; box-shadow:inset 3px 0 0 var(--blue); }
        .ms-av { width:2.6rem; height:2.6rem; border-radius:50%; display:grid; place-items:center; font-weight:800; font-size:1rem; flex:none; background:#ece7dc; color:#3a423d; }
        .ms-item.on .ms-av { background:var(--butter); color:#4d3f00; }
        .ms-body { min-width:0; flex:1; display:flex; flex-direction:column; gap:.25rem; }
        .ms-row { display:flex; justify-content:space-between; align-items:center; gap:.5rem; }
        .ms-nm { font-weight:700; font-size:.86rem; letter-spacing:-.01em; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; color:var(--ink); }
        .ms-tm { font-size:.68rem; color:var(--mut); font-variant-numeric:tabular-nums; font-weight:600; flex:none; }
        .ms-tag { display:inline-flex; align-items:center; gap:.3rem; border-radius:999px; padding:.1rem .55rem; font-size:.64rem; font-weight:700; }
        .ms-tag::before { content:''; width:5px; height:5px; border-radius:50%; background:currentColor; }
        .ms-pv { font-size:.77rem; color:#5d655f; line-height:1.4; display:-webkit-box; -webkit-line-clamp:1; -webkit-box-orient:vertical; overflow:hidden; }
        .ms-badge { background:var(--butter); color:#4d3f00; border-radius:99px; min-width:1.3rem; height:1.3rem; display:grid; place-items:center; font-size:.68rem; font-weight:800; padding:0 .35rem; }
        .ms-item.on .ms-nm { color:var(--ink); } .ms-item.on .ms-tm { color:var(--blue); } .ms-item.on .ms-pv { color:#4a524d; }
        .ms-none { padding:2.5rem 1rem; text-align:center; color:var(--mut); font-size:.85rem; }

        /* ---------- Percakapan ---------- */
        .ms-head { padding:.9rem 1.4rem; border-bottom:1px solid #f0ece3; display:flex; align-items:center; gap:.85rem; background:#fff; }
        .ms-head.clickable { cursor:pointer; transition:background .15s; }
        .ms-head.clickable:hover { background:var(--cream); }
        .ms-head.clickable:focus-visible { outline:2px solid var(--blue); outline-offset:-2px; }
        .ms-head .ms-av { background:var(--butter); color:#4d3f00; width:2.8rem; height:2.8rem; }
        .ms-head b { display:block; font-size:1rem; font-weight:800; letter-spacing:-.015em; }
        .ms-head small { display:block; font-size:.76rem; color:var(--mut); margin-top:.1rem; font-weight:500; }
        .ms-head .ms-tag { margin-left:auto; }
        .ms-head .chev { width:1rem; height:1rem; color:var(--mut); transition:transform .2s; }
        .ms-head .chev.open { transform:rotate(180deg); }
        .ms-msgs { flex:1; overflow-y:auto; padding:1.25rem 1.5rem; display:flex; flex-direction:column; gap:1rem; background:
            radial-gradient(circle at 1px 1px, rgba(0,0,0,.035) 1px, transparent 0) 0 0/22px 22px, #fdfbf6; }
        .ms-day { align-self:stretch; display:flex; align-items:center; gap:.9rem; font-size:.7rem; font-weight:700; color:#7a7f7b; text-transform:uppercase; letter-spacing:.06em; }
        .ms-day::before, .ms-day::after { content:''; flex:1; height:1px; background:#ebe6d9; }
        .ms-m { display:flex; flex:0 0 auto; gap:.6rem; width:fit-content; max-width:min(580px,80%); align-items:flex-end; }
        .ms-m .ms-av { width:2rem; height:2rem; font-size:.8rem; }
        .ms-m-c { min-width:0; max-width:100%; }
        .ms-m-meta { font-size:.7rem; color:#5d655f; margin-bottom:.3rem; display:flex; gap:.5rem; align-items:baseline; font-weight:600; }
        .ms-m-meta i { font-style:normal; font-variant-numeric:tabular-nums; color:#8a8f8b; font-weight:500; }
        .ms-m-b { background:#fff; border:1px solid #eee9dd; border-radius:16px 16px 16px 4px; padding:.75rem 1rem; font-size:.9rem; line-height:1.55; color:var(--ink); white-space:normal; overflow-wrap:anywhere; text-align:left; box-shadow:0 1px 2px rgba(26,31,28,.04); }
        .ms-m-text { white-space:pre-wrap; overflow-wrap:anywhere; }
        .ms-m.me { align-self:flex-end; flex-direction:row-reverse; }
        .ms-m.me .ms-av { background:var(--blue); color:#fff; }
        .ms-m.me .ms-m-meta { justify-content:flex-end; }
        .ms-m.me .ms-m-meta b { color:var(--blue); }
        .ms-m.me .ms-m-b { background:var(--blue); border:0; color:#fff; border-radius:16px 16px 4px 16px; box-shadow:0 6px 16px -8px rgba(0,102,143,.45); }

        /* Foto & lokasi di dalam bubble */
        .ms-m-b.media { padding:.35rem; }
        .ms-m-b.media .cap { padding:.45rem .6rem .3rem; }
        .ms-pic { display:block; width:100%; max-width:280px; border-radius:12px; cursor:zoom-in; }
        .ms-loc { width:min(280px,100%); }
        .ms-loc iframe { display:block; width:100%; height:150px; border:0; border-radius:12px; pointer-events:none; background:#e9efe9; }
        .ms-loc a { display:flex; align-items:center; gap:.4rem; margin-top:.4rem; padding:.35rem .6rem; font-size:.78rem; font-weight:700; color:var(--blue); text-decoration:none; }
        .ms-m.me .ms-loc a { color:#fff; }

        /* ---------- Komposer ---------- */
        .ms-foot { border-top:1px solid #f0ece3; background:#fff; padding:.8rem 1.1rem 1rem; display:flex; flex-direction:column; gap:.65rem; }
        .ms-quick { display:flex; gap:.45rem; align-items:center; overflow-x:auto; padding-bottom:.1rem; }
        .ms-quick span { font-size:.7rem; font-weight:700; color:#6b6f6c; text-transform:uppercase; letter-spacing:.05em; margin-right:.2rem; white-space:nowrap; }
        .ms-quick button { border:1px solid #e3dfd4; background:var(--cream); cursor:pointer; border-radius:999px; padding:.35rem .85rem; font-size:.72rem; font-weight:700; color:var(--ink); font-family:inherit; white-space:nowrap; transition:.15s; }
        .ms-quick button:hover { background:var(--blue); border-color:var(--blue); color:#fff; }
        .ms-err { font-size:.74rem; color:#b42318; font-weight:600; padding:0 .4rem; }
        .ms-comp { display:flex; gap:.5rem; align-items:flex-end; background:#f4f1e8; border:1px solid transparent; border-radius:18px; padding:.4rem .4rem .4rem .5rem; transition:.15s; }
        .ms-comp:focus-within { background:#fff; border-color:var(--blue); box-shadow:0 0 0 3px rgba(0,102,143,.12); }
        .ms-tools { display:flex; gap:.1rem; padding-bottom:.15rem; }
        .ms-tool { border:0; background:transparent; cursor:pointer; width:2.3rem; height:2.3rem; border-radius:50%; display:grid; place-items:center; color:var(--blue); transition:.15s; }
        .ms-tool:hover { background:#e4effa; }
        .ms-tool:disabled { opacity:.5; cursor:wait; }
        .ms-tool svg { width:1.25rem; height:1.25rem; }
        .ms-comp textarea { flex:1; resize:none; border:0; background:transparent; padding:.55rem .3rem; font-size:.9rem; font-family:inherit; line-height:1.4; min-height:2.4rem; max-height:7rem; outline:none; box-shadow:none; }
        .ms-send { border:0; cursor:pointer; background:var(--blue); color:#fff; border-radius:14px; height:2.6rem; padding:0 1.15rem; font-weight:700; font-size:.88rem; font-family:inherit; display:flex; align-items:center; gap:.45rem; transition:.15s; }
        .ms-send:hover { background:var(--blue-dk); } .ms-send:disabled { opacity:.6; }
        .ms-empty { margin:auto; text-align:center; color:var(--mut); font-size:.9rem; padding:2rem; max-width:340px; line-height:1.6; }

        /* ---------- Panel info (muncul saat header profil diklik) ---------- */
        .ms-info { padding:1.5rem 1.25rem; align-items:center; text-align:center; overflow-y:auto; }
        .ms-info-x { align-self:flex-end; border:0; background:#f4f1e8; border-radius:50%; width:2rem; height:2rem; cursor:pointer; display:grid; place-items:center; color:#3a423d; margin:-.5rem -.25rem .5rem 0; transition:.15s; }
        .ms-info-x:hover { background:#ebe6d9; }
        .ms-info .big { width:5.5rem; height:5.5rem; border-radius:50%; background:var(--butter); color:#4d3f00; display:grid; place-items:center; font-size:2.1rem; font-weight:800; box-shadow:0 8px 20px -8px rgba(245,226,107,.9); }
        .ms-info h3 { margin:.9rem 0 .2rem; font-size:1.1rem; font-weight:800; letter-spacing:-.02em; overflow-wrap:anywhere; }
        .ms-code { font-size:.75rem; font-weight:700; color:var(--blue); background:#e4effa; border-radius:999px; padding:.25rem .7rem; font-variant-numeric:tabular-nums; }
        .ms-kv { align-self:stretch; margin-top:1.4rem; display:flex; flex-direction:column; gap:.6rem; text-align:left; }
        .ms-kv div { background:#f6f3ee; border-radius:14px; padding:.75rem .9rem; }
        .ms-kv small { display:block; font-size:.66rem; font-weight:700; text-transform:uppercase; letter-spacing:.07em; color:#6b6f6c; }
        .ms-kv p { margin:.25rem 0 0; font-size:.86rem; font-weight:600; line-height:1.45; overflow-wrap:anywhere; }

        /* ---------- Modal kamera (di-teleport ke body, jadi di luar .ms) ---------- */
        .msc-back { position:fixed; inset:0; z-index:70; display:grid; place-items:center; padding:1rem; background:rgba(14,33,31,.55); backdrop-filter:blur(2px); font-family:'Inter',system-ui,sans-serif; }
        .msc { width:min(100%,460px); background:#fff; border-radius:20px; padding:1rem; box-shadow:0 25px 70px #10241f40; }
        .msc h4 { margin:.2rem .3rem .8rem; font-size:1rem; font-weight:800; color:#1a1f1c; }
        .msc-view { position:relative; background:#111; border-radius:14px; overflow:hidden; aspect-ratio:4/3; display:grid; place-items:center; }
        .msc-view video, .msc-view img { width:100%; height:100%; object-fit:cover; }
        .msc-err { color:#fff; font-size:.85rem; padding:1rem; text-align:center; line-height:1.5; }
        .msc-act { display:flex; justify-content:flex-end; gap:.5rem; margin-top:.9rem; }
        .msc-act button { border:0; border-radius:999px; padding:.6rem 1.2rem; font-weight:700; font-size:.88rem; cursor:pointer; font-family:inherit; }
        .msc-act .pri { background:#00668f; color:#fff; } .msc-act .pri:disabled { opacity:.6; cursor:wait; }
        .msc-act .gh { background:#f1eee7; color:#1a1f1c; } .msc-act .gh:disabled { opacity:.5; }
        [x-cloak] { display:none !important; }

        /* Layar menengah: panel info menjadi laci di sisi kanan, mengambang di atas chat */
        @container (max-width:1180px) {
            .ms, .ms.info-on { grid-template-columns:300px minmax(0,1fr); }
            .ms-info { position:absolute; top:0; right:0; bottom:0; width:300px; z-index:40; box-shadow:0 20px 60px rgba(0,0,0,.25); }
        }
        @container (max-width:780px) {
            .ms, .ms.info-on { grid-template-columns:1fr; height:auto; }
            .ms-list { max-height:340px; }
            .ms-chat { height:75dvh; }
            .ms-m { max-width:92%; }
            .ms-info { top:auto; height:auto; max-height:80%; width:auto; left:0; }
        }
        @media (prefers-reduced-motion:reduce) { .ms * { transition:none !important; } }
    </style>

    <div class="ms-wrap" x-data="{ info: false }">
    <div class="ms" x-bind:class="{ 'info-on': info }">
        {{-- Daftar kanal --}}
        <div class="ms-list">
            <div class="ms-list-h">
                <div class="ms-ttl"><b>Percakapan</b><span>{{ count($threads) }}</span></div>
                <div class="ms-search">
                    <x-filament::icon icon="heroicon-o-magnifying-glass" />
                    <input type="text" aria-label="Cari percakapan" placeholder="Cari nama, email, atau pesan…" wire:model.live.debounce.400ms="search">
                </div>
                <div class="ms-tabs">
                    <button type="button" class="ms-tab {{ $tab === '' ? 'on' : '' }}" wire:click="$set('tab','')">Semua</button>
                    <button type="button" class="ms-tab {{ $tab === 'perlu' ? 'on' : '' }}" wire:click="$set('tab','perlu')">Perlu Balasan</button>
                    <button type="button" class="ms-tab {{ $tab === 'dibalas' ? 'on' : '' }}" wire:click="$set('tab','dibalas')">Sudah Dibalas</button>
                </div>
            </div>

            <div class="ms-items" wire:poll.5s>
                @forelse ($threads as $t)
                    @php [$tl, $tc] = $md::statusTag($t->status); @endphp
                    <button type="button" wire:key="th-{{ $t->key }}" wire:click="{{ $t->kind === 'account' ? 'selectConversation('.$t->user_id.', \''.$t->channel.'\')' : 'selectThread('.$t->id.')' }}" class="ms-item {{ $t->key === $active ? 'on' : '' }}" aria-pressed="{{ $t->key === $active ? 'true' : 'false' }}">
                        <span class="ms-av">{{ $md::initial($t->name) }}</span>
                        <span class="ms-body">
                            <span class="ms-row">
                                <span class="ms-nm">{{ $t->name }}</span>
                                <span class="ms-tm">{{ $md::ago($t->last_at) }}</span>
                            </span>
                            <span class="ms-row">
                                <span class="ms-pv">{{ $t->last_sender == $t->user_id ? '' : 'Anda: ' }}{{ $t->body }}</span>
                                @if ($t->waiting > 0)<span class="ms-badge">{{ $t->waiting }}</span>@endif
                            </span>
                            <span><span class="ms-tag" style="background:{{ $tone[$tc] }};color:{{ $toneInk[$tc] }}">{{ $tl }}</span></span>
                            @if ($t->kind === 'request')<small>{{ $t->label }}</small>@endif
                        </span>
                    </button>
                @empty
                    <div class="ms-none">Belum ada percakapan yang cocok.</div>
                @endforelse
            </div>
        </div>

        {{-- Percakapan --}}
        <div class="ms-chat">
            @if ($head)
                @php [$hl, $hc] = $md::statusTag($head->status); @endphp
                <div class="ms-head clickable" role="button" tabindex="0" title="Lihat detail"
                     x-on:click="info = !info" x-on:keydown.enter="info = !info">
                    <span class="ms-av">{{ $md::initial($head->name) }}</span>
                    <div style="min-width:0">
                        <b>{{ $head->name }}</b>
                        <small>{{ $head->label }} · {{ $owner ? 'Percakapan pribadi' : \Illuminate\Support\Str::limit($head->delivery_address ?: 'Alamat belum diisi', 60) }}</small>
                    </div>
                    <span class="ms-tag" style="background:{{ $tone[$hc] }};color:{{ $toneInk[$hc] }}">{{ $hl }}</span>
                    <x-filament::icon icon="heroicon-o-chevron-left" class="chev" x-bind:class="{ 'open': info }" />
                </div>

                <div class="ms-msgs" wire:key="msgs-{{ $active }}-{{ count($messages) }}" wire:poll.5s
                     x-data x-init="$nextTick(() => $el.scrollTop = $el.scrollHeight)">
                    @php $lastDay = null; @endphp
                    @foreach ($messages as $m)
                        @php $dayKey = \Illuminate\Support\Carbon::parse($m->created_at)->toDateString(); @endphp
                        @if ($dayKey !== $lastDay)
                            <div class="ms-day">{{ $md::day($m->created_at) }}</div>
                            @php $lastDay = $dayKey; @endphp
                        @endif
                        <div class="ms-m {{ $m->staff ? 'me' : '' }}">
                            <span class="ms-av">{{ $md::initial($m->sender_name) }}</span>
                            <div class="ms-m-c">
                                <div class="ms-m-meta">
                                    @if ($m->staff)
                                        <i>{{ $md::clock($m->created_at) }} WIB</i><b>{{ $m->sender_id == auth()->id() ? 'Anda' : $m->sender_name }} · Petugas</b>
                                    @else
                                        <b>{{ $m->sender_name }}</b><i>{{ $md::clock($m->created_at) }} WIB</i>
                                    @endif
                                </div>

                                @php
                                    $auto = in_array($m->body, ['Foto', 'Lokasi dibagikan'], true);
                                    $attachment = $m->attachment ?? null;
                                    $hasMedia = $attachment || $m->attachment_path || $m->latitude !== null;
                                @endphp
                                <div class="ms-m-b {{ $hasMedia ? 'media' : '' }}">
                                    @if ($attachment)
                                        <a href="{{ $attachment['url'] }}" target="_blank" rel="noopener">
                                            @if (in_array($attachment['mime'], ['image/jpeg', 'image/png', 'image/webp'], true))
                                                <img class="ms-pic" src="{{ $attachment['url'] }}" alt="{{ $attachment['name'] }}" loading="lazy">
                                            @endif
                                            <span style="display:block;overflow-wrap:anywhere">📎 {{ $attachment['name'] }} · {{ number_format($attachment['size'] / 1024, 0) }} KB</span>
                                        </a>
                                    @elseif ($m->attachment_path)
                                        @php $src = \Illuminate\Support\Facades\Storage::disk('public')->url($m->attachment_path); @endphp
                                        <a href="{{ $src }}" target="_blank" rel="noopener"><img class="ms-pic" src="{{ $src }}" alt="Foto lampiran" loading="lazy"></a>
                                    @endif
                                    @if ($m->latitude !== null)
                                        @php
                                            $la = (float) $m->latitude; $lo = (float) $m->longitude; $delta = 0.004;
                                            $bbox = ($lo - $delta) . ',' . ($la - $delta) . ',' . ($lo + $delta) . ',' . ($la + $delta);
                                        @endphp
                                        <div class="ms-loc">
                                            <iframe loading="lazy" title="Peta lokasi" src="https://www.openstreetmap.org/export/embed.html?bbox={{ $bbox }}&layer=mapnik&marker={{ $la }},{{ $lo }}"></iframe>
                                            <a href="https://www.google.com/maps?q={{ $la }},{{ $lo }}" target="_blank" rel="noopener">
                                                <x-filament::icon icon="heroicon-o-map-pin" /> Buka di Google Maps
                                            </a>
                                        </div>
                                    @endif
                                    @if (! $hasMedia || ! $auto)
                                        <div class="ms-m-text {{ $hasMedia ? 'cap' : '' }}">{{ $m->body }}</div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="ms-foot"
                     x-data="{
                        cam:false, stream:null, shot:null, blob:null, isImage:true, fileName:'', camErr:'', sending:false, locBusy:false, err:'',
                        async openCam() {
                            this.camErr = ''; this.shot = null; this.blob = null; this.isImage = true; this.fileName = ''; this.cam = true;
                            try {
                                this.stream = await navigator.mediaDevices.getUserMedia({ video:{ facingMode:'environment' }, audio:false });
                                this.$nextTick(() => { this.$refs.video.srcObject = this.stream; });
                            } catch (e) {
                                this.camErr = 'Kamera tidak dapat diakses. Izinkan akses kamera di browser (perlu HTTPS).';
                            }
                        },
                        snap() {
                            const v = this.$refs.video; if (!v.videoWidth) return;
                            const r = Math.min(1, 1280 / Math.max(v.videoWidth, v.videoHeight));
                            const c = document.createElement('canvas');
                            c.width = v.videoWidth * r; c.height = v.videoHeight * r;
                            c.getContext('2d').drawImage(v, 0, 0, c.width, c.height);
                            c.toBlob(b => { this.blob = b; this.shot = URL.createObjectURL(b); }, 'image/jpeg', .85);
                        },
                        retake() {
                            this.shot = null; this.blob = null;
                            if (this.stream) this.$refs.video.srcObject = this.stream;
                        },
                        closeCam() {
                            if (this.stream) this.stream.getTracks().forEach(t => t.stop());
                            this.stream = null; this.cam = false; this.shot = null; this.blob = null; this.sending = false;
                        },
                        pick(e) {
                            const f = e.target.files[0]; if (!f) return;
                            if (f.size > 10 * 1024 * 1024) { this.err = 'Lampiran maksimal 10 MB.'; e.target.value = ''; return; }
                            this.isImage = ['image/jpeg','image/png','image/webp'].includes(f.type); this.fileName = f.name;
                            this.blob = f; this.shot = URL.createObjectURL(f); this.camErr = ''; this.cam = true;
                            e.target.value = '';
                        },
                        sendShot() {
                            if (!this.blob) return;
                            const f = this.blob instanceof File ? this.blob : new File([this.blob], 'kamera-' + Date.now() + '.jpg', { type:'image/jpeg' });
                            this.sending = true;
                            this.$wire.upload('photo', f,
                                () => { this.$wire.sendPhoto().then(() => this.closeCam()); },
                                () => { this.sending = false; this.camErr = 'Gagal mengunggah foto. Maksimal 10 MB.'; }
                            );
                        },
                        sendLoc() {
                            this.err = '';
                            if (!navigator.geolocation) { this.err = 'Browser tidak mendukung lokasi.'; return; }
                            this.locBusy = true;
                            navigator.geolocation.getCurrentPosition(
                                p => { this.$wire.sendLocation(p.coords.latitude, p.coords.longitude).then(() => this.locBusy = false); },
                                () => { this.locBusy = false; this.err = 'Lokasi tidak dapat diambil. Izinkan akses lokasi di browser.'; },
                                { enableHighAccuracy:true, timeout:10000 }
                            );
                        }
                     }">
                    <div class="ms-quick">
                        <span>Aksi Cepat</span>
                        @foreach ($quick as $label => $text)
                            <button type="button" wire:click="quick(@js($text))">{{ $label }}</button>
                        @endforeach
                    </div>

                    <div class="ms-err" x-show="err" x-text="err" x-cloak></div>
                    @error('photo')<div class="ms-err">{{ $message }}</div>@enderror
                    @error('draft')<div class="ms-err">{{ $message }}</div>@enderror

                    <form class="ms-comp" wire:submit="send">
                        <div class="ms-tools">
                            <button type="button" class="ms-tool" title="Ambil foto dengan kamera" aria-label="Kamera" x-on:click="openCam()"><x-filament::icon icon="heroicon-o-camera" /></button>
                            <button type="button" class="ms-tool" title="Pilih foto dari galeri" aria-label="Galeri" x-on:click="$refs.gal.click()"><x-filament::icon icon="heroicon-o-photo" /></button>
                            @if ($owner)<button type="button" class="ms-tool" title="Lampirkan dokumen (maks. 10 MB)" aria-label="Lampirkan file" x-on:click="$refs.file.click()"><x-filament::icon icon="heroicon-o-paper-clip" /></button><input type="file" accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.zip" hidden x-ref="file" x-on:change="pick($event)">@endif
                            @if (! $owner)<button type="button" class="ms-tool" title="Kirim lokasi saya" aria-label="Kirim lokasi" x-on:click="sendLoc()" x-bind:disabled="locBusy"><x-filament::icon icon="heroicon-o-map-pin" /></button>@endif
                            <input type="file" accept="image/jpeg,image/png,image/webp" hidden x-ref="gal" x-on:change="pick($event)">
                        </div>
                        <textarea rows="1" wire:model="draft" aria-label="Balasan Operator" maxlength="2000" placeholder="Tulis balasan untuk {{ $head->name }}…"
                                  x-on:keydown.enter="if (!$event.shiftKey) { $event.preventDefault(); $wire.send(); }"></textarea>
                        <button type="submit" class="ms-send" wire:loading.attr="disabled" wire:target="send">
                            Kirim <x-filament::icon icon="heroicon-o-paper-airplane" />
                        </button>
                    </form>

                    {{-- Modal kamera / pratinjau foto --}}
                    <template x-teleport="body">
                        <div class="msc-back" x-show="cam" x-cloak x-on:keydown.escape.window="closeCam()">
                            <div class="msc">
                                <h4 x-text="shot ? (isImage ? 'Kirim foto ini?' : 'Kirim file ini?') : 'Ambil foto'"></h4>
                                <div class="msc-view">
                                    <video x-ref="video" autoplay playsinline muted x-show="!shot && !camErr"></video>
                                    <img x-bind:src="shot" x-show="shot &amp;&amp; isImage" alt="Pratinjau foto"><div x-show="shot &amp;&amp; !isImage" style="padding:2rem;overflow-wrap:anywhere" x-text="fileName"></div>
                                    <div class="msc-err" x-show="camErr" x-text="camErr"></div>
                                </div>
                                <div class="msc-act">
                                    <button type="button" class="gh" x-on:click="closeCam()" x-bind:disabled="sending">Batal</button>
                                    <button type="button" class="gh" x-show="shot && stream" x-on:click="retake()" x-bind:disabled="sending">Ulangi</button>
                                    <button type="button" class="pri" x-show="!shot && !camErr" x-on:click="snap()">Ambil Foto</button>
                                    <button type="button" class="pri" x-show="shot" x-on:click="sendShot()" x-bind:disabled="sending" x-text="sending ? 'Mengirim…' : 'Kirim'"></button>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            @else
                <div class="ms-empty">Belum ada percakapan. Pesan dari Penerima, Donatur, dan petugas akan muncul di sini.</div>
            @endif
        </div>

        {{-- Panel info permintaan (tersembunyi; muncul saat header profil diklik) --}}
        @if ($head)
            <aside class="ms-info" x-show="info" x-cloak x-transition.opacity>
                <button type="button" class="ms-info-x" aria-label="Tutup detail" x-on:click="info = false">
                    <x-filament::icon icon="heroicon-o-x-mark" />
                </button>
                <span class="big">{{ $md::initial($head->name) }}</span>
                <h3>{{ $head->name }}</h3>
                <span class="ms-code">{{ $head->label }}</span>
                <div class="ms-kv">
                    <div><small>{{ $owner ? 'Ruang akun' : 'Status Permintaan' }}</small><p>{{ $hl }}</p></div>
                    <div><small>Nomor Telepon</small><p>{{ $head->contact_phone ?: '—' }}</p></div>
                    <div><small>{{ $owner ? 'Alamat domisili' : 'Alamat Pengantaran' }}</small><p>{{ $head->delivery_address ?: 'Belum diisi' }}</p></div>
                    <div><small>Total Pesan</small><p>{{ count($messages) }} pesan</p></div>
                </div>
            </aside>
        @endif
    </div>
    </div>
</x-filament-panels::page>
