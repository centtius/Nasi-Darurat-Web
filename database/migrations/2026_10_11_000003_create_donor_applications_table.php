<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donor_applications', function (Blueprint $table): void {
            $table->id('id');
            $table->bigInteger('user_id');
            $table->string('status', 30)->default('pending');
            $table->timestampTz('submitted_at');
            $table->bigInteger('reviewed_by')->nullable();
            $table->timestampTz('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestampTz('created_at');
            $table->timestampTz('updated_at');
            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
            $table->index('user_id');
            $table->foreign('reviewed_by')->references('id')->on('users')->restrictOnDelete();
            $table->index('reviewed_by');
        });
        DB::statement("CREATE UNIQUE INDEX donor_one_open ON donor_applications (user_id) WHERE status IN ('pending', 'approved')");
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE donor_applications ADD CONSTRAINT donor_applications_status_values_check CHECK (status IN ('pending', 'approved', 'rejected'))");
            DB::statement("ALTER TABLE donor_applications ADD CONSTRAINT donor_applications_review_consistent_check CHECK ((status = 'pending' AND reviewed_by IS NULL AND reviewed_at IS NULL) OR (status IN ('approved', 'rejected') AND reviewed_by IS NOT NULL AND reviewed_at IS NOT NULL))");
            DB::statement("ALTER TABLE donor_applications ADD CONSTRAINT donor_applications_rejection_note_check CHECK (status <> 'rejected' OR (review_note IS NOT NULL AND length(btrim(review_note)) > 0))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('donor_applications');
    }
};
