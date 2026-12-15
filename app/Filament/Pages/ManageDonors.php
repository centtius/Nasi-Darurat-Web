<?php

namespace App\Filament\Pages;

use App\Support\OperationalAlerts as OA;
use App\Support\ReviewPageHelpers;
use App\Filament\Resources\DonorApplicationResource;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Filament\Actions\Action;

class ManageDonors extends Page
{
    use ReviewPageHelpers;

    protected static ?string $slug = 'manajemen-donatur';
    protected static string $view = 'admin-donors';
    protected static ?string $title = 'Manajemen Donatur';
    protected static ?string $navigationLabel = 'Manajemen Donatur';
    protected static ?string $navigationIcon = 'heroicon-o-heart';

    private const PER_PAGE = 10;
    public const ACTIVE_DAYS = 90;

    private const STATES = ['aktif', 'tidak_aktif', 'ditangguhkan'];
    private const LABELS = ['aktif' => 'Aktif', 'tidak_aktif' => 'Tidak Aktif', 'ditangguhkan' => 'Ditangguhkan'];

    /** Bentuk donasi hanya dua: uang (via Xendit) atau bahan pangan. [label, ikon, warna] */
    private const TYPES = [
        'money' => ['Uang', 'heroicon-o-banknotes', 'green'],
        'goods' => ['Bahan Pangan', 'heroicon-o-shopping-bag', 'yellow'],
    ];

    private const DONATION_STATUS = [
        'awaiting_payment' => ['Menunggu Pembayaran', 'gray'],
        'pending_review'   => ['Menunggu Verifikasi', 'yellow'],
        'confirmed'        => ['Terverifikasi', 'green'],
        'rejected'         => ['Ditolak', 'red'],
        'payment_window_closed' => ['Batas bayar lewat · Menunggu konfirmasi', 'gray'],
        'expired'          => ['Kedaluwarsa', 'gray'],
    ];
    private const PALETTE = [['#dbeafe', '#1e40af'], ['#fdf1b0', '#6b5b00'], ['#ece8e0', '#555555'], ['#fde4e4', '#b42318'], ['#d6f0dd', '#0a7a3d']];

    /**
     * Placeholder tunggal: batas "aktif" (ACTIVE_DAYS hari terakhir).
     * Donasi uang via Xendit tidak punya reviewed_at (tidak ada admin yang mereview), jadi
     * waktu "donasi terverifikasi" dibaca dari COALESCE(paid_at, reviewed_at).
     * NIK diambil dari identity_documents (satu baris per user).
     */
    private const BASE_SQL = <<<'SQL'
SELECT u.id, u.email, u.account_status, p.full_name, p.phone, idn.nik,
       da.reviewed_at AS donor_since,
       COALESCE(d.total, 0) AS total, COALESCE(d.cnt, 0) AS cnt, d.last_at, d.kinds,
       CASE WHEN u.account_status = 'blocked' THEN 'ditangguhkan'
            WHEN d.last_at >= CAST(? AS timestamptz) THEN 'aktif'
            ELSE 'tidak_aktif' END AS state
FROM donor_applications da
JOIN users u ON u.id = da.user_id AND u.deleted_at IS NULL AND u.staff_role IS NULL
LEFT JOIN profiles p ON p.user_id = u.id
LEFT JOIN identity_documents idn ON idn.user_id = u.id
LEFT JOIN (
    SELECT dn.donor_id, SUM(dn.amount) AS total, COUNT(*) AS cnt,
           MAX(COALESCE(dn.paid_at, dn.reviewed_at)) AS last_at,
           string_agg(DISTINCT dn.type, ',' ORDER BY dn.type) AS kinds
    FROM donations dn
    WHERE dn.status = 'confirmed' GROUP BY dn.donor_id
) d ON d.donor_id = u.id
WHERE da.status = 'approved'
SQL;

    #[Url]
    public ?int $donor = null;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $status = 'all';

    #[Url(as: 'hal')]
    public int $pageNo = 1;

    public bool $showAll = false;
    public bool $editing = false;
    public string $editName = '';
    public string $editPhone = '';

    public function getHeading(): string|Htmlable
    {
        return $this->donor ? '' : 'Manajemen Donatur';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return $this->donor ? null : 'Kelola data donatur, transparansi kontribusi logistik dan dana darurat.';
    }

    protected function getHeaderActions(): array
    {

        if ($this->donor) {
            return [];
        }

        return [
            Action::make('applications')
                ->label('Tinjau Pendaftar')
                ->icon('heroicon-o-clipboard-document-check')
                ->color('warning')
                ->url(fn (): string => DonorApplicationResource::getUrl('index')),
            Action::make('export')
                ->label('Ekspor Data')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->action(fn () => $this->export()),
        ];
    }

