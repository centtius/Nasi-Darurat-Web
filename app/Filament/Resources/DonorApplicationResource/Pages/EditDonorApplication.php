<?php

namespace App\Filament\Resources\DonorApplicationResource\Pages;

use App\Filament\Resources\DonorApplicationResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditDonorApplication extends EditRecord
{
    protected static string $resource = DonorApplicationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
