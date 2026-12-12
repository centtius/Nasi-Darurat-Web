<?php

namespace App\Filament\Pages;

use App\Models\Distribution;
use App\Support\ReviewPageHelpers;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Enums\MaxWidth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;

class Shipping extends Page
{
    use ReviewPageHelpers;

    protected static string $view = 'shipping';
    protected static ?string $slug = 'pengiriman-bantuan';
    protected static ?string $title = 'Pengiriman Paket Bantuan';
    protected static bool $shouldRegisterNavigation = false;

    #[Locked]
    public int $distributionId;

    public function mount(): void
    {
        $this->guard();
        $this->distributionId = request()->integer('distribution');
    }

    public function getMaxContentWidth(): MaxWidth|string|null
    {
        return MaxWidth::Full;
    }

    protected function getHeaderActions(): array
    {
        return [Action::make('back')->label('Kembali ke Penyaluran')->icon('heroicon-o-arrow-left')
            ->color('gray')->url(ManageDistributions::getUrl())];
    }

    protected function getViewData(): array
    {
        $this->guard();
        $distribution = Distribution::findOrFail($this->distributionId);
        $destination = DB::table('assistance_requests')->where('id', $distribution->request_id)
            ->whereNull('deleted_at')->where('fulfillment_method', 'external_delivery')->firstOrFail();
        $delivery = DB::table('deliveries')->where('distribution_id', $distribution->id)->first();
        $quote = session('shipping_quote_'.$distribution->id);

        return compact('distribution', 'destination', 'delivery', 'quote');
    }
}