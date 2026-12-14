<?php

namespace App\Filament\Pages;

use App\Support\OperationalAlerts;
use Carbon\Carbon;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\DB;

class Dashboard extends BaseDashboard
{
    protected static ?string $navigationIcon = 'heroicon-o-squares-2x2';
    protected static ?string $navigationLabel = 'Dashboard';
    protected static ?string $title = 'Dashboard';
    protected static string $view = 'admin-dashboard';

    private const PAID_AT = 'COALESCE(paid_at, reviewed_at)';

    private const TZ = 'Asia/Jakarta';
    private const DAYS = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
    private const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    public string $range = 'harian';

    public function setRange(string $range): void
    {
        $this->range = in_array($range, ['harian', 'bulanan'], true) ? $range : 'harian';
    }

    public function getHeading(): string|Htmlable
    {
        return 'Halo, ' . $this->adminName();
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Pantau arus donasi darurat, verifikasi lapangan, dan mitigasi logistik secara real-time.';
    }

    // ------------------------------------------------------------------
    // Kartu statistik
    // ------------------------------------------------------------------
    public function stats(): array
    {
        $from = $this->now()->startOfMonth();
        $to = $from->copy()->addMonth();

        $donorBase = fn () => DB::table('donor_applications as da')
            ->join('users as u', 'u.id', '=', 'da.user_id')
            ->whereNull('u.deleted_at')
            ->where('da.status', 'approved');

        $requesterBase = fn () => DB::table('assistance_requests as ar')
            ->join('users as u', 'u.id', '=', 'ar.user_id')
            ->whereNull('u.deleted_at')
            ->whereNull('ar.deleted_at');

        $in = (float) $this->inRange(
            DB::table('donations')->where('status', 'confirmed')->where('type', 'money'),
            self::PAID_AT, $from, $to
        )->sum('amount');

        $out = (float) $this->inRange(DB::table('distributions'), 'disbursed_at', $from, $to)
            ->selectRaw('COALESCE(SUM(assistance_amount + shipping_fee + transfer_fee), 0) as t')
            ->value('t');

        // Total sepanjang waktu terpisah dari ringkasan bulan berjalan.
        $incomeTotal = (float) DB::table('donations')
            ->where('status', 'confirmed')->where('type', 'money')->sum('amount');
        $disbursedTotal = (float) DB::table('distributions')
            ->whereIn('status', ['disbursed', 'completed'])->whereNotNull('disbursed_at')
            ->selectRaw('COALESCE(SUM(COALESCE(assistance_amount, 0) + COALESCE(shipping_fee, 0) + COALESCE(transfer_fee, 0)), 0) as t')
            ->value('t');

        return [
            'income_total' => $incomeTotal,
            'disbursed_total' => $disbursedTotal,
            'realization_total' => $incomeTotal > 0 ? (int) round($disbursedTotal / $incomeTotal * 100) : null,
            'donors'      => $donorBase()->distinct()->count('da.user_id'),
            'donors_new'  => $this->inRange($donorBase(), 'da.reviewed_at', $from, $to)->distinct()->count('da.user_id'),
            'recipients'  => $requesterBase()->distinct()->count('ar.user_id'),
            'helped'      => $requesterBase()->where('ar.status', 'completed')->distinct()->count('ar.user_id'),
            'income'      => $in,
            'disbursed'   => $out,
            'realization' => $in > 0 ? (int) round($out / $in * 100) : null,
        ];
    }

