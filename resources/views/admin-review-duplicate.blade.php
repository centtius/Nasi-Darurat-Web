<x-filament-panels::page>
    @include('admin-review-styles')
    @php $c = $this->vm(); @endphp

    <div class="rv">
        <a href="{{ $this->dashboardUrl() }}" class="rv-back">← Kembali ke Dashboard</a>

        @if (! $c)
            <div class="rv-ok">Tidak ada akun terindikasi duplikat saat ini.</div>
        @else
            <div class="rv-queue">
                <span>Kasus {{ $c['index'] }} dari {{ $c['count'] }}@if ($c['held']) · <strong>Sedang ditangguhkan</strong>@endif</span>
                <span>
                    @if ($c['prev']) <a href="{{ $this->urlFor($c['prev']) }}">← Sebelumnya</a> @endif
                    @if ($c['next']) <a href="{{ $this->urlFor($c['next']) }}">Berikutnya →</a> @endif
                </span>
            </div>

            <div class="rv-banner red">
                <x-filament::icon icon="heroicon-o-exclamation-triangle" class="rv-banner-icon" />
                <div class="rv-banner-body">
                    <h3>{{ $c['title'] }}</h3>
                    <p>{{ $c['summary'] }}</p>
                </div>
            </div>

            <div class="rv-grid-2">
                @foreach ([$c['new'], $c['old']] as $card)
                    @php $isNew = $loop->first; @endphp
                    <div class="rv-card">
                        <div class="rv-ch">
                            <div>
                                <h4>{{ $card['heading'] }}</h4>
                                <div class="sub">{{ $card['sub'] }}</div>
                            </div>
                            <span class="rv-tag tone-{{ $card['tone'] }}">{{ $card['tag'] }}</span>
                        </div>

                        <div class="rv-body">
                            <div class="rv-f row2">
                                <div><div class="l">ID Pengguna</div><div class="v mono">{{ $card['code'] }}</div></div>
                                <div><div class="l">{{ $isNew ? 'Terdaftar' : 'Terdaftar sejak' }}</div><div class="v">{{ $card['since'] }}</div></div>
                            </div>
                            <div class="rv-f"><div class="l">Nama Lengkap</div><div class="v" style="font-size:1.1rem;font-weight:600">{{ $card['name'] }}</div></div>
                            <div class="rv-f"><div class="l">Alamat Email</div><div class="v mono">{{ $card['email'] }}</div></div>

                            @foreach ($card['fields'] as $f)
                                <div class="rv-f {{ $f['flag'] ? 'flag' : '' }}">
                                    @if ($f['flag'])<span class="badge">{{ $isNew ? 'DUPLIKAT' : 'SAMA PERSIS' }}</span>@endif
                                    <div class="l">{{ $f['label'] }}</div>
                                    <div class="v {{ $f['mono'] ? 'mono' : '' }}">{{ $f['value'] }}</div>
                                </div>
                            @endforeach

                            @if ($isNew)
                                <div class="rv-f"><div class="l">Dokumen Pendukung</div><div class="v">{{ $card['ktp'] }}</div></div>
                            @else
                                <div class="rv-hist">
                                    <div class="l"><span>Riwayat Distribusi Bantuan</span><span class="rv-tag tone-green">{{ $card['done'] }}× Penyaluran Selesai</span></div>
                                    @forelse ($card['history'] as $h)
                                        <div class="it"><span>{{ $h['date'] }}: {{ $h['text'] }}</span><span class="rv-tag tone-{{ $h['tone'] }}">{{ $h['status'] }}</span></div>
                                    @empty
                                        <div class="it">Belum ada riwayat penyaluran.</div>
                                    @endforelse
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="rv-panel">
                <h3>Keputusan Validasi Lapangan</h3>
                <p class="sub">Pilih tindakan mitigasi untuk menjaga akurasi distribusi logistik dan mencegah klaim ganda tak berhak.</p>
                <div class="rv-actions">
                    <button type="button" class="rv-btn ghost" wire:click="decide('held')"
                            wire:confirm="Akun baru akan diblokir sementara sampai diverifikasi. Lanjutkan?">
                        <x-filament::icon icon="heroicon-o-pause-circle" style="width:18px" /> Tangguhkan &amp; Minta Verifikasi Koordinator
                    </button>
                    <span class="sp"></span>
                    <button type="button" class="rv-btn danger" wire:click="decide('duplicate')"
                            wire:confirm="Akun baru akan ditandai duplikat dan DIBLOKIR. Lanjutkan?">
                        <x-filament::icon icon="heroicon-o-no-symbol" style="width:18px" /> Tolak &amp; Tandai Duplikasi
                    </button>
                    <button type="button" class="rv-btn primary" wire:click="decide('cleared')">
                        <x-filament::icon icon="heroicon-o-check" style="width:18px" /> Setujui Akun Baru
                    </button>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>