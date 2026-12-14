<?php

namespace App\Services;

use App\Models\DonorApplication;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DonorApplicationReviewService
{
    public function review(DonorApplication $application, User $reviewer, string $decision, ?string $reviewNote): DonorApplication
    {
        abort_unless(in_array($reviewer->staff_role, ['super_admin', 'operator'], true) && $reviewer->account_status === 'active', 403);
        abort_unless(in_array($decision, ['approved', 'rejected'], true), 422, 'Keputusan tidak valid.');

        if ($decision === 'rejected' && trim((string) $reviewNote) === '') {
            throw ValidationException::withMessages(['review_note' => 'Catatan wajib diisi untuk penolakan.']);
        }

        return DB::transaction(function () use ($application, $reviewer, $decision, $reviewNote): DonorApplication {
            $applicant = User::whereKey($application->user_id)->lockForUpdate()->firstOrFail();
            $locked = DonorApplication::query()->whereKey($application->id)->lockForUpdate()->firstOrFail();

            abort_unless($locked->status === 'pending', 409, 'Pendaftaran sudah diperiksa.');
            abort_if($locked->user_id === $reviewer->id, 403, 'Tidak dapat memeriksa pendaftaran sendiri.');

            $locked->forceFill([
                'status' => $decision,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_note' => trim((string) $reviewNote) !== '' ? trim((string) $reviewNote) : null,
            ])->save();

            if ($decision === 'approved') {
                $applicant->forceFill(['app_role' => 'donor'])->save();
                app(\App\Support\FirebaseRelay::class)->record(
                    (int) $applicant->id, (int) $reviewer->id, 'donor',
                    'donor-approved:'.$locked->id, true, true,
                );
            }

            return $locked;
        });
    }
}
