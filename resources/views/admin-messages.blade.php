<x-filament-panels::page>
    @php
        $md = \App\Filament\Pages\ManageMessages::class;
        $quick = ['+ Konfirmasi Titik Serah' => 'Mohon konfirmasi titik serah paket di lokasi Anda.', '+ Hubungi Ranger' => 'Kami hubungkan Anda dengan ranger lapangan terdekat.', '+ Permintaan Tambahan' => 'Apakah ada kebutuhan tambahan yang perlu kami siapkan?'];
        $tone = ['warn' => '#f5e26b', 'info' => '#cfe8fb', 'ok' => '#c9f1d5', 'bad' => '#fde2e2', 'gray' => '#ece7dc'];
        $toneInk = ['warn' => '#5a4a00', 'info' => '#00506f', 'ok' => '#0a6b35', 'bad' => '#b42318', 'gray' => '#4a4f4c'];
    @endphp

    <style>
        .ms { --blue:#00668f; --ink:#1a1f1c; --mut:#6b6f6c; display:grid; grid-template-columns:minmax(280px,340px) minmax(0,1fr); gap:1.25rem; height:calc(100dvh - 11rem); min-height:520px; }
        .ms svg { width:1.15rem; height:1.15rem; flex:none; }
        .ms-list, .ms-chat { background:#fff; border-radius:16px; box-shadow:0 1px 3px rgba(0,0,0,.06); min-height:0; display:flex; flex-direction:column; overflow:hidden; }

        /* daftar kanal */
        .ms-list-h { padding:1rem 1rem .6rem; }
        .ms-search { position:relative; }
        .ms-search svg { position:absolute; left:.8rem; top:50%; transform:translateY(-50%); color:var(--mut); }
        .ms-search input { width:100%; height:2.5rem; border:1px solid transparent; background:#f4f1ea; border-radius:10px; padding:0 .9rem 0 2.4rem; font-size:.85rem; font-weight:500; outline:none; }
        .ms-search input:focus { border-color:var(--blue); background:#fff; }
        .ms-tabs { display:flex; gap:.5rem; margin-top:.75rem; flex-wrap:wrap; }
        .ms-tab { border:0; cursor:pointer; background:#f4f1ea; color:#3a3f3c; border-radius:999px; padding:.4rem .85rem; font-size:.72rem; font-weight:700; }
        .ms-tab.on { background:var(--blue); color:#fff; }
        .ms-items { overflow-y:auto; padding:.4rem .6rem .8rem; flex:1; }
        .ms-item { display:flex; gap:.75rem; width:100%; text-align:left; border:0; background:transparent; cursor:pointer; padding:.8rem .7rem; border-radius:12px; }
        .ms-item:hover { background:#faf8f2; }
        .ms-item.on { background:#f1ede6; }
        .ms-av { width:2.5rem; height:2.5rem; border-radius:12px; display:grid; place-items:center; font-weight:700; font-size:1rem; flex:none; background:#ece7dc; color:#3a3f3c; }
        .ms-item.on .ms-av { background:#f5e26b; color:#5a4a00; }
        .ms-body { min-width:0; flex:1; }
        .ms-row { display:flex; justify-content:space-between; align-items:center; gap:.5rem; }
        .ms-nm { font-weight:700; font-size:.84rem; letter-spacing:-.01em; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; color:var(--ink); }
        .ms-tm { font-size:.7rem; color:var(--mut); font-family:ui-monospace,SFMono-Regular,Menlo,monospace; flex:none; }
        .ms-tag { display:inline-block; margin-top:.3rem; border-radius:4px; padding:.12rem .45rem; font-size:.66rem; font-weight:700; }
        .ms-pv { margin-top:.3rem; font-size:.78rem; color:#4a4f4c; line-height:1.4; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; }
        .ms-badge { background:#f5e26b; color:#5a4a00; border-radius:99px; min-width:1.3rem; height:1.3rem; display:grid; place-items:center; font-size:.7rem; font-weight:800; padding:0 .3rem; }
        .ms-none { padding:2rem 1rem; text-align:center; color:var(--mut); font-size:.85rem; }

        /* percakapan */
        .ms-head { padding:.9rem 1.25rem; border-bottom:1px solid #ece7dc; display:flex; align-items:center; gap:.75rem; }
        .ms-head .ms-av { background:#f5e26b; color:#5a4a00; }
        .ms-head b { display:block; font-size:.98rem; font-weight:800; letter-spacing:-.015em; }
        .ms-head span { font-size:.74rem; color:var(--mut); }
        .ms-msgs { flex:1; overflow-y:auto; padding:1rem 1.4rem; display:flex; flex-direction:column; gap:.9rem; background:#fdfbf6; }
        .ms-day { align-self:center; background:#f1ede6; border-radius:999px; padding:.3rem .9rem; font-size:.72rem; font-weight:700; color:#3a3f3c; }
        .ms-m { max-width:min(560px,82%); }
        .ms-m-meta { font-size:.72rem; color:#3a3f3c; margin-bottom:.3rem; display:flex; gap:.6rem; align-items:baseline; }
        .ms-m-meta b { font-weight:700; }
        .ms-m-meta i { font-style:normal; font-family:ui-monospace,SFMono-Regular,Menlo,monospace; font-weight:700; color:#3a3f3c; }
        .ms-m-b { background:#f1ede6; border-radius:4px 14px 14px 14px; padding:.8rem 1rem; font-size:.9rem; line-height:1.55; color:var(--ink); white-space:pre-wrap; word-break:break-word; }
        .ms-m.me { align-self:flex-end; }
        .ms-m.me .ms-m-meta { justify-content:flex-end; }
        .ms-m.me .ms-m-meta b { color:var(--blue); }
        .ms-m.me .ms-m-b { background:var(--blue); color:#fff; border-radius:14px 4px 14px 14px; }

        .ms-comp { border-top:1px solid #ece7dc; padding:.8rem 1rem; display:flex; gap:.75rem; align-items:flex-end; background:#fff; }
        .ms-comp textarea { flex:1; resize:none; border:1px solid transparent; background:#f4f1ea; border-radius:12px; padding:.7rem .9rem; font-size:.88rem; font-family:inherit; line-height:1.4; min-height:2.9rem; max-height:7rem; outline:none; }
        .ms-comp textarea:focus { border-color:var(--blue); background:#fff; }
        .ms-send { border:0; cursor:pointer; background:var(--blue); color:#fff; border-radius:10px; height:2.9rem; padding:0 1.3rem; font-weight:700; font-size:.9rem; display:flex; align-items:center; gap:.5rem; }
        .ms-send:hover { background:#00557a; }
        .ms-quick { background:#f4f1ea; padding:.65rem 1rem; display:flex; gap:.5rem; align-items:center; flex-wrap:wrap; }
        .ms-quick span { font-size:.72rem; font-weight:700; color:#3a3f3c; margin-right:.25rem; }
        .ms-quick button { border:0; background:#fff; cursor:pointer; border-radius:6px; padding:.35rem .7rem; font-size:.72rem; font-weight:700; color:var(--ink); box-shadow:0 1px 2px rgba(0,0,0,.06); }
        .ms-quick button:hover { background:#fdfbf6; }
        .ms-empty { margin:auto; text-align:center; color:var(--mut); font-size:.9rem; padding:2rem; }

        @media (max-width:900px) { .ms { grid-template-columns:1fr; height:auto; } .ms-list { max-height:320px; } .ms-chat { height:70dvh; } }
    </style>

    <div class="ms">
        {{-- Daftar kanal --}}
        <div class="ms-list">
            <div class="ms-list-h">
                <div class="ms-search">
                    <x-filament::icon icon="heroicon-o-magnifying-glass" />
                    <input type="text" placeholder="Cari penerima, alamat, atau pesan…" wire:model.live.debounce.400ms="search">
                </div>
                <div class="ms-tabs">
                    <button type="button" class="ms-tab {{ $tab === '' ? 'on' : '' }}" wire:click="$set('tab','')">Semua</button>
                    <button type="button" class="ms-tab {{ $tab === 'perlu' ? 'on' : '' }}" wire:click="$set('tab','perlu')">Perlu Balasan</button>
                    <button type="button" class="ms-tab {{ $tab === 'dibalas' ? 'on' : '' }}" wire:click="$set('tab','dibalas')">Sudah Dibalas</button>
                </div>
            </div>

            <div class="ms-items" wire:poll.15s>
                @forelse ($threads as $t)
                    @php [$tl, $tc] = $md::statusTag($t->status); @endphp
                    <button type="button" wire:key="th-{{ $t->id }}" wire:click="selectThread({{ $t->id }})" class="ms-item {{ $t->id === $active ? 'on' : '' }}">
                        <span class="ms-av">{{ $md::initial($t->name) }}</span>
                        <span class="ms-body">
                            <span class="ms-row">
                                <span class="ms-nm">{{ $t->name }}</span>
                                <span class="ms-tm">{{ $md::ago($t->last_at) }}</span>
                            </span>
                            <span class="ms-row">
                                <span class="ms-tag" style="background:{{ $tone[$tc] }};color:{{ $toneInk[$tc] }}">{{ $tl }}</span>
                                @if ($t->waiting > 0)<span class="ms-badge">{{ $t->waiting }}</span>@endif
                            </span>
                            <span class="ms-pv">{{ $t->last_sender == $t->user_id ? '' : 'Anda: ' }}{{ $t->body }}</span>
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
                <div class="ms-head">
                    <span class="ms-av">{{ $md::initial($head->name) }}</span>
                    <div>
                        <b>{{ $head->name }}</b>
                        <span>{{ $md::code($head->id) }} · {{ $head->delivery_address ?: 'Alamat belum diisi' }}</span>
                    </div>
                </div>

                <div class="ms-msgs" wire:key="msgs-{{ $active }}-{{ count($messages) }}" wire:poll.10s
                     x-data x-init="$nextTick(() => $el.scrollTop = $el.scrollHeight)">
                    @php $lastDay = null; @endphp
                    @foreach ($messages as $m)
                        @php $d = \Illuminate\Support\Carbon::parse($m->created_at)->toDateString(); @endphp
                        @if ($d !== $lastDay)
                            <div class="ms-day">{{ $md::day($m->created_at) }}</div>
                            @php $lastDay = $d; @endphp
                        @endif
                        <div class="ms-m {{ $m->staff ? 'me' : '' }}">
                            <div class="ms-m-meta">
                                @if ($m->staff)
                                    <i>{{ $md::clock($m->created_at) }} WIB</i><b>{{ $m->sender_id == auth()->id() ? 'Anda' : $m->sender_name }} (Petugas)</b>
                                @else
                                    <b>{{ $m->sender_name }}</b><i>{{ $md::clock($m->created_at) }} WIB</i>
                                @endif
                            </div>
                            <div class="ms-m-b">{{ $m->body }}</div>
                        </div>
                    @endforeach
                </div>

                <form class="ms-comp" wire:submit="send">
                    <textarea rows="1" wire:model="draft" placeholder="Tulis instruksi taktis atau respons darurat untuk {{ $head->name }}…"
                              x-on:keydown.enter="if (!$event.shiftKey) { $event.preventDefault(); $wire.send(); }"></textarea>
                    <button type="submit" class="ms-send" wire:loading.attr="disabled" wire:target="send">
                        Kirim <x-filament::icon icon="heroicon-o-paper-airplane" />
                    </button>
                </form>
                <div class="ms-quick">
                    <span>Aksi Cepat:</span>
                    @foreach ($quick as $label => $text)
                        <button type="button" wire:click="quick(@js($text))">{{ $label }}</button>
                    @endforeach
                </div>
            @else
                <div class="ms-empty">Belum ada percakapan. Pesan akan muncul di sini setelah penerima atau petugas mengirim pesan.</div>
            @endif
        </div>
    </div>
</x-filament-panels::page>