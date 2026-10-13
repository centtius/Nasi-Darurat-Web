<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ranger_assignments', function (Blueprint $table): void {
            $table->id('id');
            $table->bigInteger('delivery_id');
            $table->bigInteger('ranger_user_id');
            $table->bigInteger('assigned_by');
            $table->string('status', 30)->default('assigned');
            $table->timestampTz('assigned_at');
            $table->timestampTz('started_at')->nullable();
            $table->timestampTz('delivered_at')->nullable();
            $table->timestampTz('cancelled_at')->nullable();
            $table->timestampTz('created_at');
            $table->timestampTz('updated_at');
            $table->foreign('delivery_id')->references('id')->on('deliveries')->restrictOnDelete();
            $table->index('delivery_id');
            $table->foreign('ranger_user_id')->references('user_id')->on('ranger_profiles')->restrictOnDelete();
            $table->index('ranger_user_id');
            $table->foreign('assigned_by')->references('id')->on('users')->restrictOnDelete();
            $table->index('assigned_by');
            $table->index(['ranger_user_id', 'status']);
        });
        DB::statement("CREATE UNIQUE INDEX delivery_one_active_ranger ON ranger_assignments (delivery_id) WHERE status IN ('assigned', 'in_transit')");
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE ranger_assignments ADD CONSTRAINT ranger_assignments_status_values_check CHECK (status IN ('assigned', 'in_transit', 'delivered', 'cancelled'))");
            DB::statement("ALTER TABLE ranger_assignments ADD CONSTRAINT ranger_assignments_started_time_check CHECK (status <> 'in_transit' OR started_at IS NOT NULL)");
            DB::statement("ALTER TABLE ranger_assignments ADD CONSTRAINT ranger_assignments_delivered_time_check CHECK (status <> 'delivered' OR delivered_at IS NOT NULL)");
            DB::statement("ALTER TABLE ranger_assignments ADD CONSTRAINT ranger_assignments_cancelled_time_check CHECK (status <> 'cancelled' OR cancelled_at IS NOT NULL)");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ranger_assignments');
    }
};
