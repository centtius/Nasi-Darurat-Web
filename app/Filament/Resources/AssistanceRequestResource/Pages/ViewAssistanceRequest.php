<?php

namespace App\Filament\Resources\AssistanceRequestResource\Pages;

use App\Filament\Pages\ReviewQuotaLimit;
use App\Filament\Resources\AssistanceRequestResource;
use App\Models\AssistanceRequest;
use App\Services\AssistanceQuota;
use App\Services\AssistanceReviewService;
use App\Support\OperationalAlerts;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Enums\MaxWidth;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\Support\Htmlable;

class ViewAssistanceRequest extends ViewRecord
{
    protected static string $resource = AssistanceRequestResource::class;

    /** Pasang CSS padding/ukuran teks hanya untuk halaman ini. */
    public function mount(int|string $record): void
    {
        parent::mount($record);

        FilamentView::registerRenderHook(
            PanelsRenderHook::PAGE_START,
            fn () => view('admin-detail-styles'),
            scopes: static::class,
        );
    }

    public function getMaxContentWidth(): MaxWidth|string|null
    {
        return MaxWidth::Full;
    }

    public function getTitle(): string|Htmlable
    {
        return 'Detail Permintaan';
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('review')
                ->label('Tinjau Pengajuan')
                ->icon('heroicon-o-check-circle')
                ->color('primary')
                ->visible(fn (): bool => $this->canReviewNormally())
                ->form([
                    Select::make('decision')
                        ->label('Keputusan')
                        ->options(['approved' => 'Setujui', 'rejected' => 'Tolak'])
                        ->live()
                        ->required(),
                    TextInput::make('approved_budget')
                        ->label('Anggaran disetujui (Rp)')
                        ->numeric()
                        ->minValue(1)
                        ->visible(fn ($get): bool => $get('decision') === 'approved')
                        ->required(fn ($get): bool => $get('decision') === 'approved'),
                    Textarea::make('review_note')
                        ->label('Catatan')
                        ->maxLength(2000)
                        ->visible(fn ($get): bool => $get('decision') === 'rejected')
                        ->required(fn ($get): bool => $get('decision') === 'rejected'),
                ])
                ->action(function (array $data): void {
                    /** @var AssistanceRequest $record */
                    $record = $this->getRecord();

                    app(AssistanceReviewService::class)->review(
                        $record,
                        auth()->user(),
                        'normal',
                        $data['decision'],
                        isset($data['approved_budget']) ? (float) $data['approved_budget'] : null,
                        $data['review_note'] ?? null,
                    );

                    $this->record->refresh();
                    Notification::make()->title('Keputusan pengajuan tersimpan.')->success()->send();
                }),
            Action::make('quotaException')
                ->label('Tinjau Pengecualian Kuota')
                ->icon('heroicon-o-archive-box')
                ->color('warning')
                ->url(fn (): string => ReviewQuotaLimit::getUrl(['user' => $this->getRecord()->user_id]))
                ->visible(fn (): bool => $this->needsQuotaExceptionReview()),
            Action::make('kembali')
                ->label('Kembali')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(function (): string {
                    $previous = url()->previous();
                    $fallback = static::getResource()::getUrl('index');

                    // Hindari tombol yang mengarah ke halaman ini sendiri.
                    return ($previous && $previous !== url()->current()) ? $previous : $fallback;
                }),
        ];
    }

    private function canReviewNormally(): bool
    {
        return auth()->user()?->staff_role === 'super_admin'
            && $this->getRecord()->status === 'pending'
            && app(AssistanceQuota::class)->reserved((int) $this->getRecord()->user_id)
                < OperationalAlerts::monthlyLimit();
    }

    private function needsQuotaExceptionReview(): bool
    {
        return auth()->user()?->staff_role === 'super_admin'
            && $this->getRecord()->status === 'pending'
            && app(AssistanceQuota::class)->reserved((int) $this->getRecord()->user_id)
                >= OperationalAlerts::monthlyLimit();
    }
}