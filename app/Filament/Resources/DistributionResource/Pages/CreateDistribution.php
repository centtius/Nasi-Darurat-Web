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
            // Ringkasan dan rincian dipakai untuk semua metode penyaluran.
            $request = DistributionResource::eligibleRequests()->with('currentReview')->findOrFail($id);
            $this->form->fill([
                'request_id' => $id,
                'shipping_fee' => 0,
                'assistance_amount' => $request->currentReview?->approved_budget ?? $request->requested_amount,
                'transfer_fee' => 0,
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
        return parent::getCreateFormAction()->label('Buat Penyaluran');
    }

    protected function getFormActions(): array
    {
        return [$this->getCreateFormAction()];
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $request = AssistanceRequest::with('currentReview')->find($data['request_id'] ?? null);

        if ($request?->assistance_type === 'staples') {
            return ['request_id' => $request->id];
        }

        $data['assistance_amount'] = $request?->currentReview?->approved_budget
            ?? ($data['assistance_amount'] ?? $request?->requested_amount);
        $data['shipping_fee'] = $data['shipping_fee'] ?? 0;
        $data['transfer_fee'] = $data['transfer_fee'] ?? 0;

        return $data;
    }

    protected function handleRecordCreation(array $data): Model
    {
        return app(DistributionService::class)->create(auth()->user(), $data);
    }

    protected function getRedirectUrl(): string
    {
        if ($this->record->request?->assistance_type === 'staples' && $this->record->request->fulfillment_method === 'external_delivery') {
            return \App\Filament\Pages\Shipping::getUrl(['distribution' => $this->record->id]);
        }

        return DistributionResource::getUrl('edit', ['record' => $this->record]);
    }
}
