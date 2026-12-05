<?php

namespace App\Services;

use Firebase\JWT\JWT;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class FirebaseGateway
{
    public function ready(): bool
    {
        return (bool) config('firebase.enabled') && is_file((string) config('firebase.credentials'));
    }

    private function credentials(): array
    {
        if (! $this->ready()) throw new RuntimeException('firebase-not-configured');
        $key = json_decode(file_get_contents(config('firebase.credentials')), true, 512, JSON_THROW_ON_ERROR);
        if (($key['project_id'] ?? null) !== config('firebase.project_id') || empty($key['private_key']) || empty($key['client_email'])) {
            throw new RuntimeException('firebase-credentials-mismatch');
        }
        return $key;
    }

    public function customToken(int $userId): string
    {
        $key = $this->credentials();
        return JWT::encode([
            'iss' => $key['client_email'], 'sub' => $key['client_email'],
            'aud' => 'https://identitytoolkit.googleapis.com/google.identity.identitytoolkit.v1.IdentityToolkit',
            'iat' => time(), 'exp' => time() + 300, 'uid' => 'user_'.$userId,
        ], $key['private_key'], 'RS256', $key['private_key_id'] ?? null);
    }

    public function checkConnection(): array
    {
        $response = $this->http()->withToken($this->accessToken())->get('https://firestore.googleapis.com/v1/projects/'.config('firebase.project_id').'/databases/(default)');
        return ['project_id' => config('firebase.project_id'), 'authorized' => $response->successful(), 'status' => $response->status()];
    }

    private function http(): PendingRequest
    {
        $http = Http::acceptJson()->connectTimeout(5)->timeout(10);
        if ($ca = config('firebase.ca_file')) $http = $http->withOptions(['verify' => $ca]);
        return $http;
    }

    private function accessToken(): string
    {
        $key = $this->credentials();
        return Cache::remember('firebase.oauth.'.hash('sha256', $key['client_email'].($key['private_key_id'] ?? '')), 3000, function () use ($key) {
            $jwt = JWT::encode([
                'iss' => $key['client_email'], 'aud' => 'https://oauth2.googleapis.com/token',
                'scope' => 'https://www.googleapis.com/auth/datastore https://www.googleapis.com/auth/firebase.messaging',
                'iat' => time(), 'exp' => time() + 3600,
            ], $key['private_key'], 'RS256', $key['private_key_id'] ?? null);
            $response = $this->http()->asForm()->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => $jwt,
            ]);
            if (! $response->successful() || ! is_string($response->json('access_token'))) throw new RuntimeException('firebase-oauth-'.$response->status());
            return $response->json('access_token');
        });
    }

    public function deliver(object $delivery): void
    {
        $token = $this->accessToken();
        $base = 'https://firestore.googleapis.com/v1/projects/'.config('firebase.project_id').'/databases/(default)/documents';
        // Only an invalidation signal is sent to Firestore. Message content stays
        // behind Laravel authorization, including after account suspension.
        $response = $this->http()->withToken($token)->patch($base.'/signals/user_'.$delivery->user_id, ['fields' => [
            'revision' => ['stringValue' => $delivery->id],
            'updated_at' => ['timestampValue' => now()->toIso8601String()],
        ]]);
        if (! $response->successful()) throw new RuntimeException('firebase-firestore-'.$response->status());
        if (! $delivery->notify) return;
        if (str_starts_with($delivery->event_key, 'quota-review:') && ! app(\App\Support\QuotaReviewAlerts::class)->enabled((int) $delivery->user_id)) return;
        $devices = DB::table('firebase_devices')->where('user_id', $delivery->user_id)->get();
        // Keep the event retryable if approval happens before device registration.
        if ($devices->isEmpty()) throw new RuntimeException('firebase-device-unavailable');
        $approved = str_starts_with($delivery->event_key, 'donor-approved:');
        $staffTarget = DB::table('users')->where('id', $delivery->user_id)->whereNotNull('staff_role')->exists();
        if ($staffTarget && str_starts_with($delivery->event_key, 'support:') &&
            ! \App\Support\AdminNotificationSettings::enabled((int) $delivery->user_id, 'incoming_message')) return;
        if ($staffTarget && str_starts_with($delivery->event_key, 'request-chat:') &&
            ! \App\Support\AdminNotificationSettings::enabled((int) $delivery->user_id, 'incoming_message')) return;
        $title = $approved ? 'Akses Donatur Aktif! 🎉' : ($staffTarget ? 'Pesan baru dari pengguna Nasi Darurat' : 'Pesan baru dari Admin Nasi Darurat');
        $body = $approved
            ? 'Pengajuanmu sudah disetujui. Kamu sekarang dapat menggunakan fitur Donatur.'
            : 'Ada pesan baru. Buka aplikasi untuk membacanya.';
        $data = ['event_id' => $delivery->id, 'channel' => $delivery->channel,
            'account_id' => (string) $delivery->user_id, 'kind' => $approved ? 'donor_approved' : 'chat'];
        if ($approved) $data['type'] = 'donor_approved';
        if ($staffTarget && str_starts_with($delivery->event_key, 'quota-review:')) {
            $requestId = (int) (explode(':', $delivery->event_key)[2] ?? 0);
            $ownerId = DB::table('assistance_requests')->where('id', $requestId)->value('user_id');
            $title = 'Pengajuan melewati batas bulanan';
            $body = 'Ada pengajuan bantuan tambahan yang memerlukan tinjauan batas permintaan.';
            $data['kind'] = 'quota_review';
            $data['url'] = \App\Filament\Pages\ReviewQuotaLimit::getUrl(['user' => $ownerId]);
        }
        $sent = false;
        foreach ($devices as $device) {
            $message = [
                'fid' => Crypt::decryptString($device->target_encrypted),
                'notification' => ['title' => $title, 'body' => $body],
                'data' => $data,
                'android' => ['priority' => 'high', 'ttl' => '3600s', 'notification' => [
                    'tag' => $delivery->id, 'channel_id' => 'nasi_darurat_messages_v1',
                    'icon' => 'ic_notification', 'sound' => 'default', 'default_vibrate_timings' => true,
                ]],
                'apns' => ['payload' => ['aps' => ['sound' => 'default']]],
                'webpush' => ['headers' => ['TTL' => '3600'], 'notification' => ['tag' => $delivery->id]],
            ];
            $result = $this->http()->withToken($token)->post('https://fcm.googleapis.com/v1/projects/'.config('firebase.project_id').'/messages:send', ['message' => $message]);
            if (! $result->successful()) {
                $details = $result->json('error.details', []);
                $expired = collect($details)->contains(fn ($d) => ($d['errorCode'] ?? null) === 'UNREGISTERED');
                if ($expired) DB::table('firebase_devices')->where('id', $device->id)->delete();
                else throw new RuntimeException('firebase-fcm-'.$result->status());
            } else {
                $sent = true;
            }
        }
        if (! $sent) throw new RuntimeException('firebase-device-unavailable');
    }
}
