<?php

namespace App\Filament\Pages;

use App\Support\OperationalAlerts as OA;
use App\Support\ReviewPageHelpers;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;

class ReviewUserReport extends Page
{
    use ReviewPageHelpers;

    protected static ?string $slug = 'tinjau-laporan-pengguna';
    protected static string $view = 'admin-review-report';
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $title = 'Tinjau Laporan Perilaku Pengguna';

    /** ID laporan abuse_reports (?report=ID). Kosong = laporan paling lama di antrean. */
    #[Url]
    public ?int $report = null;

    /** Akun yang akan ditindak. Hanya dipilih admin bila laporan menyasar pengajuan (bukan akun tertentu). */
    public ?int $target = null;

    public string $note = '';

    private const TEMPLATES = [
        'Bukti belum cukup untuk menindaklanjuti laporan ini.',
        'Perilaku terbukti melanggar aturan komunitas; akun diberi peringatan.',
        'Pelanggaran berat atau berulang; akun diblokir.',
    ];

    public function getHeading(): string|Htmlable
    {
        return 'Tinjau Laporan Perilaku Pengguna';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Periksa laporan terhadap ranger atau akun bermasalah, termasuk chat yang tidak pantas, lalu putuskan tindak lanjutnya.';
    }

    /** Kunci laporan yang sedang tampil, agar keputusan tidak berpindah ke laporan lain. */
    public function mount(): void
    {
        $first = OA::openReports()[0]->id ?? null;
        $this->report ??= $first !== null ? (int) $first : null;
    }

    public function urlFor(?int $reportId): string
    {
        return static::getUrl($reportId ? ['report' => $reportId] : []);
    }

    public function addTemplate(int $i): void
    {
        if (isset(self::TEMPLATES[$i])) {
            $this->note = trim($this->note . ' ' . self::TEMPLATES[$i]);
        }
    }

    // ------------------------------------------------------------------
    // Pembantu
    // ------------------------------------------------------------------
    private function roleOf(int $userId, ?string $staffRole): string
    {
        if ($staffRole !== null) {
            return match ($staffRole) {
                'super_admin' => 'Super Admin',
                'operator'    => 'Operator',
                'ranger'      => 'Ranger',
                default       => 'Staf',
            };
        }

        $isRanger = DB::selectOne('SELECT 1 AS x FROM ranger_assignments WHERE ranger_user_id = ? LIMIT 1', [$userId]);

        return $isRanger ? 'Ranger' : 'Penerima';
    }

    private function party(int $id): array
    {
        $u = DB::selectOne(
            'SELECT u.id, u.email, u.account_status, u.staff_role, p.full_name
             FROM users u LEFT JOIN profiles p ON p.user_id = u.id WHERE u.id = ?',
            [$id]
        );
        $name = $u->full_name ?? $u->email ?? '—';

        return [
            'id'       => $id,
            'name'     => $name,
            'initials' => OA::initials($name),
            'code'     => OA::userCode($id),
            'role'     => $u ? $this->roleOf($id, $u->staff_role) : '—',
            'status'   => ($u->account_status ?? null) === 'blocked' ? 'Diblokir' : 'Aktif',
            'blocked'  => ($u->account_status ?? null) === 'blocked',
            'profile'  => ManageUsers::getUrl(['user' => $id]),
        ];
    }

    /** Akun lain yang terlibat di sebuah pengajuan: pengirim chat + pemilik pengajuan, tanpa pelapor. */
    private function participantIds(int $requestId, int $reporterId): array
    {
        $rows = DB::select(
            'SELECT sender_id AS uid FROM chat_messages WHERE request_id = ? AND sender_id <> ?
             UNION
             SELECT user_id AS uid FROM assistance_requests WHERE id = ? AND user_id <> ?',
            [$requestId, $reporterId, $requestId, $reporterId]
        );

        $ids = array_map(fn ($x) => (int) $x->uid, $rows);
        sort($ids);

        return $ids;
    }

