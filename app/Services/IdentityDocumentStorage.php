<?php

namespace App\Services;

use App\Models\IdentityDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;

class IdentityDocumentStorage
{
    public function __construct(private CloudinaryIdentityStorage $cloud) {}

    public function store(UploadedFile $file): array
    {
        $disk = config('identity_documents.disk', 'local');
        $this->validDisk($disk);
        $bytes = file_get_contents($file->getRealPath());
        $path = 'identity-documents/'.bin2hex(random_bytes(24)).'.'.$this->extensionFor($bytes);
        if ($disk === 'cloudinary') $this->cloud->upload($bytes, $path);
        elseif (! Storage::disk('local')->put($path, $bytes, ['visibility' => 'private'])) {
            throw new HttpException(503, 'Penyimpanan KTP belum berhasil. Silakan coba lagi.');
        }
        return ['ktp_disk' => $disk, 'ktp_path' => $path];
    }

    public function response(IdentityDocument $document): StreamedResponse
    {
        $disk = $document->ktp_disk ?? 'local';
        $path = $document->ktp_path;
        $this->validDisk($disk);
        $this->validPath($path);
        if ($disk === 'cloudinary') $bytes = $this->cloud->read($path);
        else {
            abort_unless(Storage::disk('local')->exists($path), 404);
            $bytes = Storage::disk('local')->get($path);
        }
        $type = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        abort_unless(in_array($type, ['image/jpeg', 'image/png', 'image/webp'], true) && strlen($bytes) <= 5 * 1024 * 1024, 404);
        return response()->stream(fn () => print($bytes), 200, [
            'Content-Type' => $type, 'Content-Disposition' => 'inline; filename="identity.'.pathinfo($path, PATHINFO_EXTENSION).'"',
            'Cache-Control' => 'no-store, private', 'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff', 'Referrer-Policy' => 'no-referrer',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; sandbox",
        ]);
    }

    /** Copy + verify first. Keep the original local file even after switching metadata. */
    public function copyLocalToCloud(IdentityDocument $document): bool
    {
        if (($document->ktp_disk ?? 'local') !== 'local') return false;
        $this->validPath($document->ktp_path);
        $local = Storage::disk('local');
        abort_unless($local->exists($document->ktp_path), 404);
        $originalPath = $document->ktp_path;
        $originalUpdatedAt = $document->getRawOriginal('updated_at');
        $bytes = $local->get($originalPath);
        $path = 'identity-documents/'.bin2hex(random_bytes(24)).'.'.$this->extensionFor($bytes);
        $this->cloud->upload($bytes, $path);
        try {
            if (! hash_equals(hash('sha256', $bytes), hash('sha256', $this->cloud->read($path)))) {
                throw new HttpException(503, 'Salinan cloud belum cocok; dokumen lokal tetap digunakan.');
            }
            return DB::transaction(function () use ($document, $originalPath, $originalUpdatedAt, $path): bool {
                $current = IdentityDocument::whereKey($document->id)->lockForUpdate()->firstOrFail();
                if ($current->ktp_disk !== 'local' || $current->ktp_path !== $originalPath || $current->getRawOriginal('updated_at') !== $originalUpdatedAt) {
                    throw new HttpException(409, 'Dokumen berubah selama penyalinan. Silakan ulangi.');
                }
                $current->forceFill(['ktp_disk' => 'cloudinary', 'ktp_path' => $path])->save();
                return true;
            });
        } catch (\Throwable $e) {
            $this->discard(['ktp_disk' => 'cloudinary', 'ktp_path' => $path]);
            throw $e;
        }
    }

    public function discard(array $stored): void
    {
        $disk = $stored['ktp_disk'] ?? 'local';
        $path = $stored['ktp_path'] ?? null;
        if (! $path) return;
        $this->validDisk($disk);
        $this->validPath($path);
        try {
            if ($disk === 'cloudinary') $this->cloud->delete($path);
            elseif (! Storage::disk('local')->delete($path)) throw new \RuntimeException('cleanup-failed');
        } catch (\Throwable) {
            // The new document remains usable even if cleanup needs a retry.
            Log::warning('identity_document_cleanup_pending', ['disk' => $disk]);
        }
    }

    private function validDisk(string $disk): void
    {
        if (! in_array($disk, ['local', 'cloudinary'], true)) throw new HttpException(503, 'Konfigurasi penyimpanan KTP tidak valid.');
    }

    private function extensionFor(string $bytes): string
    {
        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        abort_unless(isset($extensions[$mime]) && strlen($bytes) <= 5 * 1024 * 1024, 422, 'Berkas KTP harus berupa foto JPG, PNG atau WebP maksimal 5 MB.');
        return $extensions[$mime];
    }

    private function validPath(string $path): void
    {
        abort_unless(preg_match('~\A(?:identity-documents|identity/ktp)/[a-zA-Z0-9/_.-]+\z~', $path) && ! str_contains($path, '..'), 404);
    }
}