    // ------------------------------------------------------------------
    // Tren donasi (garis) -- hanya donasi berstatus confirmed
    // ------------------------------------------------------------------
    public function trend(): array
    {
        $now = $this->now();
        $monthly = $this->range === 'bulanan';

        if ($monthly) {
            $first = $now->copy()->startOfMonth()->subMonths(5);
            $end = $now->copy()->startOfMonth()->addMonth();
            $fmt = "to_char(" . self::PAID_AT . " AT TIME ZONE 'Asia/Jakarta', 'YYYY-MM')";
            $queryFrom = $first;
        } else {
            $first = $now->copy()->startOfDay()->subDays(6);
            $end = $now->copy()->startOfDay()->addDay();
            $fmt = "(" . self::PAID_AT . " AT TIME ZONE 'Asia/Jakarta')::date";
            $queryFrom = $first->copy()->subDays(7); // untuk pembanding minggu lalu
        }

        if (DB::getDriverName() !== 'pgsql') {
            $fmt = $monthly ? "strftime('%Y-%m', datetime(" . self::PAID_AT . ", '+7 hours'))"
                : "date(" . self::PAID_AT . ", '+7 hours')";
        }
        $rows = $this->inRange(
            DB::table('donations')->where('status', 'confirmed')->where('type', 'money'),
            self::PAID_AT, $queryFrom, $end
        )->selectRaw("{$fmt} as k, SUM(amount) as t")->groupBy('k')->pluck('t', 'k');

        $labels = [];
        $values = [];
        $count = $monthly ? 6 : 7;
        for ($i = 0; $i < $count; $i++) {
            $d = $monthly ? $first->copy()->addMonths($i) : $first->copy()->addDays($i);
            $key = $d->format($monthly ? 'Y-m' : 'Y-m-d');
            $values[] = (float) ($rows[$key] ?? 0);
            $label = $monthly ? self::MONTHS[$d->month - 1] : self::DAYS[$d->dayOfWeek];
            $labels[] = ($i === $count - 1 && ! $monthly) ? $label . ' (Hari Ini)' : $label;
        }

        // Perubahan dibanding periode sebelumnya
        if ($monthly) {
            $cur = $values[5];
            $prev = $values[4];
            $changeLabel = 'bulan ini';
        } else {
            $cur = array_sum($values);
            $prev = 0;
            for ($i = 1; $i <= 7; $i++) {
                $prev += (float) ($rows[$first->copy()->subDays($i)->format('Y-m-d')] ?? 0);
            }
            $changeLabel = 'minggu ini';
        }
        $change = $prev > 0 ? round(($cur - $prev) / $prev * 100, 1) : null;

        // Geometri SVG
        $hasData = max($values) > 0;
        $w = 520; $top = 12; $base = 170; $padX = 12;
        $max = $hasData ? max($values) * 1.1 : 1;
        $pts = [];
        foreach ($values as $i => $v) {
            $x = $padX + $i * (($w - 2 * $padX) / ($count - 1));
            $y = $top + ($base - $top) * (1 - $v / $max);
            $pts[] = [round($x, 1), round($y, 1)];
        }
        $line = $this->smoothPath($pts, $top, $base);
        $last = $pts[$count - 1];

        return [
            'has_data'    => $hasData,
            'labels'      => $labels,
            'values'      => $values,
            'xs'          => array_column($pts, 0),
            'line'        => $line,
            'area'        => $line . " L{$last[0]},{$base} L{$pts[0][0]},{$base} Z",
            'last'        => $last,
            'grid'        => [$top, ($top + $base) / 2, $base],
            'top_label'   => $hasData ? $this->rpShort(array_sum($values)) : null,
            'total'       => array_sum($values),
            'change'      => $change,
            'change_text' => $changeLabel,
            'avg'         => array_sum($values) / $count,
            'avg_label'   => $monthly ? 'Rata-rata Bulanan' : 'Rata-rata Harian',
        ];
    }

