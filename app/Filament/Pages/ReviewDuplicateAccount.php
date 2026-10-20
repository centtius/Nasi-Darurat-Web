<?php

namespace App\Filament\Pages;

use App\Support\OperationalAlerts as OA;
use App\Support\ReviewPageHelpers;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;

class ReviewDuplicateAccount extends Page
{
    use ReviewPageHelpers;

    protected static ?string $slug = 'tinjau-duplikasi-akun';
    protected static string $view = 'admin-review-duplicate';
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $title = 'Tinjau Verifikasi Akun — Indikasi Duplikasi';

    /** ID akun baru yang sedang ditinjau (?user=ID). Kosong = kasus pertama di antrean. */
    #[Url]
    public ?int $user = null;

    public function getHeading(): string|Htmlable
    {
        return 'Tinjau Verifikasi Akun — Indikasi Duplikasi';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Sistem untuk memverifikasi keabsahan permohonan bantuan darurat.';
    }

    /** Kunci kasus yang sedang tampil, agar tombol keputusan tidak berpindah ke kasus lain. */
    public function mount(): void
    {
        $this->user ??= OA::duplicateCases()[0]['new_id'] ?? null;
    }

    public function urlFor(?int $userId): string
    {
        return static::getUrl($userId ? ['user' => $userId] : []);
    }

    public function vm(): ?array
    {
        $cases = OA::duplicateCases();
        if (! $cases) {
            return null;
        }

        $ids = array_column($cases, 'new_id');
        $idx = array_search($this->user, $ids, true);
        $idx = $idx === false ? 0 : $idx;
        $case = $cases[$idx];

        // Pasangan terkuat = akun lama dengan sinyal kecocokan terbanyak
        $matches = $case['matches'];
        uasort($matches, fn ($a, $b) => count($b) <=> count($a));
        $oldId = (int) array_key_first($matches);
        $signals = $matches[$oldId];

        $new = $this->card((int) $case['new_id'], $signals, true, $case['held']);
        $old = $this->card($oldId, $signals, false, false);

        $labels = ['phone' => 'nomor telepon', 'address' => 'alamat pengiriman', 'nik' => 'NIK'];
        $names = array_map(fn ($s) => $labels[$s], $signals);
        $joined = count($names) > 1
            ? implode(', ', array_slice($names, 0, -1)) . ' dan ' . end($names)
            : $names[0];

        return [
            'index'   => $idx + 1,
            'count'   => count($cases),
            'prev'    => $ids[$idx - 1] ?? null,
            'next'    => $ids[$idx + 1] ?? null,
            'held'    => $case['held'] && $new['blocked'],
            'title'   => 'Terdeteksi Indikasi Duplikasi Data Kontak & Identitas',
            'summary' => ucfirst($joined) . ' pada akun baru cocok dengan akun terdaftar atas nama ' . $old['name']
                . (count($matches) > 1 ? ' (dan ' . (count($matches) - 1) . ' akun lain)' : '') . '.',
            'new'     => $new,
            'old'     => $old,
        ];
    }