    public function urlFor(?int $id = null): string
    {
        return static::getUrl($id ? ['donor' => $id] : []);
    }

    public function updatedSearch(): void
    {
        $this->pageNo = 1;
    }

    public function updatedStatus(): void
    {
        $this->pageNo = 1;
    }

    public function goTo(int $page): void
    {
        $this->pageNo = max(1, $page);
    }

    public function toggleAll(): void
    {
        $this->showAll = ! $this->showAll;
    }

    // ------------------------------------------------------------------
    // Pembantu kueri
    // ------------------------------------------------------------------
    private function baseBindings(): array
    {
        return [OA::now()->subDays(self::ACTIVE_DAYS)->toIso8601String()];
    }

    /** @return array{0:string,1:array} potongan "FROM (...) t WHERE ..." dan binding-nya */
    private function listQuery(): array
    {
        $bind = $this->baseBindings();
        $where = [];

        $term = trim($this->search);
        if ($term !== '') {
            $like = '%' . addcslashes($term, '%_\\') . '%';
            $where[] = '(t.full_name ILIKE ? OR t.email ILIKE ? OR t.phone ILIKE ? OR t.nik ILIKE ?)';
            array_push($bind, $like, $like, $like, $like);
        }
        if (in_array($this->status, self::STATES, true)) {
            $where[] = 't.state = ?';
            $bind[] = $this->status;
        }

        return ['FROM (' . self::BASE_SQL . ') t' . ($where ? ' WHERE ' . implode(' AND ', $where) : ''), $bind];
    }

    /** ID donatur = NIK; jika belum upload KTP, pakai DTR-0001 sebagai cadangan. */
    private function code(int $id, ?string $nik = null): string
    {
        return $nik ?: 'DTR-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
    }

    /** 3374••••••••0001 untuk tampilan daftar. */
    private function maskNik(string $code): string
    {
        return preg_match('/^\d{16}$/', $code) ? substr($code, 0, 4) . '••••••••' . substr($code, -4) : $code;
    }

    private function rp($v): string
    {
        return 'Rp ' . number_format((float) $v, 0, ',', '.');
    }

    /** Jumlah barang tanpa nol di belakang koma: 25,00 -> "25". */
    private function qty($v): string
    {
        $s = number_format((float) $v, 2, ',', '.');

        return str_contains($s, ',') ? rtrim(rtrim($s, '0'), ',') : $s;
    }

    /** [label, ikon, warna] untuk satu jenis donasi (money / goods). */
    private function typeMeta(?string $type): array
    {
        return self::TYPES[$type] ?? [ucfirst((string) $type), 'heroicon-o-banknotes', 'gray'];
    }

    private function present(object $r): array
    {
        [$bg, $fg] = self::PALETTE[((int) $r->id) % count(self::PALETTE)];

        $forms = array_values(array_map(
            fn ($k) => $this->typeMeta($k)[0],
            array_filter(explode(',', (string) ($r->kinds ?? '')))
        ));

        $code = $this->code((int) $r->id, $r->nik ?? null);

        return [
            'id'          => (int) $r->id,
            'code'        => $code,
            'code_masked' => $this->maskNik($code),
            'initials'    => OA::initials($r->full_name ?: $r->email),
            'bg'          => $bg, 'fg' => $fg,
            'name'        => $r->full_name ?: '—',
            'email'       => $r->email,
            'phone'       => $r->phone ?: '—',
            'cnt'         => (int) $r->cnt,
            'total'       => (float) $r->total,
            'total_text'  => (float) $r->total > 0
                ? $this->rp($r->total)
                : ((int) $r->cnt > 0 ? 'Hanya bahan pangan' : 'Belum ada donasi'),
            'forms'       => $forms,
            'forms_text'  => $forms ? implode(', ', $forms) : '—',
            'state'       => $r->state,
            'state_label' => self::LABELS[$r->state],
            'since'       => OA::fmt($r->donor_since, 'd M Y'),
            'url'         => $this->urlFor((int) $r->id),
        ];
    }

    // ------------------------------------------------------------------
    // Tampilan daftar
    // ------------------------------------------------------------------
    public function stats(): array
    {
        $row = DB::selectOne(
            "WITH t AS (" . self::BASE_SQL . ")
             SELECT COUNT(*) AS total,
                    COUNT(*) FILTER (WHERE t.donor_since >= CAST(? AS timestamptz)) AS new_month,
                    COALESCE(SUM(t.total), 0) AS raised, COALESCE(SUM(t.cnt), 0) AS donations
             FROM t",
            array_merge($this->baseBindings(), [OA::now()->startOfMonth()->toIso8601String()])
        );

        return [
            'total'      => (int) $row->total,
            'new_month'  => (int) $row->new_month,
            'raised'     => (float) $row->raised,
            'donations'  => (int) $row->donations,
            'goods'      => $this->goods(),
            'pending'    => (int) DB::selectOne("SELECT COUNT(*) AS c FROM donations WHERE status = 'pending_review'")->c,
            'applicants' => (int) DB::selectOne("SELECT COUNT(*) AS c FROM donor_applications WHERE status = 'pending'")->c,
        ];
    }

