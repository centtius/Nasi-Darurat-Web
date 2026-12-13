<?php

namespace App\Services;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class GoogleIdentity
{
    public function verify(string $token): array
    {
        try {
            $certs = Cache::remember('firebase.google-login.certificates', 3600, function () {
                $client = Http::acceptJson()->connectTimeout(5)->timeout(10);
                if ($ca = config('firebase.ca_file')) $client = $client->withOptions(['verify' => $ca]);
                $response = $client->get('https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com');
                abort_unless($response->successful() && is_array($response->json()), 503, 'Verifikasi Google belum tersedia. Coba lagi.');
                return $response->json();
            });
            $keys = [];
            foreach ($certs as $kid => $cert) $keys[$kid] = new Key($cert, 'RS256');
            $claims = JWT::decode($token, $keys);
            $project = (string) config('firebase.project_id');
            if ($project === '' || ($claims->aud ?? null) !== $project ||
                ($claims->iss ?? null) !== 'https://securetoken.google.com/'.$project ||
                ! is_string($claims->sub ?? null) || $claims->sub === '' || strlen($claims->sub) > 128 ||
                ! is_numeric($claims->exp ?? null) || $claims->exp <= time() ||
                ! is_numeric($claims->iat ?? null) || $claims->iat > time() ||
                ! is_numeric($claims->auth_time ?? null) || $claims->auth_time > time() ||
                ($claims->firebase->sign_in_provider ?? null) !== 'google.com' ||
                ($claims->email_verified ?? null) !== true || ! filter_var($claims->email ?? '', FILTER_VALIDATE_EMAIL)) {
                throw new \UnexpectedValueException('Invalid Google identity');
            }
            return [
                'email' => mb_strtolower(trim($claims->email)),
                'name' => (string) ($claims->name ?? ''),
                'auth_time' => (int) $claims->auth_time,
                'subject' => $claims->sub,
            ];
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            throw $exception;
        } catch (\Illuminate\Http\Client\ConnectionException $exception) {
            abort(503, 'Verifikasi Google belum merespons. Coba lagi.');
        } catch (\Throwable $exception) {
            // Never log or expose the ID token.
            throw ValidationException::withMessages(['google_id_token' => 'Login Google tidak valid atau sudah kedaluwarsa. Pilih akun Google kembali.']);
        }
    }
}
