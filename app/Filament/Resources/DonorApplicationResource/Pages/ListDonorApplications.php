<?php

namespace App\Filament\Resources\DonorApplicationResource\Pages;

use App\Filament\Pages\ManageDonors;
use App\Filament\Resources\DonorApplicationResource;
use Filament\Resources\Pages\ListRecords;

/**
 * Daftar donatur yang sebenarnya ada di App\Filament\Pages\ManageDonors.
 * Halaman bawaan resource ini hanya mengalihkan ke sana.
 */
class ListDonorApplications extends ListRecords
{
    protected static string $resource = DonorApplicationResource::class;

    public function mount(): void
    {
        $this->redirect(ManageDonors::getUrl());
    }
}