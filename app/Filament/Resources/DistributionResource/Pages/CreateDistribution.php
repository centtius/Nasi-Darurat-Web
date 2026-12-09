<?php

namespace App\Filament\Resources\DistributionResource\Pages;

use App\Filament\Pages\ManageDistributions;
use App\Filament\Resources\DistributionResource;
use App\Models\AssistanceRequest;
use App\Services\DistributionService;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Enums\MaxWidth;
use Illuminate\Database\Eloquent\Model;

class CreateDistribution extends CreateRecord
{
    protected static string $resource = DistributionResource::class;

    protected static bool $canCreateAnother = false;

    public function mount(): void
    {
        parent::mount();
        $id = request()->integer('request_id');
        if ($id > 0) {
            // Hanya bantuan barang; permintaan uang/transfer tidak bisa dibuat dari sini.
            $request = DistributionResource::packageRequests()->findOrFail($id);
            $this->form->fill([
                'request_id' => $id,
                'shipping_fee' => 0,
                // Sesuaikan nama kolom kode pos penerima dengan tabel assistance_requests kamu.
                'destination_postal_code' => $request->delivery_postal_code,
            ]);
        }
    }

    public function getMaxContentWidth(): MaxWidth|string|null
    {
        return MaxWidth::Full;
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('kembali')
                ->label('Kembali ke Penyaluran')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->extraAttributes(['style' => 'color:#00668f !important;'])
                ->url(ManageDistributions::getUrl()),
        ];
    }

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()->label('Cek ongkir');
    }

    protected function getFormActions(): array
    {
        return [$this->getCreateFormAction()];
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $request = AssistanceRequest::with('currentReview')->find($data['request_id'] ?? null);

        // Nominal tidak diisi manual: pakai alokasi yang tercatat, atau nilai permintaan.
        $data['assistance_amount'] = $request?->currentReview?->approved_budget
            ?? $request?->requested_amount
            ?? ($data['assistance_amount'] ?? null);
        $data['shipping_fee'] = $data['shipping_fee'] ?? 0;
        $data['transfer_fee'] = 0;

        return $data;
    }

    protected function handleRecordCreation(array $data): Model
    {
        return app(DistributionService::class)->create(auth()->user(), $data);
    }

    protected function getRedirectUrl(): string
    {
        return DistributionResource::getUrl('edit', ['record' => $this->record]);
    }
}