<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DonorApplication;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DonorApplicationController extends Controller
{
    /** Riwayat pendaftaran milik akun sendiri. */
    public function index(Request $request): JsonResponse
    {
        $user = $this->activeUser($request);

        $items = DonorApplication::query()
            ->where('user_id', $user->id)
            ->latest('submitted_at')
            ->get()
            ->map(fn ($a) => $this->transform($a));

        return response()->json(['data' => $items]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $user = $this->activeUser($request);

        $application = DonorApplication::query()
            ->whereKey($id)
            ->where('user_id', $user->id)
            ->first();

        // 404 yang sama untuk "tidak ada" dan "bukan milikmu" agar ID tidak bisa ditebak.
        abort_if(! $application, 404, 'Pendaftaran tidak ditemukan.');

        return response()->json(['data' => $this->transform($application)]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $this->activeUser($request);
        abort_unless($user->staff_role === null && $user->app_role === 'recipient', 403, 'Pendaftaran Donatur hanya tersedia untuk akun Penerima.');

        $request->validate(['donor_terms_accepted' => ['required', 'accepted']], [
            'donor_terms_accepted.required' => 'Setujui Syarat dan Ketentuan Donatur terlebih dahulu.',
            'donor_terms_accepted.accepted' => 'Setujui Syarat dan Ketentuan Donatur terlebih dahulu.',
        ]);

        try {
            $application = DB::transaction(function () use ($user): DonorApplication {
                User::whereKey($user->id)->lockForUpdate()->firstOrFail();

                abort_if(
                    DonorApplication::where('user_id', $user->id)
                        ->whereIn('status', ['pending', 'approved'])
                        ->exists(),
                    409,
                    'Pendaftaran Donatur sudah ada.'
                );

                return DonorApplication::forceCreate([
                    'user_id' => $user->id,
                    'status' => 'pending',
                    'submitted_at' => now(),
                ]);
            });
        } catch (QueryException $e) {
            // Unique index donor_one_open sebagai pengaman terakhir saat terjadi balapan.
            if ($e->getCode() === '23505') {
                abort(409, 'Pendaftaran Donatur sudah ada.');
            }
            throw $e;
        }

        $payload = $this->transform($application);
        return response()->json($payload + ['data' => $payload], 201);
    }

    private function activeUser(Request $request): User
    {
        $user = $request->user();

        abort_if(! $user || $user->account_status !== 'active' || $user->deleted_at !== null, 403, 'Akun tidak aktif.');

        return $user;
    }

    private function transform(DonorApplication $a): array
    {
        return [
            'id' => $a->id,
            'status' => $a->status,
            'submitted_at' => $a->submitted_at,
            'reviewed_at' => $a->reviewed_at,
            'review_note' => $a->review_note,
        ];
    }
}