<?php

namespace App\Filament\Pages;

use App\Support\ReportData;
use App\Support\ReviewPageHelpers;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;

class Reports extends Page
{
    use ReviewPageHelpers;

    protected static ?string $slug = 'laporan';

    protected static string $view = 'admin-reports';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Laporan';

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
        $this->from = $this->from ?: $now->startOfMonth()->toDateString();
        $this->until = $this->until ?: $now->toDateString();
        try {
            $this->validatePeriod($this->from, $this->until);
        } catch (ValidationException) {
            $this->from = $now->startOfMonth()->toDateString();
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
            'previous' => [$now->subMonthNoOverflow()->startOfMonth(), $now->subMonthNoOverflow()->endOfMonth()],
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

    protected function getViewData(): array
    {
        $report = $this->report();
        $query = $this->detail === 'distributions' ? $report->distributionRows() : $report->donationRows();
        $total = (clone $query)->count();
        $last = max(1, (int) ceil($total / 10));
        $page = min(max(1, $this->pageNo), $last);

        return [
            'summary' => $report->summary(), 'trend' => $report->trend(), 'needs' => $report->needs(),
            'statuses' => $report->requestStatuses(), 'rows' => $query->forPage($page, 10)->get(),
            'total' => $total, 'page' => $page, 'last' => $last,
            'period' => $report->start->locale('id')->translatedFormat('d M Y').' – '.$report->end->locale('id')->translatedFormat('d M Y'),
        ];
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
