<?php

namespace App\Filament\Pages;

use App\Support\OperationalAlerts as OA;
use App\Support\ReviewPageHelpers;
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
    private const STATES = ['aktif', 'ditangguhkan'];
    private const LABELS = ['aktif' => 'Aktif', 'ditangguhkan' => 'Ditangguhkan'];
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
        return $this->user ? '' : 'Manajemen Pengguna';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return $this->user ? null : 'Kelola akun Penerima dan Donatur beserta riwayat permintaan bantuannya.';
    }

    /** Akses tinjauan bantuan dan ekspor pada daftar pengguna. */
    protected function getHeaderActions(): array
    {
        if ($this->user) {
            return [];
        }

        return [
            Action::make('reviewAssistance')
                ->label('Tinjau Bantuan Pengguna')
                ->icon('heroicon-o-clipboard-document-check')
                ->url(fn () => ReviewQuotaLimit::getUrl()),
            Action::make('export')
                ->label('Ekspor Data')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->action(fn () => $this->export()),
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

    /**
     * Akun Penerima dan Donatur tetap terlihat, termasuk pengajuan Donatur yang masih menunggu. Akun staf dan relawan mengikuti pemisahan daftar yang sudah ada.
     * Dipakai di daftar, kartu statistik, ekspor, detail, dan semua aksi, jadi semuanya selalu seragam.
     */
    private function managedAccounts(string $a = 'u'): string
    {
        return "{$a}.deleted_at IS NULL AND {$a}.staff_role IS NULL
            AND NOT EXISTS (SELECT 1 FROM ranger_profiles rp WHERE rp.user_id = {$a}.id)";
    }

    /** Kolom bersama + status turunan (aktif / ditangguhkan). Satu baris per akun. */
    private function baseSql(): string
    {
        return "SELECT u.id, u.email, u.account_status, u.created_at, p.full_name, p.phone,
       EXISTS (SELECT 1 FROM donor_applications da WHERE da.user_id = u.id AND da.status = 'approved') AS donor_approved,
       (SELECT i.nik FROM identity_documents i WHERE i.user_id = u.id
         ORDER BY i.uploaded_at DESC NULLS LAST LIMIT 1) AS nik,
       (SELECT i.uploaded_at FROM identity_documents i WHERE i.user_id = u.id
         ORDER BY i.uploaded_at DESC NULLS LAST LIMIT 1) AS ktp_at,
       COALESCE(NULLIF(p.address, ''), (SELECT ar.delivery_address FROM assistance_requests ar
         WHERE ar.user_id = u.id AND ar.deleted_at IS NULL AND ar.delivery_address IS NOT NULL
         ORDER BY ar.created_at DESC, ar.id DESC LIMIT 1)) AS address,
       CASE WHEN u.account_status = 'blocked' THEN 'ditangguhkan'
            ELSE 'aktif' END AS state
FROM users u
LEFT JOIN profiles p ON p.user_id = u.id
WHERE " . $this->managedAccounts('u');
    }

    /** @return array{0:string,1:array} potongan "FROM (...) t WHERE ..." dan binding-nya */
    private function listQuery(): array
    {
        $bind = [];
        $where = [];

        $term = trim($this->search);
        if ($term !== '') {
            $like = '%' . addcslashes($term, '%_\\') . '%';
            // NIK ikut bisa dicari karena NIK adalah ID penerima.
            $where[] = '(t.full_name ILIKE ? OR t.email ILIKE ? OR t.phone ILIKE ? OR t.nik ILIKE ?)';
            array_push($bind, $like, $like, $like, $like);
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
            // ID penerima = NIK. Di daftar dan ekspor selalu disamarkan.
            'nik'         => $r->nik ? OA::maskNik($r->nik) : 'Belum ada NIK',
            'email'       => $r->email,
            'phone'       => $r->phone ?: '—',
            'address'     => trim((string) $r->address) ?: '—',
            'state'       => $state,
            'state_label' => self::LABELS[$state],
            'donor_approved' => (bool) $r->donor_approved,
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
                    COUNT(*) FILTER (WHERE u.created_at >= CAST(? AS timestamptz)) AS new_week,
                    COUNT(*) FILTER (WHERE u.account_status = 'blocked') AS blocked
             FROM users u WHERE " . $this->managedAccounts('u'),
            [OA::now()->subDays(7)->toIso8601String()]
        );

        $total = (int) $row->total;
        $blocked = (int) $row->blocked;
        $active = max(0, $total - $blocked);

        return [
            'total'      => $total,
            'new_week'   => (int) $row->new_week,
            'active'     => $active,
            'active_pct' => $total > 0 ? round($active / $total * 100, 1) : 0,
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

    /** Ekspor CSV mengikuti pencarian dan filter yang aktif. NIK hanya diekspor dalam bentuk disamarkan. */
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
            fputcsv($out, ['ID (NIK disamarkan)', 'Nama', 'Email', 'Telepon', 'Alamat Terakhir', 'Status', 'Terdaftar'], ',', '"', '');
            foreach ($rows as $r) {
                fputcsv($out, array_map([$this, 'csvCell'], [
                    $r['nik'], $r['name'], $r['email'], $r['phone'], $r['address'], $r['state_label'], $r['since'],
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
    // Tampilan detail (dibuka lewat tombol "Lihat" di kolom Aksi)
    // ------------------------------------------------------------------
    public function detail(): ?array
    {
        if (! $this->user) {
            return null;
        }

        $r = DB::selectOne(
            'SELECT x.* FROM (' . $this->baseSql() . ') x WHERE x.id = ?',
            [$this->user]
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

        $blocked = $r->state === 'ditangguhkan';
        $confirm = $blocked
            ? 'Aktifkan kembali akun ini?'
            : 'Tangguhkan akun ini? Pengguna tidak akan bisa masuk.';

        $nik = trim((string) $r->nik);

        return $card + [
            'missing'  => false,
            // ID penerima = NIK lengkap (hanya tampil di halaman detail admin).
            'code'     => $nik !== '' ? $nik : null,
            'ktp_at'   => $r->ktp_at ? OA::fmt($r->ktp_at, 'd M Y') : null,
            'identity_document' => \App\Models\IdentityDocument::where('user_id', $r->id)
                ->orderByDesc('uploaded_at')->orderByDesc('id')->first(),
            'since_l'  => OA::fmt($r->created_at, 'd F Y'),
            'blocked'  => $blocked,
            'confirm'  => $confirm,
            'count'    => $count,
            'has_job'  => $jobCol !== null,
            'job'      => $job !== '' ? $job : '—',
            'requests' => array_map(function ($q) {
                [$label, $tone] = OA::status($q->status);

                return [
                    'date' => OA::fmt($q->created_at, 'd M Y'),
                    'url' => \App\Filament\Resources\AssistanceRequestResource::getUrl('view', ['record' => $q->id]),
                    'type' => OA::typeLabel($q->assistance_type),
                    'text' => mb_strimwidth((string) $q->need_description, 0, 60, '…'),
                    'status' => $label, 'tone' => $tone,
                ];
            }, $requests),
        ];
    }

    private function targetUser(): ?object
    {
        return $this->user
            ? DB::selectOne(
                'SELECT u.id, u.staff_role, u.account_status FROM users u WHERE u.id = ? AND ' . $this->managedAccounts('u'),
                [$this->user]
            )
            : null;
    }

    public function toggleSuspend(): void
    {
        $this->guard();

        $u = $this->targetUser();
        if (! $u || (int) $u->id === (int) auth()->id()) {
            $this->notify('Akun ini tidak dapat diubah dari halaman ini.', 'warning');

            return;
        }

        $new = $u->account_status === 'blocked' ? 'active' : 'blocked';

        DB::update('UPDATE users SET account_status = ?, updated_at = now() WHERE id = ?', [$new, (int) $u->id]);

        $this->notify($new === 'active' ? 'Akun diaktifkan kembali.' : 'Akun ditangguhkan.');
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
