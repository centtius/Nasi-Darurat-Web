<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AssistancePolicy;
use App\Models\AssistanceRequest;
use App\Models\AssistanceReview;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AssistanceReviewController extends Controller
{
    /** Nilai default sama dengan migration assistance_policy, dipakai bila baris kebijakan belum ada. */
    private const DEFAULT_MAX_REQUEST_COST = 30000;

    public function store(Request $request, AssistanceRequest $assistanceRequest): JsonResponse
    {
        abort_unless($request->user()->staff_role === 'operator', 403, 'Hanya Operator dapat memeriksa pengajuan bantuan.');
        abort_if($request->user()->account_status !== 'active', 403, 'Akun tidak aktif.');

        $data = $request->validate([
            'review_type' => ['nullable', Rule::in(['normal', 'quota_exception'])],
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'approved_budget' => ['required_if:decision,approved', 'nullable', 'numeric', 'gt:0', 'max:999999999999.99', 'prohibited_if:decision,rejected'],
            'exception_month' => ['required_if:review_type,quota_exception', 'nullable', 'date_format:Y-m-d', 'prohibited_unless:review_type,quota_exception'],
            'review_note' => ['nullable', 'string', 'max:2000', 'required_if:decision,rejected', 'required_if:review_type,quota_exception'],
        ], [
            'approved_budget.required_if' => 'Anggaran yang disetujui wajib diisi.',
            'review_note.required_if' => 'Catatan wajib diisi untuk penolakan dan pengecualian kuota.',
        ]);

        $type = $data['review_type'] ?? 'normal';

        if ($type === 'quota_exception') {
            $month = Carbon::createFromFormat('Y-m-d', $data['exception_month'], 'Asia/Jakarta')->startOfDay();

            if ($month->day !== 1) {
                throw ValidationException::withMessages(['exception_month' => 'Bulan pengecualian harus tanggal 1 (contoh 2026-11-01).']);
            }

            // Pengecualian untuk bulan yang sudah lewat tidak ada gunanya (kuota dihitung per bulan berjalan, zona Asia/Jakarta).
            if ($month->lt(Carbon::now('Asia/Jakarta')->startOfMonth())) {
                throw ValidationException::withMessages(['exception_month' => 'Bulan pengecualian tidak boleh bulan yang sudah lewat.']);
            }
        }

        $review = DB::transaction(function () use ($request, $assistanceRequest, $data, $type): AssistanceReview {
            $locked = AssistanceRequest::active()->whereKey($assistanceRequest->id)->lockForUpdate()->firstOrFail();

            abort_if($locked->user_id === $request->user()->id, 403, 'Tidak dapat memeriksa pengajuan sendiri.');

            if ($type === 'normal') {
                abort_unless($locked->status === 'pending', 409, 'Pengajuan sudah diperiksa.');
            } else {
                // Asumsi: pengecualian kuota boleh selama belum diproses/dibatalkan.
                abort_unless(in_array($locked->status, ['pending', 'approved', 'rejected'], true), 409, 'Status pengajuan tidak memungkinkan pengecualian kuota.');
            }

            if ($data['decision'] === 'approved') {
                $this->guardBudget($locked, (float) $data['approved_budget']);
            }

            // Hanya boleh ada satu review aktif per pengajuan (unique index request_one_current_review).
            AssistanceReview::where('request_id', $locked->id)->where('is_current', true)->update(['is_current' => false]);

            $review = AssistanceReview::forceCreate([
                'request_id' => $locked->id,
                'review_type' => $type,
                'decision' => $data['decision'],
                'exception_month' => $type === 'quota_exception' ? $data['exception_month'] : null,
                'is_current' => true,
                'approved_budget' => $data['decision'] === 'approved' ? $data['approved_budget'] : null,
                'reviewed_by' => $request->user()->id,
                'review_note' => $data['review_note'] ?? null,
                'reviewed_at' => now(),
            ]);

            $locked->forceFill(['status' => $data['decision']])->save();

            return $review;
        });

        return response()->json($review->refresh(), 201);
    }

    public function index(Request $request, AssistanceRequest $assistanceRequest): JsonResponse
    {
        abort_unless($request->user()->staff_role === 'operator', 403, 'Hanya Operator dapat melihat riwayat review.');

        return response()->json(
            $assistanceRequest->reviews()->with('reviewer.profile')->orderByDesc('reviewed_at')->get()
        );
    }

    /**
     * Anggaran yang disetujui tidak boleh melewati batas kebijakan,
     * dan untuk bantuan uang tidak boleh melebihi nominal yang diminta.
     */
    private function guardBudget(AssistanceRequest $request, float $budget): void
    {
        $maxCost = (float) (AssistancePolicy::query()->whereKey(1)->value('max_request_cost') ?? self::DEFAULT_MAX_REQUEST_COST);

        if (round($budget, 2) > round($maxCost, 2)) {
            throw ValidationException::withMessages([
                'approved_budget' => 'Anggaran melebihi batas maksimal per pengajuan (Rp '.number_format($maxCost, 0, ',', '.').').',
            ]);
        }

        if ($request->assistance_type === 'money' && round($budget, 2) > round((float) $request->requested_amount, 2)) {
            throw ValidationException::withMessages([
                'approved_budget' => 'Anggaran tidak boleh melebihi nominal yang diminta (Rp '.number_format((float) $request->requested_amount, 0, ',', '.').').',
            ]);
        }
    }
}