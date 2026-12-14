<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AssistanceQuota
{
    public function currentMonth(): Carbon
    {
        return Carbon::now('Asia/Jakarta')->startOfMonth();
    }

    public function used(int $userId, ?Carbon $month = null, string $type = 'money'): int
    {
        $month ??= $this->currentMonth();

        return DB::table('assistance_requests')
            ->where('user_id', $userId)
            ->where('assistance_type', $type === 'staples' ? '=' : '<>', 'staples')
            ->whereNull('deleted_at')
            ->where('quota_month', $month->toDateString())
            ->count();
    }

    /**
     * Count processed requests plus normal approvals that have reserved a
     * monthly slot but have not started processing yet.
     */
    public function reserved(int $userId, ?Carbon $month = null, string $type = 'money'): int
    {
        $month ??= $this->currentMonth();
        $monthStart = $month->copy()->startOfMonth();

        $approved = DB::table('assistance_requests as ar')
            ->where('ar.user_id', $userId)
            ->where('ar.assistance_type', $type === 'staples' ? '=' : '<>', 'staples')
            ->whereNull('ar.deleted_at')
            ->whereNull('ar.quota_month')
            ->where('ar.status', 'approved')
            ->whereExists(function ($query) use ($monthStart): void {
                $query->selectRaw('1')
                    ->from('assistance_reviews as r')
                    ->whereColumn('r.request_id', 'ar.id')
                    ->where('r.is_current', true)
                    ->where('r.review_type', 'normal')
                    ->where('r.decision', 'approved')
                    ->where('r.reviewed_at', '>=', DB::getDriverName() === 'pgsql' ? $monthStart->toIso8601String() : $monthStart->copy()->utc()->format('Y-m-d H:i:s'))
                    ->where('r.reviewed_at', '<', DB::getDriverName() === 'pgsql' ? $monthStart->copy()->addMonth()->toIso8601String() : $monthStart->copy()->addMonth()->utc()->format('Y-m-d H:i:s'));
            })
            ->count();

        return $this->used($userId, $month, $type) + $approved;
    }

    // Hold open applications until review. A rejection or cancellation releases the slot.
    public function staplesInUse(int $userId): int
    {
        $month = $this->currentMonth();
        $pending = DB::table('assistance_requests')
            ->where('user_id', $userId)->where('assistance_type', 'staples')
            ->whereNull('deleted_at')->whereNull('cancelled_at')->whereNull('quota_month')
            ->where('status', 'pending')
            ->where('created_at', '>=', DB::getDriverName() === 'pgsql'
                ? $month->toIso8601String() : $month->copy()->utc()->toDateTimeString())
            ->count();
        return $pending + $this->reserved($userId, $month, 'staples');
    }
}
