<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assistance_policy', function (Blueprint $table): void {
            $table->integer('sembako_monthly_request_limit')->default(2);
            $table->decimal('sembako_max_request_cost', 14, 2)->default(100000);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE assistance_policy ADD CONSTRAINT assistance_policy_sembako_positive_check CHECK (sembako_monthly_request_limit > 0 AND sembako_max_request_cost > 0)');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE assistance_policy DROP CONSTRAINT IF EXISTS assistance_policy_sembako_positive_check');
        }

        Schema::table('assistance_policy', function (Blueprint $table): void {
            $table->dropColumn(['sembako_monthly_request_limit', 'sembako_max_request_cost']);
        });
    }
};
