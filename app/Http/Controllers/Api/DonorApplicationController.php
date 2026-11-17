<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DonorApplication;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DonorApplicationController extends Controller
{
    /**
     * Pelamar: riwayat pendaftaran miliknya sendiri.
     * Operator: antrean pendaftaran (default pending, bisa ?status=).
     */
    public function index(Request $request): JsonResponse
    {
        $user = $this->activeUser($request);

        if ($this->isOperator($user)) {
            $status = $request->query('status', 'pending');

            $items = DonorApplication::query()
                ->with('user.profile:user_id,full_name,phone')
                ->when(
                    in_array($status, ['pending', 'approved', 'rejected'], true),
                    fn ($q) => $q->where('status', $status)
                )
                ->orderBy('submitted_at')
                ->paginate(20);

            return response()->json($items->through(fn ($a) => $this->transform($a, true)));
        }

        $items = DonorApplication::query()
            ->where('user_id', $user->id)
            ->latest('submitted_at')
            ->get()
            ->map(fn ($a) => $this->transform($a, false));

        return response()->json(['data' => $items]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $user = $this->activeUser($request);
        $isOperator = $this->isOperator($user);

        $application = DonorApplication::query()
            ->with('user.profile:user_id,full_name,phone')
            ->whereKey($id)
            ->when(! $isOperator, fn ($q) => $q->where('user_id', $user->id))
            ->first();

        // 404 yang sama untuk "tidak ada" dan "bukan milikmu" agar ID tidak bisa ditebak.
        abort_if(! $application, 404, 'Pendaftaran tidak ditemukan.');

        return response()->json(['data' => $this->transform($application, $isOperator)]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $this->activeUser($request);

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

        $payload = $this->transform($application, false);
        return response()->json($payload + ['data' => $payload], 201);
    }

    public function review(Request $request, DonorApplication $application): JsonResponse
    {
        $reviewer = $this->activeUser($request);

        abort_unless($this->isOperator($reviewer), 403, 'Hanya Operator dapat memeriksa pendaftaran Donatur.');

        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'review_note' => ['nullable', 'string', 'max:2000', 'required_if:decision,rejected'],
        ]);

        $application = DB::transaction(function () use ($reviewer, $application, $data): DonorApplication {
            $locked = DonorApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();

            abort_if($locked->status !== 'pending', 409, 'Pendaftaran sudah diperiksa.');
            abort_if($locked->user_id === $reviewer->id, 403, 'Tidak dapat memeriksa pendaftaran sendiri.');

            $locked->forceFill([
                'status' => $data['decision'],
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_note' => $data['review_note'] ?? null,
            ])->save();

            return $locked;
        });

        $payload = $this->transform($application->load('user.profile:user_id,full_name,phone'), true);
        return response()->json($payload + ['data' => $payload]);
    }

    private function activeUser(Request $request): User
    {
        $user = $request->user();

        abort_if(! $user || $user->account_status !== 'active' || $user->deleted_at !== null, 403, 'Akun tidak aktif.');

        return $user;
    }

    private function isOperator(User $user): bool
    {
        return $user->staff_role === 'operator';
    }

    /**
     * Pelamar tidak perlu melihat reviewed_by (identitas staf), operator boleh.
     */
    private function transform(DonorApplication $a, bool $forStaff): array
    {
        $out = [
            'id' => $a->id,
            'status' => $a->status,
            'submitted_at' => $a->submitted_at,
            'reviewed_at' => $a->reviewed_at,
            'review_note' => $a->review_note,
        ];

        if ($forStaff) {
            $out['user_id'] = $a->user_id;
            $out['applicant'] = [
                'email' => $a->user?->email,
                'full_name' => $a->user?->profile?->full_name,
                'phone' => $a->user?->profile?->phone,
            ];
            $out['reviewed_by'] = $a->reviewed_by;
        }

        return $out;
    }
}