<?php

namespace App\Filament\Pages;

use App\Models\AssistanceRequest;
use App\Services\AssistanceQuota;
use App\Services\AssistanceReviewService;
use App\Support\OperationalAlerts as OA;
use App\Support\ReviewPageHelpers;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;

class ReviewQuotaLimit extends Page
{
    use ReviewPageHelpers;

    protected static ?string $slug = 'tinjau-batas-permintaan';
    protected static string $view = 'admin-review-quota';
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $title = 'Tinjau Batas Kuota Permintaan Bulanan';

    /** ID akun penerima (?user=ID). Kosong = akun pertama di antrean. */
    #[Url]
    public ?int $user = null;

    public string $note = '';

    private const TEMPLATES = [
        'Bencana susulan terkonfirmasi: disetujui sebagai pengecualian kuota bulan ini.',
        'Tanggungan balita/lansia tambahan: kebutuhan melebihi alokasi reguler.',
        'Ditolak: kuota bulanan masih mencukupi, tidak ada alasan pengecualian.',
    ];

    public function getHeading(): string|Htmlable
    {
        return 'Tinjau Batas Kuota Permintaan Bulanan';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Evaluasi permohonan bantuan darurat tambahan yang melebihi batas maksimal alokasi bulanan.';
    }

    /** Kunci akun yang sedang tampil, agar keputusan tidak berpindah ke akun lain. */
    public function mount(): void
    {
        $this->guard();
        $first = OA::quotaUsers()[0]->user_id ?? null;
        $this->user ??= $first !== null ? (int) $first : null;
        if ($this->user !== null) app(\App\Support\QuotaReviewAlerts::class)->read(auth()->user(), owner: $this->user);
    }

    public function urlFor(?int $userId): string
    {
        return static::getUrl($userId ? ['user' => $userId] : []);
    }

    public function addTemplate(int $i): void
    {
        if (isset(self::TEMPLATES[$i])) {
            $this->note = trim($this->note . ' ' . self::TEMPLATES[$i]);
        }
    }

    // ------------------------------------------------------------------
    private function waitingRequests(int $userId): array
    {
    return DB::select(
        "SELECT w.id, w.user_id, w.assistance_type, w.need_description, w.reason, w.delivery_address, w.status, w.created_at
         FROM assistance_requests w
         WHERE w.user_id = ? AND w.deleted_at IS NULL AND w.cancelled_at IS NULL
           AND w.status IN ('pending', 'approved') AND w.quota_month IS NULL AND w.assistance_type <> 'staples'
           AND NOT EXISTS (
               SELECT 1 FROM assistance_reviews r
               WHERE r.request_id = w.id AND r.is_current
                 AND r.review_type = 'quota_exception' AND r.exception_month = ?
           )
           AND NOT EXISTS (
               SELECT 1 FROM assistance_reviews r
               WHERE r.request_id = w.id AND r.is_current
                 AND r.review_type = 'normal' AND r.decision = 'approved'
           )
         ORDER BY w.created_at ASC, w.id ASC",
        [$userId, OA::now()->startOfMonth()->toDateString()]
    );
    }