    /** Ringkasan donasi bahan pangan terverifikasi dari donatur yang disetujui. */
    public function goods(): array
    {
        $scope = "dn.status = 'confirmed' AND dn.donor_id IN (SELECT da.user_id FROM donor_applications da WHERE da.status = 'approved')";

        $cnt = (int) DB::selectOne("SELECT COUNT(*) AS c FROM donations dn WHERE {$scope} AND dn.type = 'goods'")->c;

        $items = array_map(
            fn ($r) => $this->qty($r->qty) . ' ' . $r->unit . ' ' . $r->item,
            DB::select("SELECT di.item, di.unit, SUM(di.quantity) AS qty FROM donation_items di JOIN donations dn ON dn.id = di.donation_id WHERE {$scope} GROUP BY di.item, di.unit ORDER BY di.item")
        );

        return ['cnt' => $cnt, 'items' => $items];
    }

    public function rpShort($v): string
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

    public function listing(): array
    {
        [$from, $bind] = $this->listQuery();

        $total = (int) DB::selectOne("SELECT COUNT(*) AS c {$from}", $bind)->c;
        $last = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min(max($this->pageNo, 1), $last);
        $offset = ($page - 1) * self::PER_PAGE;

        $rows = DB::select(
            'SELECT t.* ' . $from . ' ORDER BY t.donor_since DESC, t.id DESC LIMIT ' . self::PER_PAGE . ' OFFSET ' . $offset,
            $bind
        );

        return [
            'rows'  => array_map(fn ($r) => $this->present($r), $rows),
            'total' => $total,
            'page'  => $page,
            'last'  => $last,
            'from'  => $total === 0 ? 0 : $offset + 1,
            'to'    => min($offset + self::PER_PAGE, $total),
            'pages' => $this->pageWindow($page, $last),
        ];
    }

    /** [1, 2, 3, '…', 31] */
    private function pageWindow(int $current, int $last): array
    {
        if ($last <= 7) {
            return range(1, $last);
        }

        $set = array_values(array_unique(array_filter(
            [1, $current - 1, $current, $current + 1, $last],
            fn ($p) => $p >= 1 && $p <= $last
        )));
        sort($set);

        $out = [];
        $prev = 0;
        foreach ($set as $p) {
            if ($p - $prev > 1) {
                $out[] = '…';
            }
            $out[] = $p;
            $prev = $p;
        }

        return $out;
    }

