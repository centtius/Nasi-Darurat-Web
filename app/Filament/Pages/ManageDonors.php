<?php

namespace App\Filament\Pages;

use App\Support\OperationalAlerts as OA;
use App\Support\ReviewPageHelpers;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;

class ManageDonors extends Page
{
    use ReviewPageHelpers;

    protected static ?string $slug = 'manajemen-donatur';
    protected static string $view = 'admin-donors';
    protected static ?string $title = 'Manajemen Donatur';
    protected static ?string $navigationLabel = 'Manajemen Donatur';
    protected static ?string $navigationIcon = 'heroicon-o-heart';

    private const PER_PAGE = 10;
    public const NEW_DAYS = 30;
    public const ACTIVE_DAYS = 90;

    private const STATES = ['rutin', 'aktif', 'baru', 'tidak_aktif', 'ditangguhkan'];
    private const LABELS = ['rutin' => 'Rutin Bulanan', 'aktif' => 'Aktif', 'baru' => 'Baru', 'tidak_aktif' => 'Tidak Aktif', 'ditangguhkan' => 'Ditangguhkan'];

    /** Bentuk donasi = saluran pembayaran di payment_destinations.channel. [label, ikon, warna] */
    private const CHANNELS = [
        'bank_transfer' => ['Transfer Bank', 'heroicon-o-building-library', 'blue'],
        'qris'          => ['QRIS', 'heroicon-o-qr-code', 'yellow'],
        'e_wallet'      => ['E-Wallet', 'heroicon-o-device-phone-mobile', 'green'],
    ];
    private const CHANNEL_OTHER = ['Lainnya', 'heroicon-o-banknotes', 'gray'];

    private const DONATION_STATUS = [
        'awaiting_payment' => ['Menunggu Pembayaran', 'gray'],
        'pending_review'   => ['Menunggu Verifikasi', 'yellow'],
        'confirmed'        => ['Terverifikasi', 'green'],
        'rejected'         => ['Ditolak', 'red'],
    ];
    private const PALETTE = [['#dbeafe', '#1e40af'], ['#fdf1b0', '#6b5b00'], ['#ece8e0', '#555555'], ['#fde4e4', '#b42318'], ['#d6f0dd', '#0a7a3d']];

    /** Placeholder berurutan: batas "baru", batas "aktif", awal jendela 3 bulan kalender. */
    private const BASE_SQL = <<<'SQL'
SELECT u.id, u.email, u.account_status, p.full_name, p.phone,
       da.reviewed_at AS donor_since,
       COALESCE(d.total, 0) AS total, COALESCE(d.cnt, 0) AS cnt, d.last_at, d.channels,
       CASE WHEN u.account_status = 'blocked' THEN 'ditangguhkan'
            WHEN da.reviewed_at >= CAST(? AS timestamptz) THEN 'baru'
            WHEN COALESCE(d.months, 0) >= 2 THEN 'rutin'
            WHEN d.last_at >= CAST(? AS timestamptz) THEN 'aktif'
            ELSE 'tidak_aktif' END AS state
FROM donor_applications da
JOIN users u ON u.id = da.user_id AND u.deleted_at IS NULL AND u.staff_role IS NULL
LEFT JOIN profiles p ON p.user_id = u.id
LEFT JOIN (
    SELECT dn.donor_id, SUM(dn.amount) AS total, COUNT(*) AS cnt, MAX(dn.reviewed_at) AS last_at,
           COUNT(DISTINCT date_trunc('month', dn.reviewed_at AT TIME ZONE 'Asia/Jakarta'))
               FILTER (WHERE dn.reviewed_at >= CAST(? AS timestamptz)) AS months,
           string_agg(DISTINCT COALESCE(pd.channel, 'other'), ',' ORDER BY COALESCE(pd.channel, 'other')) AS channels
    FROM donations dn
    LEFT JOIN payment_destinations pd ON pd.id = dn.payment_destination_id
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
        return [
            OA::now()->subDays(self::NEW_DAYS)->toIso8601String(),
            OA::now()->subDays(self::ACTIVE_DAYS)->toIso8601String(),
            OA::now()->startOfMonth()->subMonths(2)->toIso8601String(),
        ];
    }

    /** @return array{0:string,1:array} potongan "FROM (...) t WHERE ..." dan binding-nya */
    private function listQuery(): array
    {
        $bind = $this->baseBindings();
        $where = [];

        $term = trim($this->search);
        if ($term !== '') {
            $like = '%' . addcslashes($term, '%_\\') . '%';
            $where[] = '(t.full_name ILIKE ? OR t.email ILIKE ? OR t.phone ILIKE ?)';
            array_push($bind, $like, $like, $like);
        }
        if (in_array($this->status, self::STATES, true)) {
            $where[] = 't.state = ?';
            $bind[] = $this->status;
        }

        return ['FROM (' . self::BASE_SQL . ') t' . ($where ? ' WHERE ' . implode(' AND ', $where) : ''), $bind];
    }

    private function code(int $id): string
    {
        return 'DTR-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
    }

    private function rp($v): string
    {
        return 'Rp ' . number_format((float) $v, 0, ',', '.');
    }

    /** [label, ikon, warna] untuk satu kode saluran; kode tak dikenal tampil apa adanya. */
    private function channelMeta(?string $channel): array
    {
        if ($channel === null || $channel === '' || $channel === 'other') {
            return self::CHANNEL_OTHER;
        }

        return self::CHANNELS[$channel] ?? [ucfirst(str_replace('_', ' ', $channel)), 'heroicon-o-banknotes', 'gray'];
    }

