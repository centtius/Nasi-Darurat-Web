<?php

namespace App\Filament\Resources\AssistanceRequestResource\Pages;

use App\Filament\Pages\ReviewQuotaLimit;
use App\Filament\Resources\AssistanceRequestResource;
use App\Filament\Resources\DistributionResource;
use App\Models\Distribution;
use App\Services\AssistanceQuota;
use App\Support\OperationalAlerts;
use Filament\Actions\Action;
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
                ->visible(fn (): bool => $this->canReviewNormally()),

            Action::make('quotaException')
                ->label('Tinjau Pengecualian Kuota')
                ->icon('heroicon-o-archive-box')
                ->color('warning')
                ->url(fn (): string => ReviewQuotaLimit::getUrl(['user' => $this->getRecord()->user_id]))
                ->visible(fn (): bool => $this->needsQuotaExceptionReview()),

            // ---------- Sudah ada penyaluran ----------

            // 1. Lacak Permintaan
            Action::make('editDistribution')
                ->label('Lacak Permintaan')
                ->icon('heroicon-o-map-pin')
                ->color('gray')
                ->url(fn () => DistributionResource::getUrl('edit', ['record' => $this->distribution()->id]))
                ->visible(fn (): bool => $this->distribution() !== null),

            // 2. Bukti (uang = bukti transfer, barang = bukti penyaluran)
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
                ->label(fn (): string => $this->isMoney() ? 'Bukti Transfer' : 'Bukti Penyaluran')
                ->icon('heroicon-o-document-check')
                ->color('gray')
                ->url(fn () => route('admin.distribution-proof', $this->distribution()->id))
                ->openUrlInNewTab()
                ->visible(fn (): bool => $this->distribution()?->operator_proof_path !== null),

            Action::make('receipt')
                ->label('Bukti Penerimaan')
                ->icon('heroicon-o-clipboard-document-check')
                ->color('gray')
                ->url(fn () => route('admin.receipts.show', $this->distribution()->id))
                ->visible(fn (): bool => $this->distribution() !== null && ! $this->isMoney()),

            // 3. Pengiriman baru lewat Biteship (hanya barang, metode pengiriman eksternal)
            Action::make('biteship')
                ->label('Pengiriman Biteship')
                ->icon('heroicon-o-truck')
                ->color('primary')
                ->url(fn () => route('admin.shipping.show', $this->distribution()->id))
                ->visible(fn (): bool => $this->distribution() !== null
                    && ! $this->isMoney()
                    && $this->getRecord()->fulfillment_method === 'external_delivery'),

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
        return auth()->user()?->staff_role === 'super_admin'
            && ! $this->isMoney()
            && DistributionResource::eligibleRequests()->whereKey($this->getRecord()->id)->exists()
            && ($this->getRecord()->status === 'approved' || app(AssistanceQuota::class)->reserved((int) $this->getRecord()->user_id)
            < OperationalAlerts::monthlyLimit());
    }

    private function needsQuotaExceptionReview(): bool
    {
        return auth()->user()?->staff_role === 'super_admin'
            && $this->getRecord()->status === 'pending'
            && app(AssistanceQuota::class)->reserved((int) $this->getRecord()->user_id)
                >= OperationalAlerts::monthlyLimit();
    }

}