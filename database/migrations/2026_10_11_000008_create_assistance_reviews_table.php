<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assistance_reviews', function (Blueprint $table): void {
            $table->id('id');
            $table->bigInteger('request_id');
            $table->string('review_type', 20);
            $table->string('decision', 20);
            $table->date('exception_month')->nullable();
            $table->boolean('is_current')->default(true);
            $table->decimal('approved_budget', 14, 2)->nullable();
            $table->bigInteger('reviewed_by');
            $table->text('review_note')->nullable();
            $table->timestampTz('reviewed_at');
            $table->timestampTz('created_at');
            $table->timestampTz('updated_at');
            $table->foreign('request_id')->references('id')->on('assistance_requests')->restrictOnDelete();
            $table->index('request_id');
            $table->foreign('reviewed_by')->references('id')->on('users')->restrictOnDelete();
            $table->index('reviewed_by');
        });
        DB::statement("CREATE UNIQUE INDEX request_one_current_review ON assistance_reviews (request_id) WHERE is_current = true");
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE assistance_reviews ADD CONSTRAINT assistance_reviews_review_type_values_check CHECK (review_type IN ('normal', 'quota_exception'))");
            DB::statement("ALTER TABLE assistance_reviews ADD CONSTRAINT assistance_reviews_decision_values_check CHECK (decision IN ('approved', 'rejected'))");
            DB::statement("ALTER TABLE assistance_reviews ADD CONSTRAINT assistance_reviews_budget_decision_check CHECK ((decision = 'approved' AND approved_budget IS NOT NULL AND approved_budget > 0) OR (decision = 'rejected' AND approved_budget IS NULL))");
            DB::statement("ALTER TABLE assistance_reviews ADD CONSTRAINT assistance_reviews_exception_month_check CHECK ((review_type = 'normal' AND exception_month IS NULL) OR (review_type = 'quota_exception' AND exception_month IS NOT NULL AND exception_month = date_trunc('month', exception_month)::date AND review_note IS NOT NULL AND length(btrim(review_note)) > 0))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('assistance_reviews');
    }
};
