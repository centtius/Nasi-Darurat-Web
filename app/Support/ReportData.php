<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Read-only reporting. Financial history remains visible even if an account/request is archived. */
class ReportData
{
    public const TZ = 'Asia/Jakarta';
    public const FRIDAY_RATE = 0.05;

    private ?bool $gatewayColumns = null;

    public function __construct(public readonly CarbonImmutable $start, public readonly CarbonImmutable $end)
    {
        // Dates are immutable and represent the selected calendar days in WIB.
    }

    /** Earliest recorded activity in WIB, for the unfiltered report. */
    public static function firstDate(CarbonImmutable $now): CarbonImmutable
    {
        $donations = DB::table('donations')->where('status', 'confirmed');
        $gateway = Schema::hasColumns('donations', ['paid_at', 'type']);
        if ($gateway) $donations->where('type', 'money');
        $dates = array_filter([
            $donations->min(DB::raw($gateway ? 'COALESCE(paid_at, reviewed_at)' : 'reviewed_at')),
            DB::table('distributions')->min('disbursed_at'),
            DB::table('assistance_requests')->min('created_at'),
        ]);
        if (Schema::hasTable('report_cost_items')) {
            $operationalDate = DB::table('report_cost_items')->whereNull('distribution_id')->whereNull('voided_at')->min('spent_at');
            if ($operationalDate) $dates[] = $operationalDate;
        }
        $first = $now;
        foreach ($dates as $date) {
            $candidate = CarbonImmutable::parse($date, 'UTC')->setTimezone(self::TZ);
            if ($candidate->lessThan($first)) $first = $candidate;
        }
        return $first->max(CarbonImmutable::parse('2000-01-01', self::TZ))->startOfDay();
    }
    private function between(Builder $query, string|Expression $column): Builder
    {
        $start = $this->start->startOfDay()->utc();
        $end = $this->end->addDay()->startOfDay()->utc();
        // Include an explicit offset for timestamptz, regardless of the PostgreSQL session timezone.
        $format = DB::getDriverName() === 'pgsql' ? 'Y-m-d\TH:i:sP' : 'Y-m-d H:i:s';

        return $query->where($column, '>=', $start->format($format))->where($column, '<', $end->format($format));
    }

    public function donations(): Builder
    {
        $query = DB::table('donations as d')->where('d.status', 'confirmed');
        if ($this->hasGatewayColumns()) {
            $query->where('d.type', 'money');
        }

        return $this->between($query, DB::raw($this->donationTime()));
    }

    private function hasGatewayColumns(): bool
    {
        return $this->gatewayColumns ??= Schema::hasColumns('donations', ['paid_at', 'type']);
    }

    private function donationTime(): string
    {
        return $this->hasGatewayColumns() ? 'COALESCE(d.paid_at, d.reviewed_at)' : 'd.reviewed_at';
    }

    public function distributions(): Builder
    {
        // A stopped delivery can still have incurred costs. Do not erase an actual disbursement.
        return $this->between(DB::table('distributions as d')->whereNotNull('d.disbursed_at'), 'd.disbursed_at');
    }

    public function operationalRows(): Builder
    {
        return $this->between(DB::table('report_cost_items')->whereNull('distribution_id')->whereIn('category', ['operational', 'jumat_berkah'])->whereNull('voided_at'), 'spent_at');
    }

    /** Current open commitments, grouped by approval date. Never book a pending request as cash paid. */
    private function staplesCommitments(): array
    {
        $query = DB::table('assistance_requests as r')
            ->join('assistance_reviews as a', 'a.request_id', '=', 'r.id')
            ->leftJoin('distributions as d', 'd.request_id', '=', 'r.id')
            ->where('r.assistance_type', 'staples')->whereNull('r.deleted_at')
            ->whereIn('r.status', ['approved', 'processing', 'dispatched'])
            ->where('a.is_current', true)->where('a.decision', 'approved')->where('a.approved_budget', '>', 0)
            ->whereNull('d.disbursed_at')
            ->where(fn ($q) => $q->whereNull('d.id')->orWhere('d.status', 'preparing'));
        $row = $this->between($query, 'a.reviewed_at')
            ->selectRaw('COUNT(*) AS total, SUM(COALESCE(d.assistance_amount, a.approved_budget)) AS goods, SUM(d.shipping_fee) AS shipping')->first();

        return [
            'staples_count' => (int) $row->total,
            'staples_goods' => (float) $row->goods,
            'staples_shipping' => (float) $row->shipping,
            'staples_reserved' => round((float) $row->goods + (float) $row->shipping, 2),
        ];
    }

