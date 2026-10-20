<?php

namespace App\Filament\Pages;

use App\Support\OperationalAlerts as OA;
use App\Support\ReviewPageHelpers;
use App\Filament\Resources\UserResource;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Url;

class ManageUsers extends Page
{
    use ReviewPageHelpers;

    protected static ?string $slug = 'manajemen-pengguna';
    protected static string $view = 'admin-users';
    protected static ?string $title = 'Manajemen Pengguna';
    protected static ?string $navigationLabel = 'Manajemen Pengguna';
    protected static ?string $navigationIcon = 'heroicon-o-users';

    private const PER_PAGE = 10;
    private const WAITING_HIGH = 10; // ambang lencana "Tinggi" pada kartu Menunggu Verifikasi
    private const STATES = ['aktif', 'menunggu', 'ditangguhkan'];
    private const LABELS = ['aktif' => 'Aktif', 'menunggu' => 'Menunggu Verifikasi', 'ditangguhkan' => 'Ditangguhkan'];
    private const PALETTE = [['#dbeafe', '#1e40af'], ['#fdf1b0', '#6b5b00'], ['#ece8e0', '#555555'], ['#fde4e4', '#b42318'], ['#d6f0dd', '#0a7a3d']];

    #[Url]
    public ?int $user = null;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $status = 'all';

    #[Url(as: 'hal')]
    public int $pageNo = 1;

    public bool $editing = false;
    public string $editName = '';
    public string $editPhone = '';

    public function getHeading(): string|Htmlable
    {
        return $this->user ? '' : 'Manajemen Penerima Bantuan';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return $this->user ? null : 'Kelola data penerima manfaat dan pantau status verifikasi darurat secara real-time.';
    }

    /** Tombol "Ekspor Data" dan "Tambah Pengguna" di kanan judul (hanya di daftar, sesuai Figma). */
    protected function getHeaderActions(): array
    {
        if ($this->user) {
            return [];
        }

        return [
            Action::make('export')
                ->label('Ekspor Data')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->action(fn () => $this->export()),
            Action::make('create')
                ->label('Tambah Pengguna')
                ->icon('heroicon-o-user-plus')
                ->url(UserResource::getUrl('create')),
        ];
    }

