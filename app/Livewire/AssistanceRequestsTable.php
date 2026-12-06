<?php

namespace App\Livewire;

use App\Filament\Resources\AssistanceRequestResource;
use App\Models\AssistanceRequest;
use App\Models\User;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Tables\Actions\Action;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class AssistanceRequestsTable extends Component implements HasForms, HasTable
{
    use InteractsWithForms;
    use InteractsWithTable;

    public function boot(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->staff_role === 'super_admin'
            && $user->account_status === 'active' && ! $user->trashed(), 403);
    }

    public function table(Table $table): Table
    {
        // Reuse the resource's columns, filters and sorting so both entry points stay consistent.
        return AssistanceRequestResource::table($table)
            ->query(AssistanceRequestResource::getEloquentQuery())
            ->queryStringIdentifier('requests')
            ->actions([
                Action::make('detail')->label('Detail')->icon('heroicon-o-eye')
                    ->url(fn (AssistanceRequest $record) => AssistanceRequestResource::getUrl('view', ['record' => $record])),
            ]);
    }

    public function render(): View
    {
        return view('livewire.assistance-requests-table');
    }
}
