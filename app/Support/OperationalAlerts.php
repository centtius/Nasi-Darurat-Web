<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Satu sumber kebenaran untuk tiga antrean "Perlu Perhatian Segera":
 *   1. Pengecualian kuota   2. Pengiriman terlambat   3. Laporan perilaku pengguna
 * Dipakai oleh kartu di dashboard DAN halaman tinjauan, supaya angkanya selalu sama.
 *
 * (Deteksi duplikasi akun dihapus: keunikan NIK/telepon dijaga oleh aplikasi dan database.)
 */
class OperationalAlerts
{
    public const TZ = 'Asia/Jakarta';
    public const LATE_HOURS = 4;          // pengantaran dianggap tertunda

    public static function now(): Carbon
    {
        return Carbon::now(self::TZ);
    }

    public static function monthlyLimit(): int
    {
        $row = DB::selectOne('SELECT monthly_request_limit FROM assistance_policy WHERE id = 1');

        return (int) ($row->monthly_request_limit ?? 3) ?: 3;
    }

    public static function hasActionsTable(): bool
    {
        return Schema::hasTable('admin_case_actions');
    }

    /** Penugasan Ranger berstatus in_transit lebih dari LATE_HOURS jam dan belum ditandai selesai oleh admin. */
    public static function lateDeliveries(): array
    {
        $extra = self::hasActionsTable()
            ? " AND NOT EXISTS (SELECT 1 FROM admin_case_actions c
                  WHERE c.case_type = 'delivery_issue' AND c.delivery_id = ra.delivery_id
                    AND c.action = 'resolved' AND c.created_at >= ra.started_at)"
            : '';

