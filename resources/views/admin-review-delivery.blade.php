<x-filament-panels::page>
    @include('admin-review-styles')
    @php $c = $this->vm(); @endphp

    <div class="rv">
        <a href="{{ $this->dashboardUrl() }}" class="rv-back">← Kembali ke Dashboard</a>

        @if (! $c)
            <div class="rv-ok">Tidak ada pengiriman yang tertunda saat ini.</div>
        @else
            <div class="rv-queue">
                <span>
                    @if ($c['in_queue']) Kasus {{ $c['index'] }} dari {{ $c['count'] }} @else Pengiriman ini tidak lagi dalam antrean tertunda @endif
                </span>
                <span>
                    <span class="rv-pillid">ID Pengiriman: <strong>{{ $c['code'] }}</strong> · {{ $c['ref'] }}</span>
                    @if ($c['prev']) <a href="{{ $this->urlFor($c['prev']) }}">← Sebelumnya</a> @endif
                    @if ($c['next']) <a href="{{ $this->urlFor($c['next']) }}">Berikutnya →</a> @endif
                </span>
            </div>

            <div class="rv-card" style="border-left:4px solid #c62828">
                <div style="padding:1.25rem 1.5rem; display:flex; gap:1rem; align-items:center">
                    <x-filament::icon icon="heroicon-o-exclamation-triangle" style="width:44px;height:44px;padding:10px;border-radius:10px;background:#fde4e4;color:#b42318" />
                    <div>
                        <h3 style="margin:0;font-size:1.3rem;font-weight:700">{{ $c['alert'] }}</h3>
                        <div style="color:#b42318;font-size:.88rem;margin-top:.2rem">{{ $c['status'] }}</div>
                    </div>
                </div>
                <div class="rv-grid-4" style="grid-template-columns:repeat(3,1fr);padding:1rem 1.5rem 1.25rem;border-top:1px solid #f0ece3">
                    <div class="rv-mini">
                        <div class="rv-side-l" style="margin-top:0">Penerima Manfaat</div>
                        <div style="display:flex;align-items:center"><span class="rv-avatar">{{ $c['recipient']['initials'] }}</span>
                            <div><div style="font-weight:700">{{ $c['recipient']['name'] }}</div><div class="hint">{{ $c['recipient']['code'] }}</div></div></div>
                        <div class="hint" style="margin-top:.5rem">{{ $c['recipient']['address'] }}</div>
                    </div>
                    <div class="rv-mini">
                        <div class="rv-side-l" style="margin-top:0">Muatan Logistik</div>
                        <div style="font-weight:700">{{ $c['cargo']['type'] }}</div>
                        <div class="hint">{{ $c['cargo']['text'] }}</div>
                    </div>
                    <div class="rv-mini">
                        <div class="rv-side-l" style="margin-top:0">Mitra Pengantar</div>
                        <div style="font-weight:700">{{ $c['method'] }}</div>
                        <div class="hint">Ranger: {{ $c['ranger']['name'] }}@if ($c['ranger']['phone']) ({{ $c['ranger']['phone'] }})@endif</div>
                    </div>
                </div>
            </div>

            <div class="rv-grid-main">
                <div class="rv-card pad">
                    <h4 style="margin-bottom:1rem">Linimasa Pengiriman</h4>
                    <ul class="rv-tl">
                        @foreach ($c['events'] as $e)
                            <li class="{{ $e['tone'] }}">
                                <div class="tt"><span>{{ $e['title'] }}</span><time>{{ $e['when'] }}</time></div>
                                @if ($e['text'])<div class="tx">{{ $e['text'] }}</div>@endif
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="rv-card pad">
                    <h4>Detail Penerima &amp; Kontak</h4>
                    <div class="rv-side-l">Alasan Pengajuan</div>
                    <div class="rv-f" style="font-size:.88rem">{{ $c['reason'] ?: '—' }}</div>
                    <div class="rv-side-l">Alamat Titik Sasaran</div>
                    <div style="font-size:.92rem;font-weight:600">{{ $c['recipient']['address'] }}</div>
                    @if ($c['map'])<div style="margin-top:.4rem"><a class="rv-link" href="{{ $c['map'] }}" target="_blank" rel="noopener">Buka di peta ↗</a></div>@endif
                    <div class="rv-side-l">Kontak Penerima</div>
                    <div class="rv-f row2" style="align-items:center">
                        <div><div style="font-weight:600">{{ $c['recipient']['name'] }}</div><div class="hint" style="font-size:.85rem;color:#555">{{ $c['phone'] }}</div></div>
                        <a href="{{ $c['tel'] }}" class="rv-link">Telepon</a>
                    </div>
                </div>
            </div>

            <div class="rv-panel">
                <h3>Tindakan &amp; Catatan Tindak Lanjut Admin</h3>
                <p class="sub">Lakukan intervensi operasional langsung untuk membuka isolasi distribusi bantuan.</p>

                <div class="rv-chips">
                    <span>Template Catatan Cepat:</span>
                    @foreach (['+ Koordinasi dengan Operator', '+ Minta Operator Tugaskan Ulang Ranger', '+ Kontak Ulang Ranger'] as $i => $label)
                        <button type="button" class="rv-chip" wire:click="addTemplate({{ $i }})">{{ $label }}</button>
                    @endforeach
                </div>

                <label style="font-size:.82rem;font-weight:600">Catatan Tindak Lanjut Admin (disimpan ke riwayat logistik):</label>
                <textarea class="rv-textarea" wire:model="note" style="margin-top:.4rem"
                          placeholder="Contoh: Telah menghubungi Ranger dan Operator untuk menentukan titik serah terima alternatif..."></textarea>

                <div class="rv-actions">
                    <span class="sp"></span>
                    <button type="button" class="rv-btn ghost" wire:click="saveNote">Simpan Catatan</button>
                    <button type="button" class="rv-btn ghost" wire:click="resolve"
                            wire:confirm="Tandai kasus ini terselesaikan? Kasus akan hilang dari antrean dashboard.">
                        <x-filament::icon icon="heroicon-o-check-circle" style="width:18px" /> Tandai sebagai Terselesaikan
                    </button>
                    @if ($c['ranger']['tel'])
                        <a href="{{ $c['ranger']['tel'] }}" class="rv-btn primary">
                            <x-filament::icon icon="heroicon-o-phone" style="width:18px" /> Hubungi Ranger
                        </a>
                    @endif
                </div>

                @if (count($c['history']))
                    <div class="rv-side-l">Riwayat Tindak Lanjut</div>
                    @foreach ($c['history'] as $h)
                        <div class="rv-f" style="margin-top:.4rem">
                            <div class="l">{{ $h['label'] }} · {{ $h['who'] }} · {{ $h['when'] }}</div>
                            <div class="v" style="font-size:.88rem">{{ $h['note'] }}</div>
                        </div>
                    @endforeach
                @endif
            </div>
        @endif
    </div>
</x-filament-panels::page>