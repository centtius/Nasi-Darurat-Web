<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('distributions', function (Blueprint $table): void {
            $table->id('id');
            $table->bigInteger('request_id')->unique();
            $table->bigInteger('review_id')->unique();
            $table->bigInteger('operator_id');
            $table->decimal('assistance_amount', 14, 2);
            $table->decimal('shipping_fee', 14, 2)->default(0);
            $table->decimal('transfer_fee', 14, 2)->default(0);
            $table->string('status', 30)->default('preparing');
            $table->text('operator_proof_path')->nullable();
            $table->timestampTz('disbursed_at')->nullable();
            $table->timestampTz('completed_at')->nullable();
            $table->timestampTz('stopped_at')->nullable();
            $table->timestampTz('created_at');
            $table->timestampTz('updated_at');
            $table->foreign('request_id')->references('id')->on('assistance_requests')->restrictOnDelete();
            $table->foreign('review_id')->references('id')->on('assistance_reviews')->restrictOnDelete();
            $table->foreign('operator_id')->references('id')->on('users')->restrictOnDelete();
            $table->index('operator_id');
        });
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE distributions ADD CONSTRAINT distributions_status_values_check CHECK (status IN ('preparing', 'disbursed', 'completed', 'stopped'))");
            DB::statement("ALTER TABLE distributions ADD CONSTRAINT distributions_costs_check CHECK (assistance_amount > 0 AND shipping_fee >= 0 AND transfer_fee >= 0)");
            DB::statement("ALTER TABLE distributions ADD CONSTRAINT distributions_disbursement_proof_check CHECK ((disbursed_at IS NULL AND operator_proof_path IS NULL) OR (disbursed_at IS NOT NULL AND operator_proof_path IS NOT NULL))");
            DB::statement("ALTER TABLE distributions ADD CONSTRAINT distributions_disbursed_state_check CHECK (status NOT IN ('disbursed', 'completed') OR disbursed_at IS NOT NULL)");
            DB::statement("ALTER TABLE distributions ADD CONSTRAINT distributions_completion_time_check CHECK (status <> 'completed' OR completed_at IS NOT NULL)");
            DB::statement("ALTER TABLE distributions ADD CONSTRAINT distributions_stop_time_check CHECK (status <> 'stopped' OR stopped_at IS NOT NULL)");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('distributions');
    }
};
