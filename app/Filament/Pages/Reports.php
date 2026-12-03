<?php

namespace App\Filament\Pages;

use App\Support\ReportData;
use App\Support\ReviewPageHelpers;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;

class Reports extends Page
{
    use ReviewPageHelpers;

    /** Potongan biaya operasional dari donasi terverifikasi (5%). */
    public const OPERATIONAL_RATE = 0.05;

    protected static ?string $slug = 'laporan';

    protected static string $view = 'admin-reports';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Rincian Laporan';

    #[Url]
    public string $from = '';

    #[Url]
    public string $until = '';

    #[Url]
    public string $detail = 'donations';

    #[Url]
    public int $pageNo = 1;

    public string $draftFrom = '';

    public string $draftUntil = '';

    public function mount(): void
    {
        $this->guard();
        $now = CarbonImmutable::now(ReportData::TZ);
        $this->from = $this->from ?: ReportData::firstDate($now)->toDateString();
        $this->until = $this->until ?: $now->toDateString();
        try {
            $this->validatePeriod($this->from, $this->until);
        } catch (ValidationException) {
            $this->from = ReportData::firstDate($now)->toDateString();
            $this->until = $now->toDateString();
        }
        $this->draftFrom = $this->from;
        $this->draftUntil = $this->until;
        $this->detail = in_array($this->detail, ['donations', 'distributions'], true) ? $this->detail : 'donations';
    }

    public function getSubheading(): ?string
    {
        return 'Lihat hasil donasi dan penyaluran berdasarkan data yang tercatat.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label('Kirim ke Donatur')
                ->icon('heroicon-o-paper-airplane')
                ->color('primary')
                ->requiresConfirmation()
                ->modalHeading('Kirim laporan ke donatur?')
                ->modalDescription('Ringkasan, penyaluran, perjalanan pengajuan, dan grafik bulanan untuk periode yang sedang tampil akan bisa dilihat di aplikasi donatur. Rincian transaksi tidak ikut terkirim.')
                ->modalSubmitActionLabel('Kirim')
                ->action(fn () => $this->publishToDonors()),

            Action::make('exportCsv')
                ->label('Ekspor Data')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->action(fn () => $this->exportCsv()),
        ];
    }

    private function validatePeriod(string $from, string $until): void
    {
        validator(['draftFrom' => $from, 'draftUntil' => $until], [
            'draftFrom' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01'],
            'draftUntil' => ['required', 'date_format:Y-m-d', 'after_or_equal:draftFrom', 'before_or_equal:2100-12-31'],
        ], [
            'draftFrom.required' => 'Isi tanggal mulai.', 'draftUntil.required' => 'Isi tanggal akhir.',
            'draftFrom.date_format' => 'Tanggal mulai tidak valid.', 'draftUntil.date_format' => 'Tanggal akhir tidak valid.',
            'draftUntil.after_or_equal' => 'Tanggal akhir harus sama atau setelah tanggal mulai.',
            'draftFrom.after_or_equal' => 'Tanggal mulai minimal 1 Januari 2000.',
            'draftUntil.before_or_equal' => 'Tanggal akhir maksimal 31 Desember 2100.',
        ])->validate();
    }

    public function applyFilters(): void
    {
        $this->guard();
        $this->validatePeriod($this->draftFrom, $this->draftUntil);
        $this->from = $this->draftFrom;
        $this->until = $this->draftUntil;
        $this->pageNo = 1;
        $this->resetValidation();
    }

    public function preset(string $period): void
    {
        $now = CarbonImmutable::now(ReportData::TZ);
        [$start, $end] = match ($period) {
            'all' => [ReportData::firstDate($now), $now],
            'previous' => [$now->subMonthNoOverflow()->startOfMonth(), $now->subMonthNoOverflow()->endOfMonth()],
            'quarter' => [$now->subMonthsNoOverflow(2)->startOfMonth(), $now],
            'year' => [$now->startOfYear(), $now],
            default => [$now->startOfMonth(), $now],
        };
        $this->draftFrom = $start->toDateString();
        $this->draftUntil = $end->toDateString();
        $this->applyFilters();
    }

    public function selectDetail(string $detail): void
    {
        abort_unless(in_array($detail, ['donations', 'distributions'], true), 422);
        $this->detail = $detail;
        $this->pageNo = 1;
    }

    public function goTo(int $page): void
    {
        $this->pageNo = max(1, $page);
    }

    private function report(): ReportData
    {
        // Validate again: Livewire properties and URL query strings are client-controlled.
        $this->guard();
        $this->validatePeriod($this->from, $this->until);

        return new ReportData(CarbonImmutable::parse($this->from, ReportData::TZ), CarbonImmutable::parse($this->until, ReportData::TZ));
    }

    /**
     * Tambahkan potongan operasional (5%) ke ringkasan dan tren bulanan.
     * Per bulan: operasional = 5% dari donasi masuk, bersih = donasi masuk - operasional.
     *
     * @return array{0: array, 1: array}
     */
    private function withOperational(ReportData $report): array
    {
        $cut = fn ($income) => round((float) $income * self::OPERATIONAL_RATE, 2);

        $summary = $report->summary();
        $summary['operational'] = $cut($summary['income']);
        $summary['net'] = round((float) $summary['income'] - $summary['operational'], 2);

        $trend = array_map(function ($month) use ($cut) {
            $month['operational'] = $cut($month['income']);
            $month['net'] = round((float) $month['income'] - $month['operational'], 2);

            return $month;
        }, $report->trend());

        return [$summary, $trend];
    }

    protected function getViewData(): array
    {
        $report = $this->report();
        [$summary, $trend] = $this->withOperational($report);
        $query = $this->detail === 'distributions' ? $report->distributionRows() : $report->donationRows();
        $total = (clone $query)->count();
        $last = max(1, (int) ceil($total / 10));
        $page = min(max(1, $this->pageNo), $last);

        return [
            'summary' => $summary, 'trend' => $trend,
            'statuses' => $report->requestStatuses(), 'rows' => $query->forPage($page, 10)->get(),
            'total' => $total, 'page' => $page, 'last' => $last,
            'rate' => (int) round(self::OPERATIONAL_RATE * 100),
            'period' => $report->start->locale('id')->translatedFormat('d M Y').' – '.$report->end->locale('id')->translatedFormat('d M Y'),
        ];
    }

    /**
     * Kirim laporan ke aplikasi donatur.
     * Hanya data agregat yang disimpan: rincian transaksi (donationRows / distributionRows),
     * nama donatur, dan nama penerima sengaja tidak disertakan demi privasi.
     */
    public function publishToDonors(): void
    {
        $report = $this->report();
        [$summary, $trend] = $this->withOperational($report);

        $payload = [
            'period' => ['from' => $this->from, 'until' => $this->until],
            'operational_rate' => self::OPERATIONAL_RATE,
            'summary' => $summary,
            'needs' => $report->needs(),
            'statuses' => $report->requestStatuses(),
            'trend' => $trend,
        ];
        DB::table('published_reports')->insert([
            'period_from' => $this->from,
            'period_until' => $this->until,
            'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE),
            'published_by' => auth()->id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Notification::make()->title('Laporan terkirim ke aplikasi donatur')->success()->send();
    }

    public function exportCsv()
    {
        $report = $this->report();

        return response()->streamDownload(function () use ($report) {
            $stream = fopen('php://output', 'w');
            $report->writeCsv($stream);
            fclose($stream);
        }, 'laporan-nasi-darurat-'.$this->from.'_'.$this->until.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}