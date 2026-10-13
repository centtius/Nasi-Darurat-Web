<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('receipt_submissions', function (Blueprint $table): void {
            $table->id('id');
            $table->bigInteger('distribution_id');
            $table->bigInteger('submitted_by');
            $table->text('proof_path');
            $table->timestampTz('submitted_at');
            $table->string('status', 30)->default('pending');
            $table->bigInteger('reviewed_by')->nullable();
            $table->timestampTz('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestampTz('created_at');
            $table->timestampTz('updated_at');
            $table->foreign('distribution_id')->references('id')->on('distributions')->restrictOnDelete();
            $table->index('distribution_id');
            $table->foreign('submitted_by')->references('id')->on('users')->restrictOnDelete();
            $table->index('submitted_by');
            $table->foreign('reviewed_by')->references('id')->on('users')->restrictOnDelete();
            $table->index('reviewed_by');
        });
        DB::statement("CREATE UNIQUE INDEX distribution_one_open_receipt ON receipt_submissions (distribution_id) WHERE status IN ('pending', 'accepted')");
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE receipt_submissions ADD CONSTRAINT receipt_submissions_status_values_check CHECK (status IN ('pending', 'accepted', 'needs_revision'))");
            DB::statement("ALTER TABLE receipt_submissions ADD CONSTRAINT receipt_submissions_review_required_check CHECK (status = 'pending' OR (reviewed_by IS NOT NULL AND reviewed_at IS NOT NULL))");
            DB::statement("ALTER TABLE receipt_submissions ADD CONSTRAINT receipt_submissions_revision_note_check CHECK (status <> 'needs_revision' OR (review_note IS NOT NULL AND length(btrim(review_note)) > 0))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('receipt_submissions');
    }
};
