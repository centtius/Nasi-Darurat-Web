<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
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
    public function store(Request $request, AssistanceRequest $assistanceRequest): JsonResponse
    {
        abort_unless($request->user()->staff_role === 'operator', 403, 'Hanya Operator dapat memeriksa pengajuan bantuan.');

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

        if ($type === 'quota_exception' && Carbon::createFromFormat('Y-m-d', $data['exception_month'])->day !== 1) {
            throw ValidationException::withMessages(['exception_month' => 'Bulan pengecualian harus tanggal 1 (contoh 2026-11-01).']);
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
}