    private function card(int $id, array $signals, bool $isNew, bool $held): array
    {
        $u = DB::selectOne(
            'SELECT u.id, u.email, u.created_at, u.account_status, p.full_name, p.phone, i.nik, i.ktp_path
             FROM users u
             LEFT JOIN profiles p ON p.user_id = u.id
             LEFT JOIN identity_documents i ON i.user_id = u.id
             WHERE u.id = ?',
            [$id]
        );

        $addr = DB::selectOne(
            'SELECT delivery_address FROM assistance_requests
             WHERE user_id = ? AND deleted_at IS NULL AND delivery_address IS NOT NULL
             ORDER BY created_at DESC, id DESC LIMIT 1',
            [$id]
        )->delivery_address ?? null;
        $addr = $addr !== null ? trim($addr) : null;

        $card = [
            'id'      => $id,
            'code'    => OA::userCode($id),
            'name'    => $u->full_name ?? $u->email,
            'email'   => $u->email,
            'since'   => OA::fmt($u->created_at, 'd F Y'),
            'blocked' => $u->account_status === 'blocked',
            'profile' => ManageUsers::getUrl(['user' => $id]),
            'fields'  => [
                ['label' => 'Nomor Telepon / WhatsApp', 'value' => $u->phone ?: '—', 'flag' => in_array('phone', $signals, true), 'mono' => true],
                ['label' => 'Alamat Pengiriman Terakhir', 'value' => $addr ?: '—', 'flag' => in_array('address', $signals, true), 'mono' => false],
                ['label' => 'NIK', 'value' => OA::maskNik($u->nik), 'flag' => in_array('nik', $signals, true), 'mono' => true],
            ],
        ];

        if ($isNew) {
            return $card + [
                'heading' => 'Pengajuan Akun Baru',
                'sub'     => 'Menunggu validasi kelayakan',
                // "Ditangguhkan" hanya jika akunnya memang sedang diblokir (bisa saja sudah diaktifkan lagi)
                'tag'     => ($held && $card['blocked']) ? 'Ditangguhkan' : 'Dalam Antrean',
                'tone'    => ($held && $card['blocked']) ? 'red' : 'yellow',
                'ktp'     => $u->ktp_path ? 'Berkas KTP terlampir' : 'Belum ada berkas KTP',
            ];
        }

        $recent = DB::select(
            'SELECT d.created_at, ar.assistance_type, ar.need_description, d.status
             FROM distributions d JOIN assistance_requests ar ON ar.id = d.request_id
             WHERE ar.user_id = ? ORDER BY d.created_at DESC, d.id DESC LIMIT 3',
            [$id]
        );
        $done = (int) DB::selectOne(
            "SELECT COUNT(*) AS c FROM distributions d JOIN assistance_requests ar ON ar.id = d.request_id
             WHERE ar.user_id = ? AND d.status = 'completed'",
            [$id]
        )->c;

        return $card + [
            'heading' => 'Data Akun Terdaftar',
            'sub'     => 'Eksisting di database logistik',
            'tag'     => $u->account_status === 'active' ? 'Akun Aktif' : 'Akun Diblokir',
            'tone'    => $u->account_status === 'active' ? 'green' : 'red',
            'done'    => $done,
            'history' => array_map(fn ($r) => [
                'date'   => OA::fmt($r->created_at, 'd M Y'),
                'text'   => OA::typeLabel($r->assistance_type) . ': ' . mb_strimwidth((string) $r->need_description, 0, 40, '…'),
                'status' => OA::status($r->status)[0],
                'tone'   => OA::status($r->status)[1],
            ], $recent),
        ];
    }

    // ------------------------------------------------------------------
    // Keputusan
    //   cleared   = bukan duplikat (akun lolos; buka blokir jika sebelumnya ditangguhkan)
    //   duplicate = tolak & tandai duplikasi (akun diblokir)
    //   held      = tangguhkan (akun diblokir sementara, kasus tetap di antrean)
    // ------------------------------------------------------------------
    public function decide(string $action): void
    {
        $this->guard();
        abort_unless(in_array($action, ['cleared', 'duplicate', 'held'], true), 422);

        $cases = OA::duplicateCases();
        $ids = array_column($cases, 'new_id');
        $idx = array_search($this->user, $ids, true);
        if ($idx === false) {
            $this->notify('Kasus ini sudah ditangani atau tidak lagi terdeteksi.', 'warning');
            $this->redirect($this->urlFor(null));

            return;
        }

        $id = (int) $cases[$idx]['new_id'];
        $actor = (int) auth()->id();
        $u = DB::selectOne('SELECT id, staff_role FROM users WHERE id = ? AND deleted_at IS NULL', [$id]);

        if (! $u || $u->staff_role !== null || $id === $actor) {
            $this->notify('Akun ini tidak dapat diputuskan dari halaman ini.', 'warning');

            return;
        }

        $prev = OA::latestDuplicateActions()[$id] ?? null;

        DB::transaction(function () use ($id, $action, $actor, $prev) {
            DB::insert(
                "INSERT INTO admin_case_actions (case_type, user_id, action, acted_by, created_at, updated_at)
                 VALUES ('duplicate_account', ?, ?, ?, now(), now())",
                [$id, $action, $actor]
            );

            if ($action === 'cleared') {
                if ($prev === 'held') {
                    DB::update("UPDATE users SET account_status = 'active', updated_at = now() WHERE id = ? AND account_status = 'blocked'", [$id]);
                }
            } else {
                DB::update("UPDATE users SET account_status = 'blocked', updated_at = now() WHERE id = ?", [$id]);
            }
        });

        $this->notify(match ($action) {
            'cleared'   => 'Akun disetujui. Tidak dianggap duplikat.',
            'duplicate' => 'Akun ditandai duplikat dan diblokir.',
            default     => 'Akun ditangguhkan, menunggu verifikasi koordinator.',
        });

        $next = $action === 'held' ? ($ids[$idx + 1] ?? null) : ($ids[$idx + 1] ?? $ids[$idx - 1] ?? null);
        $this->redirect($next ? $this->urlFor($next) : $this->dashboardUrl());
    }
}