    private function aidType(): string
    {
        // The APK also uses money transfers to buy medicine.
        return Schema::hasColumn('assistance_requests', 'aid_category')
            ? "CASE WHEN r.aid_category = 'medicine' THEN 'medicine' ELSE r.assistance_type END"
            : 'r.assistance_type';
    }

    /** One entry per transaction. Itemized costs are details, never additional payments. */
    public function transactions(string $filter): Builder
    {
        $incoming = DB::query()->fromSub($this->donationRows()->reorder(), 'don')
            ->selectRaw("'donation' AS kind, id, event_at, person, amount,
                CAST(channel AS TEXT) AS category, CAST(provider_name AS TEXT) AS info,
                NULL AS request_id, NULL AS assistance_amount, NULL AS shipping_fee, NULL AS transfer_fee");
        $outgoing = DB::query()->fromSub($this->distributionRows()->reorder(), 'dist')
            ->selectRaw("'distribution' AS kind, id, event_at, person,
                COALESCE(assistance_amount, 0) + COALESCE(shipping_fee, 0) + COALESCE(transfer_fee, 0) AS amount,
                CAST(assistance_type AS TEXT) AS category, CAST(status AS TEXT) AS info,
                request_id, assistance_amount, shipping_fee, transfer_fee");
        $entries = $filter === 'distributions' ? $outgoing : $incoming;
        if ($filter === 'all') {
            $entries->unionAll($outgoing);
        }
        if ($filter !== 'donations' && Schema::hasTable('report_cost_items')) {
            $entries->unionAll($this->operationalRows()->selectRaw("'program' AS kind, id, spent_at AS event_at,
                description AS person, amount, CAST(category AS TEXT) AS category, NULL AS info,
                NULL AS request_id, NULL AS assistance_amount, NULL AS shipping_fee, NULL AS transfer_fee"));
        }

        return DB::query()->fromSub($entries, 'ledger')
            ->orderByDesc('event_at')->orderByDesc('id')->orderBy('kind');
    }

    /** Passing a page loads only its details. Publication and CSV retain the whole period. */
    public function costItems(?\Illuminate\Support\Collection $page = null): array
    {
        $items = [];
        $available = Schema::hasTable('report_cost_items');
        $distributions = $page === null ? $this->distributionRows()->get() : $page->where('kind', 'distribution');
        $byDistribution = $available && $distributions->isNotEmpty()
            ? DB::table('report_cost_items')->whereIn('distribution_id', $distributions->pluck('id'))
                ->orderBy('id')->get()->groupBy('distribution_id') : collect();
        foreach ($distributions as $distribution) {
            $details = $byDistribution->get($distribution->id, collect());
            foreach (['assistance' => 'assistance_amount', 'shipping' => 'shipping_fee', 'transfer' => 'transfer_fee'] as $category => $column) {
                $group = $details->where('category', $category);
                // Never let stale itemization change the authoritative booked cost.
                if ($group->isNotEmpty() && (int) round($group->sum('amount') * 100) === (int) round($distribution->$column * 100)) {
                    foreach ($group as $item) $items[] = $this->costRow($item, 'ND-DEL-'.$distribution->id);
                } elseif ((float) $distribution->$column > 0) {
                    $items[] = ['category' => $category, 'category_label' => ReportCosts::LABELS[$category],
                        'description' => ReportCosts::LABELS[$category].' — '.self::label($distribution->assistance_type ?? $distribution->category ?? null),
                        'quantity' => null, 'unit' => null, 'unit_price' => null, 'amount' => (float) $distribution->$column,
                        'date' => self::date($distribution->event_at), 'reference' => 'ND-DEL-'.$distribution->id,
                        'itemized' => false, 'proof_path' => null];
                }
            }
        }
        if ($available) {
            $program = $this->operationalRows()->orderBy('spent_at');
            if ($page !== null) {
                $program->whereIn('id', $page->where('kind', 'program')->pluck('id'));
            }
            foreach ($program->get() as $item) {
                $items[] = $this->costRow($item, 'ND-OP-'.$item->id);
            }
        }
        return $items;
    }

    private function costRow(object $item, string $reference): array
    {
        return ['id' => $item->id, 'category' => $item->category, 'category_label' => ReportCosts::LABELS[$item->category],
            'description' => $item->description, 'quantity' => (int) $item->quantity, 'unit' => $item->unit,
            'unit_price' => (float) $item->unit_price, 'amount' => (float) $item->amount,
            'date' => self::date($item->spent_at), 'reference' => $reference, 'itemized' => true, 'proof_path' => $item->proof_path];
    }

    public function summary(): array
    {
        $income = $this->donations()->selectRaw('COUNT(*) AS total, COUNT(DISTINCT donor_id) AS people, COALESCE(SUM(amount), 0) AS amount')->first();
        $out = $this->distributions()->join('assistance_requests as r', 'r.id', '=', 'd.request_id')
            ->selectRaw('COUNT(*) AS total, COUNT(DISTINCT r.user_id) AS people, COALESCE(SUM(d.assistance_amount), 0) AS assistance, COALESCE(SUM(d.shipping_fee), 0) AS shipping, COALESCE(SUM(d.transfer_fee), 0) AS transfer')->first();

        $commitments = $this->staplesCommitments();
        $spending = Schema::hasTable('report_cost_items') ? $this->operationalRows()
            ->selectRaw('category, SUM(amount) AS amount')->groupBy('category')->pluck('amount', 'category') : [];
        $friday = (float) ($spending['jumat_berkah'] ?? 0);
        $legacy = (float) ($spending['operational'] ?? 0);
        $reserve = round((float) $income->amount * self::FRIDAY_RATE, 2);
        $expense = (float) $out->assistance + (float) $out->shipping + (float) $out->transfer;
        $remaining = round((float) $income->amount - $expense - $friday - $legacy, 2);
        $unused = round(max(0, $reserve - $friday), 2);
        return [
            ...$commitments,
            'assistance_budget' => round((float) $income->amount - $reserve, 2),
            'friday_reserve' => $reserve, 'friday_spent' => $friday, 'friday_remaining' => $unused,
            'legacy_operational' => $legacy,
            'available_for_assistance' => round($remaining - $unused - $commitments['staples_reserved'], 2),
            // Keep prior clients' aggregate fields while separating historical costs from Jumat Berkah.
            'operational' => round($legacy + $friday, 2), 'operational_reserve' => $reserve,
            'operational_remaining' => $unused, 'operational_overrun' => round(max(0, $friday - $reserve), 2),
            'total_expense' => round($expense + $legacy + $friday, 2),
            'expense_with_reservations' => round($expense + $legacy + $friday + $commitments['staples_reserved'], 2),
            'expense_breakdown' => $this->expenseBreakdown($commitments, $friday, $legacy),
            'remaining' => $remaining,
            'income' => (float) $income->amount, 'donations' => (int) $income->total, 'donors' => (int) $income->people,
            'assistance' => (float) $out->assistance, 'shipping' => (float) $out->shipping, 'transfer' => (float) $out->transfer,
            'expense' => $expense,
            'distributions' => (int) $out->total, 'recipients' => (int) $out->people,
        ];
    }

    public function types(): array
    {
        return $this->distributions()->join('assistance_requests as r', 'r.id', '=', 'd.request_id')
            ->selectRaw($this->aidType().' AS type, COUNT(*) AS total,
                SUM(d.assistance_amount) AS principal, SUM(d.shipping_fee) AS shipping, SUM(d.transfer_fee) AS transfer,
                SUM(COALESCE(d.assistance_amount, 0) + COALESCE(d.shipping_fee, 0) + COALESCE(d.transfer_fee, 0)) AS amount')
            ->groupBy('type')->orderBy('type')->get()->all();
    }

    private function expenseBreakdown(array $commitments, float $friday, float $legacy): array
    {
        $types = collect($this->types())->keyBy('type');
        $labels = ['staples' => 'Sembako', 'money' => 'Dana makan', 'medicine' => 'Obat'];
        foreach ($types as $type => $record) {
            $labels[$type] ??= self::label($type);
        }
        $rows = [];
        foreach ($labels as $type => $label) {
            $record = $types->get($type);
            $paid = (float) ($record->amount ?? 0);
            $reserved = $type === 'staples' ? $commitments['staples_reserved'] : 0.0;
            $rows[] = [
                'label' => $label, 'paid' => $paid, 'reserved' => $reserved, 'total' => round($paid + $reserved, 2),
                'principal' => (float) ($record->principal ?? 0) + ($type === 'staples' ? $commitments['staples_goods'] : 0),
                'shipping' => (float) ($record->shipping ?? 0) + ($type === 'staples' ? $commitments['staples_shipping'] : 0),
                'transfer' => (float) ($record->transfer ?? 0),
            ];
        }
        foreach (['Jumat Berkah' => $friday, 'Operasional terdahulu' => $legacy] as $label => $paid) {
            if ($paid > 0) {
                $rows[] = ['label' => $label, 'paid' => $paid, 'reserved' => 0.0, 'total' => $paid,
                    'principal' => $paid, 'shipping' => 0.0, 'transfer' => 0.0];
            }
        }
        return $rows;
    }

    public function needs(): array
    {
        $needs = [
            'meal' => ['label' => 'Makan', 'total' => 0, 'amount' => 0.0],
            'staples' => ['label' => 'Sembako', 'total' => 0, 'amount' => 0.0],
            'medicine' => ['label' => 'Obat', 'total' => 0, 'amount' => 0.0],
        ];
        foreach ($this->types() as $row) {
            // Existing money requests are meal funds; food is food provided directly.
            $key = match ($row->type) {
                'money', 'food' => 'meal',
                'staples' => 'staples',
                'medicine' => 'medicine',
                default => null,
            };
            if ($key !== null) {
                $needs[$key]['total'] += (int) $row->total;
                $needs[$key]['amount'] += (float) $row->amount;
            }
        }

        return array_values($needs);
    }

    public function requestStatuses(): array
    {
        // Includes archived requests, explicitly marked in the report rather than silently disappearing.
        return $this->between(DB::table('assistance_requests'), 'created_at')
            ->selectRaw('status, COUNT(*) AS total, SUM(CASE WHEN deleted_at IS NOT NULL THEN 1 ELSE 0 END) AS archived')
            ->groupBy('status')->orderBy('status')->get()->all();
    }

    public function trend(): array
    {
        $month = DB::getDriverName() === 'pgsql'
            ? "to_char(%s AT TIME ZONE 'Asia/Jakarta', 'YYYY-MM')"
            : "strftime('%%Y-%%m', %s, '+7 hours')";
        $income = $this->donations()->selectRaw(sprintf($month, $this->donationTime()).' AS month, SUM(d.amount) AS amount')->groupBy('month')->pluck('amount', 'month');
        $expense = $this->distributions()->selectRaw(sprintf($month, 'd.disbursed_at').' AS month, SUM(d.assistance_amount + d.shipping_fee + d.transfer_fee) AS amount')->groupBy('month')->pluck('amount', 'month');
        $operational = Schema::hasTable('report_cost_items') ? $this->operationalRows()->selectRaw(sprintf($month, 'spent_at').' AS month, SUM(amount) AS amount')->groupBy('month')->pluck('amount', 'month') : collect();
        $rows = [];
        for ($date = $this->start->startOfMonth(); $date <= $this->end; $date = $date->addMonth()) {
            $key = $date->format('Y-m');
            $rows[] = ['label' => $date->locale('id')->translatedFormat('M Y'), 'income' => (float) ($income[$key] ?? 0), 'expense' => (float) ($expense[$key] ?? 0), 'operational' => (float) ($operational[$key] ?? 0), 'total_expense' => (float) ($expense[$key] ?? 0) + (float) ($operational[$key] ?? 0)];
        }

        return $rows;
    }

    public function donationRows(): Builder
    {
        $time = $this->donationTime();
        $provider = $this->hasGatewayColumns()
            ? "COALESCE(pd.provider_name, CASE WHEN d.gateway = 'xendit' THEN 'Xendit' END)"
            : 'pd.provider_name';
        $channel = $this->hasGatewayColumns() ? 'COALESCE(pd.channel, d.payment_method)' : 'pd.channel';

        return $this->donations()->leftJoin('profiles as p', 'p.user_id', '=', 'd.donor_id')
            ->leftJoin('payment_destinations as pd', 'pd.id', '=', 'd.payment_destination_id')
            ->selectRaw("d.id, {$time} AS event_at, COALESCE(NULLIF(p.full_name, ''), 'Akun #' || d.donor_id) AS person, d.amount, {$channel} AS channel, {$provider} AS provider_name")
            ->orderByDesc(DB::raw($time))->orderByDesc('d.id');
    }

    public function distributionRows(): Builder
    {
        return $this->distributions()->join('assistance_requests as r', 'r.id', '=', 'd.request_id')
            ->select('d.id', 'd.request_id', 'd.disbursed_at as event_at', 'r.recipient_name as person', 'd.status', 'd.assistance_amount', 'd.shipping_fee', 'd.transfer_fee')
            ->selectRaw($this->aidType().' AS assistance_type')
            ->orderByDesc('d.disbursed_at')->orderByDesc('d.id');
    }

    public static function rp(int|float|string|null $amount): string
    {
        return 'Rp '.number_format((float) $amount, 2, ',', '.');
    }

    public static function date(?string $value): string
    {
        return $value ? CarbonImmutable::parse($value, 'UTC')->setTimezone(self::TZ)->format('d/m/Y H:i') : '—';
    }

    public static function label(?string $value): string
    {
        return match ($value) {
            'food' => 'Makanan', 'staples' => 'Sembako', 'money' => 'Dana makan', 'medicine' => 'Obat',
            'pending' => 'Menunggu tinjauan', 'approved' => 'Disetujui', 'rejected' => 'Ditolak',
            'processing' => 'Diproses', 'dispatched' => 'Dikirim', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan',
            'preparing' => 'Disiapkan', 'disbursed' => 'Dicairkan', 'stopped' => 'Dihentikan',
            'bank_transfer' => 'Transfer bank', 'e_wallet' => 'E-wallet', 'qris' => 'QRIS',
            default => $value ?: '—',
        };
    }

    /** Prevent user-entered names from becoming spreadsheet formulas. */
    public static function csvCell(mixed $value): mixed
    {
        return is_string($value) && preg_match('/^[\s\x{FEFF}]*[=+@-]|^[\t\r\n]/u', $value) ? "'".$value : $value;
    }

    public function writeCsv($stream): void
    {
        fwrite($stream, "\xEF\xBB\xBF");
        $write = fn (array $row) => fputcsv($stream, array_map([self::class, 'csvCell'], $row), ';', '"', '');
        $write(['LAPORAN NASI DARURAT']);
        $write(['Periode (WIB)', $this->start->format('Y-m-d'), $this->end->format('Y-m-d')]);
        $write(['Dasar', 'Donasi uang: tanggal pembayaran gateway atau verifikasi manual; penyaluran: tanggal pencairan; status pengajuan: tanggal dibuat, status saat laporan diunduh. Donasi barang tidak dihitung sebagai dana masuk.']);
        $write(['Catatan', 'Data sandbox dapat termasuk. Bukan saldo rekening; belum memperhitungkan saldo awal, refund, dan biaya di luar pencatatan aplikasi.']);
        $write([]);
        $s = $this->summary();
        $write(['RINGKASAN', 'Nilai']);
        foreach (['income' => 'Donasi terverifikasi (Rp)', 'donations' => 'Jumlah donasi', 'donors' => 'Donatur unik', 'expense' => 'Total biaya penyaluran (Rp)', 'assistance' => 'Nilai bantuan (Rp)', 'shipping' => 'Ongkir (Rp)', 'transfer' => 'Biaya transfer (Rp)', 'distributions' => 'Jumlah pencairan', 'recipients' => 'Penerima unik'] as $key => $label) {
            $write([$label, $s[$key]]);
        }
        $write([]);
        $write([]);
        $write(['RINCIAN PENGGUNAAN DANA']);
        $write(['Tanggal (WIB)', 'Referensi', 'Kategori', 'Uraian', 'Jumlah', 'Satuan', 'Harga satuan (Rp)', 'Total (Rp)', 'Kelengkapan']);
        foreach ($this->costItems() as $row) $write([$row['date'], $row['reference'], $row['category_label'], $row['description'], $row['quantity'], $row['unit'], $row['unit_price'], $row['amount'], $row['itemized'] ? 'Dirinci' : 'Belum dirinci']);
        $write(['Alokasi Jumat Berkah 5% (Rp)', $s['friday_reserve']]);
        $write(['Alokasi bantuan 95% (Rp)', $s['assistance_budget']]);
        $write(['Sisa alokasi Jumat Berkah (Rp)', $s['friday_remaining']]);
        $write(['Jumat Berkah melebihi alokasi (Rp)', $s['operational_overrun']]);
        $write(['Sembako disetujui dalam periode dan belum dicairkan', $s['staples_count']]);
        $write(['Nilai Sembako dicadangkan (Rp)', $s['staples_goods']]);
        $write(['Ongkir Sembako dicadangkan (Rp)', $s['staples_shipping']]);
        $write(['Total cadangan Sembako (Rp)', $s['staples_reserved']]);
        $write(['Sisa dana bantuan (Rp)', $s['available_for_assistance']]);
        $write(['Belanja Jumat Berkah (Rp)', $s['friday_spent']]);
        $write(['Operasional terdahulu (Rp)', $s['legacy_operational']]);
        $write(['Total Pengeluaran (Rp)', $s['total_expense']]);
        $write(['Pengeluaran dan cadangan Sembako (Rp)', $s['expense_with_reservations']]);
        $write([$s['remaining'] >= 0 ? 'Sisa dana periode (Rp)' : 'Kekurangan dana periode (Rp)', abs($s['remaining'])]);
        $write([]);
        $write(['Jenis pengeluaran', 'Sudah dibayar (Rp)', 'Dicadangkan (Rp)', 'Total (Rp)', 'Nilai bantuan atau belanja (Rp)', 'Ongkir (Rp)', 'Biaya transfer (Rp)']);
        foreach ($s['expense_breakdown'] as $row) {
            $write(array_values($row));
        }
        $write([]);
        $write(['TREN BULANAN', 'Donasi terverifikasi (Rp)', 'Biaya penyaluran (Rp)', 'Jumat Berkah dan operasional terdahulu (Rp)', 'Total pengeluaran (Rp)']);
        foreach ($this->trend() as $row) {
            $write(array_values($row));
        }
        $write([]);
        $write(['KEBUTUHAN BANTUAN', 'Jumlah pencairan', 'Total biaya (Rp)']);
        foreach ($this->needs() as $row) {
            $write([$row['label'], $row['total'], $row['amount']]);
        }
        $write([]);
        $write(['STATUS PENGAJUAN', 'Jumlah', 'Termasuk diarsipkan']);
        foreach ($this->requestStatuses() as $row) {
            $write([self::label($row->status), $row->total, $row->archived]);
        }
        $write([]);
        $write(['DONASI TERVERIFIKASI']);
        $write(['ID', 'Pembayaran / verifikasi (WIB)', 'Donatur', 'Saluran', 'Penyedia', 'Nominal (Rp)']);
        foreach ($this->donationRows()->cursor() as $row) {
            $write(['ND-DON-'.$row->id, self::date($row->event_at), $row->person, self::label($row->channel), $row->provider_name, $row->amount]);
        }
        $write([]);
        $write(['PENYALURAN YANG SUDAH DICAIRKAN']);
        $write(['ID', 'ID pengajuan', 'Dicairkan (WIB)', 'Penerima', 'Jenis', 'Status saat ini', 'Bantuan (Rp)', 'Ongkir (Rp)', 'Biaya transfer (Rp)', 'Total biaya (Rp)']);
        foreach ($this->distributionRows()->cursor() as $row) {
            $write(['ND-DEL-'.$row->id, 'ND-REQ-'.$row->request_id, self::date($row->event_at), $row->person, self::label($row->assistance_type), self::label($row->status), $row->assistance_amount, $row->shipping_fee, $row->transfer_fee, round((float) $row->assistance_amount + (float) $row->shipping_fee + (float) $row->transfer_fee, 2)]);
        }
    }
}