        return DB::select(
            "SELECT ra.id AS assignment_id, ra.delivery_id, ra.ranger_user_id, ra.started_at
             FROM ranger_assignments ra
             WHERE ra.status = 'in_transit' AND ra.started_at IS NOT NULL
               AND ra.started_at < CAST(? AS timestamptz){$extra}
             ORDER BY ra.started_at ASC",
            [self::now()->subHours(self::LATE_HOURS)->toIso8601String()]
        );
    }

    /**
     * Akun yang jatah permintaan bulan ininya habis DAN masih punya pengajuan tambahan yang
     * menunggu keputusan Super Admin (belum diproses, belum punya keputusan pengecualian bulan ini).
     */
    public static function quotaUsers(): array
    {
        $users = [];
        foreach (['money', 'staples'] as $type) {
            foreach (self::quotaUsersFor($type) as $row) {
                if (! isset($users[$row->user_id]) || $row->used > $users[$row->user_id]->used) {
                    $users[$row->user_id] = $row;
                }
            }
        }
        return array_values($users);
    }

    private static function quotaUsersFor(string $type): array
    {
        $comparison = $type === 'staples' ? '=' : '<>';
        $limit = $type === 'staples' ? \App\Models\AssistancePolicy::STAPLES_LIMIT : self::monthlyLimit();
        $month = self::now()->startOfMonth()->toDateString();
        $monthStart = self::now()->startOfMonth();
        $nextMonth = $monthStart->copy()->addMonth();

        $timestamp = DB::getDriverName() === 'pgsql' ? 'CAST(? AS timestamptz)' : '?';
        $format = DB::getDriverName() === 'pgsql' ? 'Y-m-d\TH:i:sP' : 'Y-m-d H:i:s';
        $startBinding = DB::getDriverName() === 'pgsql' ? $monthStart->format($format) : $monthStart->copy()->utc()->format($format);
        $endBinding = DB::getDriverName() === 'pgsql' ? $nextMonth->format($format) : $nextMonth->copy()->utc()->format($format);
        return DB::select(
            "SELECT u.user_id, u.used
             FROM (
                 SELECT user_id, COUNT(*) AS used
                 FROM (
                     SELECT user_id, id FROM assistance_requests
                     WHERE deleted_at IS NULL AND quota_month = ? AND assistance_type {$comparison} 'staples'
                     UNION ALL
                     SELECT ar.user_id, ar.id
                     FROM assistance_requests ar
                     WHERE ar.deleted_at IS NULL AND ar.quota_month IS NULL AND ar.status = 'approved' AND ar.assistance_type {$comparison} 'staples'
                       AND EXISTS (
                           SELECT 1 FROM assistance_reviews r
                           WHERE r.request_id = ar.id AND r.is_current
                             AND r.review_type = 'normal' AND r.decision = 'approved'
                             AND r.reviewed_at >= {$timestamp}
                             AND r.reviewed_at < {$timestamp}
                       )
                 ) allocations
                 GROUP BY user_id HAVING COUNT(*) >= ?
             ) u
             WHERE EXISTS (
                 SELECT 1 FROM assistance_requests w
                 WHERE w.user_id = u.user_id AND w.deleted_at IS NULL AND w.cancelled_at IS NULL
                   AND w.status IN ('pending', 'approved') AND w.quota_month IS NULL AND w.assistance_type {$comparison} 'staples'
                   AND NOT EXISTS (
                       SELECT 1 FROM assistance_reviews r
                       WHERE r.request_id = w.id AND r.is_current
                         AND r.review_type = 'quota_exception' AND r.exception_month = ?
                   )
                   AND NOT EXISTS (
                       SELECT 1 FROM assistance_reviews r
                       WHERE r.request_id = w.id AND r.is_current
                         AND r.review_type = 'normal' AND r.decision = 'approved'
                   )
             )
             ORDER BY u.used DESC, u.user_id",
            [$month, $startBinding, $endBinding, $limit, $month]
        );
    }

    /** Laporan perilaku (abuse_reports) yang belum ditinjau, paling lama di urutan pertama. */
    public static function openReports(): array
    {
        if (! Schema::hasTable('abuse_reports')) {
            return [];
        }

        return DB::select(
            "SELECT id, reported_user_id, request_id, created_at
             FROM abuse_reports
             WHERE status IN ('pending', 'reviewing')
             ORDER BY created_at ASC, id ASC"
        );
    }

    // ------------------------------------------------------------------
    // Pembantu tampilan
    // ------------------------------------------------------------------
    public static function fmt($ts, string $format = 'd M Y, H.i'): string
    {
        if (! $ts) {
            return '—';
        }

        return Carbon::parse($ts)->timezone(self::TZ)->locale('id')->translatedFormat($format);
    }

    public static function hoursSince($ts): int
    {
        return max(0, intdiv(self::now()->getTimestamp() - Carbon::parse($ts)->getTimestamp(), 3600));
    }

    public static function initials(?string $name): string
    {
        $p = preg_split('/\s+/', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return mb_strtoupper(mb_substr($p[0] ?? '?', 0, 1) . mb_substr($p[1] ?? '', 0, 1));
    }

    public static function userCode(int $id): string
    {
        return 'USR-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
    }

    public static function maskNik(?string $nik): string
    {
        return $nik ? substr($nik, 0, 4) . str_repeat('•', max(strlen($nik) - 8, 0)) . substr($nik, -4) : '—';
    }

    public static function typeLabel(?string $type): string
    {
        return ['money' => 'Bantuan Uang', 'food' => 'Makanan Siap Saji', 'staples' => 'Bahan Pokok'][$type] ?? '—';
    }

    /** @return array{0:string,1:string} [label, nada] */
    public static function status(?string $s): array
    {
        return [
            'pending'    => ['Permintaan Masuk', 'yellow'],
            'approved'   => ['Diproses', 'blue'],
            'rejected'   => ['Ditolak', 'red'],
            'processing' => ['Diproses', 'blue'],
            'dispatched' => ['Dikirim', 'blue'],
            'completed'  => ['Tersalurkan', 'green'],
            'cancelled'  => ['Dibatalkan', 'gray'],
        ][$s] ?? [(string) $s, 'gray'];
    }
}
