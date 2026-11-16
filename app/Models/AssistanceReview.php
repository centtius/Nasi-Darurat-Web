<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssistanceReview extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'exception_month' => 'date:Y-m-d',
            'is_current' => 'boolean',
            'approved_budget' => 'decimal:2',
            'reviewed_at' => 'datetime',
        ];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(AssistanceRequest::class, 'request_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}