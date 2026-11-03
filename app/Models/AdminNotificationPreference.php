<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdminNotificationPreference extends Model
{
    protected $fillable = [
        'user_id',
        'new_donor_application',
        'incoming_donation',
        'assistance_request',
        'aid_distribution',
        'incoming_message',
    ];

    protected function casts(): array
    {
        return [
            'new_donor_application' => 'boolean',
            'incoming_donation' => 'boolean',
            'assistance_request' => 'boolean',
            'aid_distribution' => 'boolean',
            'incoming_message' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
