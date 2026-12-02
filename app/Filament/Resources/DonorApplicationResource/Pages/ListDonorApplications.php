<?php

namespace App\Filament\Resources\DonorApplicationResource\Pages;

use App\Filament\Resources\DonorApplicationResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\HtmlString;

class ListDonorApplications extends ListRecords
{
    protected static string $resource = DonorApplicationResource::class;

    public function getMaxContentWidth(): ?string
    {
        return 'full';
    }

    // Hilangkan breadcrumb "Pendaftaran Donatur > Daftar"
    public function getBreadcrumbs(): array
    {
        return [];
    }

    // Tujuan tombol kembali. Ganti kalau Anda punya resource Daftar Donatur,
    // contoh: \App\Filament\Resources\DonorResource::getUrl('index')
    protected function getBackUrl(): string
    {
        return filament()->getUrl();
    }

    // Tombol di kanan, berseberangan dengan judul
    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Kembali ke Daftar Donatur')
                ->icon('heroicon-m-arrow-left')
                ->url($this->getBackUrl())
                ->color('gray')
                ->extraAttributes(['class' => 'nda-back', 'wire:navigate' => true]),
        ];
    }

    // boot() dipanggil di setiap request Livewire, jadi gaya tidak hilang
    // saat tabel di-search, difilter, atau pindah halaman.
    public function boot(): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::PAGE_START,
            fn (): HtmlString => new HtmlString($this->renderStyles()),
            scopes: static::class,
        );
    }

    protected function renderStyles(): string
    {
        return <<<'HTML'
        <style>
            @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');

            /* Lebar & padding sama dengan Dashboard */
            .fi-main:has(.nda-page-marker) { max-width: none !important; width: 100% !important; margin-inline: 0 !important; padding-inline: clamp(1.25rem, 3.2vw, 3rem) !important; padding-top: 0 !important; }
            .fi-page:has(.nda-page-marker) { max-width: 1360px !important; width: 100% !important; margin-inline: auto !important; font-family: 'Inter', system-ui, sans-serif; -webkit-font-smoothing: antialiased; }

            /* Judul */
            .fi-header-heading { font-family: 'Inter', sans-serif; font-size: 1.6rem; font-weight: 700; letter-spacing: -.01em; line-height: 1.3; overflow-wrap: anywhere; }
            .fi-header-subheading { font-family: 'Inter', sans-serif; font-size: .95rem; font-weight: 400; line-height: 1.6; color: #4a524d; max-width: none !important; }

            /* Header: judul kiri, tombol kanan, tengah secara vertikal */
            .fi-page:has(.nda-page-marker) .fi-header { align-items: center; gap: 1rem; margin-bottom: .5rem; }
            .fi-page:has(.nda-page-marker) .fi-header > div:last-child { margin-inline-start: auto; }

            /* Tombol kembali (pil putih, teks biru) */
            .nda-back {
                display: inline-flex !important; align-items: center; gap: .45rem;
                padding: .55rem 1.1rem !important; border-radius: 999px !important;
                background: #fff !important; color: #00668f !important;
                border: 1px solid rgba(0,0,0,.07) !important;
                box-shadow: 0 1px 2px rgba(26,31,28,.04), 0 6px 18px -8px rgba(26,31,28,.10) !important;
                --tw-ring-shadow: 0 0 #0000 !important;
                font-family: 'Inter', system-ui, sans-serif;
                font-size: .9rem !important; font-weight: 700 !important; text-decoration: none;
                transition: filter .15s, transform .15s;
            }
            .nda-back svg { width: 1rem; height: 1rem; flex: none; color: #00668f !important; }
            .nda-back:hover { filter: brightness(.97); }
            .nda-back:active { transform: scale(.98); }
            .nda-back:focus-visible { outline: 3px solid #f5e26b; outline-offset: 2px; }
            @media (prefers-reduced-motion: reduce) { .nda-back { transition: none; } }
        </style>
        <span class="nda-page-marker" hidden></span>
        HTML;
    }
}