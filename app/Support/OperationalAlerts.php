<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Satu sumber kebenaran untuk tiga antrean "Perlu Perhatian Segera".
 * Dipakai oleh kartu di dashboard DAN halaman tinjauan, supaya angkanya selalu sama.
 */
class OperationalAlerts
{
    public const TZ = 'Asia/Jakarta';
    public const LATE_HOURS = 4;          // pengantaran dianggap tertunda
    public const NEW_ACCOUNT_DAYS = 30;   // akun dianggap "baru"

    private const PHONE_SQL = <<<'SQL'
SELECT pa.user_id AS new_id, pb.user_id AS old_id, 'phone' AS signal
FROM profiles pa
JOIN users ua ON ua.id = pa.user_id AND ua.deleted_at IS NULL AND ua.staff_role IS NULL
JOIN profiles pb ON pb.user_id <> pa.user_id
  AND regexp_replace(regexp_replace(pb.phone, '\D', '', 'g'), '^0', '62')
    = regexp_replace(regexp_replace(pa.phone, '\D', '', 'g'), '^0', '62')
JOIN users ub ON ub.id = pb.user_id AND ub.deleted_at IS NULL
WHERE ua.created_at >= CAST(? AS timestamptz)
  AND regexp_replace(pa.phone, '\D', '', 'g') <> ''
  AND (ua.created_at, ua.id) > (ub.created_at, ub.id)
SQL;

    private const ADDRESS_SQL = <<<'SQL'
SELECT DISTINCT ra.user_id AS new_id, rb.user_id AS old_id, 'address' AS signal
FROM assistance_requests ra
JOIN users ua ON ua.id = ra.user_id AND ua.deleted_at IS NULL AND ua.staff_role IS NULL
JOIN assistance_requests rb ON rb.user_id <> ra.user_id AND rb.deleted_at IS NULL
  AND regexp_replace(lower(trim(rb.delivery_address)), '\s+', ' ', 'g')
    = regexp_replace(lower(trim(ra.delivery_address)), '\s+', ' ', 'g')
JOIN users ub ON ub.id = rb.user_id AND ub.deleted_at IS NULL
WHERE ra.deleted_at IS NULL AND ra.delivery_address IS NOT NULL AND trim(ra.delivery_address) <> ''
  AND ua.created_at >= CAST(? AS timestamptz)
  AND (ua.created_at, ua.id) > (ub.created_at, ub.id)
SQL;

    private const NIK_SQL = <<<'SQL'
SELECT DISTINCT ida.user_id AS new_id, idb.user_id AS old_id, 'nik' AS signal
FROM identity_documents ida
JOIN users ua ON ua.id = ida.user_id AND ua.deleted_at IS NULL AND ua.staff_role IS NULL
JOIN identity_documents idb ON idb.nik = ida.nik AND idb.user_id <> ida.user_id
JOIN users ub ON ub.id = idb.user_id AND ub.deleted_at IS NULL
WHERE ida.nik IS NOT NULL
  AND ua.created_at >= CAST(? AS timestamptz)
  AND (ua.created_at, ua.id) > (ub.created_at, ub.id)
SQL;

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

    /**
     * Akun baru yang kontak/alamat/NIK-nya cocok dengan akun lain yang lebih lama.
     * Satu kasus = satu akun baru. Kasus yang sudah diputuskan final (cleared/duplicate) tidak muncul lagi.
     *
     * @return array<int, array{new_id:int, matches:array<int,array<int,string>>, signals:array<int,string>, held:bool}>
     */
    public static function duplicateCases(): array
    {
        $since = self::now()->subDays(self::NEW_ACCOUNT_DAYS)->toIso8601String();

        $cases = [];
        foreach ([self::PHONE_SQL, self::ADDRESS_SQL, self::NIK_SQL] as $sql) {
            foreach (DB::select($sql, [$since]) as $r) {
                $cases[(int) $r->new_id]['matches'][(int) $r->old_id][] = $r->signal;
            }
        }

        $latest = self::latestDuplicateActions();
        ksort($cases);

        $out = [];
        foreach ($cases as $newId => $case) {
            $action = $latest[$newId] ?? null;
            if (in_array($action, ['cleared', 'duplicate'], true)) {
                continue;
            }

            $matches = array_map('array_unique', $case['matches']);
            $out[] = [
                'new_id'  => $newId,
                'matches' => $matches,
                'signals' => array_values(array_unique(array_merge(...array_values($matches)))),
                'held'    => $action === 'held',
            ];
        }

        return $out;
    }

    /** @return array<int,string> user_id => aksi terakhir */
    public static function latestDuplicateActions(): array
    {
        if (! self::hasActionsTable()) {
            return [];
        }

        $map = [];
        $rows = DB::select(
            "SELECT DISTINCT ON (user_id) user_id, action FROM admin_case_actions
             WHERE case_type = 'duplicate_account' ORDER BY user_id, created_at DESC, id DESC"
        );
        foreach ($rows as $r) {
            $map[(int) $r->user_id] = $r->action;
        }

        return $map;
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
        $month = self::now()->startOfMonth()->toDateString();

        return DB::select(
            "SELECT u.user_id, u.used
             FROM (
                 SELECT user_id, COUNT(*) AS used FROM assistance_requests
                 WHERE deleted_at IS NULL AND quota_month = ?
                 GROUP BY user_id HAVING COUNT(*) >= ?
             ) u
             WHERE EXISTS (
                 SELECT 1 FROM assistance_requests w
                 WHERE w.user_id = u.user_id AND w.deleted_at IS NULL AND w.cancelled_at IS NULL
                   AND w.status IN ('pending', 'approved') AND w.quota_month IS NULL
                   AND NOT EXISTS (
                       SELECT 1 FROM assistance_reviews r
                       WHERE r.request_id = w.id AND r.is_current
                         AND r.review_type = 'quota_exception' AND r.exception_month = ?
                   )
             )
             ORDER BY u.used DESC, u.user_id",
            [$month, self::monthlyLimit(), $month]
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
            'pending'    => ['Menunggu Persetujuan', 'yellow'],
            'approved'   => ['Disetujui', 'blue'],
            'rejected'   => ['Ditolak', 'red'],
            'processing' => ['Diproses', 'blue'],
            'dispatched' => ['Dikirim', 'blue'],
            'completed'  => ['Tersalurkan', 'green'],
            'cancelled'  => ['Dibatalkan', 'gray'],
        ][$s] ?? [(string) $s, 'gray'];
    }
}