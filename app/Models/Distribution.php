<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Distribution extends Model
{
    protected $fillable = ['request_id', 'review_id', 'operator_id', 'assistance_amount', 'shipping_fee', 'transfer_fee', 'status', 'operator_proof_path', 'disbursed_at', 'completed_at', 'stopped_at'];

    public function needsTransferProof(): bool
    {
        return $this->request?->fulfillment_method === 'transfer'
            || in_array($this->request?->assistance_type, ['money', 'cash'], true);
    }

    public function request(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(AssistanceRequest::class, 'request_id');
    }
}
