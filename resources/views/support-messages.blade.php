<x-filament-panels::page>
    <div wire:poll.5s class="support-app">
        <style>
            .support-app {color:#173441}.support-grid {display:grid;grid-template-columns:minmax(230px,1fr) 2fr;gap:20px}.support-panel {background:white;border:1px solid #dfe7e9;border-radius:20px;padding:20px;min-width:0}.support-list {max-height:65vh;overflow:auto}.support-thread {display:block;width:100%;text-align:left;border-bottom:1px solid #e5ecee;padding:16px 8px}.support-thread[aria-pressed=true] {background:#e9f4fa}.support-meta {font-size:13px;color:#587482}.support-history {height:48vh;overflow:auto;display:flex;flex-direction:column;gap:12px;padding:12px 0}.support-bubble {max-width:85%;background:#f3f6f7;border-radius:16px;padding:12px;white-space:pre-wrap;overflow-wrap:anywhere}.support-bubble.staff {background:#e2f1f8;align-self:flex-end}.support-compose {display:flex;gap:12px;margin-top:16px}.support-compose textarea {width:100%;border-radius:12px;border:1px solid #bcd0da}.support-search {width:100%;border-radius:12px;border:1px solid #bcd0da;margin-top:12px}.support-title {font-weight:700}.support-pill {font-size:12px;border-radius:20px;padding:3px 8px;background:#e4f2f7}@media(max-width:700px){.support-grid {grid-template-columns:1fr}.support-list {max-height:30vh}}
        </style>
        <p style="margin-bottom:18px">Chat pribadi dari aplikasi. Ruang Penerima dan Donatur dipisahkan per akun.</p>
        <div class="support-grid">
            <section class="support-panel">
                <h2 class="support-title">Percakapan aplikasi</h2>
                <input class="support-search" wire:model.live.debounce.400ms="search" placeholder="Cari nama atau email" aria-label="Cari percakapan">
                <div class="support-list">
                    @forelse($threads as $thread)
                        <button type="button" wire:click="selectConversation({{ $thread->user_id }}, '{{ $thread->channel }}')" class="support-thread" aria-pressed="{{ $owner === $thread->user_id && $channel === $thread->channel ? 'true' : 'false' }}">
                            <strong>{{ $thread->name }}</strong>
                            <span class="support-pill">{{ $thread->channel === 'donor' ? 'Donatur' : 'Penerima' }}</span>
                            @if($thread->unread) <span class="support-pill">{{ $thread->unread }} baru</span> @endif
                            <div class="support-meta">{{ \Illuminate\Support\Str::limit($thread->body, 75) }}</div>
                        </button>
                    @empty
                        <p style="padding:20px 0">Belum ada percakapan aplikasi.</p>
                    @endforelse
                </div>
            </section>
            <section class="support-panel">
                @if($owner && $messages->isNotEmpty())
                    <h2 class="support-title">{{ $threads->first(fn($t) => $t->user_id === $owner && $t->channel === $channel)?->name ?? 'Akun #'.$owner }} · {{ $channel === 'donor' ? 'Donatur' : 'Penerima' }}</h2>
                    <p class="support-meta">100 pesan terakhir · Balasan dikirim ke akun ini di aplikasi.</p>
                    <div class="support-history" role="log" aria-label="Riwayat percakapan">
                        @foreach($messages as $message)
                            <div wire:key="support-{{ $message->id }}" class="support-bubble {{ $message->sender_id !== $owner ? 'staff' : '' }}"><strong>{{ $message->sender_id !== $owner ? 'Petugas' : 'Pengguna' }}</strong><br>{{ $message->body }}<div class="support-meta">{{ $message->created_at->timezone('Asia/Jakarta')->format('d M H:i') }} · {{ $message->read_at ? 'Dibaca' : 'Terkirim' }}</div></div>
                        @endforeach
                    </div>
                    <form wire:submit="send" class="support-compose">
                        <textarea wire:model="draft" aria-label="Balasan Operator" placeholder="Tulis balasan..." maxlength="2000" rows="2"></textarea>
                        <x-filament::button type="submit" wire:loading.attr="disabled" wire:target="send">Kirim</x-filament::button>
                    </form>
                    @error('draft') <p role="alert">{{ $message }}</p> @enderror
                @else
                    <p>Pilih percakapan untuk membaca dan membalas.</p>
                @endif
                <a style="display:inline-block;margin-top:20px;color:#00668f" href="{{ \App\Filament\Pages\ManageMessages::getUrl() }}">Buka percakapan per pengajuan</a>
            </section>
        </div>
    </div>
</x-filament-panels::page>
