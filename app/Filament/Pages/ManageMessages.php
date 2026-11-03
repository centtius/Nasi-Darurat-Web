<?php

namespace App\Filament\Pages;

use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\WithFileUploads;

/**
 * Pusat Pesan & Koordinasi.
 *
 * Tabel chat_messages terikat ke permintaan bantuan (request_id), jadi satu "kanal" = satu permintaan bantuan.
 * Pengirim dibedakan dari users.staff_role: terisi = petugas (gelembung biru, kanan), kosong = penerima (putih, kiri).
 * Lampiran: foto (attachment_path) dan lokasi (latitude/longitude). Keduanya tetap mengisi body
 * supaya pratinjau kanal dan constraint "body tidak boleh kosong" tetap terpenuhi.
 */
class ManageMessages extends Page
{
    use WithFileUploads;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left-right';
    protected static ?string $slug = 'pesan';
    protected static string $view = 'admin-messages';
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $title = 'Pusat Pesan & Koordinasi';

    #[Url(as: 'q')]
    public string $search = '';

    /** '' = semua, 'perlu' = menunggu balasan petugas, 'dibalas' = sudah dibalas */
    #[Url]
    public string $tab = '';

    #[Url(as: 'kanal')]
    public ?int $thread = null;

    public string $draft = '';

    /** Foto sementara dari kamera/galeri (Livewire temporary upload). */
    public $photo = null;

    public function getHeading(): string
    {
        return 'Pusat Pesan & Koordinasi';
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    public function selectThread(int $id): void
    {
        $this->thread = $id;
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
        $body = trim($this->draft);
        if ($body === '' || ! $this->thread) {
            return;
        }
        if (mb_strlen($body) > 2000) {
            Notification::make()->title('Pesan terlalu panjang (maksimal 2000 karakter).')->danger()->send();

            return;
        }
        if (! $this->threadExists()) {
            return;
        }

        DB::table('chat_messages')->insert([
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

        DB::table('chat_messages')->insert([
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
        if (! $this->thread || abs($lat) > 90 || abs($lng) > 180) {
            return;
        }
        if (! $this->threadExists()) {
            return;
        }

        DB::table('chat_messages')->insert([
            'request_id' => $this->thread,
            'sender_id'  => auth()->id(),
            'body'       => 'Lokasi dibagikan',
            'latitude'   => round($lat, 7),
            'longitude'  => round($lng, 7),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    protected function getViewData(): array
    {
        $threads = $this->threads();

        $active = $this->thread;
        if (! $active || ! collect($threads)->contains('id', $active)) {
            // kanal yang dipilih mungkin tersaring; tetap tampilkan bila masih ada pesannya
            $exists = $active && DB::table('chat_messages')->where('request_id', $active)->exists();
            $active = $exists ? $active : ($threads[0]->id ?? null);
        }

        // Kanal yang tampil aktif harus sama dengan kanal tujuan kirim (sebelumnya null sebelum diklik).
        $this->thread = $active;

        return [
            'threads' => $threads,
            'active' => $active,
            'head' => $active ? $this->head($active) : null,
            'messages' => $active ? $this->messages($active) : [],
        ];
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

        return DB::select($sql . ' ORDER BY lm.created_at DESC, r.id DESC LIMIT 40', $b);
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

    private function messages(int $id): array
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