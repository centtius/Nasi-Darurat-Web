<?php

namespace App\Filament\Pages;

use App\Filament\Resources\DistributionResource;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;

/**
 * Manajemen Penyaluran & Pengiriman (sesuai Figma).
 *
 * Tabel distributions tidak punya kolom kurir/resi, jadi status diturunkan dari kolom waktu:
 *   stopped_at   terisi -> gagal    (Dihentikan)
 *   completed_at terisi -> selesai  (Tersalurkan)
 *   disbursed_at terisi -> jalan    (Dalam Pengantaran)
 *   selain itu          -> siap     (Disiapkan)
 */
class ManageDistributions extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-truck';
    protected static ?string $slug = 'manajemen-penyaluran';
    protected static string $view = 'admin-distributions';
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $title = 'Manajemen Penyaluran & Pengiriman';

    private const PER_PAGE = 6;

    private const FROM = 'FROM distributions d
        JOIN assistance_requests r ON r.id = d.request_id
        LEFT JOIN profiles p ON p.user_id = r.user_id';

    private const STATE = "CASE
        WHEN d.stopped_at IS NOT NULL THEN 'gagal'
        WHEN d.completed_at IS NOT NULL THEN 'selesai'
        WHEN d.disbursed_at IS NOT NULL THEN 'jalan'
        ELSE 'siap' END";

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
        return 'Pantau distribusi paket pangan dan bantuan darurat dari persiapan hingga diterima penerima.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('reviewAssistance')
                ->label('Tinjau Bantuan Pengguna')
                ->icon('heroicon-o-clipboard-document-check')
                ->url(fn () => ReviewQuotaLimit::getUrl()),
            Action::make('export')
                ->label('Ekspor Data Penyaluran')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->action(fn () => $this->export()),
            Action::make('create')
                ->label('Buat Pengiriman Baru')
                ->icon('heroicon-o-plus-circle')
                ->url(fn () => DistributionResource::getUrl('create')),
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
                    COUNT(*) FILTER (WHERE s = 'jalan')   AS jalan,
                    COUNT(*) FILTER (WHERE s = 'selesai') AS selesai,
                    COUNT(*) FILTER (WHERE s = 'gagal')   AS gagal,
                    COUNT(*) FILTER (WHERE s = 'siap')    AS siap,
                    COUNT(*) FILTER (WHERE created_at >= ?) AS minggu
             FROM (SELECT " . self::STATE . " AS s, d.created_at FROM distributions d) t",
            [now()->subDays(7)]
        );
    }

    /** @return array{0:string,1:array} */
    private function where(): array
    {
        $sql = ' WHERE 1=1';
        $b = [];

        if ($this->search !== '') {
            $like = '%' . trim($this->search) . '%';
            $sql .= ' AND (r.recipient_name ILIKE ? OR p.full_name ILIKE ? OR r.delivery_address ILIKE ? OR CAST(d.id AS text) ILIKE ?)';
            array_push($b, $like, $like, $like, $like);
        }
        if (in_array($this->status, ['siap', 'jalan', 'selesai', 'gagal'], true)) {
            $sql .= ' AND ' . self::STATE . ' = ?';
            $b[] = $this->status;
        }
        if ($this->method !== '') {
            $sql .= ' AND r.fulfillment_method = ?';
            $b[] = $this->method;
        }

        return [$sql, $b];
    }

    private function listing(): array
    {
        [$where, $b] = $this->where();

        $total = (int) DB::selectOne('SELECT COUNT(*) AS c ' . self::FROM . $where, $b)->c;
        $last = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min(max(1, $this->pageNo), $last);

        $rows = DB::select(
            'SELECT d.id, d.status, d.assistance_amount, d.shipping_fee, d.transfer_fee, d.operator_proof_path,
                    d.disbursed_at, d.completed_at, d.stopped_at, d.created_at,
                    ' . self::STATE . " AS state,
                    COALESCE(NULLIF(r.recipient_name, ''), p.full_name, 'Tanpa nama') AS name,
                    r.delivery_address, r.assistance_type, r.need_description, r.fulfillment_method
             " . self::FROM . $where . '
             ORDER BY COALESCE(d.stopped_at, d.completed_at, d.disbursed_at, d.created_at) DESC, d.id DESC
             LIMIT ? OFFSET ?',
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
                'SELECT DISTINCT r.fulfillment_method AS m ' . self::FROM . '
                 WHERE r.fulfillment_method IS NOT NULL ORDER BY 1'
            )
        );
    }

    public function export()
    {
        [$where, $b] = $this->where();

        $rows = DB::select(
            'SELECT d.id, ' . self::STATE . " AS state,
                    COALESCE(NULLIF(r.recipient_name, ''), p.full_name, '') AS name,
                    r.delivery_address, r.assistance_type, r.need_description, r.fulfillment_method,
                    d.assistance_amount, d.shipping_fee, d.transfer_fee, d.disbursed_at, d.completed_at, d.stopped_at
             " . self::FROM . $where . ' ORDER BY d.id DESC',
            $b
        );

        return response()->streamDownload(function () use ($rows) {
            $f = fopen('php://output', 'w');
            fputcsv($f, ['ID', 'Status', 'Penerima', 'Alamat', 'Jenis', 'Kebutuhan', 'Metode', 'Nilai Bantuan', 'Ongkir', 'Biaya Transfer', 'Dicairkan', 'Selesai', 'Dihentikan']);
            foreach ($rows as $r) {
                fputcsv($f, [
                    self::code($r->id), self::STATES[$r->state][0], $r->name, $r->delivery_address,
                    self::typeLabel($r->assistance_type), $r->need_description, self::methodLabel($r->fulfillment_method),
                    $r->assistance_amount, $r->shipping_fee, $r->transfer_fee, $r->disbursed_at, $r->completed_at, $r->stopped_at,
                ]);
            }
            fclose($f);
        }, 'penyaluran-' . now()->format('Ymd-His') . '.csv', ['Content-Type' => 'text/csv']);
    }

    // --------------------------------------------------------------- helper (dipakai view)

    /** state => [label, kelas pill] */
    public const STATES = [
        'siap'    => ['Disiapkan', 'warn'],
        'jalan'   => ['Dalam Pengantaran', 'info'],
        'selesai' => ['Tersalurkan', 'ok'],
        'gagal'   => ['Dihentikan', 'bad'],
    ];

    public static function code(int|string $id): string
    {
        return 'ND-DEL-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
    }

    public static function rp(int|float|string|null $n): string
    {
        return 'Rp ' . number_format((float) $n, 0, ',', '.');
    }

    public static function typeLabel(?string $t): string
    {
        return match ($t) {
            'food' => 'Makanan',
            'staples' => 'Sembako',
            'cash', 'money' => 'Dana',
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

    /** [label, teks] untuk kolom waktu. */
    public static function timeInfo(object $r): array
    {
        $fmt = fn ($v) => Carbon::parse($v)->locale('id')->isoFormat('D MMM YYYY, HH:mm');

        return match ($r->state) {
            'selesai' => ['Tiba', $fmt($r->completed_at)],
            'gagal' => ['Dihentikan', $fmt($r->stopped_at)],
            'jalan' => ['Dicairkan', Carbon::parse($r->disbursed_at)->locale('id')->diffForHumans()],
            default => ['Belum dikirim', 'Dibuat ' . Carbon::parse($r->created_at)->locale('id')->diffForHumans()],
        };
    }
}