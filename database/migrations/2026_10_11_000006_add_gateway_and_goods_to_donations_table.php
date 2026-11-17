<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('donations', function (Blueprint $t): void {
            $t->string('type', 10)->default('money');          // money | goods
            $t->string('order_id', 64)->nullable()->unique();
            $t->string('gateway', 30)->nullable();             // xendit
            $t->string('gateway_transaction_id', 100)->nullable();
            $t->string('payment_method', 40)->nullable();      // BCA, QRIS, OVO ...
            $t->text('invoice_url')->nullable();
            $t->timestampTz('expires_at')->nullable();
            $t->timestampTz('paid_at')->nullable();
            $t->jsonb('gateway_payload')->nullable();
        });

        Schema::create('donation_items', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('donation_id')->constrained()->cascadeOnDelete();
            $t->string('item', 30);        // beras | telur | minyak
            $t->decimal('quantity', 10, 2);
            $t->string('unit', 10);        // kg | butir | liter
            $t->timestampsTz();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE donations ALTER COLUMN payment_destination_id DROP NOT NULL');
            DB::statement('ALTER TABLE donations ALTER COLUMN amount DROP NOT NULL');

            foreach (['donations_amount_positive_check', 'donations_proof_required_check', 'donations_review_required_check', 'donations_status_values_check'] as $c) {
                DB::statement("ALTER TABLE donations DROP CONSTRAINT IF EXISTS {$c}");
            }

            DB::statement("ALTER TABLE donations ADD CONSTRAINT donations_status_values_check CHECK (status IN ('awaiting_payment','pending_review','confirmed','rejected','expired'))");
            DB::statement("ALTER TABLE donations ADD CONSTRAINT donations_type_values_check CHECK (type IN ('money','goods'))");
            DB::statement("ALTER TABLE donations ADD CONSTRAINT donations_amount_by_type_check CHECK ((type = 'money' AND amount IS NOT NULL AND amount > 0) OR (type = 'goods' AND amount IS NULL))");
            // Preserve donations already confirmed through the existing manual verification flow.
            DB::statement("ALTER TABLE donations ADD CONSTRAINT donations_confirmed_check CHECK (status <> 'confirmed' OR (type = 'goods' AND reviewed_by IS NOT NULL AND reviewed_at IS NOT NULL) OR (type = 'money' AND (paid_at IS NOT NULL OR (reviewed_by IS NOT NULL AND reviewed_at IS NOT NULL AND payment_proof_path IS NOT NULL AND proof_submitted_at IS NOT NULL))))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('donation_items');

        if (DB::getDriverName() === 'pgsql') {
            foreach (['donations_type_values_check', 'donations_amount_by_type_check', 'donations_confirmed_check', 'donations_status_values_check'] as $c) {
                DB::statement("ALTER TABLE donations DROP CONSTRAINT IF EXISTS {$c}");
            }
            DB::statement("ALTER TABLE donations ADD CONSTRAINT donations_status_values_check CHECK (status IN ('awaiting_payment','pending_review','confirmed','rejected'))");
        }

        Schema::table('donations', function (Blueprint $t): void {
            $t->dropColumn(['type', 'order_id', 'gateway', 'gateway_transaction_id', 'payment_method', 'invoice_url', 'expires_at', 'paid_at', 'gateway_payload']);
        });
    }
};
