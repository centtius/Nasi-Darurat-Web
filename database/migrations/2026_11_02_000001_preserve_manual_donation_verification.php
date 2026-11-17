<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        // Also repair databases where the original gateway migration has already run.
        DB::statement('ALTER TABLE donations DROP CONSTRAINT IF EXISTS donations_amount_by_type_check');
        DB::statement('ALTER TABLE donations DROP CONSTRAINT IF EXISTS donations_confirmed_check');
        DB::statement("ALTER TABLE donations ADD CONSTRAINT donations_amount_by_type_check CHECK ((type = 'money' AND amount IS NOT NULL AND amount > 0) OR (type = 'goods' AND amount IS NULL))");
        DB::statement("ALTER TABLE donations ADD CONSTRAINT donations_confirmed_check CHECK (status <> 'confirmed' OR (type = 'goods' AND reviewed_by IS NOT NULL AND reviewed_at IS NOT NULL) OR (type = 'money' AND (paid_at IS NOT NULL OR (reviewed_by IS NOT NULL AND reviewed_at IS NOT NULL AND payment_proof_path IS NOT NULL AND proof_submitted_at IS NOT NULL))))");
    }

    public function down(): void
    {
        // Keep the data-preserving checks: the previous constraint would reject valid manual history.
    }
};
