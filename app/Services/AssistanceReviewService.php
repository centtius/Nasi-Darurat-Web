<?php

namespace App\Services;

use App\Models\AssistancePolicy;
use App\Models\AssistanceRequest;
use App\Models\AssistanceReview;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssistanceReviewService
{
    public function __construct(private readonly AssistanceQuota $quota) {}

    public function review(
        AssistanceRequest $assistanceRequest,
        User $actor,
        string $reviewType,
        string $decision,
        ?float $approvedBudget,
        ?string $reviewNote,
    ): AssistanceReview {
        abort_unless(in_array($reviewType, ['normal', 'quota_exception'], true), 422, 'Jenis pemeriksaan tidak valid.');
        abort_unless(in_array($decision, ['approved', 'rejected'], true), 422, 'Keputusan tidak valid.');
        abort_if($actor->account_status !== 'active', 403, 'Akun tidak aktif.');
        abort_unless($actor->staff_role === 'super_admin', 403, 'Review hanya dapat dilakukan Super Admin.');

        if ($reviewType === 'quota_exception' && trim((string) $reviewNote) === '') {
            throw ValidationException::withMessages(['review_note' => 'Catatan justifikasi wajib diisi.']);
        }

        return DB::transaction(function () use ($assistanceRequest, $actor, $reviewType, $decision, $approvedBudget, $reviewNote): AssistanceReview {
            DB::table('users')->where('id', $assistanceRequest->user_id)->lockForUpdate()->firstOrFail();

            $request = AssistanceRequest::active()
                ->whereKey($assistanceRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_if($request->user_id === $actor->id, 403, 'Tidak dapat memeriksa pengajuan sendiri.');

            $month = $this->quota->currentMonth();
            $policy = AssistancePolicy::query()->whereKey(1)->lockForUpdate()->first();
            $type = $request->assistance_type;
            $limit = AssistancePolicy::monthlyLimitFor($type, $policy);
            $maxCost = AssistancePolicy::maxCostFor($type, $policy);
            $reserved = $this->quota->reserved((int) $request->user_id, $month, $type);
            abort_if($type === 'staples' && ($reviewType === 'quota_exception' ||
                ($decision === 'approved' && $reserved >= $limit)), 409, 'Sembako maksimal '.$limit.' kali per bulan.');

            if ($reviewType === 'normal') {
                abort_unless($request->status === 'pending', 409, 'Pengajuan sudah diperiksa.');
                abort_if(
                    $reserved >= $limit && ($type !== 'staples' || $decision === 'approved'),
                    409,
                    'Kuota bulanan sudah habis. Pengajuan tambahan harus ditinjau Super Admin melalui web.'
                );
            } else {
                abort_unless(in_array($request->status, ['pending', 'approved'], true), 409, 'Status pengajuan tidak memungkinkan pengecualian kuota.');
                abort_if($reserved < $limit, 409, 'Kuota bulanan belum habis; gunakan review reguler.');
                abort_if(
                    $request->reviews()
                        ->where('is_current', true)
                        ->where('review_type', 'quota_exception')
                        ->whereDate('exception_month', $month->toDateString())
                        ->exists(),
                    409,
                    'Pengajuan ini sudah mendapat keputusan pengecualian untuk bulan ini.'
                );
            }

            if ($decision === 'approved') {
                if ($reviewType === 'quota_exception') {
                    $previous = $request->reviews()->where('is_current', true)->first();
                    $approvedBudget = $previous?->decision === 'approved' && $previous->approved_budget
                        ? min((float) $previous->approved_budget, $maxCost)
                        : $maxCost;
                    if ($request->assistance_type === 'money') {
                        $approvedBudget = min($approvedBudget, (float) $request->requested_amount);
                    }
                }

                if ($approvedBudget !== null) {
                    $approvedBudget = round($approvedBudget, 2);
                }

                if ($approvedBudget === null || $approvedBudget <= 0 || $approvedBudget > round($maxCost, 2)) {
                    throw ValidationException::withMessages([
                        'approved_budget' => 'Anggaran persetujuan wajib diisi dan tidak boleh melebihi batas kebijakan.',
                    ]);
                }

                if ($request->assistance_type === 'money' && $approvedBudget > (float) $request->requested_amount) {
                    throw ValidationException::withMessages([
                        'approved_budget' => 'Anggaran tidak boleh melebihi nominal yang diminta.',
                    ]);
                }
            } else {
                $approvedBudget = null;
                if (trim((string) $reviewNote) === '') {
                    throw ValidationException::withMessages(['review_note' => 'Catatan wajib diisi untuk penolakan.']);
                }
            }

            $request->reviews()->where('is_current', true)->update(['is_current' => false]);

            $review = $request->reviews()->create([
                'review_type' => $reviewType,
                'decision' => $decision,
                'exception_month' => $reviewType === 'quota_exception' ? $month->toDateString() : null,
                'is_current' => true,
                'approved_budget' => $approvedBudget,
                'reviewed_by' => $actor->id,
                'review_note' => trim((string) $reviewNote) !== '' ? trim((string) $reviewNote) : null,
                'reviewed_at' => now(),
            ]);

            $request->forceFill(['status' => $decision])->save();

            DB::table('notifications')->insert([
                'user_id' => $request->user_id,
                'type' => $reviewType === 'quota_exception' ? 'assistance.quota_exception' : 'assistance.review',
                'title' => $reviewType === 'quota_exception'
                    ? ($decision === 'approved' ? 'Pengajuan tambahan disetujui' : 'Pengajuan tambahan ditolak')
                    : ($decision === 'approved' ? 'Pengajuan bantuan disetujui' : 'Pengajuan bantuan ditolak'),
                'body' => $reviewType === 'quota_exception'
                    ? ($decision === 'approved'
                        ? 'Pengajuan bantuan tambahanmu disetujui sebagai pengecualian kuota bulan ini.'
                        : 'Pengajuan bantuan tambahanmu tidak dapat disetujui karena melebihi kuota bulanan.')
                    : ($decision === 'approved'
                        ? 'Pengajuan bantuanmu telah disetujui.'
                        : 'Pengajuan bantuanmu ditolak. Buka aplikasi untuk melihat catatan admin.'),
                'data' => json_encode(['request_id' => (int) $request->id], JSON_THROW_ON_ERROR),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            app(\App\Support\QuotaReviewAlerts::class)->syncForUser((int) $request->user_id);
            return $review;
        });
    }
}
