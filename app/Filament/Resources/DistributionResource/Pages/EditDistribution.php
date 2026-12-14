<?php

namespace App\Filament\Resources\DistributionResource\Pages;

use App\Filament\Pages\ManageDistributions;
use App\Filament\Resources\DistributionResource;
use App\Services\DistributionService;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Enums\MaxWidth;
use Illuminate\Database\Eloquent\Model;

class EditDistribution extends EditRecord
{
    protected static string $resource = DistributionResource::class;

    // Lebar penuh, sama seperti halaman Manajemen Penyaluran.
    public function getMaxContentWidth(): MaxWidth|string|null
    {
        return MaxWidth::Full;
    }

    // Tanpa breadcrumb, sama seperti halaman Pengguna.
    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(DistributionService::class)->update($record, auth()->user(), $data);
    }

    protected function getFormActions(): array
    {
        return $this->record->status === 'preparing' && $this->record->request?->assistance_type !== 'staples'
            ? parent::getFormActions() : [];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('biteship')
                ->label('Pengiriman')
                ->icon('heroicon-o-truck')
                ->visible(fn () => $this->record->request?->fulfillment_method === 'external_delivery')
                ->url(fn () => \App\Filament\Pages\Shipping::getUrl(['distribution' => $this->record->id])),

            Action::make('disburse')
                ->label('Salurkan Bantuan')
                ->icon('heroicon-o-paper-airplane')
                ->visible(fn () => $this->record->status === 'preparing')
                ->modalHeading('Catat penyaluran bantuan')
                ->requiresConfirmation()
                ->modalDescription(fn () => $this->record->needsTransferProof()
                    ? 'Unggah bukti hanya setelah bantuan uang benar-benar ditransfer.'
                    : 'Konfirmasi setelah barang disalurkan. Jika memakai kurir, pesan terlebih dahulu.')
                ->form(fn () => $this->record->needsTransferProof() ? [
                    FileUpload::make('proof')
                        ->label('Foto bukti transfer')
                        ->required()
                        ->image()
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                        ->maxSize(5120)
                        ->disk('local')
                        ->visibility('private')
                        ->directory(fn () => 'distribution-proofs/' . $this->record->id),
                ] : [])
                ->action(function (array $data) {
                    app(DistributionService::class)->disburse($this->record, auth()->user(), $data['proof'] ?? null);
                    Notification::make()->title('Penyaluran berhasil dicatat')->success()->send();
                    $this->redirect(static::getUrl(['record' => $this->record]));
                }),

            Action::make('proof')
                ->label('Lihat Bukti Transfer')
                ->icon('heroicon-o-photo')
                ->visible(fn () => $this->record->needsTransferProof() && (bool) $this->record->operator_proof_path)
                ->url(fn () => route('admin.distribution-proof', $this->record))
                ->openUrlInNewTab(),

            Action::make('complete')
                ->label('Tandai Selesai')
                ->requiresConfirmation()
                ->modalDescription('Pastikan bantuan sudah diterima sebelum menandai selesai.')
                ->visible(fn () => $this->record->status === 'disbursed')
                ->action(function () {
                    app(DistributionService::class)->complete($this->record, auth()->user());
                    Notification::make()->title('Penyaluran selesai')->success()->send();
                    $this->redirect(static::getUrl(['record' => $this->record]));
                }),

            // Selalu paling akhir, jadi posisinya di paling kanan.
            Action::make('kembali')
                ->label('Kembali ke Penyaluran')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->extraAttributes(['style' => 'color:#00668f !important;'])
                ->url(ManageDistributions::getUrl()),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return static::getUrl(['record' => $this->record]);
    }
}
