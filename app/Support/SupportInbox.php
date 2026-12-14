<?php

namespace App\Support;

use App\Models\SupportMessage;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SupportInbox
{
    public function staff(User $user): void
    {
        abort_unless(in_array($user->staff_role, ['super_admin', 'operator'], true)
            && $user->account_status === 'active' && ! $user->trashed(), 403);
    }

    public function channel(string $channel): void
    {
        abort_unless(in_array($channel, ['recipient', 'donor'], true), 404);
    }

    public function query(int $owner, string $channel): Builder
    {
        $this->channel($channel);
        return SupportMessage::where('user_id', $owner)->where('channel', $channel);
    }

    public function messages(int $owner, string $channel, ?int $before = null): Collection
    {
        return $this->query($owner, $channel)->when($before, fn ($q) => $q->where('id', '<', $before))
            ->orderByDesc('id')->limit(100)->get()->reverse()->values();
    }

    public function send(User $sender, int $owner, string $channel, string $body, ?string $clientId = null, ?\Illuminate\Http\UploadedFile $attachment = null): SupportMessage
    {
        $this->channel($channel);
        if ($sender->id !== $owner) {
            $this->staff($sender);
            abort_unless($this->query($owner, $channel)->exists(), 404);
        } elseif ($channel === 'donor') {
            abort_unless($sender->isDonor(), 403, 'Akses Donatur belum disetujui.');
        }
        if ($attachment) validator(['attachment' => $attachment], ['attachment' => ChatAttachment::rules()])->validate();
        $body = trim($body) ?: ($attachment ? 'Lampiran: '.mb_substr($attachment->getClientOriginalName(), 0, 200) : '');
        if ($body === '' || mb_strlen($body) > 2000) {
            throw ValidationException::withMessages(['body' => 'Isi pesan wajib diisi, maksimal 2000 karakter.']);
        }
        if ($clientId) {
            $existing = SupportMessage::where('sender_id', $sender->id)->where('client_id', $clientId)->first();
            if ($existing) {
                abort_unless($existing->user_id === $owner && $existing->channel === $channel && $existing->body === $body, 409);
                abort_unless($existing->attachment_hash === ($attachment ? hash_file('sha256', $attachment->getRealPath()) : null), 409);
                return $existing;
            }
        }
        $attributes = [
            'user_id' => $owner, 'channel' => $channel, 'sender_id' => $sender->id,
            'body' => $body, 'client_id' => $clientId,
        ];
        $media = $attachment ? ChatAttachment::store($attachment) : [];
        $attributes += $media;
        try {
            $message = DB::transaction(function () use ($clientId, $sender, $attributes, $owner, $channel, $body) {
                $message = $clientId
                    ? SupportMessage::firstOrCreate(['sender_id' => $sender->id, 'client_id' => $clientId], $attributes)
                    : SupportMessage::create($attributes);
                abort_unless($message->user_id === $owner && $message->channel === $channel && $message->body === $body, 409);
                if ($message->wasRecentlyCreated) app(FirebaseRelay::class)->record($owner, $sender->id, $channel, 'support:'.$message->id);
                return $message;
            });
            if ($media && $message->attachment_path !== $media['attachment_path']) {
                \Illuminate\Support\Facades\Storage::disk('local')->delete($media['attachment_path']);
                abort_unless($message->attachment_hash === ($media['attachment_hash'] ?? null), 409);
            }
            return $message;
        } catch (\Throwable $error) {
            if ($media) \Illuminate\Support\Facades\Storage::disk('local')->delete($media['attachment_path']);
            throw $error;
        }
    }

    public function read(User $reader, int $owner, string $channel, array $ids): void
    {
        if ($reader->id !== $owner) $this->staff($reader);
        DB::transaction(function () use ($reader, $owner, $channel, $ids) {
        $changed = $this->query($owner, $channel)->whereIn('id', $ids)->whereNull('read_at')
            ->when($reader->id === $owner, fn ($q) => $q->where('sender_id', '<>', $owner),
                fn ($q) => $q->where('sender_id', $owner))
            ->update(['read_at' => now()]);
        if ($changed) app(FirebaseRelay::class)->record($owner, $reader->id, $channel, 'read:'.\Illuminate\Support\Str::uuid(), false);
        });
    }

    public function threads(User $staff, string $search = ''): Collection
    {
        $this->staff($staff);
        $latest = DB::table('support_messages')->selectRaw('MAX(id) as id')->groupBy('user_id', 'channel');
        return DB::table('support_messages as m')->joinSub($latest, 'latest', 'm.id', '=', 'latest.id')
            ->join('users as u', 'u.id', '=', 'm.user_id')->leftJoin('profiles as p', 'p.user_id', '=', 'u.id')
            ->select('m.id', 'm.user_id', 'm.channel', 'm.body', 'm.created_at', 'm.sender_id')
            ->selectRaw("COALESCE(NULLIF(p.full_name, ''), u.email) as name")
            ->selectRaw('(SELECT COUNT(*) FROM support_messages unread WHERE unread.user_id = m.user_id AND unread.channel = m.channel AND unread.sender_id = m.user_id AND unread.read_at IS NULL) as unread')
            ->when(trim($search) !== '', function ($q) use ($search): void {
                $q->where(function ($q) use ($search): void {
                    $q->where('p.full_name', 'ilike', '%'.trim($search).'%')->orWhere('u.email', 'ilike', '%'.trim($search).'%')
                        ->orWhere('m.body', 'ilike', '%'.trim($search).'%');
                });
            })->orderByDesc('m.id')->limit(100)->get();
    }
}
