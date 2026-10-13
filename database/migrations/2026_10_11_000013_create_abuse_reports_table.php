<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('abuse_reports', function (Blueprint $table): void {
            $table->id('id');
            $table->bigInteger('reporter_id');
            $table->bigInteger('reported_user_id')->nullable();
            $table->bigInteger('request_id')->nullable();
            $table->text('reason');
            $table->string('status', 30)->default('pending');
            $table->bigInteger('reviewed_by')->nullable();
            $table->timestampTz('reviewed_at')->nullable();
            $table->text('resolution_note')->nullable();
            $table->timestampTz('created_at');
            $table->timestampTz('updated_at');
            $table->foreign('reporter_id')->references('id')->on('users')->restrictOnDelete();
            $table->index('reporter_id');
            $table->foreign('reported_user_id')->references('id')->on('users')->restrictOnDelete();
            $table->index('reported_user_id');
            $table->foreign('request_id')->references('id')->on('assistance_requests')->restrictOnDelete();
            $table->index('request_id');
            $table->foreign('reviewed_by')->references('id')->on('users')->restrictOnDelete();
            $table->index('reviewed_by');
            $table->index(['status', 'created_at']);
        });
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE abuse_reports ADD CONSTRAINT abuse_reports_status_values_check CHECK (status IN ('pending', 'reviewing', 'resolved', 'dismissed'))");
            DB::statement("ALTER TABLE abuse_reports ADD CONSTRAINT abuse_reports_one_target_check CHECK ((reported_user_id IS NOT NULL AND request_id IS NULL) OR (reported_user_id IS NULL AND request_id IS NOT NULL))");
            DB::statement("ALTER TABLE abuse_reports ADD CONSTRAINT abuse_reports_resolution_required_check CHECK (status NOT IN ('resolved', 'dismissed') OR (reviewed_by IS NOT NULL AND reviewed_at IS NOT NULL AND resolution_note IS NOT NULL))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('abuse_reports');
    }
};
