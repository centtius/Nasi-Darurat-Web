<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donations', function (Blueprint $table): void {
            $table->id('id');
            $table->bigInteger('donor_id');
            $table->bigInteger('payment_destination_id');
            $table->decimal('amount', 14, 2);
            $table->string('status', 30)->default('awaiting_payment');
            $table->text('payment_proof_path')->nullable();
            $table->timestampTz('proof_submitted_at')->nullable();
            $table->bigInteger('reviewed_by')->nullable();
            $table->timestampTz('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestampTz('created_at');
            $table->timestampTz('updated_at');
            $table->foreign('donor_id')->references('id')->on('users')->restrictOnDelete();
            $table->index('donor_id');
            $table->foreign('payment_destination_id')->references('id')->on('payment_destinations')->restrictOnDelete();
            $table->index('payment_destination_id');
            $table->foreign('reviewed_by')->references('id')->on('users')->restrictOnDelete();
            $table->index('reviewed_by');
            $table->index(['status', 'created_at']);
        });
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE donations ADD CONSTRAINT donations_status_values_check CHECK (status IN ('awaiting_payment', 'pending_review', 'confirmed', 'rejected'))");
            DB::statement("ALTER TABLE donations ADD CONSTRAINT donations_amount_positive_check CHECK (amount > 0)");
            DB::statement("ALTER TABLE donations ADD CONSTRAINT donations_proof_required_check CHECK (status = 'awaiting_payment' OR (payment_proof_path IS NOT NULL AND proof_submitted_at IS NOT NULL))");
            DB::statement("ALTER TABLE donations ADD CONSTRAINT donations_review_required_check CHECK (status NOT IN ('confirmed', 'rejected') OR (reviewed_by IS NOT NULL AND reviewed_at IS NOT NULL))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('donations');
    }
};
