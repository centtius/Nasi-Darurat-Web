<?php

namespace App\Services;

use App\Models\AssistancePolicy;
use App\Models\AssistanceRequest;
use App\Models\AssistanceReview;
use App\Models\Distribution;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class DistributionService
{
    private function guard(User $actor): void
    {
        abort_unless(in_array($actor->staff_role, ['super_admin', 'operator'], true) && $actor->account_status === 'active' && ! $actor->trashed(), 403);
    }

    public function create(User $actor, array $data): Distribution
    {
        $this->guard($actor);
        validator($data, ['request_id' => 'required|integer|min:1'])->validate();

        return DB::transaction(function () use ($actor, $data) {
            $owner = AssistanceRequest::active()->findOrFail($data['request_id'])->user_id;
            DB::table('users')->where('id', $owner)->lockForUpdate()->firstOrFail();
            $request = AssistanceRequest::active()->lockForUpdate()->findOrFail($data['request_id']);
            $review = $request->currentReview()->lockForUpdate()->first();
            if ($request->cancelled_at || ! in_array($request->status, ['pending', 'approved'], true) ||
                ($review && $review->decision !== 'approved')) {
                throw ValidationException::withMessages(['request_id' => 'Permintaan ini tidak dapat dibuatkan penyaluran.']);
            }
            if (Distribution::where('request_id', $request->id)->exists()) {
                throw ValidationException::withMessages(['request_id' => 'Penyaluran untuk pengajuan ini sudah dibuat.']);
            }
            if (! $review) {
                $quota = app(AssistanceQuota::class);
                $policy = DB::table('assistance_policy')->where('id', 1)->first();
                $limit = AssistancePolicy::monthlyLimitFor($request->assistance_type, $policy);
                if ($quota->reserved((int) $request->user_id, type: $request->assistance_type) >= $limit) {
                    if ($request->assistance_type === 'staples') {
                        throw ValidationException::withMessages(['request_id' => 'Kuota reguler Sembako habis. Tinjau pengecualian kuota terlebih dahulu.']);
                    }
                    throw ValidationException::withMessages(['request_id' => 'Kuota bulanan habis. Buka Tinjau Batas Permintaan untuk pengajuan tambahan.']);
                }
                $max = AssistancePolicy::maxCostFor($request->assistance_type, $policy);
                if ($request->assistance_type === 'staples') {
                    // Older clients may still send an amount. The server sets the package value.
                    validator($data, ['assistance_amount' => 'nullable|numeric|min:0|max:'.$max])->validate();
                    $data['assistance_amount'] = AssistancePolicy::STAPLES_MAX;
                }
                $values = validator($data, ['assistance_amount' => 'required|numeric|min:0.01|max:'.$max])->validate();
                if ($request->assistance_type === 'money' && (float) $values['assistance_amount'] > (float) $request->requested_amount) {
                    throw ValidationException::withMessages(['assistance_amount' => 'Nominal penyaluran tidak boleh melebihi nominal yang diminta.']);
                }
                // Audit the real admin's allocation action; there is no separate approval step.
                $review = $request->reviews()->create([
                    'review_type' => 'normal', 'decision' => 'approved', 'is_current' => true,
                    'approved_budget' => $values['assistance_amount'], 'reviewed_by' => $actor->id,
                    'reviewed_at' => now(),
                ]);
                $request->forceFill(['status' => 'approved'])->save();
            }
            if ((float) $review->approved_budget <= 0) {
                throw ValidationException::withMessages(['assistance_amount' => 'Nominal penyaluran harus lebih dari nol.']);
            }
            if ($request->assistance_type === 'staples' && $review->approved_budget > AssistancePolicy::STAPLES_MAX) {
                throw ValidationException::withMessages(['assistance_amount' => 'Nilai Sembako melampaui batas per pengajuan.']);
            }
            $this->startProcessing($request, $review);
            $fees = $this->fees($request, $data);
            $distribution = Distribution::create([
                'request_id' => $request->id, 'review_id' => $review->id, 'operator_id' => $actor->id,
                'assistance_amount' => $review->approved_budget, ...$fees, 'status' => 'preparing',
            ]);

            app(\App\Support\QuotaReviewAlerts::class)->syncForUser((int) $request->user_id);
            return $distribution;
        });
    }

    private function startProcessing(AssistanceRequest $request, AssistanceReview $review): void
    {
        $quota = app(AssistanceQuota::class);
        $month = $quota->currentMonth();
        if (! $request->quota_month) {
            $limit = AssistancePolicy::monthlyLimitFor($request->assistance_type, AssistancePolicy::find(1));
            $ownSlot = $request->status === 'approved' && $review->review_type === 'normal'
                && $review->reviewed_at->gte($month) && $review->reviewed_at->lt($month->copy()->addMonth()) ? 1 : 0;
            $otherSlots = $quota->reserved((int) $request->user_id, $month, $request->assistance_type) - $ownSlot;
            if ($review->review_type === 'quota_exception') {
                if (! $review->exception_month || ! $review->exception_month->isSameMonth($month)) {
                    throw ValidationException::withMessages(['request_id' => 'Pengecualian kuota harus disetujui untuk bulan berjalan.']);
                }
            } elseif ($otherSlots >= $limit) {
                throw ValidationException::withMessages(['request_id' => 'Kuota bulanan habis. Tinjau pengecualian kuota terlebih dahulu.']);
            }
        }
        $request->forceFill(['status' => 'processing',
            'processing_started_at' => $request->processing_started_at ?? now(),
            'quota_month' => $request->quota_month ?? $month->toDateString(),
        ])->save();
    }

    private function fees(AssistanceRequest $request, array $data): array
    {
        if ($request->assistance_type === 'staples' || $request->fulfillment_method === 'external_delivery') {
            return ['shipping_fee' => 0, 'transfer_fee' => 0];
        }

        $values = validator($data, ['shipping_fee' => 'nullable|numeric|min:0|max:999999999999.99',
            'transfer_fee' => 'nullable|numeric|min:0|max:999999999999.99'])->validate();

        return [
            'shipping_fee' => $request->fulfillment_method === 'ranger' ? ($values['shipping_fee'] ?? 0) : 0,
            'transfer_fee' => $request->fulfillment_method === 'transfer' ? ($values['transfer_fee'] ?? 0) : 0,
        ];
    }

    public function update(Distribution $record, User $actor, array $data): Distribution
    {
        $this->guard($actor);

        return DB::transaction(function () use ($record, $data) {
            $locked = Distribution::lockForUpdate()->findOrFail($record->id);
            abort_unless($locked->status === 'preparing', 409, 'Biaya penyaluran yang sudah disalurkan tidak dapat diubah.');
            $fees = $this->fees($locked->request, $data);
            if ($locked->request->assistance_type === 'staples' || $locked->request->fulfillment_method === 'external_delivery') {
                $fees['shipping_fee'] = $locked->shipping_fee;
            }
            $locked->fill($fees)->save();

            return $locked;
        });
    }

    public function disburse(Distribution $record, User $actor, ?string $path = null): Distribution
    {
        $this->guard($actor);
        return DB::transaction(function () use ($record, $path) {
            $owner = AssistanceRequest::active()->findOrFail($record->request_id)->user_id;
            DB::table('users')->where('id', $owner)->lockForUpdate()->firstOrFail();
            $locked = Distribution::lockForUpdate()->findOrFail($record->id);
            $request = AssistanceRequest::active()->lockForUpdate()->findOrFail($locked->request_id);
            $review = $request->currentReview;
            if ($path !== null || $locked->needsTransferProof()) {
                $prefix = 'distribution-proofs/'.$locked->id.'/';
                if (!is_string($path) || !str_starts_with($path, $prefix) || str_contains($path, '..') ||
                    !Storage::disk('local')->exists($path) || Storage::disk('local')->size($path) > 5 * 1024 * 1024 ||
                    !in_array(Storage::disk('local')->mimeType($path), ['image/jpeg', 'image/png', 'image/webp'], true)) {
                    throw ValidationException::withMessages(['proof' => 'Unggah foto bukti transfer JPG, PNG, atau WEBP maksimal 5 MB.']);
                }
            }
            abort_unless($locked->status === 'preparing' && in_array($request->status, ['approved', 'processing'], true) &&
                $review && $review->id === $locked->review_id && $review->decision === 'approved' &&
                (float) $locked->assistance_amount <= (float) $review->approved_budget, 409, 'Penyaluran atau persetujuan sudah berubah.');
            if ($request->fulfillment_method === 'external_delivery' &&
                ! DB::table('deliveries')->where('distribution_id', $locked->id)->whereNotNull('biteship_order_id')->exists()) {
                throw ValidationException::withMessages(['proof' => 'Pesan kurir sebelum mencatat penyaluran.']);
            }
            $this->startProcessing($request, $review);
            $locked->forceFill(['operator_proof_path' => $path, 'disbursed_at' => now(), 'status' => 'disbursed'])->save();

            return $locked;
        });
    }

    public function complete(Distribution $record, User $actor): Distribution
    {
        $this->guard($actor);

        return DB::transaction(function () use ($record) {
            $locked = Distribution::lockForUpdate()->findOrFail($record->id);
            abort_unless($locked->status === 'disbursed' && $locked->disbursed_at && (!$locked->needsTransferProof() || $locked->operator_proof_path), 409, 'Bantuan harus disalurkan terlebih dahulu.');
            $locked->forceFill(['completed_at' => now(), 'status' => 'completed'])->save();
            AssistanceRequest::whereKey($locked->request_id)->update(['status' => 'completed', 'updated_at' => now()]);
            $locked->unsetRelation('request');

            return $locked;
        });
    }
}
