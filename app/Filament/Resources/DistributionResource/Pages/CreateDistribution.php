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

    protected function handleRecordCreation(array $data): Model
    {
        return app(DistributionService::class)->create(auth()->user(), $data);
    }

    protected function getRedirectUrl(): string
    {
        return DistributionResource::getUrl('edit', ['record' => $this->record]);
    }
}
