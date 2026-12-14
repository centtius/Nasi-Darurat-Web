<?php

namespace App\Filament\Pages;

use App\Models\Distribution;
use App\Support\ReviewPageHelpers;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;

class ReceiptReview extends Page
{
    use ReviewPageHelpers;

    protected static string $view = 'receipt-review';
    protected static ?string $slug = 'bukti-penerimaan';
    protected static ?string $title = 'Bukti Penerimaan';
    protected static bool $shouldRegisterNavigation = false;

    #[Locked]
    public int $distributionId;

    public function mount(): void
    {
        $this->guard();
        $this->distributionId = request()->integer('distribution');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')->label('Kembali ke Penyaluran')->icon('heroicon-o-arrow-left')
                ->color('gray')->url(ManageDistributions::getUrl()),
        ];
    }

    protected function getViewData(): array
    {
        $this->guard();
        $distribution = Distribution::findOrFail($this->distributionId);
        $receipts = DB::table('receipt_submissions')->where('distribution_id', $distribution->id)
            ->latest('id')->get(['id', 'status', 'submitted_at', 'review_note', 'reviewed_at']);

        return compact('distribution', 'receipts');
    }
}
