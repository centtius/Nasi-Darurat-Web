<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Donation extends Model
{
    protected $fillable = [
        'donor_id',
        'type',
        'payment_destination_id',
        'amount',
        'status',
        'order_id',
        'gateway',
        'gateway_transaction_id',
        'payment_method',
        'invoice_url',
        'expires_at',
        'paid_at',
        'gateway_payload',
        'payment_proof_path',
        'proof_submitted_at',
        'reviewed_by',
        'reviewed_at',
        'review_note',
    ];

    protected function casts(): array
    {
        return [
            'amount'             => 'decimal:2',
            'gateway_payload'    => 'array',
            'paid_at'            => 'datetime',
            'expires_at'         => 'datetime',
            'proof_submitted_at' => 'datetime',
            'reviewed_at'        => 'datetime',
        ];
    }

    public function paymentDestination(): BelongsTo
    {
        return $this->belongsTo(PaymentDestination::class, 'payment_destination_id');
    }

    public function donor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'donor_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(DonationItem::class);
    }
}