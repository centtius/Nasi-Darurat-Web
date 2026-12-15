<?php

namespace App\Support;

use App\Filament\Pages\ReviewQuotaLimit;
use App\Models\AssistancePolicy;
use App\Models\User;
use App\Services\AssistanceQuota;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class QuotaReviewAlerts
{
    public const TYPE = 'admin.quota_review';

    public function enabled(int $admin): bool
    {
        return AdminNotificationSettings::enabled($admin, 'assistance_request');
    }
    public function waiting(int $user)
    {
        $month = OperationalAlerts::now()->startOfMonth()->toDateString();

        return DB::table('assistance_requests as ar')->where('ar.user_id', $user)
            ->where(function ($query) use ($user) {
                $quota = app(AssistanceQuota::class);
                $policy = AssistancePolicy::find(1);
                $money = $quota->reserved($user) >= AssistancePolicy::monthlyLimitFor('money', $policy);
                $staples = $quota->reserved($user, type: 'staples') >= AssistancePolicy::monthlyLimitFor('staples', $policy);
                if (!$money && !$staples) {
                    $query->whereRaw('1 = 0');
                } elseif (!$money) {
                    $query->where('ar.assistance_type', 'staples');
                } elseif (!$staples) {
                    $query->where('ar.assistance_type', '<>', 'staples');
                }
            })
            ->whereNull('ar.deleted_at')->whereNull('ar.cancelled_at')->whereNull('ar.quota_month')
            ->whereIn('ar.status', ['pending', 'approved'])
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('assistance_reviews as r')
                ->whereColumn('r.request_id', 'ar.id')->where('r.is_current', true)
                ->where(function ($q) use ($month) {
                    $q->where(fn ($q) => $q->where('r.review_type', 'normal')->where('r.decision', 'approved'))
                        ->orWhere(fn ($q) => $q->where('r.review_type', 'quota_exception')->where('r.exception_month', $month));
                }));
    }

    public function syncForUser(int $user): void
    {
        DB::transaction(function () use ($user) {
            if (! User::whereKey($user)->where('account_status', 'active')->lockForUpdate()->first()) {
                return;
            }
            $admins = User::where('staff_role', 'super_admin')->where('account_status', 'active')->get();
            $month = OperationalAlerts::now()->startOfMonth()->toDateString();
            foreach ($this->waiting($user)->orderBy('ar.id')->get(['ar.id', 'ar.assistance_type']) as $request) {
                $limit = OperationalAlerts::monthlyLimit($request->assistance_type);
                $category = $request->assistance_type === 'staples' ? 'Sembako' : 'dana makan atau obat';
                foreach ($admins as $admin) {
                    if (! $this->enabled($admin->id)) {
                        continue;
                    }
                    $existing = DB::table('notifications')->where('user_id', $admin->id)->where('type', self::TYPE)
                        ->where('data->request_id', $request->id)->where('data->month', $month)->exists();
                    if ($existing) {
                        continue;
                    }
                    DB::table('notifications')->insert([
                        'user_id' => $admin->id, 'type' => self::TYPE,
                        'title' => 'Pengajuan melewati batas bulanan',
                        'body' => 'Pengajuan tambahan '.$category.' setelah batas '.$limit.' kali per bulan memerlukan tinjauan admin.',
                        'data' => json_encode(['request_id' => (int) $request->id, 'owner_id' => $user, 'month' => $month], JSON_THROW_ON_ERROR),
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                    app(FirebaseRelay::class)->record($admin->id, $user, 'recipient', 'quota-review:'.$month.':'.$request->id, true, true);
                }
            }
        });
    }

    public function forAdmin(User $admin): array
    {
        app(SupportInbox::class)->staff($admin);
        if (! $this->enabled($admin->id)) {
            return [];
        }
        $month = OperationalAlerts::now()->startOfMonth()->toDateString();
        $eligible = array_column(OperationalAlerts::quotaUsers(), 'user_id');
        $rows = DB::table('notifications')->where('user_id', $admin->id)->where('type', self::TYPE)
            ->whereNull('read_at')->where('data->month', $month)->orderByDesc('id')->get();
        $items = [];
        foreach ($rows as $row) {
            $data = json_decode($row->data, true);
            if (! in_array($data['owner_id'], $eligible) || ! $this->waiting($data['owner_id'])->where('ar.id', $data['request_id'])->exists()) {
                continue;
            }
            $items[] = ['id' => $row->id, 'title' => $row->title, 'body' => $row->body,
                'url' => ReviewQuotaLimit::getUrl(['user' => $data['owner_id']]), 'request_id' => $data['request_id']];
        }

        return $items;
    }

    public function read(User $admin, ?int $id = null, ?int $owner = null): void
    {
        app(SupportInbox::class)->staff($admin);
        DB::table('notifications')->where('user_id', $admin->id)->where('type', self::TYPE)->whereNull('read_at')
            ->when($id !== null, fn ($q) => $q->where('id', $id))
            ->when($owner !== null, fn ($q) => $q->where('data->owner_id', $owner))
            ->update(['read_at' => now(), 'updated_at' => now()]);
    }
}
