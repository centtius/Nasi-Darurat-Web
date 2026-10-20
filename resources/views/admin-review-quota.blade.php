<x-filament-panels::page>
    @include('admin-review-styles')
    @php $c = $this->vm(); @endphp

    <div class="rv">
        <a href="{{ $this->dashboardUrl() }}" class="rv-back">← Kembali ke Dashboard</a>

        @if (! $c)
            <div class="rv-ok">Tidak ada akun yang mencapai batas kuota bulan ini.</div>
        @else
            <div class="rv-queue">
                <span>@if ($c['index']) Kasus {{ $c['index'] }} dari {{ $c['count'] }} @else Akun ini tidak lagi mencapai batas kuota @endif</span>
                <span>
                    @if ($c['prev']) <a href="{{ $this->urlFor($c['prev']) }}">← Sebelumnya</a> @endif
                    @if ($c['next']) <a href="{{ $this->urlFor($c['next']) }}">Berikutnya →</a> @endif
                </span>
            </div>

            @if ($c['special'])
                <span class="rv-pill yellow">⚠ PERLU TINJAUAN KHUSUS</span>
            @endif

            <div class="rv-banner yellow">
                <x-filament::icon icon="heroicon-o-bolt" class="rv-banner-icon" />
                <div class="rv-banner-body">
                    <div class="rv-banner-head">
                        <div>
                            <h3>Batas Permintaan Bulanan {{ $c['over'] > 0 ? 'Terlampaui' : 'Tercapai' }}</h3>
                            <div class="rv-sub"><strong>{{ $c['name'] }}</strong> · ID: {{ $c['code'] }} · NIK: {{ $c['nik'] }}</div>
                        </div>
                        <div class="rv-stat"><b>● {{ $c['total'] }} dari {{ $c['limit'] }} permintaan</b><span>{{ $c['pct'] }}% dari Kuota Standar</span></div>
                    </div>
                    <div class="rv-bar"><span class="blue" style="width:{{ $c['blue'] }}%"></span><span class="red" style="width:{{ $c['red'] }}%"></span></div>
                    <div class="rv-bar-legend">
                        <span>Batas Normal: {{ $c['limit'] }} Alokasi Bantuan / Bulan</span>
                        @if ($c['over'] > 0)<span class="red">Kelebihan: +{{ $c['over'] }} Pengajuan Tambahan</span>@endif
                    </div>
                    @if ($c['target'])
                        <span class="rv-strip">! Pengajuan ke-{{ $c['target']['nth'] }} diajukan pada {{ $c['target']['date'] }} ({{ $c['target']['type'] }})</span>
                    @endif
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
                <div class="rv-ch" style="background:#fff;border-bottom:1px solid #f0ece3">
                    <div>
                        <h4>Daftar Permintaan Bulan Ini ({{ $c['month'] }})</h4>
                        <div class="sub">Log permintaan bantuan secara kronologis.</div>
                    </div>
                    <span class="rv-tag tone-gray">Total {{ count($c['rows']) }} Pengajuan @if ($c['waiting'])<span style="color:#7a6500">({{ $c['waiting'] }} Menunggu Keputusan)</span>@endif</span>
                </div>
                <div class="rv-table-wrap">
                    <table class="rv-table">
                        <thead><tr><th>Tanggal &amp; Waktu</th><th>Jenis Bantuan</th><th>Status</th><th>Alamat Pengiriman</th><th>Rincian</th></tr></thead>
                        <tbody>
                        @forelse ($c['rows'] as $r)
                            <tr class="{{ $r['target'] ? 'hl' : '' }}">
                                <td><div class="t1">{{ $r['date'] }}</div><div class="t2">{{ $r['time'] }}</div></td>
                                <td><div class="t1">{{ $r['type'] }}</div><div class="t2">{{ $r['text'] }}</div></td>
                                <td><span class="rv-tag tone-{{ $r['tone'] }}">{{ $r['status'] }}</span></td>
                                <td>{{ $r['address'] }}</td>
                                <td><a href="{{ $r['url'] }}" class="rv-link">Detail Kasus</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" style="text-align:center;color:#666">Belum ada permintaan bulan ini.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="rv-panel">
                <h3>Keputusan Pengecualian Kuota (Admin Decision)</h3>
                <p class="sub">
                    @if ($c['target'])
                        Tentukan persetujuan dispensasi bantuan ke-{{ $c['target']['nth'] }} dan masukkan pertimbangan logis untuk pencatatan audit integritas.
                    @else
                        Tidak ada pengajuan tambahan yang menunggu keputusan untuk akun ini.
                    @endif
                </p>

                <label style="font-size:.82rem;font-weight:600">Catatan Justifikasi Super Admin</label>
                <div class="rv-chips">
                    <span>Templat Cepat:</span>
                    @foreach (['+ Bencana Susulan Terkonfirmasi', '+ Tanggungan Balita/Lansia Tambahan', '+ Tolak: Kuota Masih Mencukupi'] as $i => $label)
                        <button type="button" class="rv-chip {{ $i === 2 ? 'red' : '' }}" wire:click="addTemplate({{ $i }})">{{ $label }}</button>
                    @endforeach
                </div>
                <textarea class="rv-textarea" wire:model="note"
                          placeholder="Contoh: Menyetujui dispensasi darurat ke-{{ $c['used'] + 1 }} karena rumah pemohon kembali tergenang banjir..."></textarea>

                <div class="rv-actions">
                    <button type="button" class="rv-btn danger" wire:click="decide('rejected')" {{ $c['target'] ? '' : 'disabled' }}
                            wire:confirm="Tolak permintaan tambahan ini? Pengajuan akan berstatus ditolak.">
                        <x-filament::icon icon="heroicon-o-x-mark" style="width:18px" /> Tolak Permintaan Tambahan
                    </button>
                    <button type="button" class="rv-btn primary" wire:click="decide('approved')" {{ $c['target'] ? '' : 'disabled' }}
                            wire:confirm="Setujui pengecualian kuota bulan ini untuk pengajuan tersebut?">
                        <x-filament::icon icon="heroicon-o-check-badge" style="width:18px" /> Setujui Pengecualian
                    </button>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>