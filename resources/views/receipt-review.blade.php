<x-filament-panels::page>
    @include('admin-detail-styles')
    @php
        $receipt = $receipts->first();
        $state = $receipt->status ?? 'empty';
        $labels = ['empty' => 'Belum dikirim', 'pending' => 'Perlu diperiksa', 'accepted' => 'Diterima', 'needs_revision' => 'Perlu perbaikan'];
        $date = fn ($value) => \Carbon\CarbonImmutable::parse($value, 'UTC')->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i').' WIB';
    @endphp
    <style>
        .fi-main:has(.nd-receipt) .fi-header .fi-btn { border-radius:999px; padding:.65rem 1.15rem; color:#00668f; }
        .nd-receipt { --blue:#00668f; --muted:#586760; --line:#ebe9e1; --gap:clamp(18px,2vw,28px); container-type:inline-size; color:#172620; }
        .nd-receipt .proof-card { min-width:0; background:white; border:1px solid var(--line); border-radius:20px; padding:var(--gap); box-shadow:0 2px 3px #1a1f1c04,0 8px 22px -12px #1a1f1c1c; }
        .nd-receipt .proof-top { display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap; margin-bottom:20px; }
        .nd-receipt h2 { font-size:1.05rem; font-weight:700; line-height:1.4; display:flex; align-items:center; gap:10px; letter-spacing:-.02em; }
        .nd-receipt svg:not(.parcel-art) { height:20px; width:20px; flex:none; }
        .nd-receipt h2 svg { color:var(--blue); }
        .nd-receipt .proof-tag { display:inline-flex; align-items:center; gap:7px; font-size:.77rem; line-height:1.4; font-weight:650; background:#fff3c2; color:#795200; border-radius:40px; padding:6px 11px; }
        .nd-receipt .proof-tag::before { content:''; width:7px; height:7px; border-radius:50%; background:#e8ad13; }
        .nd-receipt .accepted { background:#def7e9; color:#146344; }
        .nd-receipt .needs_revision { background:#ffe9de; color:#983d17; }
        .nd-receipt :is(.accepted,.needs_revision)::before { background:currentColor; }
        .nd-receipt .proof-empty, .nd-receipt .proof-photo { border-radius:15px; display:flex; align-items:center; justify-content:center; min-height:clamp(300px,35vw,405px); background:#f0faff; }
        .nd-receipt .proof-empty { flex-direction:column; text-align:center; padding:30px 18px; background:radial-gradient(ellipse at 50% 44%,#fff 0%,#f2fbfe 62%,#e8f7fc 100%); }
        .nd-receipt .parcel-art { width:min(232px,95%); height:auto; }
        .nd-receipt h3 { margin:14px 0 6px; font-size:1.16rem; font-weight:750; color:#143549; letter-spacing:-.025em; }
        .nd-receipt p { font-size:.9rem; line-height:1.6; color:var(--muted); }
        .nd-receipt .proof-empty p { max-width:33ch; }
        .nd-receipt .proof-photo { overflow:hidden; background:#f6f5f0; cursor:zoom-in; }
        .nd-receipt .proof-photo img { max-width:100%; max-height:55vh; object-fit:contain; }
        .nd-receipt .proof-caption { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; font-size:.85rem; color:var(--muted); margin-top:16px; gap:10px; }
        .nd-receipt a { color:var(--blue); font-weight:650; }
        .nd-receipt .proof-link { display:inline-flex; align-items:center; justify-content:center; gap:8px; }
        .nd-receipt .proof-link:hover { text-decoration:underline; }
        .nd-receipt .proof-btn { display:flex; justify-content:center; align-items:center; gap:8px; min-height:44px; width:100%; padding:10px 16px; font-size:.875rem; font-weight:650; border:1px solid #c9e5ef; border-radius:999px; background:#eef9fd; color:var(--blue); cursor:pointer; }
        .nd-receipt .proof-btn:hover { background:#dff3fc; }
        .nd-receipt .proof-primary { color:#fff; background:var(--blue); border-color:var(--blue); }
        .nd-receipt .proof-primary:hover { background:#00526e; }
        .nd-receipt .proof-review { margin-top:var(--gap); border-top:1px solid var(--line); padding-top:20px; }
        .nd-receipt .proof-review label { font-weight:650; font-size:.9rem; }
        .nd-receipt textarea { background:#fcfbf7; border:1px solid #dcded8; padding:12px; width:100%; border-radius:12px; display:block; margin:9px 0; font:inherit; font-size:.9rem; }
        .nd-receipt .proof-actions { display:flex; gap:12px; margin-top:14px; }
        .nd-receipt :is(a,button,textarea,summary):focus-visible { outline:3px solid #45c2ed; outline-offset:3px; }
        .nd-receipt .proof-note { white-space:pre-wrap; overflow-wrap:anywhere; margin-top:.6rem; }
        .nd-receipt .proof-review [role=alert] { color:#a52921; }
        .nd-receipt details { margin-top:var(--gap); }
        .nd-receipt summary { font-weight:650; cursor:pointer; }
        .nd-receipt details li { border-top:1px solid var(--line); padding-top:15px; margin-top:15px; }
        @container (max-width:720px) { .nd-receipt .proof-actions { flex-direction:column; } .nd-receipt .proof-empty { min-height:250px; } .nd-receipt .parcel-art { width:174px; } }
    </style>

    <div class="nd-receipt">
        <section class="proof-card" aria-labelledby="receipt-heading">
            <div class="proof-top">
                <h2 id="receipt-heading"><x-heroicon-o-photo /> Foto penerimaan</h2>
                <span class="proof-tag {{ $state }}">{{ $labels[$state] }}</span>
            </div>
            @if ($receipt)
                @php $photo = route('admin.receipts.photo', $receipt->id); @endphp
                <a class="proof-photo" href="{{ $photo }}" target="_blank" rel="noopener">
                    <img src="{{ $photo }}" alt="Foto bukti penerimaan bantuan">
                </a>
                <div class="proof-caption">
                    <span>{{ $date($receipt->submitted_at) }}</span>
                    <a class="proof-link" href="{{ $photo }}" target="_blank" rel="noopener"><x-heroicon-o-arrows-pointing-out /> Perbesar foto</a>
                </div>
            @else
                <div class="proof-empty">
                    <svg class="parcel-art" viewBox="0 0 250 158" aria-hidden="true" fill="none">
                        <path fill="#d6f3ff" d="M42 92C26 62 67 16 119 12s98 28 95 71-54 62-102 60-57-26-70-51Z"/>
                        <ellipse cx="125" cy="138" rx="92" ry="7" fill="#b4e4f5"/>
                        <g transform="rotate(-9 91 83)">
                            <rect x="43" y="36" width="102" height="96" rx="12" fill="#80cee9"/>
                            <rect x="43" y="32" width="102" height="96" rx="12" fill="#fff"/>
                            <rect x="51" y="40" width="86" height="69" rx="6" fill="#7bddf9"/>
                            <circle cx="72" cy="57" r="9" fill="#fff2aa"/>
                            <path d="M51 91 77 71Q81 68 85 71L107 94 137 78V103Q137 109 131 109H57Q51 109 51 103Z" fill="#1faccb"/>
                            <path d="M76 109 108 74Q113 69 117 73L137 92V103Q137 109 131 109Z" fill="#00759a"/>
                        </g>
                        <path d="M103 74 148 54Q152 52 157 54L201 74V123Q201 127 196 129L156 144Q152 146 147 144L108 129Q103 127 103 123Z" fill="#f9b72b"/>
                        <path d="m103 74 49 18v53l-44-16q-5-2-5-6Z" fill="#ffda5d"/>
                        <path d="m103 74 45-20q4-2 9 0l44 20-49 18Z" fill="#ffed9c"/>
                        <path d="m123 65 13-6 47 19v20l-7-1-6 6V84Z" fill="#fffaf0"/>
                        <path d="M114 111 136 119M114 117 128 122" stroke="#b87800" stroke-width="3" stroke-linecap="round"/>
                        <circle cx="193" cy="119" r="24" fill="white"/>
                        <circle cx="193" cy="119" r="20" fill="#00668f"/>
                        <path d="m181 114 5-1 3-4h8l3 4 5 1v13h-24Z" fill="white"/>
                        <circle cx="193" cy="120" r="5" fill="#00668f" stroke="#92dff6" stroke-width="2"/>
                        <path d="M184 15v18m-9-9h18M23 89v12m-6-6h12" stroke="#0097c5" stroke-width="4" stroke-linecap="round"/>
                        <circle cx="43" cy="29" r="5" fill="#ffcb32"/><circle cx="221" cy="63" r="4" fill="#ffd54c"/>
                    </svg>
                    <h3>Belum ada foto penerimaan</h3>
                    <p>Foto akan muncul di sini setelah penerima mengirimkannya lewat aplikasi.</p>
                </div>
            @endif
            @if ($state === 'pending')
                <form class="proof-review" method="post" action="{{ route('admin.receipts.review', [$distribution, $receipt->id]) }}">
                    @csrf
                    <label for="review-note">Catatan pemeriksaan</label>
                    <textarea name="note" id="review-note" rows="3" maxlength="1000" placeholder="Wajib diisi jika meminta perbaikan">{{ old('note') }}</textarea>
                    @foreach ($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
                    <div class="proof-actions">
                        <button class="proof-btn proof-primary" name="decision" value="accepted"><x-heroicon-o-check /> Terima bukti</button>
                        <button class="proof-btn" name="decision" value="needs_revision"><x-heroicon-o-arrow-path /> Minta perbaikan</button>
                    </div>
                </form>
            @elseif ($receipt && ($receipt->reviewed_at || $receipt->review_note))
                <div class="proof-review">
                    <strong>Hasil pemeriksaan</strong>
                    @if ($receipt->reviewed_at)<p>{{ $date($receipt->reviewed_at) }}</p>@endif
                    @if ($receipt->review_note)<p class="proof-note">{{ $receipt->review_note }}</p>@endif
                </div>
            @endif
        </section>
        @if ($receipts->count() > 1)
            <details class="proof-card">
                <summary>Foto sebelumnya ({{ $receipts->count() - 1 }})</summary>
                <ul>
                    @foreach ($receipts->skip(1) as $previous)
                        <li>
                            <div class="proof-caption">
                                <a class="proof-link" href="{{ route('admin.receipts.photo', $previous->id) }}" target="_blank" rel="noopener"><x-heroicon-o-photo /> {{ $date($previous->submitted_at) }}</a>
                                <span class="proof-tag {{ $previous->status }}">{{ $labels[$previous->status] }}</span>
                            </div>
                            @if ($previous->review_note)<p class="proof-note">{{ $previous->review_note }}</p>@endif
                        </li>
                    @endforeach
                </ul>
            </details>
        @endif
    </div>
</x-filament-panels::page>
