<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CloudinaryIdentityStorage
{
    public function upload(string $bytes, string $path): void
    {
        $key = $this->credentials();
        $parameters = [
            'public_id' => pathinfo($path, PATHINFO_DIRNAME).'/'.pathinfo($path, PATHINFO_FILENAME),
            'timestamp' => time(), 'type' => 'authenticated', 'overwrite' => 'false',
        ];
        $response = $this->send(fn () => $this->http()->attach('file', $bytes, 'identity.'.pathinfo($path, PATHINFO_EXTENSION))
            ->post($this->endpoint($key, 'upload'), $this->signed($parameters, $key)));
        $this->requireSuccess($response);
        if ($response->json('type') !== 'authenticated' || $response->json('resource_type') !== 'image'
            || $response->json('public_id') !== $parameters['public_id']
            || $response->json('format') !== pathinfo($path, PATHINFO_EXTENSION)) {
            throw new HttpException(503, 'Penyimpanan KTP tidak mengembalikan dokumen privat yang sesuai.');
        }
    }

    public function read(string $path): string
    {
        $key = $this->credentials();
        $parameters = [
            'public_id' => pathinfo($path, PATHINFO_DIRNAME).'/'.pathinfo($path, PATHINFO_FILENAME),
            'format' => pathinfo($path, PATHINFO_EXTENSION), 'type' => 'authenticated',
            'timestamp' => time(), 'expires_at' => time() + 60, 'attachment' => 'false',
        ];
        // Signed URL stays on the server; the client only receives image bytes.
        $response = $this->send(fn () => $this->http()->get($this->endpoint($key, 'download'), $this->signed($parameters, $key)));
        abort_if($response->status() === 404, 404);
        $this->requireSuccess($response);
        return $response->body();
    }

    public function delete(string $path): void
    {
        $key = $this->credentials();
        $response = $this->send(fn () => $this->http()->asForm()->post($this->endpoint($key, 'destroy'), $this->signed([
            'public_id' => pathinfo($path, PATHINFO_DIRNAME).'/'.pathinfo($path, PATHINFO_FILENAME),
            'timestamp' => time(), 'type' => 'authenticated', 'invalidate' => 'true',
        ], $key)));
        $this->requireSuccess($response);
        if (! in_array($response->json('result'), ['ok', 'not found'], true)) {
            throw new HttpException(503, 'Pembersihan berkas KTP belum berhasil.');
        }
    }

    private function credentials(): array
    {
        $key = config('identity_documents.cloudinary');
        if ($file = $key['credentials'] ?? null) {
            if (! is_file($file)) throw new HttpException(503, 'Penyimpanan KTP cloud belum dikonfigurasi.');
            try { $private = json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR); }
            catch (\JsonException) { throw new HttpException(503, 'Konfigurasi penyimpanan KTP tidak valid.'); }
            $key = array_replace($key, array_intersect_key((array) $private, array_flip(['cloud_name', 'api_key', 'api_secret'])));
        }
        if (! preg_match('/\A[a-zA-Z0-9_-]+\z/', $key['cloud_name'] ?? '') || empty($key['api_key']) || empty($key['api_secret'])) {
            throw new HttpException(503, 'Penyimpanan KTP cloud belum dikonfigurasi.');
        }
        return $key;
    }

    private function signed(array $parameters, array $key): array
    {
        ksort($parameters);
        $payload = implode('&', array_map(fn ($name, $value) => $name.'='.$value, array_keys($parameters), $parameters));
        return $parameters + ['api_key' => $key['api_key'], 'signature' => hash('sha256', $payload.$key['api_secret'])];
    }

    private function endpoint(array $key, string $action): string
    {
        return 'https://api.cloudinary.com/v1_1/'.$key['cloud_name'].'/image/'.$action;
    }

    private function http(): PendingRequest
    {
        $http = Http::connectTimeout(10)->timeout(45)->withoutRedirecting();
        if ($ca = config('identity_documents.cloudinary.ca_file')) $http->withOptions(['verify' => $ca]);
        return $http;
    }

    private function send(callable $request): Response
    {
        try { return $request(); }
        catch (ConnectionException) { throw new HttpException(503, 'Penyimpanan KTP sedang tidak terhubung. Silakan coba lagi.'); }
    }

    private function requireSuccess(Response $response): void
    {
        // Never expose Cloudinary URLs, signatures, credentials or response bodies.
        if (! $response->successful()) throw new HttpException(503, 'Penyimpanan KTP belum berhasil. Silakan coba lagi.');
    }
}
