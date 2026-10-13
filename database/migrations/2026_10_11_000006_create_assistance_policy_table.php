<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assistance_policy', function (Blueprint $table): void {
            $table->smallInteger('id')->primary()->default(1);
            $table->integer('monthly_request_limit')->default(3);
            $table->decimal('max_request_cost', 14, 2)->default(30000);
            $table->bigInteger('updated_by')->nullable();
            $table->timestampTz('created_at');
            $table->timestampTz('updated_at');
            $table->foreign('updated_by')->references('id')->on('users')->restrictOnDelete();
            $table->index('updated_by');
        });
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE assistance_policy ADD CONSTRAINT assistance_policy_singleton_check CHECK (id = 1)");
            DB::statement("ALTER TABLE assistance_policy ADD CONSTRAINT assistance_policy_limits_positive_check CHECK (monthly_request_limit > 0 AND max_request_cost > 0)");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('assistance_policy');
    }
};
