<?php

namespace App\Filament\Pages;

use App\Filament\Resources\DistributionResource;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;

class ManageDistributions extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-truck';
    protected static ?string $slug = 'manajemen-penyaluran';
    protected static string $view = 'admin-distributions';
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $title = 'Manajemen Penyaluran & Pengiriman';

    private const PER_PAGE = 10;

    /** Satu baris = satu pengajuan (penyaluran bisa belum ada). */
    private const FROM = 'FROM assistance_requests r
        LEFT JOIN distributions d ON d.request_id = r.id
        LEFT JOIN profiles p ON p.user_id = r.user_id';

    /**
     * !! SESUAIKAN nilai r.status dengan enum di database kamu !!
     * Urutan penting: tahap penyaluran (d.*) menimpa status pengajuan.
     */
    private const STATE = "CASE
        WHEN d.stopped_at IS NOT NULL THEN 'batal'
        WHEN d.completed_at IS NOT NULL THEN 'selesai'
        WHEN d.id IS NOT NULL THEN 'proses'
        WHEN r.cancelled_at IS NOT NULL OR r.status IN ('cancelled','canceled','rejected') THEN 'batal'
        WHEN r.status = 'pending' THEN 'masuk'
        WHEN r.status = 'approved' THEN 'proses'
        ELSE 'proses' END";

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $method = '';

    #[Url(as: 'hal')]
    public int $pageNo = 1;

    public function getHeading(): string
    {
        return 'Manajemen Penyaluran & Pengiriman';
    }

    public function getSubheading(): ?string
    {
        return 'Pantau pengajuan bantuan dari permintaan masuk hingga diterima penerima.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('create')
                ->label('Buat Pengiriman Baru')
                ->icon('heroicon-o-plus-circle')
                ->color('primary')
                ->extraAttributes(['style' => 'background:#00668f;color:#fff;'])
                ->url(fn () => DistributionResource::getUrl('create')),
            Action::make('export')
                ->label('Ekspor Data Penyaluran')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->action(fn () => $this->export()),
        ];
    }

    public function updatedSearch(): void { $this->pageNo = 1; }
    public function updatedStatus(): void { $this->pageNo = 1; }
    public function updatedMethod(): void { $this->pageNo = 1; }

    public function goTo(int $n): void
    {
        $this->pageNo = max(1, $n);
    }

    protected function getViewData(): array
    {
        return [
            's' => $this->stats(),
            'l' => $this->listing(),
            'methods' => $this->methods(),
        ];
    }

    // ------------------------------------------------------------------ data

    private function stats(): object
    {
        return DB::selectOne(
            "SELECT COUNT(*) AS total,
                    COUNT(*) FILTER (WHERE s = 'masuk')   AS masuk,
                    COUNT(*) FILTER (WHERE s = 'proses') AS aktif,
                    COUNT(*) FILTER (WHERE s = 'selesai') AS selesai,
                    COUNT(*) FILTER (WHERE s = 'batal')   AS batal
             FROM (SELECT " . self::STATE . " AS s " . self::FROM . ") t"
        );
    }

    /** @return array{0:string,1:array} */
    private function where(): array
    {
        $sql = ' WHERE 1=1';
        $b = [];

        if ($this->search !== '') {
            $like = '%' . trim($this->search) . '%';
            $sql .= ' AND (r.recipient_name ILIKE ? OR p.full_name ILIKE ? OR r.delivery_address ILIKE ? OR CAST(r.id AS text) ILIKE ?)';
            array_push($b, $like, $like, $like, $like);
        }
        if (array_key_exists($this->status, self::STATES)) {
            $sql .= ' AND ' . self::STATE . ' = ?';
            $b[] = $this->status;
        }
        if ($this->method !== '') {
            $sql .= ' AND r.fulfillment_method = ?';
            $b[] = $this->method;
        }

        return [$sql, $b];
    }

    private function rowsSql(string $where): string
    {
        return 'SELECT * FROM (
                SELECT r.id AS request_id, r.created_at AS requested_at,
                       d.id AS dist_id, d.status AS dist_status, d.assistance_amount, d.shipping_fee, d.transfer_fee,
                       d.operator_proof_path, d.disbursed_at, d.completed_at, d.stopped_at,
                       EXISTS (SELECT 1 FROM deliveries l WHERE l.distribution_id = d.id AND l.biteship_order_id IS NOT NULL) AS courier_booked,
                       ' . self::STATE . " AS state,
                       COALESCE(NULLIF(r.recipient_name, ''), p.full_name, 'Tanpa nama') AS name,
                       r.delivery_address, r.assistance_type, r.need_description, r.fulfillment_method,
                       r.requested_amount AS request_amount
                " . self::FROM . $where . ') t
             ORDER BY (CASE WHEN state = \'masuk\' THEN 0 ELSE 1 END),
                      COALESCE(stopped_at, completed_at, disbursed_at, requested_at) DESC, request_id DESC';
    }

    /** A requested or planned amount is never a payment, even for completed requests. */
    public static function paidAmount(object $row): ?float
    {
        return $row->disbursed_at === null ? null
            : round((float) $row->assistance_amount + (float) $row->shipping_fee + (float) $row->transfer_fee, 2);
    }

    public function export()
    {
        [$where, $bindings] = $this->where();
        $sql = $this->rowsSql($where);

        return response()->streamDownload(function () use ($sql, $bindings) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $write = fn (array $cells) => fputcsv($out, array_map([\App\Support\ReportData::class, 'csvCell'], $cells), ';', '"', '');
            $write(['ID Pengajuan', 'Tanggal pengajuan (WIB)', 'Bantuan', 'Metode', 'Status',
                'Diminta (Rp)', 'Rencana bantuan (Rp)', 'Tanggal bayar (WIB)', 'Bantuan dibayar (Rp)',
                'Ongkir dibayar (Rp)', 'Biaya transfer dibayar (Rp)', 'Total dibayar (Rp)']);
            foreach (DB::cursor($sql, $bindings) as $row) {
                $paid = self::paidAmount($row);
                $write([$row->request_id, \App\Support\ReportData::date($row->requested_at),
                    self::typeLabel($row->assistance_type), self::methodLabel($row->fulfillment_method), self::STATES[$row->state][0],
                    $row->request_amount, $paid === null ? $row->assistance_amount : null,
                    $paid === null ? null : \App\Support\ReportData::date($row->disbursed_at),
                    $paid === null ? null : $row->assistance_amount, $paid === null ? null : $row->shipping_fee,
                    $paid === null ? null : $row->transfer_fee, $paid]);
            }
            fclose($out);
        }, 'penyaluran-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function listing(): array
    {
        [$where, $b] = $this->where();

        $total = (int) DB::selectOne('SELECT COUNT(*) AS c ' . self::FROM . $where, $b)->c;
        $last = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min(max(1, $this->pageNo), $last);

        $rows = DB::select($this->rowsSql($where).' LIMIT ? OFFSET ?',
            [...$b, self::PER_PAGE, ($page - 1) * self::PER_PAGE]
        );

        return [
            'rows' => $rows,
            'total' => $total,
            'page' => $page,
            'last' => $last,
            'from' => $total ? ($page - 1) * self::PER_PAGE + 1 : 0,
            'to' => $total ? ($page - 1) * self::PER_PAGE + count($rows) : 0,
            'pages' => $this->pageWindow($page, $last),
        ];
    }

    private function pageWindow(int $page, int $last): array
    {
        $set = array_unique(array_filter([1, $page - 1, $page, $page + 1, $last], fn ($n) => $n >= 1 && $n <= $last));
        sort($set);

        $out = [];
        $prev = 0;
        foreach ($set as $n) {
            if ($n - $prev > 1) {
                $out[] = '...';
            }
            $out[] = $n;
            $prev = $n;
        }

        return $out;
    }

    private function methods(): array
    {
        return array_map(
            fn ($r) => $r->m,
            DB::select(
                'SELECT DISTINCT r.fulfillment_method AS m FROM assistance_requests r
                 WHERE r.fulfillment_method IS NOT NULL ORDER BY 1'
            )
        );
    }

    // --------------------------------------------------------------- helper (dipakai view)

    /** state => [label, kelas pill] — urutan = urutan di dropdown filter */
    public const STATES = [
        'masuk'     => ['Permintaan Masuk', 'warn'],
        'proses'    => ['Diproses', 'info'],
        'selesai'   => ['Tersalurkan', 'ok'],
        'batal'     => ['Dibatalkan', 'mute'],
    ];

    public static function rp(int|float|string|null $n): string
    {
        return 'Rp ' . number_format((float) $n, 0, ',', '.');
    }

    public static function isMoney(object $r): bool
    {
        return in_array($r->assistance_type, ['money', 'cash'], true) || $r->fulfillment_method === 'transfer';
    }

    public static function typeLabel(?string $t): string
    {
        return match ($t) {
            'food' => 'Makanan',
            'staples' => 'Sembako',
            'cash', 'money' => 'Bantuan Uang',
            null, '' => 'Bantuan',
            default => ucfirst(str_replace('_', ' ', $t)),
        };
    }

    public static function methodLabel(?string $m): string
    {
        return match ($m) {
            'external_delivery' => 'Pengiriman Eksternal (Biteship)',
            'ranger' => 'Diantar Ranger',
            'delivery' => 'Antar ke lokasi',
            'pickup' => 'Ambil di posko',
            'transfer' => 'Transfer',
            null, '' => '—',
            default => ucfirst(str_replace('_', ' ', $m)),
        };
    }

    /** Keterangan waktu kecil di bawah status (null bila tidak perlu). */
    public static function timeInfo(object $r): ?string
    {
        $fmt = fn ($v) => Carbon::parse($v)->locale('id')->isoFormat('D MMM YYYY, HH:mm');

        return match ($r->state) {
            'selesai' => 'Tiba ' . $fmt($r->completed_at),
            'batal' => $r->stopped_at ? 'Dihentikan ' . $fmt($r->stopped_at) : null,
            default => null,
        };
    }
}