    private function requestUrl(int $id): ?string
    {
        foreach (['view', 'edit'] as $page) {
            try {
                return \App\Filament\Resources\AssistanceRequestResource::getUrl($page, ['record' => $id]);
            } catch (\Throwable) {
                // coba halaman berikutnya
            }
        }

        return null;
    }

    // ------------------------------------------------------------------
    public function vm(): ?array
    {
        $queue = array_map(fn ($x) => (int) $x->id, OA::openReports());
        $id = $this->report ?? ($queue[0] ?? null);
        if ($id === null) {
            return null;
        }

        $r = DB::selectOne(
            'SELECT id, reporter_id, reported_user_id, request_id, reason, status, reviewed_by, reviewed_at, resolution_note, created_at
             FROM abuse_reports WHERE id = ?',
            [$id]
        );
        if (! $r) {
            return null;
        }

        $isOpen = in_array($r->status, ['pending', 'reviewing'], true);
        $kind = $r->request_id !== null ? 'request' : 'user';
        $reporterId = (int) $r->reporter_id;

        $request = null;
        if ($kind === 'request') {
            $req = DB::selectOne(
                'SELECT id, assistance_type, need_description FROM assistance_requests WHERE id = ?',
                [$r->request_id]
            );
            $request = [
                'id'   => (int) $r->request_id,
                'type' => OA::typeLabel($req->assistance_type ?? null),
                'text' => mb_strimwidth((string) ($req->need_description ?? ''), 0, 140, '…'),
                'url'  => $this->requestUrl((int) $r->request_id),
            ];

            $candidates = array_map(fn ($uid) => $this->party($uid), $this->participantIds((int) $r->request_id, $reporterId));
            $ids = array_column($candidates, 'id');
            $targetId = in_array($this->target, $ids, true) ? $this->target : ($ids[0] ?? null);

            $rows = DB::select(
                'SELECT cm.sender_id, cm.body, cm.created_at, p.full_name
                 FROM chat_messages cm LEFT JOIN profiles p ON p.user_id = cm.sender_id
                 WHERE cm.request_id = ? ORDER BY cm.created_at ASC, cm.id ASC LIMIT 150',
                [$r->request_id]
            );
        } else {
            $targetId = (int) $r->reported_user_id;
            $candidates = [$this->party($targetId)];

            // Pesan terbaru dari akun yang dilaporkan di pengajuan milik pelapor atau miliknya sendiri
            $rows = array_reverse(DB::select(
                'SELECT cm.sender_id, cm.body, cm.created_at, p.full_name
                 FROM chat_messages cm
                 JOIN assistance_requests ar ON ar.id = cm.request_id AND ar.user_id IN (?, ?)
                 LEFT JOIN profiles p ON p.user_id = cm.sender_id
                 WHERE cm.sender_id = ? ORDER BY cm.created_at DESC, cm.id DESC LIMIT 15',
                [$reporterId, $targetId, $targetId]
            ));
        }

        $messages = array_map(fn ($m) => [
            'sender' => $m->full_name ?: '—',
            'text'   => (string) $m->body,
            'when'   => OA::fmt($m->created_at, 'd M Y, H.i') . ' WIB',
            'who'    => (int) $m->sender_id === $reporterId ? 'reporter' : ((int) $m->sender_id === $targetId ? 'target' : 'other'),
        ], $rows);

        $target = $targetId ? collect($candidates)->firstWhere('id', $targetId) : null;

        $prior = $targetId ? DB::select(
            'SELECT a.id, a.status, a.created_at,
                    EXISTS (SELECT 1 FROM account_warnings w WHERE w.report_id = a.id) AS warned
             FROM abuse_reports a
             WHERE a.reported_user_id = ? AND a.id <> ?
             ORDER BY a.created_at DESC, a.id DESC LIMIT 8',
            [$targetId, $id]
        ) : [];
        $warned = $targetId
            ? (int) DB::selectOne('SELECT COUNT(*) AS c FROM account_warnings WHERE user_id = ?', [$targetId])->c
            : 0;

        $closed = null;
        if (! $isOpen) {
            $closed = [
                'result' => $r->status === 'dismissed'
                    ? 'Tidak terbukti'
                    : (DB::selectOne('SELECT 1 AS x FROM account_warnings WHERE report_id = ? LIMIT 1', [$id]) ? 'Diperingatkan' : 'Diblokir'),
                'by'   => $this->personName($r->reviewed_by ? (int) $r->reviewed_by : null),
                'when' => OA::fmt($r->reviewed_at, 'd M Y, H.i') . ' WIB',
                'note' => $r->resolution_note,
            ];
        }

        $pos = array_search($id, $queue, true);

        return [
            'id'         => (int) $r->id,
            'code'       => 'RPT-' . str_pad((string) $r->id, 4, '0', STR_PAD_LEFT),
            'kind'       => $kind,
            'is_open'    => $isOpen,
            'created'    => OA::fmt($r->created_at, 'd M Y, H.i') . ' WIB',
            'reason'     => $r->reason,
            'reporter'   => $this->party($reporterId),
            'request'    => $request,
            'candidates' => $candidates,
            'target'     => $target,
            'messages'   => $messages,
            'warned'     => $warned,
            'total_prior' => count($prior),
            // Eskalasi: pelanggaran pertama diperingatkan, yang berulang diblokir
            'suggest'    => $warned > 0 ? 'blocked' : 'warned',
            'history'    => array_map(fn ($x) => [
                'when'   => OA::fmt($x->created_at, 'd M Y'),
                'result' => match (true) {
                    $x->status === 'dismissed' => 'Tidak terbukti',
                    $x->status === 'resolved'  => $x->warned ? 'Diperingatkan' : 'Diblokir',
                    default                    => 'Menunggu',
                },
            ], $prior),
            'closed'     => $closed,
            'in_queue'   => $pos !== false,
            'index'      => $pos === false ? null : $pos + 1,
            'count'      => count($queue),
            'prev'       => $pos === false ? null : ($queue[$pos - 1] ?? null),
            'next'       => $pos === false ? null : ($queue[$pos + 1] ?? null),
        ];
    }

