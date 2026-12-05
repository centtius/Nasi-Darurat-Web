<?php

namespace App\Support;

use App\Models\User;
use App\Services\FirebaseGateway;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FirebaseRelay
{
    public function record(int $owner, int $sender, string $channel, string $eventKey, bool $notify = true, bool $ownerOnly = false): void
    {
        if (! config('firebase.enabled')) return;
        $staff = $ownerOnly ? [] : User::where('staff_role', 'super_admin')->where('account_status', 'active')->pluck('id')->all();
        foreach (array_unique([$owner, ...$staff]) as $target) {
            $allowed = ! in_array($target, $staff) || AdminNotificationSettings::enabled((int) $target, str_starts_with($eventKey, 'quota-review:') ? 'assistance_request' : 'incoming_message');
            $id = (string) Str::uuid();
            $created = DB::table('firebase_deliveries')->insertOrIgnore([
                'id' => $id, 'user_id' => $target, 'event_key' => $eventKey,
                'channel' => $channel, 'notify' => $notify && $target !== $sender && $allowed,
                'attempts' => 0, 'created_at' => now(), 'updated_at' => now(),
            ]);
            if ($created && config('firebase.deliver_immediately')) DB::afterCommit(fn () => $this->deliver($id));
        }
    }

    public function deliver(string $id): void
    {
        if (! app(FirebaseGateway::class)->ready()) return;
        $lock = Cache::lock('firebase-delivery:'.$id, 120);
        if (! $lock->get()) return;
        try {
            $row = DB::table('firebase_deliveries')->where('id', $id)->whereNull('delivered_at')->first();
            if (! $row) return;
            $active = User::whereKey($row->user_id)->where('account_status', 'active')->exists();
            if (! $active) {
                DB::table('firebase_deliveries')->where('id', $id)->update(['delivered_at' => now(), 'last_error' => 'account-inactive']);
                return;
            }
            try {
                app(FirebaseGateway::class)->deliver($row);
                DB::table('firebase_deliveries')->where('id', $id)->update(['delivered_at' => now(), 'last_error' => null, 'updated_at' => now()]);
            } catch (\Throwable $e) {
                // Never store credentials, HTTP bodies, device identifiers or messages in error logs.
                DB::table('firebase_deliveries')->where('id', $id)->update([
                    'attempts' => $row->attempts + 1, 'next_attempt_at' => now()->addSeconds(min(3600, 10 * (2 ** min($row->attempts, 8)))),
                    'last_error' => preg_match('/^firebase-((oauth|firestore|fcm)-[0-9]{3}|device-unavailable)$/', $e->getMessage()) ? $e->getMessage() : class_basename($e), 'updated_at' => now(),
                ]);
            }
        } finally { $lock->release(); }
    }
}
