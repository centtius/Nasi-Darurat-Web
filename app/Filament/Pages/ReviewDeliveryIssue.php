<?php

namespace App\Filament\Pages;

use App\Support\OperationalAlerts as OA;
use App\Support\ReviewPageHelpers;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;

class ReviewDeliveryIssue extends Page
{
    use ReviewPageHelpers;

    protected static ?string $slug = 'tinjau-kendala-pengiriman';
    protected static string $view = 'admin-review-delivery';
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $title = 'Tinjau Kendala Pengiriman Logistik';

    /** ID pengiriman (?delivery=ID). Kosong = kasus pertama di antrean. */
    #[Url]
    public ?int $delivery = null;

    public string $note = '';

    private const TEMPLATES = [
        'Berkoordinasi dengan Operator untuk memastikan kondisi pengantaran.',
        'Meminta Operator menugaskan ulang Ranger lain.',
        'Menghubungi ulang Ranger untuk konfirmasi posisi dan kendala.',
    ];

    public function getHeading(): string|Htmlable
    {
        return 'Tinjau Kendala Pengiriman Logistik';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Tindak lanjuti paket bantuan darurat yang mengalami keterlambatan atau tanpa pembaruan status logistik.';
    }

    /** Kunci pengiriman yang sedang tampil, agar catatan/keputusan tidak berpindah ke kasus lain. */
    public function mount(): void
    {
        $first = OA::lateDeliveries()[0]->delivery_id ?? null;
        $this->delivery ??= $first !== null ? (int) $first : null;
    }

    public function urlFor(?int $deliveryId): string
    {
        return static::getUrl($deliveryId ? ['delivery' => $deliveryId] : []);
    }

    public function addTemplate(int $i): void
    {
        if (isset(self::TEMPLATES[$i])) {
            $this->note = trim($this->note . ' ' . self::TEMPLATES[$i]);
        }
    }