    // ------------------------------------------------------------------
    // Keputusan
    //   dismissed = tidak terbukti, laporan ditutup (status: dismissed)
    //   warned    = baris account_warnings untuk akun yang ditindak (status: resolved)
    //   blocked   = users.account_status = 'blocked' (status: resolved)
    // ------------------------------------------------------------------
    public function decide(string $decision): void
    {
        $this->guard();
        abort_unless(in_array($decision, ['dismissed', 'warned', 'blocked'], true), 422);

        $note = trim($this->note);
        if ($note === '') {
            $this->notify('Catatan keputusan wajib diisi.', 'warning');

            return;
        }

        $id = $this->report;
        if ($id === null) {
            $this->notify('Laporan tidak ditemukan.', 'warning');

            return;
        }

        $queue = array_map(fn ($x) => (int) $x->id, OA::openReports());
        $actor = (int) auth()->id();
        $chosen = $this->target;

        $result = DB::transaction(function () use ($id, $decision, $note, $actor, $chosen) {
            $r = DB::selectOne(
                'SELECT id, reporter_id, reported_user_id, request_id, status FROM abuse_reports WHERE id = ? FOR UPDATE',
                [$id]
            );
            if (! $r || ! in_array($r->status, ['pending', 'reviewing'], true)) {
                return 'gone';
            }

            $targetId = null;
            if ($decision !== 'dismissed') {
                $targetId = $r->reported_user_id !== null ? (int) $r->reported_user_id : $chosen;
                if (! $targetId) {
                    return 'no_target';
                }
                // Untuk laporan pengajuan, akun yang ditindak harus salah satu pihak yang benar-benar terlibat
                if ($r->request_id !== null && ! in_array($targetId, $this->participantIds((int) $r->request_id, (int) $r->reporter_id), true)) {
                    return 'no_target';
                }

                $u = DB::selectOne('SELECT id, staff_role FROM users WHERE id = ? AND deleted_at IS NULL FOR UPDATE', [$targetId]);
                // Super Admin (termasuk Anda sendiri) dan pelapor tidak boleh ditindak dari halaman ini
                if (! $u || $u->staff_role === 'super_admin' || (int) $u->id === $actor || (int) $u->id === (int) $r->reporter_id) {
                    return 'protected';
                }
            }

            DB::update(
                "UPDATE abuse_reports
                 SET status = ?, reviewed_by = ?, reviewed_at = now(), resolution_note = ?, updated_at = now()
                 WHERE id = ?",
                [$decision === 'dismissed' ? 'dismissed' : 'resolved', $actor, $note, $r->id]
            );

            if ($decision === 'warned') {
                DB::insert(
                    'INSERT INTO account_warnings (user_id, report_id, issued_by, message, created_at, updated_at)
                     VALUES (?, ?, ?, ?, now(), now())',
                    [
                        $targetId, $r->id, $actor,
                        'Ada laporan terhadap akunmu dan sudah kami tinjau. Mohon jaga sikap dan patuhi aturan komunitas Nasi Darurat. Pelanggaran berulang dapat membuat akun diblokir.',
                    ]
                );
            }

            if ($decision === 'blocked') {
                DB::update("UPDATE users SET account_status = 'blocked', updated_at = now() WHERE id = ?", [$targetId]);
            }

            if (OA::hasActionsTable()) {
                DB::insert(
                    "INSERT INTO admin_case_actions (case_type, user_id, action, note, acted_by, created_at, updated_at)
                     VALUES ('user_report', ?, ?, ?, ?, now(), now())",
                    [$targetId, $decision, $note, $actor]
                );
            }

            // Pelapor selalu diberi tahu hasilnya, tanpa membocorkan jenis sanksi
            DB::insert(
                "INSERT INTO notifications (user_id, type, title, body, data, created_at, updated_at)
                 VALUES (?, 'report.reviewed', ?, ?, CAST(? AS jsonb), now(), now())",
                [
                    $r->reporter_id,
                    'Laporanmu sudah ditinjau',
                    $decision === 'dismissed'
                        ? 'Setelah ditinjau, bukti belum cukup untuk menindaklanjuti laporanmu. Terima kasih sudah melapor.'
                        : 'Laporanmu sudah ditindaklanjuti. Terima kasih sudah membantu menjaga komunitas.',
                    json_encode(['report_id' => (int) $r->id]),
                ]
            );

            return 'ok';
        });

        if ($result === 'gone') {
            $this->notify('Laporan ini sudah ditangani. Muat ulang halaman.', 'warning');

            return;
        }
        if ($result === 'no_target') {
            $this->notify('Pilih akun yang akan ditindak.', 'warning');

            return;
        }
        if ($result === 'protected') {
            $this->notify('Akun ini tidak dapat diperingatkan atau diblokir dari halaman ini.', 'warning');

            return;
        }

        $this->note = '';
        $this->notify(match ($decision) {
            'dismissed' => 'Laporan ditutup: tidak terbukti.',
            'warned'    => 'Peringatan dikirim ke akun yang dilaporkan.',
            default     => 'Akun yang dilaporkan telah diblokir.',
        });

        $pos = array_search((int) $id, $queue, true);
        $next = $pos === false ? null : ($queue[$pos + 1] ?? $queue[$pos - 1] ?? null);
        $this->redirect($next && $next !== (int) $id ? $this->urlFor($next) : $this->dashboardUrl());
    }
}