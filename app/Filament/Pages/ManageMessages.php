<?php

namespace App\Filament\Pages;

use App\Support\SupportInbox;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\WithFileUploads;

class ManageMessages extends Page
{
    use WithFileUploads;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left-right';
    protected static ?string $slug = 'pesan';
    protected static string $view = 'admin-messages';
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $title = 'Pesan';

    #[\Livewire\Attributes\On('chat-updated')]
    public function realtimeRefresh(): void
    {
        app(SupportInbox::class)->staff(auth()->user());
    }

    #[Url(as: 'q')]
    public string $search = '';

    /** '' = semua, 'perlu' = menunggu balasan petugas, 'dibalas' = sudah dibalas */
    #[Url]
    public string $tab = '';

    #[Url(as: 'kanal')]
    public ?int $thread = null;

    #[Url]
    public ?int $owner = null;

    #[Url]
    public string $channel = 'recipient';

    public string $draft = '';

    /** Foto sementara dari kamera/galeri (Livewire temporary upload). */
    public $photo = null;

    /** Judul halaman dikosongkan (judul tab browser tetap memakai $title). */
    public function getHeading(): string
    {
        return '';
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    public function selectThread(int $id): void
    {
        app(SupportInbox::class)->staff(auth()->user());
        $this->owner = null;
        $this->thread = $id;
        $this->draft = '';
        $this->photo = null;
        $this->resetValidation();
    }

    public function selectConversation(int $owner, string $channel): void
    {
        $inbox = app(SupportInbox::class);
        $inbox->staff(auth()->user());
        $inbox->channel($channel);
        abort_unless($inbox->query($owner, $channel)->exists(), 404);
        $this->owner = $owner;
        $this->channel = $channel;
        $this->thread = null;
        $this->draft = '';
        $this->photo = null;
        $this->resetValidation();
    }

    public function quick(string $text): void
    {
        $this->draft = $text;
    }

    public function send(): void
    {
        $inbox = app(SupportInbox::class);
        $inbox->staff(auth()->user());
        if ($this->photo) { $this->sendPhoto(); return; }
        $body = trim($this->draft);
        if ($body === '' || (! $this->thread && ! $this->owner)) {
            return;
        }
        if (mb_strlen($body) > 2000) {
            Notification::make()->title('Pesan terlalu panjang (maksimal 2000 karakter).')->danger()->send();

            return;
        }
        if ($this->owner) {
            $inbox->send(auth()->user(), $this->owner, $this->channel, $body);
            $this->draft = '';
            return;
        }
        if (! $this->threadExists()) {
            return;
        }

        $this->insertChatMessage([
            'request_id' => $this->thread,
            'sender_id'  => auth()->id(),
            'body'       => $body,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->draft = '';
    }

    /** Kirim foto (dari kamera atau galeri). Teks di kolom ketik dipakai sebagai keterangan. */
    public function sendPhoto(): void
    {
        app(SupportInbox::class)->staff(auth()->user());
        if ($this->owner !== null) {
            $this->validate(['photo' => ['required', ...\App\Support\ChatAttachment::rules()], 'draft' => ['nullable', 'string', 'max:2000']]);
            app(SupportInbox::class)->send(auth()->user(), $this->owner, $this->channel, $this->draft, null, $this->photo);
            $this->photo = null;
            $this->draft = '';
            return;
        }
        if (! $this->photo || ! $this->thread) {
            return;
        }

        $this->validate(
            ['photo' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120']],
            [
                'photo.image' => 'File harus berupa gambar.',
                'photo.mimes' => 'Format gambar harus JPG, PNG, atau WEBP.',
                'photo.max'   => 'Ukuran foto maksimal 5 MB.',
            ]
        );

        if (! $this->threadExists()) {
            return;
        }

        $path = $this->photo->store('chat', 'public');

        $this->insertChatMessage([
            'request_id'      => $this->thread,
            'sender_id'       => auth()->id(),
            'body'            => mb_substr(trim($this->draft), 0, 2000) ?: 'Foto',
            'attachment_path' => $path,
            'created_at'      => now(),
            'updated_at'      => now(),
        ]);

        $this->photo = null;
        $this->draft = '';
    }

    /** Kirim lokasi GPS petugas. */
    public function sendLocation(float $lat, float $lng): void
    {
        app(SupportInbox::class)->staff(auth()->user());
        abort_if($this->owner !== null, 422, 'Lokasi belum tersedia untuk chat akun.');
        if (! $this->thread || abs($lat) > 90 || abs($lng) > 180) {
            return;
        }
        if (! $this->threadExists()) {
            return;
        }

        $this->insertChatMessage([
            'request_id' => $this->thread,
            'sender_id'  => auth()->id(),
            'body'       => 'Lokasi dibagikan',
            'latitude'   => round($lat, 7),
            'longitude'  => round($lng, 7),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function insertChatMessage(array $data): void
    {
        DB::transaction(function () use ($data) {
            $id = DB::table('chat_messages')->insertGetId($data);
            $owner = DB::table('assistance_requests')->where('id', $data['request_id'])->value('user_id');
            app(\App\Support\FirebaseRelay::class)->record($owner, $data['sender_id'], 'recipient', 'request-chat:'.$id);
        });
    }

    protected function getViewData(): array
    {
        $inbox = app(SupportInbox::class);
        $inbox->staff(auth()->user());
        $inbox->channel($this->channel);
        $threads = $this->threads();
        if (! $this->owner && ! $this->thread && $threads !== []) {
            $first = $threads[0];
            if ($first->kind === 'account') {
                $this->owner = $first->user_id;
                $this->channel = $first->channel;
            } else {
                $this->thread = $first->id;
            }
        }
        if ($this->owner) {
            $head = $this->accountHead();
            $messages = $head ? $this->accountMessages() : [];
            $inbox->read(auth()->user(), $this->owner, $this->channel, array_column($messages, 'id'));
            $active = 'account:'.$this->owner.':'.$this->channel;
        } else {
            $head = $this->thread ? $this->head($this->thread) : null;
            $messages = $head ? $this->requestMessages($this->thread) : [];
            $active = $this->thread ? 'request:'.$this->thread : null;
            if ($head) $head->label = self::code($head->id);
        }
        return compact('threads', 'active', 'head', 'messages');
    }

    // ------------------------------------------------------------------ data

    private function threadExists(): bool
    {
        return DB::table('assistance_requests')->where('id', $this->thread)->exists();
    }

    private function threads(): array
    {
        $sql = "SELECT r.id, r.user_id, r.status, r.delivery_address,
                       COALESCE(NULLIF(r.recipient_name, ''), p.full_name, 'Tanpa nama') AS name,
                       lm.body, lm.created_at AS last_at, lm.sender_id AS last_sender,
                       (SELECT COUNT(*) FROM chat_messages m2
                         WHERE m2.request_id = r.id AND m2.sender_id = r.user_id
                           AND m2.created_at > COALESCE((SELECT MAX(m3.created_at) FROM chat_messages m3
                                                          WHERE m3.request_id = r.id AND m3.sender_id <> r.user_id), '-infinity')) AS waiting
                FROM assistance_requests r
                JOIN LATERAL (SELECT body, created_at, sender_id FROM chat_messages m
                               WHERE m.request_id = r.id ORDER BY created_at DESC, id DESC LIMIT 1) lm ON true
                LEFT JOIN profiles p ON p.user_id = r.user_id
                WHERE 1=1";
        $b = [];

        if ($this->search !== '') {
            $like = '%' . trim($this->search) . '%';
            $sql .= ' AND (r.recipient_name ILIKE ? OR p.full_name ILIKE ? OR r.delivery_address ILIKE ? OR lm.body ILIKE ?)';
            array_push($b, $like, $like, $like, $like);
        }
        if ($this->tab === 'perlu') {
            $sql .= ' AND lm.sender_id = r.user_id';
        } elseif ($this->tab === 'dibalas') {
            $sql .= ' AND lm.sender_id <> r.user_id';
        }

        $threads = DB::select($sql . ' ORDER BY lm.created_at DESC, r.id DESC LIMIT 100', $b);
        foreach ($threads as $thread) {
            $thread->kind = 'request';
            $thread->key = 'request:'.$thread->id;
            $thread->label = self::code($thread->id);
        }
        foreach (app(SupportInbox::class)->threads(auth()->user(), $this->search) as $thread) {
            if ($this->tab === 'perlu' && $thread->sender_id != $thread->user_id) continue;
            if ($this->tab === 'dibalas' && $thread->sender_id == $thread->user_id) continue;
            $threads[] = (object) [
                'id' => $thread->user_id, 'user_id' => $thread->user_id,
                'kind' => 'account', 'key' => 'account:'.$thread->user_id.':'.$thread->channel,
                'channel' => $thread->channel, 'label' => $thread->channel === 'donor' ? 'Donatur' : 'Penerima',
                'status' => $thread->channel, 'name' => $thread->name, 'body' => $thread->body,
                'last_at' => $thread->created_at, 'last_sender' => $thread->sender_id, 'waiting' => $thread->unread,
            ];
        }
        usort($threads, fn ($a, $b) => strcmp($b->last_at, $a->last_at) ?: strcmp($a->key, $b->key));
        return $threads;
    }

    private function accountHead(): ?object
    {
        if (! app(SupportInbox::class)->query($this->owner, $this->channel)->exists()) return null;
        $head = DB::table('users as u')->leftJoin('profiles as p', 'p.user_id', '=', 'u.id')
            ->where('u.id', $this->owner)->select('u.id', 'p.phone as contact_phone', 'p.address as delivery_address')
            ->selectRaw("COALESCE(NULLIF(p.full_name, ''), u.email) as name")->first();
        if ($head) {
            $head->status = $this->channel;
            $head->label = $this->channel === 'donor' ? 'Donatur' : 'Penerima';
        }
        return $head;
    }

    private function accountMessages(): array
    {
        $messages = app(SupportInbox::class)->messages($this->owner, $this->channel);
        $names = DB::table('users as u')->leftJoin('profiles as p', 'p.user_id', '=', 'u.id')
            ->whereIn('u.id', $messages->pluck('sender_id'))->select('u.id')
            ->selectRaw("COALESCE(NULLIF(p.full_name, ''), u.email) as name")->pluck('name', 'id');
        return $messages->map(fn ($message) => (object) [
            'id' => $message->id, 'body' => $message->body, 'created_at' => $message->created_at->toIso8601String(),
            'sender_id' => $message->sender_id, 'staff' => $message->sender_id !== $this->owner,
            'sender_name' => $names[$message->sender_id] ?? 'Pengguna',
            'attachment_path' => null, 'attachment' => \App\Support\ChatAttachment::payload($message), 'latitude' => null, 'longitude' => null,
        ])->all();
    }

    private function head(int $id): ?object
    {
        return DB::selectOne(
            "SELECT r.id, r.status, r.delivery_address, r.contact_phone,
                    COALESCE(NULLIF(r.recipient_name, ''), p.full_name, 'Tanpa nama') AS name
             FROM assistance_requests r LEFT JOIN profiles p ON p.user_id = r.user_id
             WHERE r.id = ?",
            [$id]
        );
    }

    private function requestMessages(int $id): array
    {
        return DB::select(
            "SELECT m.id, m.body, m.created_at, m.sender_id, m.attachment_path, m.latitude, m.longitude,
                    (u.staff_role IS NOT NULL) AS staff,
                    COALESCE(NULLIF(p.full_name, ''), split_part(u.email, '@', 1)) AS sender_name
             FROM chat_messages m
             JOIN users u ON u.id = m.sender_id
             LEFT JOIN profiles p ON p.user_id = m.sender_id
             WHERE m.request_id = ?
             ORDER BY m.created_at, m.id",
            [$id]
        );
    }

    // --------------------------------------------------------------- helper (dipakai view)

    public static function code(int|string $id): string
    {
        return 'ND-REQ-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
    }

    /** [label, kelas] */
    public static function statusTag(?string $s): array
    {
        return match ($s) {
            'donor' => ['Donatur', 'info'],
            'recipient' => ['Penerima', 'info'],
            'pending' => ['Menunggu', 'warn'],
            'processing' => ['Diproses', 'info'],
            'completed' => ['Selesai', 'ok'],
            'cancelled', 'canceled' => ['Dibatalkan', 'bad'],
            default => [ucfirst((string) $s ?: 'Permintaan'), 'gray'],
        };
    }

    public static function clock(string $v): string
    {
        return Carbon::parse($v)->format('H:i');
    }

    public static function ago(string $v): string
    {
        $c = Carbon::parse($v);

        return $c->isToday() ? $c->format('H:i') : $c->locale('id')->isoFormat('D MMM');
    }

    public static function day(string $v): string
    {
        $c = Carbon::parse($v)->locale('id');

        return ($c->isToday() ? 'Hari ini, ' : ($c->isYesterday() ? 'Kemarin, ' : '')) . $c->isoFormat('D MMMM YYYY');
    }

    public static function initial(string $name): string
    {
        return mb_strtoupper(mb_substr(trim($name), 0, 1));
    }
}