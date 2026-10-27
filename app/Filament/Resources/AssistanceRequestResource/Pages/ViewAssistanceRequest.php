<?php

namespace App\Filament\Resources\AssistanceRequestResource\Pages;

use App\Filament\Resources\AssistanceRequestResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Enums\MaxWidth;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\Support\Htmlable;

class ViewAssistanceRequest extends ViewRecord
{
    protected static string $resource = AssistanceRequestResource::class;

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
            Action::make('kembali')
                ->label('Kembali')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(function (): string {
                    $previous = url()->previous();
                    $fallback = static::getResource()::getUrl('index');

                    // Hindari tombol yang mengarah ke halaman ini sendiri.
                    return ($previous && $previous !== url()->current()) ? $previous : $fallback;
                }),
        ];
    }
}