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
        return $this->between(DB::table('report_cost_items')->whereNull('distribution_id')->where('category', 'operational')->whereNull('voided_at'), 'spent_at');
    }

    /** Legacy distributions remain explicit lump sums until an admin records their quantities. */
    public function costItems(): array
    {
        $items = [];
        $available = Schema::hasTable('report_cost_items');
        foreach ($this->distributionRows()->get() as $distribution) {
            $details = $available ? DB::table('report_cost_items')->where('distribution_id', $distribution->id)->get() : collect();
            foreach (['assistance' => 'assistance_amount', 'shipping' => 'shipping_fee', 'transfer' => 'transfer_fee'] as $category => $column) {
                $group = $details->where('category', $category);
                // Never let stale itemization change the authoritative booked cost.
                if ($group->isNotEmpty() && (int) round($group->sum('amount') * 100) === (int) round($distribution->$column * 100)) {
                    foreach ($group as $item) $items[] = $this->costRow($item, 'ND-DEL-'.$distribution->id);
                } elseif ((float) $distribution->$column > 0) {
                    $items[] = ['category' => $category, 'category_label' => ReportCosts::LABELS[$category],
                        'description' => ReportCosts::LABELS[$category].' — '.self::label($distribution->assistance_type),
                        'quantity' => null, 'unit' => null, 'unit_price' => null, 'amount' => (float) $distribution->$column,
                        'date' => self::date($distribution->event_at), 'reference' => 'ND-DEL-'.$distribution->id,
                        'itemized' => false, 'proof_path' => null];
                }
            }
        }
        if ($available) foreach ($this->operationalRows()->orderBy('spent_at')->get() as $item) {
            $items[] = $this->costRow($item, 'ND-OP-'.$item->id);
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

        $operational = Schema::hasTable('report_cost_items') ? (float) $this->operationalRows()->sum('amount') : 0.0;
        $reserve = round((float) $income->amount * 0.05, 2);
        $expense = (float) $out->assistance + (float) $out->shipping + (float) $out->transfer;
        return [
            'assistance_budget' => round((float) $income->amount - $reserve, 2),
            'operational_remaining' => round(max(0, $reserve - $operational), 2),
            'operational_overrun' => round(max(0, $operational - $reserve), 2),
            'available_for_assistance' => round((float) $income->amount - $expense - max($reserve, $operational), 2),
            'operational' => $operational,
            'operational_reserve' => round((float) $income->amount * 0.05, 2),
            'total_expense' => round((float) $out->assistance + (float) $out->shipping + (float) $out->transfer + $operational, 2),
            'remaining' => round((float) $income->amount - (float) $out->assistance - (float) $out->shipping - (float) $out->transfer - $operational, 2),
            'income' => (float) $income->amount, 'donations' => (int) $income->total, 'donors' => (int) $income->people,
            'assistance' => (float) $out->assistance, 'shipping' => (float) $out->shipping, 'transfer' => (float) $out->transfer,
            'expense' => (float) $out->assistance + (float) $out->shipping + (float) $out->transfer,
            'distributions' => (int) $out->total, 'recipients' => (int) $out->people,
        ];
    }

    public function types(): array
    {
        return $this->distributions()->join('assistance_requests as r', 'r.id', '=', 'd.request_id')
            ->selectRaw('r.assistance_type AS type, COUNT(*) AS total, COALESCE(SUM(d.assistance_amount + d.shipping_fee + d.transfer_fee), 0) AS amount')
            ->groupBy('r.assistance_type')->orderBy('r.assistance_type')->get()->all();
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
            ->select('d.id', 'd.request_id', 'd.disbursed_at as event_at', 'r.recipient_name as person', 'r.assistance_type', 'd.status', 'd.assistance_amount', 'd.shipping_fee', 'd.transfer_fee')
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
        $write(['Alokasi operasional 5% (Rp)', $s['operational_reserve']]);
        $write(['Alokasi bantuan 95% (Rp)', $s['assistance_budget']]);
        $write(['Sisa alokasi operasional (Rp)', $s['operational_remaining']]);
        $write(['Operasional melebihi alokasi (Rp)', $s['operational_overrun']]);
        $write(['Sisa dana bantuan (Rp)', $s['available_for_assistance']]);
        $write(['Operasional aktual (Rp)', $s['operational']]);
        $write(['Total pengeluaran (Rp)', $s['total_expense']]);
        $write([$s['remaining'] >= 0 ? 'Sisa dana periode (Rp)' : 'Kekurangan dana periode (Rp)', abs($s['remaining'])]);
        $write(['TREN BULANAN', 'Donasi terverifikasi (Rp)', 'Biaya penyaluran (Rp)', 'Operasional aktual (Rp)', 'Total pengeluaran (Rp)']);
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
