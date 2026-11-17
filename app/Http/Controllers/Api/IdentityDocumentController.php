<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DonorApplication;
use App\Models\IdentityDocument;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class IdentityDocumentController extends Controller
{
    /** Disk privat: tidak boleh punya URL publik. Harus sama dengan Web\IdentityDocumentController. */
    private const DISK = 'local';

    /**
     * Status KTP milik sendiri. Berkas dan NIK penuh tidak pernah dikirim balik.
     */
    public function show(Request $request): JsonResponse
    {
        $user = $this->activeUser($request);
        $document = IdentityDocument::where('user_id', $user->id)->first();

        return response()->json(['data' => $this->transform($document)]);
    }

    /**
     * Unggah atau ganti KTP (satu dokumen per user, user_id unik).
     */
    public function store(Request $request): JsonResponse
    {
        $user = $this->activeUser($request);

        $data = $request->validate([
            'nik' => [
                'required', 'digits:16',
                // NIK yang sama tidak boleh dipakai akun lain.
                Rule::unique('identity_documents', 'nik')->ignore($user->id, 'user_id'),
            ],
            'ktp' => ['required', 'file', 'mimetypes:image/jpeg,image/png', 'mimes:jpg,jpeg,png', 'max:4096'],
        ], [
            'nik.digits' => 'NIK harus 16 digit angka.',
            'nik.unique' => 'NIK sudah terdaftar pada akun lain.',
            'ktp.mimetypes' => 'Berkas KTP harus berupa foto JPG atau PNG.',
            'ktp.max' => 'Ukuran foto KTP maksimal 4 MB.',
        ]);

        // KTP yang sedang/sudah diverifikasi tidak boleh diganti diam-diam.
        abort_if(
            DonorApplication::where('user_id', $user->id)->whereIn('status', ['pending', 'approved'])->exists(),
            409,
            'KTP tidak dapat diganti selama pendaftaran Donatur diproses atau sudah disetujui.'
        );

        // Nama acak, ekstensi dari isi berkas (bukan dari nama kiriman user).
        $file = $request->file('ktp');
        $newPath = $file->storeAs(
            'identity/ktp/'.$user->id,
            bin2hex(random_bytes(16)).'.'.$file->extension(),
            self::DISK
        );

        $oldPath = null;

        try {
            $document = DB::transaction(function () use ($user, $data, $newPath, &$oldPath): IdentityDocument {
                $existing = IdentityDocument::where('user_id', $user->id)->lockForUpdate()->first();
                $oldPath = $existing?->ktp_path;

                if ($existing) {
                    $existing->forceFill([
                        'nik' => $data['nik'],
                        'ktp_path' => $newPath,
                        'uploaded_at' => now(),
                    ])->save();

                    return $existing;
                }

                return IdentityDocument::forceCreate([
                    'user_id' => $user->id,
                    'nik' => $data['nik'],
                    'ktp_path' => $newPath,
                    'uploaded_at' => now(),
                ]);
            });
        } catch (\Throwable $e) {
            // Gagal simpan DB: jangan tinggalkan berkas yatim.
            Storage::disk(self::DISK)->delete($newPath);
            throw $e;
        }

        // Hapus berkas lama hanya setelah DB berhasil.
        if ($oldPath && $oldPath !== $newPath) {
            Storage::disk(self::DISK)->delete($oldPath);
        }

        return response()->json(['data' => $this->transform($document)], 201);
    }

    private function activeUser(Request $request)
    {
        $user = $request->user();

        abort_if(! $user || $user->account_status !== 'active' || $user->deleted_at !== null, 403, 'Akun tidak aktif.');

        return $user;
    }

    private function transform(?IdentityDocument $document): array
    {
        if (! $document) {
            return ['uploaded' => false, 'nik_masked' => null, 'uploaded_at' => null];
        }

        $nik = $document->nik;

        return [
            'uploaded' => true,
            'nik_masked' => $nik ? substr($nik, 0, 4).str_repeat('*', 8).substr($nik, -4) : null,
            'uploaded_at' => $document->uploaded_at,
        ];
    }
}