    public function urlFor(?int $id = null): string
    {
        return static::getUrl($id ? ['user' => $id] : []);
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

    // ------------------------------------------------------------------
    // Pembantu kueri
    // ------------------------------------------------------------------
    private function caseIds(): array
    {
        return array_map(fn ($c) => (int) $c['new_id'], OA::duplicateCases());
    }

    private function pgArray(array $ids): string
    {
        return '{' . implode(',', array_map('intval', $ids)) . '}';
    }

    /** Kolom bersama + status turunan. Placeholder pertama = array ID kasus duplikasi. */
    private function baseSql(): string
    {
        return <<<'SQL'
SELECT u.id, u.email, u.account_status, u.created_at, p.full_name, p.phone, i.nik,
       (SELECT ar.delivery_address FROM assistance_requests ar
         WHERE ar.user_id = u.id AND ar.deleted_at IS NULL AND ar.delivery_address IS NOT NULL
         ORDER BY ar.created_at DESC, ar.id DESC LIMIT 1) AS address,
       CASE WHEN u.account_status = 'blocked' THEN 'ditangguhkan'
            WHEN u.id = ANY(CAST(? AS bigint[])) THEN 'menunggu'
            ELSE 'aktif' END AS state
FROM users u
LEFT JOIN profiles p ON p.user_id = u.id
LEFT JOIN identity_documents i ON i.user_id = u.id
WHERE u.deleted_at IS NULL AND u.staff_role IS NULL
SQL;
    }

    /** @return array{0:string,1:array} potongan "FROM (...) t WHERE ..." dan binding-nya */
    private function listQuery(): array
    {
        $bind = [$this->pgArray($this->caseIds())];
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

        return ['FROM (' . $this->baseSql() . ') t' . ($where ? ' WHERE ' . implode(' AND ', $where) : ''), $bind];
    }

    /** Kolom pekerjaan di tabel profiles (nama kolomnya belum pasti), null bila belum ada. */
    private function jobColumn(): ?string
    {
        foreach (['occupation', 'job', 'pekerjaan'] as $col) {
            if (Schema::hasColumn('profiles', $col)) {
                return $col;
            }
        }

        return null;
    }

    private function present(object $r): array
    {
        [$bg, $fg] = self::PALETTE[((int) $r->id) % count(self::PALETTE)];
        $state = $r->state ?? ($r->account_status === 'blocked' ? 'ditangguhkan' : 'aktif');

        return [
            'id'          => (int) $r->id,
            'initials'    => OA::initials($r->full_name ?: $r->email),
            'bg'          => $bg, 'fg' => $fg,
            'name'        => $r->full_name ?: '—',
            'nik'         => OA::maskNik($r->nik),
            'email'       => $r->email,
            'phone'       => $r->phone ?: '—',
            'address'     => trim((string) $r->address) ?: '—',
            'state'       => $state,
            'state_label' => self::LABELS[$state],
            'since'       => OA::fmt($r->created_at, 'd M Y'),
            'url'         => $this->urlFor((int) $r->id),
        ];
    }

    // ------------------------------------------------------------------
    // Tampilan daftar
    // ------------------------------------------------------------------
    public function stats(): array
    {
        $row = DB::selectOne(
            "SELECT COUNT(*) AS total,
                    COUNT(*) FILTER (WHERE created_at >= CAST(? AS timestamptz)) AS new_week,
                    COUNT(*) FILTER (WHERE account_status = 'blocked') AS blocked,
                    COUNT(*) FILTER (WHERE account_status = 'active' AND id = ANY(CAST(? AS bigint[]))) AS waiting
             FROM users WHERE deleted_at IS NULL AND staff_role IS NULL",
            [OA::now()->subDays(7)->toIso8601String(), $this->pgArray($this->caseIds())]
        );

        $total = (int) $row->total;
        $blocked = (int) $row->blocked;
        $waiting = (int) $row->waiting;
        // aktif + menunggu + ditangguhkan = total (di Figma: 298 + 32 + 12 = 342)
        $active = max(0, $total - $blocked - $waiting);

        return [
            'total'      => $total,
            'new_week'   => (int) $row->new_week,
            'active'     => $active,
            'active_pct' => $total > 0 ? round($active / $total * 100, 1) : 0,
            'waiting'    => $waiting,
            'waiting_high' => $waiting >= self::WAITING_HIGH,
            'blocked'    => $blocked,
        ];
    }

    public function listing(): array
    {
        [$from, $bind] = $this->listQuery();

        $total = (int) DB::selectOne("SELECT COUNT(*) AS c {$from}", $bind)->c;
        $last = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min(max($this->pageNo, 1), $last);
        $offset = ($page - 1) * self::PER_PAGE;

        $rows = DB::select(
            'SELECT t.* ' . $from . ' ORDER BY t.created_at DESC, t.id DESC LIMIT ' . self::PER_PAGE . ' OFFSET ' . $offset,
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

    /** [1, 2, 3, '…', 58] */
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

    /** Ekspor CSV mengikuti pencarian dan filter yang aktif. NIK sengaja tidak diekspor. */
    public function export()
    {
        $this->guard();

        [$from, $bind] = $this->listQuery();
        $rows = array_map(
            fn ($r) => $this->present($r),
            DB::select('SELECT t.* ' . $from . ' ORDER BY t.created_at DESC, t.id DESC LIMIT 5000', $bind)
        );

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM supaya Excel membaca UTF-8
            fputcsv($out, ['ID', 'Nama', 'Email', 'Telepon', 'Alamat Terakhir', 'Status', 'Terdaftar'], ',', '"', '');
            foreach ($rows as $r) {
                fputcsv($out, array_map([$this, 'csvCell'], [
                    OA::userCode($r['id']), $r['name'], $r['email'], $r['phone'], $r['address'], $r['state_label'], $r['since'],
                ]), ',', '"', '');
            }
            fclose($out);
        }, 'pengguna-' . OA::now()->format('Ymd-His') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Cegah "CSV injection": sel yang diawali = + - @ dianggap rumus oleh Excel. */
    public function csvCell($value): string
    {
        $s = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $s) ? "'" . $s : $s;
    }

    // ------------------------------------------------------------------
    // Tampilan detail
    // ------------------------------------------------------------------
    public function detail(): ?array
    {
        if (! $this->user) {
            return null;
        }

        $caseIds = $this->caseIds();
        $r = DB::selectOne(
            'SELECT x.* FROM (' . $this->baseSql() . ') x WHERE x.id = ?',
            [$this->pgArray($caseIds), $this->user]
        );
        if (! $r) {
            return ['missing' => true];
        }

        $card = $this->present($r);
        $requests = DB::select(
            'SELECT id, assistance_type, need_description, status, created_at FROM assistance_requests
             WHERE user_id = ? AND deleted_at IS NULL ORDER BY created_at DESC, id DESC LIMIT 10',
            [$r->id]
        );
        $count = (int) DB::selectOne('SELECT COUNT(*) AS c FROM assistance_requests WHERE user_id = ? AND deleted_at IS NULL', [$r->id])->c;

        $jobCol = $this->jobColumn(); // nama kolom dari daftar tetap di atas, aman untuk disisipkan
        $jobRow = $jobCol ? DB::selectOne("SELECT {$jobCol} AS v FROM profiles WHERE user_id = ?", [$r->id]) : null;
        $job = trim((string) ($jobRow->v ?? ''));

        $inCase = in_array((int) $r->id, $caseIds, true);
        $blocked = $r->state === 'ditangguhkan';
        $markedDuplicate = (OA::latestDuplicateActions()[(int) $r->id] ?? null) === 'duplicate';
        $confirm = $blocked
            ? ($markedDuplicate ? 'Akun ini sebelumnya ditandai DUPLIKAT. Tetap aktifkan kembali?' : 'Aktifkan kembali akun ini?')
            : ($inCase
                ? 'Akun ini ada di antrean tinjauan duplikasi. Penangguhan akan dicatat sebagai menunggu verifikasi koordinator. Lanjutkan?'
                : 'Tangguhkan akun ini? Pengguna tidak akan bisa masuk.');

        return $card + [
            'missing'  => false,
            'code'     => OA::userCode((int) $r->id),
            'since_l'  => OA::fmt($r->created_at, 'd F Y'),
            'blocked'  => $blocked,
            'in_case'  => $inCase,
            'confirm'  => $confirm,
            'review'   => ReviewDuplicateAccount::getUrl(['user' => (int) $r->id]),
            'count'    => $count,
            'has_job'  => $jobCol !== null,
            'job'      => $job !== '' ? $job : '—',
            'requests' => array_map(function ($q) {
                [$label, $tone] = OA::status($q->status);

                return [
                    'date' => OA::fmt($q->created_at, 'd M Y'),
                    'type' => OA::typeLabel($q->assistance_type),
                    'text' => mb_strimwidth((string) $q->need_description, 0, 60, '…'),
                    'status' => $label, 'tone' => $tone,
                ];
            }, $requests),
        ];
    }

    private function targetUser(): ?object
    {
        $u = $this->user
            ? DB::selectOne('SELECT id, staff_role, account_status FROM users WHERE id = ? AND deleted_at IS NULL', [$this->user])
            : null;

        return ($u && $u->staff_role === null) ? $u : null;
    }

    public function toggleSuspend(): void
    {
        $this->guard();

        $u = $this->targetUser();
        if (! $u || (int) $u->id === (int) auth()->id()) {
            $this->notify('Akun ini tidak dapat diubah dari halaman ini.', 'warning');

            return;
        }

        $id = (int) $u->id;
        $actor = (int) auth()->id();
        $new = $u->account_status === 'blocked' ? 'active' : 'blocked';

        // Akun yang sedang di antrean tinjauan duplikasi: penangguhan dicatat sebagai keputusan "held",
        // sama persis dengan tombol "Tangguhkan & Minta Verifikasi Koordinator" di halaman tinjauan.
        $recordHold = $new === 'blocked'
            && OA::hasActionsTable()
            && in_array($id, $this->caseIds(), true)
            && (OA::latestDuplicateActions()[$id] ?? null) !== 'held';

        DB::transaction(function () use ($id, $new, $actor, $recordHold) {
            DB::update('UPDATE users SET account_status = ?, updated_at = now() WHERE id = ?', [$new, $id]);

            if ($recordHold) {
                DB::insert(
                    "INSERT INTO admin_case_actions (case_type, user_id, action, acted_by, created_at, updated_at)
                     VALUES ('duplicate_account', ?, 'held', ?, now(), now())",
                    [$id, $actor]
                );
            }
        });

        $this->notify(match (true) {
            $new === 'active' => 'Akun diaktifkan kembali.',
            $recordHold       => 'Akun ditangguhkan dan dicatat sebagai menunggu verifikasi koordinator.',
            default           => 'Akun ditangguhkan.',
        });
    }

    public function startEdit(): void
    {
        $this->guard();

        $p = $this->user ? DB::selectOne('SELECT full_name, phone FROM profiles WHERE user_id = ?', [$this->user]) : null;
        if (! $p || ! $this->targetUser()) {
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

        if (! $this->targetUser() || DB::update('UPDATE profiles SET full_name = ?, phone = ?, updated_at = now() WHERE user_id = ?', [$name, $phone, $this->user]) === 0) {
            $this->notify('Profil tidak dapat disimpan.', 'warning');

            return;
        }

        $this->editing = false;
        $this->notify('Profil diperbarui.');
    }
}