    /** Ekspor CSV mengikuti pencarian dan filter yang aktif. */
    public function export()
    {
        $this->guard();

        [$from, $bind] = $this->listQuery();
        $rows = array_map(
            fn ($r) => $this->present($r),
            DB::select('SELECT t.* ' . $from . ' ORDER BY t.donor_since DESC, t.id DESC LIMIT 5000', $bind)
        );

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM supaya Excel membaca UTF-8
            fputcsv($out, ['ID Donatur', 'Nama', 'Email', 'Telepon', 'Bentuk Donasi', 'Total Donasi (Rp)', 'Jumlah Donasi', 'Status', 'Donatur Sejak'], ',', '"', '');
            foreach ($rows as $r) {
                fputcsv($out, array_map([$this, 'csvCell'], [
                    $r['code'], $r['name'], $r['email'], $r['phone'], $r['forms_text'], (string) (int) $r['total'], $r['cnt'], $r['state_label'], $r['since'],
                ]), ',', '"', '');
            }
            fclose($out);
        }, 'donatur-' . OA::now()->format('Ymd-His') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Cegah "CSV injection": sel yang diawali = + - @ dianggap rumus oleh Excel. */
    public function csvCell($value): string
    {
        $s = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $s) ? "'" . $s : $s;
    }

    // ------------------------------------------------------------------
    // Profil donor
    // ------------------------------------------------------------------
    public function detail(): ?array
    {
        if (! $this->donor) {
            return null;
        }

        $r = DB::selectOne(
            'SELECT x.* FROM (' . self::BASE_SQL . ') x WHERE x.id = ?',
            array_merge($this->baseBindings(), [$this->donor])
        );
        if (! $r) {
            return ['missing' => true];
        }

        $limit = $this->showAll ? 50 : 5;
        $rows = DB::select(
            "SELECT dn.id, dn.type, dn.amount, dn.status, dn.payment_method, dn.created_at,
                    dn.order_id, dn.gateway_transaction_id, dn.gateway, dn.invoice_url, dn.paid_at, dn.expires_at
             FROM donations dn
             WHERE dn.donor_id = ? ORDER BY dn.created_at DESC, dn.id DESC LIMIT {$limit}",
            [$r->id]
        );
        $count = (int) DB::selectOne('SELECT COUNT(*) AS c FROM donations WHERE donor_id = ?', [$r->id])->c;

        // Rincian barang untuk donasi bahan pangan yang tampil
        $items = [];
        if ($rows) {
            $ids = array_map(fn ($q) => (int) $q->id, $rows);
            $in = implode(',', array_fill(0, count($ids), '?'));
            foreach (DB::select("SELECT donation_id, item, quantity, unit FROM donation_items WHERE donation_id IN ({$in}) ORDER BY id", $ids) as $i) {
                $items[(int) $i->donation_id][] = $this->qty($i->quantity) . ' ' . $i->unit . ' ' . $i->item;
            }
        }

        return $this->present($r) + [
            'missing'  => false,
            'since_l'  => OA::fmt($r->donor_since, 'd F Y'),
            'last'     => $r->last_at ? OA::fmt($r->last_at, 'd M Y') : null,
            'account'  => ManageUsers::getUrl(['user' => (int) $r->id]),
            'tx_count' => $count,
            'tx_shown' => count($rows),
            'rows'     => array_map(function ($q) use ($items) {
                $displayStatus = \App\Support\DonationInvoice::displayStatus($q);
                [$label, $tone] = self::DONATION_STATUS[$displayStatus] ?? [$displayStatus, 'gray'];
                [$form, $icon, $formTone] = $this->typeMeta($q->type);
                $money = $q->type === 'money';

                return [
                    'id'        => (int) $q->id,
                    'date'      => OA::fmt($q->created_at, 'd M Y'),
                    'form'      => $form, 'icon' => $icon, 'form_tone' => $formTone,
                    'provider'  => $money ? \App\Support\ServiceLabel::display($q->payment_method) : null,
                    'amount'    => $money ? $this->rp($q->amount) : (implode(', ', $items[(int) $q->id] ?? []) ?: '—'),
                    'status'    => $label, 'tone' => $tone,
                    'invoice'   => \App\Support\DonationInvoice::from($q, $label),
                    'proof'     => ($money && $q->status === 'confirmed') ? [
                        'order_id' => $q->order_id,
                        'trx_id'   => $q->gateway_transaction_id,
                        'method'   => \App\Support\ServiceLabel::display($q->payment_method),
                        'paid_at'  => $q->paid_at ? OA::fmt($q->paid_at, 'd M Y, H:i') . ' WIB' : null,
                        'amount'   => $this->rp($q->amount),
                        'url'      => \App\Support\DonationInvoice::trustedUrl($q->invoice_url),
                    ] : null,
                ];
            }, $rows),
        ];
    }

    private function targetDonor(): ?object
    {
        if (! $this->donor) {
            return null;
        }

        return DB::selectOne(
            "SELECT u.id FROM users u
             JOIN donor_applications da ON da.user_id = u.id AND da.status = 'approved'
             WHERE u.id = ? AND u.deleted_at IS NULL AND u.staff_role IS NULL",
            [$this->donor]
        );
    }

    public function startEdit(): void
    {
        $this->guard();

        $p = $this->targetDonor() ? DB::selectOne('SELECT full_name, phone FROM profiles WHERE user_id = ?', [$this->donor]) : null;
        if (! $p) {
            $this->notify('Profil tidak ditemukan.', 'warning');

            return;
        }

        $this->resetErrorBag();
        $this->editName = (string) $p->full_name;
        $this->editPhone = (string) $p->phone;
        $this->editing = true;
    }

    public function cancelEdit(): void
    {
        $this->resetErrorBag();
        $this->editing = false;
    }

    public function saveProfile(): void
    {
        $this->guard();

        $name = trim((string) preg_replace('/\s+/', ' ', $this->editName));
        $phone = trim($this->editPhone);

        $this->resetErrorBag();
        if (mb_strlen($name) < 2 || mb_strlen($name) > 150) {
            $this->addError('editName', 'Nama harus 2 sampai 150 karakter.');
        }
        if (! preg_match('/^\+?[0-9][0-9\s\-]{6,28}$/', $phone)) {
            $this->addError('editPhone', 'Nomor telepon tidak valid. Contoh: +62 812-3456-7890');
        }
        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }

        if (! $this->targetDonor() || DB::update('UPDATE profiles SET full_name = ?, phone = ?, updated_at = now() WHERE user_id = ?', [$name, $phone, $this->donor]) === 0) {
            $this->notify('Profil tidak dapat disimpan.', 'warning');

            return;
        }

        $this->editing = false;
        $this->notify('Profil diperbarui.');
    }
}
