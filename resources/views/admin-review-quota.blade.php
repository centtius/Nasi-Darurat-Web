<x-filament-panels::page>
    @include('admin-review-styles')
    @php $c = $this->vm(); @endphp

    <div class="rv" wire:poll.5s>
        <div class="rv-top">
            <a href="{{ $this->dashboardUrl() }}" class="rv-backbtn">
<<<<<<< HEAD
                <x-filament::icon icon="heroicon-o-arrow-left" style="width:18px" /> Kembali ke Manajemen Penyaluran
=======
                <x-filament::icon icon="heroicon-o-arrow-left" style="width:18px" /> Kembali ke Dashboard
>>>>>>> 6f5c84187d23252e4a77f05a7c3861f570d5ca2e
            </a>
            @if ($c)
                <div class="rv-nav">
                    <span>{{ $c['index'] ? "Kasus {$c['index']} dari {$c['count']}" : 'Tidak lagi mencapai batas' }}</span>
                    @if ($c['prev']) <a href="{{ $this->urlFor($c['prev']) }}" class="rv-navbtn" title="Sebelumnya">‹</a> @endif
                    @if ($c['next']) <a href="{{ $this->urlFor($c['next']) }}" class="rv-navbtn" title="Berikutnya">›</a> @endif
                </div>
            @endif
        </div>

        <div class="rv-head">
            <h1>Tinjau Batas Kuota Permintaan Bulanan</h1>
            <p>Evaluasi permohonan bantuan darurat tambahan yang melebihi batas maksimal alokasi bulanan.</p>
        </div>

        @if (! $c)
            <div class="rv-ok">Tidak ada akun yang mencapai batas kuota bulan ini.</div>
        @else
            <div class="rv-banner red">
                <x-filament::icon icon="heroicon-o-bolt" class="rv-banner-icon" />
                <div class="rv-banner-body">
                    <div class="rv-banner-head">
                        <div>
                            @if ($c['special'])<span class="rv-pill red">Perlu tinjauan khusus</span>@endif
                            <h3>{{ $c['name'] }}</h3>
                            <div class="rv-sub">{{ $c['code'] }} · NIK {{ $c['nik'] }}</div>
                        </div>
                        <div class="rv-stat"><b>{{ $c['total'] }} dari {{ $c['limit'] }} permintaan</b></div>
                    </div>
                    <div class="rv-bar"><span class="blue" style="width:{{ $c['blue'] }}%"></span><span class="red" style="width:{{ $c['red'] }}%"></span></div>
                    <div class="rv-bar-legend">
                        <span>Batas normal {{ $c['limit'] }}/bulan</span>
                        @if ($c['over'] > 0)<span class="red">+{{ $c['over'] }} pengajuan tambahan</span>@endif
                    </div>
                </div>
            </div>

            <div class="rv-grid-4">
                @foreach ($c['cards'] as $card)
                    <div class="rv-card pad rv-mini">
                        <div class="lbl">{{ $card['label'] }}</div>
                        <div class="val {{ $card['big'] ? '' : 'small' }}">{{ $card['value'] }}</div>
                        @if (! empty($card['sub']))<div class="hint">{{ $card['sub'] }}</div>@endif
                    </div>
                @endforeach
            </div>

            <div class="rv-card">
                <div class="rv-ch">
                    <h4>Permintaan {{ $c['month'] }}</h4>
                    <span class="rv-tag tone-gray">{{ count($c['rows']) }} pengajuan @if ($c['waiting']) · {{ $c['waiting'] }} menunggu @endif</span>
                </div>
                <div class="rv-table-wrap">
                    <table class="rv-table">
                        <thead><tr><th>Tanggal</th><th>Jenis Bantuan</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                        @forelse ($c['rows'] as $r)
                            <tr class="{{ $r['target'] ? 'hl' : '' }}">
                                <td><div class="t1">{{ $r['date'] }}</div><div class="t2">{{ $r['time'] }}</div></td>
                                <td><div class="t1">{{ $r['type'] }}</div><div class="t2">{{ \Illuminate\Support\Str::limit($r['text'], 45) }}</div></td>
                                <td><span class="rv-tag tone-{{ $r['tone'] }}">{{ $r['status'] }}</span></td>
                                <td style="text-align:right"><a href="{{ $r['url'] }}" class="rv-link">Lihat →</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" style="text-align:center;color:#666">Belum ada permintaan bulan ini.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="rv-panel">
                <h3>Keputusan</h3>
                <p class="sub">
                    @if ($c['target'])
                        Pengajuan ke-{{ $c['target']['nth'] }} ({{ $c['target']['type'] }}, {{ $c['target']['date'] }}) menunggu keputusan Anda.
                    @else
                        Tidak ada pengajuan tambahan yang menunggu keputusan.
                    @endif
                </p>

                @if ($c['target'])
                    <div class="rv-card pad" style="margin-bottom:16px">
                        <h4>Kebutuhan dan urgensi pengajuan</h4>
                        <p><strong>Kebutuhan:</strong> {{ $c['target']['need'] }}</p>
                        <p><strong>Alasan penerima:</strong> {{ $c['target']['reason'] ?: 'Belum ada alasan.' }}</p>
                        <p class="sub">Setujui jika kebutuhan mendesak sudah diverifikasi. Tolak jika tidak mendesak. Catat alasan keputusan; persetujuan hanya berlaku untuk pengajuan ini.</p>
                    </div>
                @endif
                <div class="rv-chips">
                    @foreach (['+ Bencana susulan', '+ Tanggungan tambahan', '+ Tolak: kuota cukup'] as $i => $label)
                        <button type="button" class="rv-chip {{ $i === 2 ? 'red' : '' }}" wire:click="addTemplate({{ $i }})">{{ $label }}</button>
                    @endforeach
                </div>
                <textarea class="rv-textarea" wire:model="note" placeholder="Catatan alasan keputusan (untuk audit)…"></textarea>

                @error('note') <p class="rv-error" role="alert">{{ $message }}</p> @enderror
                <div class="rv-actions">
                    <button type="button" class="rv-btn danger" wire:click="decide('rejected')" {{ $c['target'] ? '' : 'disabled' }}
                            wire:confirm="Tolak permintaan tambahan ini?">
                        <x-filament::icon icon="heroicon-o-x-mark" style="width:18px" /> Tolak
                    </button>
                    <button type="button" class="rv-btn primary" wire:click="decide('approved')" {{ $c['target'] ? '' : 'disabled' }}
                            wire:confirm="Setujui pengecualian kuota untuk pengajuan ini?">
                        <x-filament::icon icon="heroicon-o-check-badge" style="width:18px" /> Setujui Bantuan Mendesak
                    </button>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>