<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deliveries', function (Blueprint $table): void {
            $table->id('id');
            $table->bigInteger('distribution_id')->unique();
            $table->string('method', 20);
            $table->string('provider_name', 100)->nullable();
            $table->string('external_reference', 150)->nullable();
            $table->string('status', 30)->default('pending');
            $table->bigInteger('created_by');
            $table->timestampTz('dispatched_at')->nullable();
            $table->timestampTz('delivered_at')->nullable();
            $table->timestampTz('stopped_at')->nullable();
            $table->timestampTz('created_at');
            $table->timestampTz('updated_at');
            $table->foreign('distribution_id')->references('id')->on('distributions')->restrictOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->restrictOnDelete();
            $table->index('created_by');
        });
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE deliveries ADD CONSTRAINT deliveries_method_values_check CHECK (method IN ('ranger', 'external_delivery'))");
            DB::statement("ALTER TABLE deliveries ADD CONSTRAINT deliveries_status_values_check CHECK (status IN ('pending', 'in_transit', 'delivered', 'stopped'))");
            DB::statement("ALTER TABLE deliveries ADD CONSTRAINT deliveries_provider_required_check CHECK (method <> 'external_delivery' OR provider_name IS NOT NULL)");
            DB::statement("ALTER TABLE deliveries ADD CONSTRAINT deliveries_delivery_time_check CHECK (status <> 'delivered' OR delivered_at IS NOT NULL)");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('deliveries');
    }
};
