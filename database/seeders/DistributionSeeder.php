<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/** Compatibility entry point. Operational data is created through the app. */
class DistributionSeeder extends Seeder
{
    public function run(): void
    {
        $this->command?->info('Data contoh dinonaktifkan. Gunakan registrasi dan aktivitas aplikasi.');
    }
}
