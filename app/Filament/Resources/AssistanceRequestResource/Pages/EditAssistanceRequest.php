<?php

namespace App\Filament\Resources\AssistanceRequestResource\Pages;

use App\Filament\Resources\AssistanceRequestResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditAssistanceRequest extends EditRecord
{
    protected static string $resource = AssistanceRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
