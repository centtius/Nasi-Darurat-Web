<?php

namespace App\Filament\Resources\DistributionResource\Pages;

use App\Filament\Resources\DistributionResource;
use App\Services\DistributionService;
use Filament\Resources\Pages\CreateRecord;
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
            $request = DistributionResource::eligibleRequests()->with('currentReview')->findOrFail($id);
            $this->form->fill(['request_id' => $id, 'assistance_amount' => $request->currentReview?->approved_budget ??
                ($request->assistance_type === 'money' ? $request->requested_amount : null), 'shipping_fee' => 0, 'transfer_fee' => 0]);
        }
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
