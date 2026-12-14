<?php

namespace App\Filament\Pages;

use App\Support\PublishedReport;
use App\Support\ReportCosts;
use App\Support\ReportData;
use App\Support\ReviewPageHelpers;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;

class Reports extends Page
{
    use ReviewPageHelpers;

    protected static ?string $slug = 'laporan';

    protected static string $view = 'admin-reports';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Rincian Laporan';

    #[Url]
    public string $from = '';

    #[Url]
    public string $until = '';

    #[Url]
    public string $detail = 'all';

    #[Url]
    public int $pageNo = 1;

    public string $draftFrom = '';

    public string $draftUntil = '';

    public array $costDraft = [];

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
        $this->form->fill();
        $this->detail = in_array($this->detail, ['all', 'donations', 'distributions'], true) ? $this->detail : 'all';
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
                ->closeModalByClickingAway(false)
                ->modalHeading('Kirim laporan ke donatur?')
                ->modalDescription('Donatur akan melihat ringkasan dana untuk periode yang dipilih. Uraian, nota, dan data penerima tetap di panel admin.')
                ->modalSubmitActionLabel('Kirim')
                ->action(fn () => $this->sendReport()),

            Action::make('exportCsv')
                ->label('Ekspor Data')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->action(fn () => $this->exportCsv()),
        ];
    }

    public function form(Form $form): Form
    {
        return $form->statePath('costDraft')->schema([
            Toggle::make('add_distribution')->label('Isi / perbarui rincian penyaluran')->live()->default(false),
            Section::make('Rincian penyaluran')->statePath('distribution')
                ->description('Total rincian harus sama dengan bantuan, kurir, dan transfer yang sudah dicairkan.')
                ->schema(fn () => $this->costForm(false))->visible(fn (Get $get) => (bool) $get('add_distribution')),
            Toggle::make('add_operational')->label('Catat belanja Jumat Berkah')->live()->default(false),
            Section::make('Pengeluaran Jumat Berkah')->statePath('operational')
                ->description('Isi hanya belanja program Jumat Berkah yang sudah dibayar. Jangan masukkan ulang bantuan yang dicatat lewat Penyaluran.')
                ->schema(fn () => $this->costForm(true))->visible(fn (Get $get) => (bool) $get('add_operational')),
            Select::make('void_ids')->label('Batalkan catatan belanja yang keliru (opsional)')->multiple()->searchable()
                ->helperText('Pilih hanya catatan yang keliru. Pembatalan diproses saat Kirim ke Donatur; jejak audit dan laporan terdahulu tetap tersimpan.')
                ->options(fn () => Schema::hasTable('report_cost_items') ? $this->report()->operationalRows()->latest('id')->get()
                    ->mapWithKeys(fn ($i) => [$i->id => 'ND-OP-'.$i->id.' | '.$i->description.' | '.ReportData::rp($i->amount)])->all() : []),
        ]);
    }

    protected function costForm(bool $operational): array
    {
        $this->guard();
        $fields = $operational
            ? [DatePicker::make('spent_date')->label('Tanggal pengeluaran (WIB)')->default(min($this->until, now('Asia/Jakarta')->toDateString()))->minDate($this->from)->maxDate(min($this->until, now('Asia/Jakarta')->toDateString()))->required()]
            : [Select::make('distribution_id')->label('Penyaluran yang sudah dicairkan')->required()->searchable()
                ->options(fn () => DB::table('distributions')->whereNotNull('disbursed_at')->latest('disbursed_at')->limit(100)->get()
                    ->mapWithKeys(fn ($d) => [$d->id => 'ND-DEL-'.$d->id.' | Bantuan '.ReportData::rp($d->assistance_amount).' | Kurir '.ReportData::rp($d->shipping_fee).' | Transfer '.ReportData::rp($d->transfer_fee)])->all())
                ->getSearchResultsUsing(fn (string $search) => DB::table('distributions')->whereNotNull('disbursed_at')->where('id', (int) preg_replace('/\D/', '', $search))->get()
                    ->mapWithKeys(fn ($d) => [$d->id => 'ND-DEL-'.$d->id.' | Bantuan '.ReportData::rp($d->assistance_amount).' | Kurir '.ReportData::rp($d->shipping_fee).' | Transfer '.ReportData::rp($d->transfer_fee)])->all())];
        $fields[] = Repeater::make('items')->label('Rincian penggunaan dana')->minItems(1)->maxItems(50)->defaultItems(1)->schema([
            Select::make('category')->label('Kategori')->options($operational ? ['jumat_berkah' => 'Jumat Berkah'] : array_diff_key(ReportCosts::LABELS, ['operational' => true, 'jumat_berkah' => true]))->default($operational ? 'jumat_berkah' : 'assistance')->required(),
            TextInput::make('description')->label('Uraian publik (contoh: paket makanan / kemasan)')->maxLength(200)->required(),
            TextInput::make('quantity')->label('Jumlah')->integer()->minValue(1)->maxValue(100000)->default(1)->required(),
            TextInput::make('unit')->label('Satuan (porsi, buah, perjalanan)')->maxLength(30)->required(),
            TextInput::make('unit_price')->label('Harga per satuan')->prefix('Rp')->numeric()->minValue(0.01)->maxValue(1000000000)->required(),
        ])->columns(2);
        $fields[] = FileUpload::make('proof')->label('Nota / bukti biaya (opsional)')->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'application/pdf'])->maxSize(10240)->storeFiles(false)
            ->helperText('Bukti untuk pemeriksaan internal. Tutupi informasi pribadi.');

        return $fields;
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

    /** Keep confirmation and unfinished cost entries stable during background refreshes. */
    public function refreshReport(): void
    {
        $this->guard();
        if ($this->mountedActions !== [] || ! empty($this->costDraft['add_distribution']) || ! empty($this->costDraft['add_operational'])) {
            $this->skipRender();
        }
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
        abort_unless(in_array($detail, ['all', 'donations', 'distributions'], true), 422);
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
     * Belanja Jumat Berkah dicatat saat dibayar.
     * Cadangan 5% bukan pengeluaran dan tidak dikurangkan lagi.
     *
     * @return array{0: array, 1: array}
     */
    private function withOperational(ReportData $report): array
    {
        $summary = $report->summary();
        $summary['net'] = round($summary['assistance_budget'], 2);
        $trend = array_map(function ($month) {
            $month['net'] = round($month['income'] - round($month['income'] * ReportData::FRIDAY_RATE, 2), 2);

            return $month;
        }, $report->trend());

        return [$summary, $trend];
    }

    protected function getViewData(): array
    {
        $report = $this->report();
        [$summary, $trend] = $this->withOperational($report);
        $query = $report->transactions($this->detail);
        $total = (clone $query)->count();
        $last = max(1, (int) ceil($total / 10));
        $page = min(max(1, $this->pageNo), $last);
        $rows = $query->forPage($page, 10)->get();
        $published = Schema::hasTable('published_reports')
            ? DB::table('published_reports')->latest('id')->value('payload') : null;
        $published = PublishedReport::decode($published);

        return [
            'published' => $published ? [
                'period' => $published['period'],
                'income' => $published['summary']['income'],
                'available' => $published['summary']['available_for_assistance'] ?? null,
                'paid' => $published['summary']['total_expense']
                    ?? ($published['summary']['expense'] + ($published['summary']['operational'] ?? 0)),
            ] : null,
            'summary' => $summary, 'trend' => $trend, 'costsReady' => Schema::hasTable('report_cost_items'),
            'costsByReference' => collect($report->costItems($rows))->groupBy('reference'),
            'statuses' => $report->requestStatuses(), 'rows' => $rows,
            'total' => $total, 'page' => $page, 'last' => $last,
            'rate' => (int) round(ReportData::FRIDAY_RATE * 100),
            'period' => $report->start->locale('id')->translatedFormat('d M Y').' – '.$report->end->locale('id')->translatedFormat('d M Y'),
        ];
    }

    /**
     * Kirim laporan ke aplikasi donatur.
     * Simpan arsip lengkap untuk admin. API donatur hanya membaca ringkasannya.
     */
    public function sendReport(): void
    {
        $this->guard();
        try {
            $this->publishToDonors();
        } catch (ValidationException $exception) {
            $this->setErrorBag($exception->errors());
            Notification::make()->title('Laporan belum terkirim')
                ->body(e(collect($exception->errors())->flatten()->first() ?? 'Periksa kembali rincian laporan.'))
                ->danger()->persistent()->send();
        } catch (\Throwable $exception) {
            report($exception);
            Notification::make()->title('Laporan gagal dikirim')
                ->body('Terjadi kesalahan pada server. Isian tetap tersimpan di formulir. Coba kirim lagi; jika masih gagal, minta pengelola memeriksa log server.')
                ->danger()->persistent()->send();
        }
    }
    public function publishToDonors(): void
    {
        $report = $this->report();
        $draft = Schema::hasTable('report_cost_items') ? $this->form->getState() : [];
        $paths = [];
        try {
            DB::transaction(function () use ($report, $draft, &$paths) {
                $service = app(ReportCosts::class);
                if (! empty($draft['add_operational'])) {
                    validator(['costDraft' => $draft], ['costDraft.operational.spent_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$this->from, 'before_or_equal:'.$this->until]])->validate();
                }
                foreach (['distribution' => false, 'operational' => true] as $key => $operational) {
                    if (empty($draft['add_'.$key])) {
                        continue;
                    }
                    $data = $draft[$key] ?? [];
                    if (! $operational && ! $report->distributions()->where('d.id', $data['distribution_id'] ?? 0)->exists()) {
                        throw ValidationException::withMessages(['costDraft.distribution.distribution_id' => 'Pilih penyaluran yang dicairkan pada periode laporan.']);
                    }
                    try {
                        $path = $service->record($data, $operational);
                        if ($path) {
                            $paths[] = $path;
                        }
                    } catch (ValidationException $e) {
                        $messages = [];
                        foreach ($e->errors() as $field => $errors) {
                            $messages['costDraft.'.$key.'.'.$field] = $errors;
                        }
                        throw ValidationException::withMessages($messages);
                    }
                }
                foreach ($draft['void_ids'] ?? [] as $id) {
                    abort_unless($report->operationalRows()->where('id', (int) $id)->exists(), 422);
                    $service->voidOperational((int) $id);
                }
                [$summary, $trend] = $this->withOperational($report);
                $payload = [
                    'period' => ['from' => $this->from, 'until' => $this->until], 'schema_version' => 4,
                    'friday_rate' => ReportData::FRIDAY_RATE, 'cost_items' => $report->costItems(),
                    'summary' => $summary, 'needs' => $report->needs(), 'statuses' => $report->requestStatuses(), 'trend' => $trend,
                ];
                DB::table('published_reports')->insert([
                    'period_from' => $this->from, 'period_until' => $this->until,
                    'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    'published_by' => auth()->id(), 'created_at' => now(), 'updated_at' => now(),
                ]);
            });
        } catch (\Throwable $e) {
            if ($paths) {
                Storage::disk('local')->delete($paths);
            }
            throw $e;
        }
        $this->form->fill();
        Notification::make()->title('Rincian disimpan dan laporan terkirim ke aplikasi donatur')->success()->send();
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
