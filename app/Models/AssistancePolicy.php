<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssistancePolicy extends Model
{
    public const STAPLES_LIMIT = 2;
    public const STAPLES_MAX = 100000;

    public static function monthlyLimitFor(string $type, ?object $policy): int
    {
        return $type === 'staples'
            ? (int) ($policy?->sembako_monthly_request_limit ?? self::STAPLES_LIMIT)
            : (int) ($policy?->monthly_request_limit ?: 3);
    }

    public static function maxCostFor(string $type, ?object $policy): float
    {
        return $type === 'staples'
            ? (float) ($policy?->sembako_max_request_cost ?? self::STAPLES_MAX)
            : (float) ($policy?->max_request_cost ?: 30000);
    }

    protected $table = 'assistance_policy';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'monthly_request_limit' => 'integer',
            'max_request_cost' => 'decimal:2',
            'sembako_monthly_request_limit' => 'integer',
            'sembako_max_request_cost' => 'decimal:2',
        ];
    }
}