    public function vm(): ?array
    {
        $queue = array_map(fn ($r) => (int) $r->user_id, OA::quotaUsers());
        $id = $this->user ?? ($queue[0] ?? null);
        if ($id === null) {
            return null;
        }

        $u = DB::selectOne(
            'SELECT u.id, u.email, p.full_name, p.phone, i.nik
             FROM users u LEFT JOIN profiles p ON p.user_id = u.id LEFT JOIN identity_documents i ON i.user_id = u.id
             WHERE u.id = ?',
            [$id]
        );
        if (! $u) {
            return null;
        }

        $month = OA::now()->startOfMonth();
        $limit = OA::monthlyLimit();
        $used = app(AssistanceQuota::class)->reserved($id, $month);

        $waiting = $this->waitingRequests($id);
        $target = $waiting[0] ?? null;
        $total = $used + count($waiting);
        $pct = $limit > 0 ? (int) round($total / $limit * 100) : 0;
        $over = max($total - $limit, 0);

        $rows = DB::select(
            "SELECT ar.id, ar.assistance_type, ar.need_description, ar.delivery_address, ar.status, ar.created_at
             FROM assistance_requests ar
             WHERE ar.user_id = ? AND ar.deleted_at IS NULL AND ar.assistance_type <> 'staples'
               AND (ar.created_at >= CAST(? AS timestamptz) OR ar.quota_month = ?
                    OR (ar.status IN ('pending', 'approved') AND ar.quota_month IS NULL AND ar.cancelled_at IS NULL))
             ORDER BY ar.created_at DESC, ar.id DESC",
            [$id, $month->toIso8601String(), $month->toDateString()]
        );

        $review = $target ? DB::selectOne(
            'SELECT r.review_type, r.decision, r.reviewed_at, p.full_name
             FROM assistance_reviews r LEFT JOIN profiles p ON p.user_id = r.reviewed_by
             WHERE r.request_id = ? AND r.is_current LIMIT 1',
            [$target->id]
        ) : null;

        $address = $target->delivery_address ?? (DB::selectOne(
            'SELECT delivery_address FROM assistance_requests WHERE user_id = ? AND deleted_at IS NULL AND delivery_address IS NOT NULL ORDER BY created_at DESC LIMIT 1',
            [$id]
        )->delivery_address ?? '—');

        $pos = array_search($id, $queue, true);
        $blue = $total > 0 ? (int) round(min($total, $limit) / $total * 100) : 100;

        return [
            'name'    => $u->full_name ?? $u->email,
            'code'    => OA::userCode($id),
            'nik'     => OA::maskNik($u->nik),
            'limit'   => $limit,
            'used'    => $used,
            'waiting' => count($waiting),
            'total'   => $total,
            'pct'     => $pct,
            'over'    => $over,
            'blue'    => $blue,
            'red'     => 100 - $blue,
            'special' => $over > 0,
            'month'   => OA::fmt($month, 'F Y'),
            'index'   => $pos === false ? null : $pos + 1,
            'count'   => count($queue),
            'prev'    => $pos === false ? null : ($queue[$pos - 1] ?? null),
            'next'    => $pos === false ? null : ($queue[$pos + 1] ?? null),
            'target'  => $target ? [
                'id'   => (int) $target->id,
                'need' => $target->need_description,
                'reason' => $target->reason,
                'nth'  => $used + 1,
                'date' => OA::fmt($target->created_at, 'd F Y'),
                'type' => OA::typeLabel($target->assistance_type),
            ] : null,
            'cards'   => [
                ['label' => 'Alamat Pengiriman', 'value' => $address, 'big' => false],
                ['label' => 'Kontak', 'value' => $u->phone ?: '—', 'big' => true],
                ['label' => 'Kuota Terpakai/Terpesan Bulan Ini', 'value' => "{$used} dari {$limit}", 'big' => true, 'sub' => $used >= $limit ? 'Jatah reguler habis' : 'Sisa ' . ($limit - $used)],
                ['label' => 'Pemeriksaan Terakhir', 'big' => true,
                    'value' => $review ? ($review->decision === 'approved' ? 'Disetujui' : 'Ditolak') : 'Belum diperiksa',
                    'sub'   => $review ? ('Super Admin: ' . ($review->full_name ?? '—')) : 'Menunggu keputusan'],
            ],
            'rows'    => array_map(function ($r) use ($target) {
                [$label, $tone] = OA::status($r->status);

                return [
                    'date'    => OA::fmt($r->created_at, 'd M Y'),
                    'time'    => OA::fmt($r->created_at, 'H.i') . ' WIB',
                    'type'    => OA::typeLabel($r->assistance_type),
                    'text'    => mb_strimwidth((string) $r->need_description, 0, 70, '…'),
                    'address' => $r->delivery_address ?: '—',
                    'status'  => $label, 'tone' => $tone,
                    'target'  => $target && (int) $target->id === (int) $r->id,
                    'url'     => $this->requestUrl((int) $r->id),
                ];
            }, $rows),
        ];
    }

    private function requestUrl(int $id): string
    {
        foreach (['view', 'edit'] as $page) {
            try {
                return \App\Filament\Resources\AssistanceRequestResource::getUrl($page, ['record' => $id]);
            } catch (\Throwable) {
                // coba halaman berikutnya
            }
        }

        return '#';
    }

    // ------------------------------------------------------------------
    // Keputusan pengecualian kuota -> baris baru di assistance_reviews (review_type = quota_exception)
    // ------------------------------------------------------------------
    public function decide(string $decision): void
    {
        $this->guard();
        abort_unless(in_array($decision, ['approved', 'rejected'], true), 422);

        $this->validate(['note' => ['nullable', 'string', 'max:2000']]);
        $note = trim($this->note);
        if ($note === '') {
            $this->notify('Catatan justifikasi wajib diisi.', 'warning');

            return;
        }

        $queue = array_map(fn ($r) => (int) $r->user_id, OA::quotaUsers());
        $userId = $this->user;
        $target = $userId ? ($this->waitingRequests((int) $userId)[0] ?? null) : null;
        if (! $target) {
            $this->notify('Tidak ada pengajuan tambahan yang menunggu keputusan.', 'warning');

            return;
        }

        $actor = (int) auth()->id();
        if ((int) $target->user_id === $actor) {
            $this->notify('Anda tidak dapat memeriksa pengajuan milik sendiri.', 'warning');

            return;
        }

        $request = AssistanceRequest::active()->findOrFail($target->id);
        app(AssistanceReviewService::class)->review(
            $request,
            auth()->user(),
            'quota_exception',
            $decision,
            null,
            $note,
        );

        $this->note = '';
        $this->notify($decision === 'approved' ? 'Pengecualian kuota disetujui.' : 'Permintaan tambahan ditolak.');

        $left = count($this->waitingRequests((int) $userId));
        $pos = array_search((int) $userId, $queue, true);
        $next = $pos === false ? null : ($queue[$pos + 1] ?? null);

        $this->redirect(
        $left > 0 ? $this->urlFor((int) $userId)      // masih ada permintaan lain milik akun ini
        : ($next ? $this->urlFor($next) : $this->dashboardUrl())
        );
    }
}
