<?php

namespace Database\Seeders;

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        DB::table('assistance_policy')->insertOrIgnore(['id'=>1, 'monthly_request_limit'=>3, 'max_request_cost'=>30000, 'created_at'=>now(), 'updated_at'=>now()]);
    }
}
