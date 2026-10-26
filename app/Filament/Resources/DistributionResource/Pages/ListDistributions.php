<?php

namespace App\Filament\Resources\DistributionResource\Pages;

use App\Filament\Pages\ManageDistributions;
use App\Filament\Resources\DistributionResource;
use Filament\Resources\Pages\ListRecords;

class ListDistributions extends ListRecords
{
    protected static string $resource = DistributionResource::class;

    // Daftar penyaluran ditampilkan oleh halaman custom ManageDistributions.
    public function mount(): void
    {
        $this->redirect(ManageDistributions::getUrl());
    }
}