    private function present(object $r): array
    {
        [$bg, $fg] = self::PALETTE[((int) $r->id) % count(self::PALETTE)];

        $forms = array_values(array_map(
            fn ($c) => $this->channelMeta($c)[0],
            array_filter(explode(',', (string) ($r->channels ?? '')))
        ));

        return [
            'id'          => (int) $r->id,
            'code'        => $this->code((int) $r->id),
            'initials'    => OA::initials($r->full_name ?: $r->email),
            'bg'          => $bg, 'fg' => $fg,
            'name'        => $r->full_name ?: '—',
            'email'       => $r->email,
            'phone'       => $r->phone ?: '—',
            'cnt'         => (int) $r->cnt,
            'total'       => (float) $r->total,
            'total_text'  => (int) $r->cnt > 0 ? $this->rp($r->total) : 'Belum ada donasi',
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
                    COUNT(*) FILTER (WHERE t.account_status = 'active' AND t.last_at >= CAST(? AS timestamptz)) AS active,
                    COALESCE(SUM(t.total), 0) AS raised, COALESCE(SUM(t.cnt), 0) AS donations
             FROM t",
            array_merge($this->baseBindings(), [
                OA::now()->startOfMonth()->toIso8601String(),
                OA::now()->subDays(self::ACTIVE_DAYS)->toIso8601String(),
            ])
        );

        $total = (int) $row->total;
        $active = (int) $row->active;

        return [
            'total'      => $total,
            'new_month'  => (int) $row->new_month,
            'active'     => $active,
            'active_pct' => $total > 0 ? (int) round($active / $total * 100) : 0,
            'raised'     => (float) $row->raised,
            'donations'  => (int) $row->donations,
            'pending'    => (int) DB::selectOne("SELECT COUNT(*) AS c FROM donations WHERE status = 'pending_review'")->c,
            'applicants' => (int) DB::selectOne("SELECT COUNT(*) AS c FROM donor_applications WHERE status = 'pending'")->c,
        ];
    }

    /**
     * Rincian bentuk donasi (saluran pembayaran) dari donasi terverifikasi donatur yang disetujui.
     * Angkanya sama dengan kartu "Dana Terkumpul".
     *
     * @return array<int, array{label:string, icon:string, tone:string, cnt:int, total:float, total_text:string, pct:int}>
     */
    public function forms(): array
    {
        $rows = DB::select(
            "SELECT COALESCE(pd.channel, 'other') AS ch, COUNT(*) AS cnt, COALESCE(SUM(dn.amount), 0) AS total
             FROM donations dn
             LEFT JOIN payment_destinations pd ON pd.id = dn.payment_destination_id
             WHERE dn.status = 'confirmed'
               AND dn.donor_id IN (SELECT da.user_id FROM donor_applications da WHERE da.status = 'approved')
             GROUP BY 1 ORDER BY total DESC"
        );

        $sum = array_sum(array_map(fn ($r) => (float) $r->total, $rows));

        return array_map(function ($r) use ($sum) {
            [$label, $icon, $tone] = $this->channelMeta($r->ch);

            return [
                'label'      => $label, 'icon' => $icon, 'tone' => $tone,
                'cnt'        => (int) $r->cnt,
                'total'      => (float) $r->total,
                'total_text' => $this->rpShort($r->total),
                'pct'        => $sum > 0 ? (int) round((float) $r->total / $sum * 100) : 0,
            ];
        }, $rows);
    }

    /** Ada tujuan pembayaran bermode sandbox (nama penyedia memuat kata "Sandbox"). */
    public function sandbox(): bool
    {
        return (bool) DB::selectOne("SELECT 1 AS x FROM payment_destinations WHERE provider_name ILIKE '%sandbox%' LIMIT 1");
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
            "SELECT dn.id, dn.amount, dn.status, dn.created_at, pd.channel, pd.provider_name
             FROM donations dn LEFT JOIN payment_destinations pd ON pd.id = dn.payment_destination_id
             WHERE dn.donor_id = ? ORDER BY dn.created_at DESC, dn.id DESC LIMIT {$limit}",
            [$r->id]
        );
        $count = (int) DB::selectOne('SELECT COUNT(*) AS c FROM donations WHERE donor_id = ?', [$r->id])->c;

        return $this->present($r) + [
            'missing'  => false,
            'since_l'  => OA::fmt($r->donor_since, 'd F Y'),
            'last'     => $r->last_at ? OA::fmt($r->last_at, 'd M Y') : null,
            'account'  => ManageUsers::getUrl(['user' => (int) $r->id]),
            'tx_count' => $count,
            'tx_shown' => count($rows),
            'rows'     => array_map(function ($q) {
                [$label, $tone] = self::DONATION_STATUS[$q->status] ?? [$q->status, 'gray'];
                [$form, $icon, $formTone] = $this->channelMeta($q->channel);

                return [
                    'date'      => OA::fmt($q->created_at, 'd M Y'),
                    'form'      => $form, 'icon' => $icon, 'form_tone' => $formTone,
                    'provider'  => $q->provider_name ?: null,
                    'sandbox'   => $q->provider_name && stripos($q->provider_name, 'sandbox') !== false,
                    'amount'    => $this->rp($q->amount),
                    'status'    => $label, 'tone' => $tone,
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