<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\IdentityDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IdentityDocumentController extends Controller
{
    /**
     * KTP disimpan di disk privat (bukan 'public'), tidak pernah punya URL langsung.
     */
    private const DISK = 'local';

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $documents = IdentityDocument::query()
            ->with(['user:id,email', 'user.profile:user_id,full_name,phone'])
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.$search.'%';
                $q->whereHas('user', fn ($u) => $u->where('email', 'ilike', $like)
                    ->orWhereHas('profile', fn ($p) => $p->where('full_name', 'ilike', $like)));
            })
            ->latest('uploaded_at')
            ->paginate(20)
            ->withQueryString();

        // NIK disamarkan di daftar; tampil penuh hanya di halaman detail (dan tercatat).
        $documents->getCollection()->each(
            fn (IdentityDocument $d) => $d->setAttribute('nik_masked', $this->maskNik($d->nik))
        );

        return view('admin.identity_documents.index', compact('documents', 'search'));
    }

    public function show(Request $request, IdentityDocument $identityDocument): View
    {
        $identityDocument->load(['user:id,email,account_status', 'user.profile:user_id,full_name,phone']);

        $this->audit($request, 'view_detail', $identityDocument);

        return view('admin.identity_documents.show', ['document' => $identityDocument]);
    }

    /**
     * Menyajikan berkas KTP lewat route terautentikasi.
     */
    public function file(Request $request, IdentityDocument $identityDocument): StreamedResponse
    {
        $path = $identityDocument->ktp_path;
        $disk = Storage::disk(self::DISK);

        // Tolak path aneh dan berkas yang hilang.
        abort_if(str_contains($path, '..') || ! $disk->exists($path), 404);

        $this->audit($request, 'view_file', $identityDocument);

        return $disk->response($path, null, [
            'Cache-Control' => 'no-store, private',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; sandbox",
        ], 'inline');
    }

    private function maskNik(?string $nik): ?string
    {
        if (! $nik) {
            return null;
        }

        return substr($nik, 0, 4).str_repeat('*', 8).substr($nik, -4);
    }

    /**
     * Jejak akses data sensitif. Tidak mencatat NIK atau path berkas.
     */
    private function audit(Request $request, string $action, IdentityDocument $document): void
    {
        Log::channel(config('logging.identity_audit_channel', config('logging.default')))
            ->info('identity_document_access', [
                'action' => $action,
                'document_id' => $document->id,
                'subject_user_id' => $document->user_id,
                'staff_user_id' => $request->user()->id,
                'ip' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 200),
            ]);
    }
}