<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AssistanceRequest extends Model
{
    protected $guarded = [];

    protected $hidden = ['deleted_by'];

    public function staplesPackageAmount(?float $packageCost = null): ?float
    {
        if ($this->assistance_type !== 'staples') {
            return null;
        }

        return (float) ($this->currentReview?->approved_budget ?? $packageCost
            ?? AssistancePolicy::maxCostFor('staples', AssistancePolicy::find(1)));
    }

    protected function casts(): array
    {
        return [
            'requested_amount' => 'decimal:2',
            'latitude' => 'decimal:6',
            'longitude' => 'decimal:6',
            'processing_started_at' => 'datetime',
            'quota_month' => 'date:Y-m-d',
            'cancelled_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('deleted_at');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(AssistanceReview::class, 'request_id');
    }

    public function currentReview(): HasOne
    {
        return $this->hasOne(AssistanceReview::class, 'request_id')->where('is_current', true);
    }
}