    // ------------------------------------------------------------------
    // Distribusi bentuk bantuan (donat): paket makanan vs uang
    // Paket makanan = makanan siap saji + bahan pokok. Dihitung dari penyaluran yang sudah dicairkan.
    // ------------------------------------------------------------------
    public function distribution(): array
    {
        $rows = DB::table('distributions as d')
            ->join('assistance_requests as ar', 'ar.id', '=', 'd.request_id')
            ->whereIn('ar.assistance_type', ['food', 'staples', 'money'])
            ->whereIn('d.status', ['disbursed', 'completed'])
            ->selectRaw("CASE WHEN ar.assistance_type = 'money' THEN 'uang' ELSE 'paket' END as bentuk,
                         COUNT(*) as jumlah, COALESCE(SUM(d.assistance_amount), 0) as nominal")
            ->groupBy('bentuk')
            ->get()->keyBy('bentuk');

        $paket = (int) ($rows['paket']->jumlah ?? 0);
        $uang = (int) ($rows['uang']->jumlah ?? 0);
        $total = $paket + $uang;
        $circ = round(2 * M_PI * 70, 2);

        $paketPct = $total > 0 ? (int) round($paket / $total * 100) : 0;

        return [
            'total'         => $total,
            'circ'          => $circ,
            'paket_count'   => $paket,
            'uang_count'    => $uang,
            'paket_pct'     => $paketPct,
            'uang_pct'      => $total > 0 ? 100 - $paketPct : 0,
            'paket_nominal' => (float) ($rows['paket']->nominal ?? 0),
            'uang_nominal'  => (float) ($rows['uang']->nominal ?? 0),
            'paket_len'     => $total > 0 ? round($circ * $paket / $total, 2) : 0,
            'uang_len'      => $total > 0 ? round($circ * $uang / $total, 2) : 0,
        ];
    }

    // ------------------------------------------------------------------
    // Perlu perhatian segera
    // ------------------------------------------------------------------
    public function anomalies(): array
    {
        $items = [];

        $reports = count(OperationalAlerts::openReports());
        if ($reports > 0) {
            $items[] = [
                'icon' => 'heroicon-o-flag', 'title' => 'Laporan Perilaku Menunggu Tinjauan',
                'tag' => 'Laporan Pengguna', 'tone' => 'red',
                'text' => "{$reports} laporan terhadap ranger atau akun bermasalah perlu diputuskan.",
                'button' => 'Tinjau Laporan', 'url' => $this->pageUrl(ReviewUserReport::class),
            ];
        }

        $late = count(OperationalAlerts::lateDeliveries());
        if ($late > 0) {
            $items[] = [
                'icon' => 'heroicon-o-clock', 'title' => 'Laporan Pengantaran Tertunda > ' . OperationalAlerts::LATE_HOURS . ' Jam',
                'tag' => 'Kepatuhan Ranger', 'tone' => 'yellow',
                'text' => "{$late} pengantaran masih berstatus dalam perjalanan tanpa laporan selesai.",
                'button' => 'Tinjau Laporan', 'url' => $this->pageUrl(ReviewDeliveryIssue::class),
            ];
        }

        $quota = count(OperationalAlerts::quotaUsers());
        if ($quota > 0) {
            $limit = OperationalAlerts::monthlyLimit();
            $items[] = [
                'icon' => 'heroicon-o-archive-box', 'title' => 'Distribusi Mendekati Batas Kuota',
                'tag' => 'Batas Permintaan', 'tone' => 'red',
                'text' => "{$quota} akun mengajukan dana makan atau obat di atas batas {$limit} permintaan bulan ini.",
                'button' => 'Tinjau Kuota', 'url' => $this->pageUrl(ReviewQuotaLimit::class),
            ];
        }

        return $items;
    }

    // ------------------------------------------------------------------
    // Pembantu format
    // ------------------------------------------------------------------
    public function rpShort(float|int|string|null $v): string
    {
        $v = (float) $v;
        $f = fn (float $n) => rtrim(rtrim(number_format($n, 1, ',', '.'), '0'), ',');

        return match (true) {
            $v >= 1_000_000_000 => 'Rp ' . $f($v / 1_000_000_000) . ' M',
            $v >= 1_000_000     => 'Rp ' . $f($v / 1_000_000) . ' Jt',
            $v >= 1_000         => 'Rp ' . $f($v / 1_000) . ' rb',
            default             => 'Rp ' . number_format($v, 0, ',', '.'),
        };
    }

    public function rpFull(float|int|string|null $v): string
    {
        return 'Rp ' . number_format((float) $v, 2, ',', '.');
    }

    // ------------------------------------------------------------------
    // Internal
    // ------------------------------------------------------------------
    private function now(): Carbon
    {
        return Carbon::now(self::TZ);
    }

    private function adminName(): string
    {
        $id = auth()->id();

        return DB::table('profiles')->where('user_id', $id)->value('full_name')
            ?? ucfirst(strstr(auth()->user()?->email ?? '', '@', true) ?: 'Admin');
    }

    /** Rentang setengah-terbuka [from, to) dengan zona waktu eksplisit. */
    private function inRange($query, string $column, Carbon $from, Carbon $to)
    {
        if (DB::getDriverName() !== 'pgsql') {
            return $query->whereRaw("{$column} >= ?", [$from->copy()->utc()->format('Y-m-d H:i:s')])
                ->whereRaw("{$column} < ?", [$to->copy()->utc()->format('Y-m-d H:i:s')]);
        }
        return $query
            ->whereRaw("{$column} >= CAST(? AS timestamptz)", [$from->toIso8601String()])
            ->whereRaw("{$column} < CAST(? AS timestamptz)", [$to->toIso8601String()]);
    }

    private function pageUrl(string $page): string
    {
        try {
            return $page::getUrl();
        } catch (\Throwable) {
            return '#';
        }
    }

    /** Kurva halus (Catmull-Rom ke Bezier), dijepit agar tidak menembus sumbu. */
    private function smoothPath(array $p, float $min, float $max): string
    {
        $clamp = fn (float $y) => round(min(max($y, $min), $max), 1);
        $d = "M{$p[0][0]},{$p[0][1]}";

        for ($i = 0; $i < count($p) - 1; $i++) {
            $p0 = $p[$i - 1] ?? $p[$i];
            $p1 = $p[$i];
            $p2 = $p[$i + 1];
            $p3 = $p[$i + 2] ?? $p2;

            $c1x = round($p1[0] + ($p2[0] - $p0[0]) / 6, 1);
            $c1y = $clamp($p1[1] + ($p2[1] - $p0[1]) / 6);
            $c2x = round($p2[0] - ($p3[0] - $p1[0]) / 6, 1);
            $c2y = $clamp($p2[1] - ($p3[1] - $p1[1]) / 6);

            $d .= " C{$c1x},{$c1y} {$c2x},{$c2y} {$p2[0]},{$p2[1]}";
        }

        return $d;
    }
}
