<?php

namespace App\Filament\Resources\AssistanceRequestResource\Pages;

use App\Filament\Pages\ReviewQuotaLimit;
use App\Filament\Resources\AssistanceRequestResource;
use App\Filament\Resources\DistributionResource;
use App\Models\Distribution;
use App\Services\AssistanceQuota;
use App\Services\DistributionService;
use App\Support\OperationalAlerts;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Enums\MaxWidth;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\Support\Htmlable;

class ViewAssistanceRequest extends ViewRecord
{
    protected static string $resource = AssistanceRequestResource::class;

    protected ?Distribution $distribution = null;

    protected bool $distributionLoaded = false;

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
            // ---------- Belum ada penyaluran ----------
            Action::make('manageDistribution')
                ->label('Atur Penyaluran')
                ->icon('heroicon-o-truck')
                ->url(fn () => DistributionResource::getUrl('create', ['request_id' => $this->getRecord()->id]))
                ->visible(fn (): bool => ! $this->isMoney() && $this->canReviewNormally()),

            Action::make('manageTransfer')
                ->label('Atur Bantuan Uang')
                ->icon('heroicon-o-banknotes')
                ->visible(fn (): bool => $this->isMoney() && $this->canReviewNormally())
                ->modalHeading('Atur penyaluran bantuan uang')
                ->modalDescription('Langkah ini mencatat penyaluran, tanpa memindahkan uang. Setelah transfer dilakukan, unggah bukti melalui Salurkan Bantuan. Biaya transfer diisi sesuai biaya admin bank, bukan nominal bantuan.')
                ->modalSubmitActionLabel('Buat Penyaluran')
                ->form([
                    TextInput::make('assistance_amount')->label('Nominal bantuan')->prefix('Rp')->numeric()->required()->minValue(0.01)
                        ->default(fn () => $this->getRecord()->currentReview?->approved_budget ?? $this->getRecord()->requested_amount)
                        ->disabled(fn () => $this->getRecord()->currentReview !== null)->dehydrated()
                        ->maxValue(fn () => $this->getRecord()->currentReview?->approved_budget ?? min(
                            (float) $this->getRecord()->requested_amount,
                            (float) (\Illuminate\Support\Facades\DB::table('assistance_policy')->where('id', 1)->value('max_request_cost') ?: 30000)
                        )),
                    TextInput::make('transfer_fee')->label('Biaya admin transfer')->prefix('Rp')->numeric()->required()->minValue(0)->maxValue(999999999999.99)->default(0)
                        ->helperText('Isi 0 jika transfer gratis. Contoh: bantuan Rp20.000 dan biaya admin Rp2.500 dicatat terpisah.'),
                ])
                ->action(function (array $data, Action $action): void {
                    abort_unless($this->isMoney(), 422);
                    try {
                        $distribution = app(DistributionService::class)->create(auth()->user(), [
                            'request_id' => $this->getRecord()->id,
                            'assistance_amount' => $data['assistance_amount'],
                            'transfer_fee' => $data['transfer_fee'],
                        ]);
                    } catch (ValidationException $exception) {
                        Notification::make()->title('Penyaluran belum dibuat')
                            ->body(e(collect($exception->errors())->flatten()->first()))->danger()->send();
                        $action->halt();
                    }
                    $this->redirect(DistributionResource::getUrl('edit', ['record' => $distribution->id]));
                }),
            Action::make('quotaException')
                ->label('Tinjau Pengecualian Kuota')
                ->icon('heroicon-o-archive-box')
                ->color('warning')
                ->url(fn (): string => ReviewQuotaLimit::getUrl(['user' => $this->getRecord()->user_id]))
                ->visible(fn (): bool => $this->needsQuotaExceptionReview()),

            // ---------- Sudah ada penyaluran ----------

            // 1. Lacak Permintaan (tombol biru)
            Action::make('editDistribution')
                ->label('Lacak Permintaan')
                ->icon('heroicon-o-map-pin')
                ->color('primary')
                ->extraAttributes([
                    'style' => 'background-color:#00668f !important; color:#ffffff !important; border-color:#00668f !important;',
                ])
                ->url(fn () => DistributionResource::getUrl('edit', ['record' => $this->distribution()->id]))
                ->visible(fn (): bool => $this->distribution() !== null),

            // 2. Bukti transfer untuk bantuan uang.
            Action::make('uploadProof')
                ->label('Unggah Bukti')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('gray')
                ->url(fn () => DistributionResource::getUrl('edit', ['record' => $this->distribution()->id, 'action' => 'disburse']))
                ->visible(fn (): bool => ($d = $this->distribution()) !== null
                    && $this->isMoney()
                    && $d->status === 'preparing'
                    && ! $d->operator_proof_path),

            Action::make('proof')
                ->label('Bukti Transfer')
                ->icon('heroicon-o-document-check')
                ->color('gray')
                ->url(fn () => route('admin.distribution-proof', $this->distribution()->id))
                ->openUrlInNewTab()
                ->visible(fn (): bool => $this->isMoney() && $this->distribution()?->operator_proof_path !== null),

            Action::make('receipt')
                ->label('Bukti Penerimaan')
                ->icon('heroicon-o-clipboard-document-check')
                ->color('gray')
                ->url(fn () => \App\Filament\Pages\ReceiptReview::getUrl(['distribution' => $this->distribution()->id]))
                ->visible(fn (): bool => $this->distribution() !== null && ! $this->isMoney()),

            Action::make('kembali')
                ->label('Kembali')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->extraAttributes(['style' => 'color:#00668f !important;'])
                ->url(function (): string {
                    $previous = url()->previous();
                    $fallback = static::getResource()::getUrl('index');

                    // Hindari tombol yang mengarah ke halaman ini sendiri.
                    return ($previous && $previous !== url()->current()) ? $previous : $fallback;
                }),
        ];
    }

    private function distribution(): ?Distribution
    {
        if (! $this->distributionLoaded) {
            $this->distribution = Distribution::where('request_id', $this->getRecord()->id)->first();
            $this->distributionLoaded = true;
        }

        return $this->distribution;
    }

    private function isMoney(): bool
    {
        $r = $this->getRecord();

        return in_array($r->assistance_type, ['money', 'cash'], true) || $r->fulfillment_method === 'transfer';
    }

    private function canReviewNormally(): bool
    {
        $request = $this->getRecord();
        $limit = $request->assistance_type === 'staples'
            ? \App\Models\AssistancePolicy::STAPLES_LIMIT : OperationalAlerts::monthlyLimit();
        return auth()->user()?->staff_role === 'super_admin'
            && DistributionResource::eligibleRequests()->whereKey($this->getRecord()->id)->exists()
            && ($request->status === 'approved' || app(AssistanceQuota::class)->reserved((int) $request->user_id, type: $request->assistance_type) < $limit);
    }

    private function needsQuotaExceptionReview(): bool
    {
        return auth()->user()?->staff_role === 'super_admin'
            && app(\App\Support\QuotaReviewAlerts::class)->waiting((int) $this->getRecord()->user_id)
                ->where('ar.id', $this->getRecord()->id)->exists();
    }

}