    // ------------------------------------------------------------------
    public function vm(): ?array
    {
        $queue = array_map(fn ($r) => (int) $r->delivery_id, OA::lateDeliveries());
        $id = $this->delivery ?? ($queue[0] ?? null);
        if ($id === null) {
            return null;
        }

        $r = DB::selectOne(
            'SELECT dl.id, dl.method, dl.provider_name, dl.external_reference, dl.status AS delivery_status,
                    dl.created_at AS delivery_created, dl.dispatched_at, dl.created_by,
                    d.created_at AS distribution_created, d.operator_id,
                    ar.id AS request_id, ar.user_id AS recipient_id, ar.assistance_type, ar.need_description, ar.reason,
                    ar.delivery_address, ar.latitude, ar.longitude, ar.contact_phone, ar.recipient_name,
                    ar.created_at AS request_created
             FROM deliveries dl
             JOIN distributions d ON d.id = dl.distribution_id
             JOIN assistance_requests ar ON ar.id = d.request_id
             WHERE dl.id = ?',
            [$id]
        );
        if (! $r) {
            return null;
        }

        $a = DB::selectOne(
            'SELECT ra.status, ra.assigned_at, ra.started_at, ra.delivered_at, ra.assigned_by, rp.full_name AS ranger_name, rp.phone AS ranger_phone
             FROM ranger_assignments ra LEFT JOIN profiles rp ON rp.user_id = ra.ranger_user_id
             WHERE ra.delivery_id = ? ORDER BY ra.assigned_at DESC, ra.id DESC LIMIT 1',
            [$id]
        );

        $review = DB::selectOne(
            "SELECT reviewed_at, reviewed_by FROM assistance_reviews
             WHERE request_id = ? AND is_current AND decision = 'approved' LIMIT 1",
            [$r->request_id]
        );

        $actions = OA::hasActionsTable() ? DB::select(
            "SELECT c.action, c.note, c.created_at, p.full_name FROM admin_case_actions c
             LEFT JOIN profiles p ON p.user_id = c.acted_by
             WHERE c.case_type = 'delivery_issue' AND c.delivery_id = ?
             ORDER BY c.created_at DESC, c.id DESC",
            [$id]
        ) : [];

        $inTransit = $a && $a->status === 'in_transit' && $a->started_at;
        $hours = $inTransit ? OA::hoursSince($a->started_at) : 0;
        $rangerName = $a->ranger_name ?? '—';

        // Linimasa dari data yang benar-benar ada (bukan webhook kurir)
        $events = [];
        $events[] = ['at' => $r->request_created, 'title' => 'Pengajuan dibuat oleh Penerima', 'text' => OA::typeLabel($r->assistance_type) . ' — ' . mb_strimwidth((string) $r->need_description, 0, 80, '…'), 'tone' => 'gray'];
        if ($review) {
            $events[] = ['at' => $review->reviewed_at, 'title' => 'Pengajuan disetujui', 'text' => 'Oleh ' . $this->personName((int) $review->reviewed_by), 'tone' => 'gray'];
        }
        $events[] = ['at' => $r->distribution_created, 'title' => 'Penyaluran disiapkan', 'text' => 'Operator: ' . $this->personName((int) $r->operator_id), 'tone' => 'gray'];
        $events[] = ['at' => $r->delivery_created, 'title' => 'Pengiriman dicatat', 'text' => 'Metode: ' . ($r->method === 'ranger' ? 'Ranger' : \App\Support\ServiceLabel::display($r->provider_name, 'Kurir')), 'tone' => 'gray'];
        if ($a) {
            $events[] = ['at' => $a->assigned_at, 'title' => 'Ditugaskan ke Ranger', 'text' => $rangerName . ' · oleh ' . $this->personName((int) $a->assigned_by), 'tone' => 'gray'];
            if ($a->started_at) {
                $events[] = ['at' => $a->started_at, 'title' => 'Ranger mulai mengantar', 'text' => 'Status penugasan: dalam perjalanan.', 'tone' => 'blue'];
            }
            if ($a->delivered_at) {
                $events[] = ['at' => $a->delivered_at, 'title' => 'Ranger melaporkan selesai', 'text' => '', 'tone' => 'green'];
            }
        }
        foreach ($actions as $x) {
            $events[] = [
                'at' => $x->created_at,
                'title' => $x->action === 'resolved' ? 'Ditandai terselesaikan' : 'Catatan admin',
                'text' => trim(($x->note ?? '') . ' — ' . ($x->full_name ?? '')),
                'tone' => $x->action === 'resolved' ? 'green' : 'blue',
            ];
        }
        usort($events, fn ($p, $q) => strtotime((string) $q['at']) <=> strtotime((string) $p['at']));
        $events = array_map(fn ($e) => $e + ['when' => OA::fmt($e['at'], 'd M Y, H.i') . ' WIB'], $events);

        if ($inTransit) {
            array_unshift($events, [
                'tone' => 'red', 'when' => OA::fmt(OA::now(), 'd M Y, H.i') . ' WIB',
                'title' => 'Belum ada laporan selesai selama ' . $hours . ' jam',
                'text' => 'Penugasan masih berstatus dalam perjalanan. Hubungi Ranger untuk memastikan kondisi pengantaran.',
            ]);
        }

        $pos = array_search($id, $queue, true);

        return [
            'id'        => (int) $r->id,
            'code'      => 'DEL-' . str_pad((string) $r->id, 4, '0', STR_PAD_LEFT),
            'ref'       => $r->external_reference ?: ($r->method === 'ranger' ? 'Pengiriman oleh Ranger' : '—'),
            'in_queue'  => $pos !== false,
            'index'     => $pos === false ? null : $pos + 1,
            'count'     => count($queue),
            'prev'      => $pos === false ? null : ($queue[$pos - 1] ?? null),
            'next'      => $pos === false ? null : ($queue[$pos + 1] ?? null),
            'hours'     => $hours,
            'alert'     => $inTransit ? 'Tidak ada laporan selesai selama ' . $hours . ' jam' : 'Penugasan tidak lagi dalam perjalanan',
            'status'    => $inTransit ? 'Status terakhir: "Dalam Perjalanan — Ranger ' . $rangerName . '"' : 'Status penugasan: ' . ($a->status ?? '—'),
            'recipient' => [
                'name' => $r->recipient_name, 'initials' => OA::initials($r->recipient_name),
                'code' => OA::userCode((int) $r->recipient_id), 'address' => $r->delivery_address ?: '—',
            ],
            'cargo'     => ['type' => OA::typeLabel($r->assistance_type), 'text' => $r->need_description],
            'ranger'    => ['name' => $rangerName, 'phone' => $a->ranger_phone ?? null,
                            'tel' => $a && $a->ranger_phone ? 'tel:' . preg_replace('/[^\d+]/', '', $a->ranger_phone) : null],
            'method'    => $r->method === 'ranger' ? 'Ranger Nasi Darurat' : \App\Support\ServiceLabel::display($r->provider_name, 'Kurir'),
            'reason'    => $r->reason,
            'phone'     => $r->contact_phone,
            'tel'       => 'tel:' . preg_replace('/[^\d+]/', '', (string) $r->contact_phone),
            'map'       => ($r->latitude !== null && $r->longitude !== null)
                ? "https://www.openstreetmap.org/?mlat={$r->latitude}&mlon={$r->longitude}#map=17/{$r->latitude}/{$r->longitude}" : null,
            'events'    => $events,
            'history'   => array_map(fn ($x) => [
                'when' => OA::fmt($x->created_at, 'd M Y, H.i') . ' WIB', 'who' => $x->full_name ?? '—',
                'label' => $x->action === 'resolved' ? 'Terselesaikan' : 'Catatan', 'note' => $x->note,
            ], $actions),
        ];
    }

    // ------------------------------------------------------------------
    private function record(string $action): ?int
    {
        $this->guard();

        $note = trim($this->note);
        if ($note === '') {
            $this->notify('Catatan tindak lanjut wajib diisi.', 'warning');

            return null;
        }

        $id = $this->delivery;
        if ($id === null || ! DB::selectOne('SELECT id FROM deliveries WHERE id = ?', [$id])) {
            $this->notify('Pengiriman tidak ditemukan.', 'warning');

            return null;
        }

        DB::insert(
            "INSERT INTO admin_case_actions (case_type, delivery_id, action, note, acted_by, created_at, updated_at)
             VALUES ('delivery_issue', ?, ?, ?, ?, now(), now())",
            [$id, $action, $note, (int) auth()->id()]
        );
        $this->note = '';

        return (int) $id;
    }

    public function saveNote(): void
    {
        if ($this->record('note') !== null) {
            $this->notify('Catatan disimpan ke riwayat logistik.');
        }
    }

    public function resolve(): void
    {
        $queueBefore = array_map(fn ($r) => (int) $r->delivery_id, OA::lateDeliveries());
        $id = $this->record('resolved');
        if ($id === null) {
            return;
        }

        $this->notify('Kasus ditandai terselesaikan.');
        $pos = array_search($id, $queueBefore, true);
        $next = $pos === false ? ($queueBefore[0] ?? null) : ($queueBefore[$pos + 1] ?? $queueBefore[$pos - 1] ?? null);
        $this->redirect($next && $next !== $id ? $this->urlFor($next) : $this->dashboardUrl());
    }
}
