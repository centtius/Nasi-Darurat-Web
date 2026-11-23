<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssistancePolicy extends Model
{
    protected $table = 'assistance_policy';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'monthly_request_limit' => 'integer',
            'max_request_cost' => 'decimal:2',
        ];
    }
}
