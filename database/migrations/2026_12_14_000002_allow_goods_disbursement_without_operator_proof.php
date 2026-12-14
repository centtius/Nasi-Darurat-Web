<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE distributions DROP CONSTRAINT IF EXISTS distributions_disbursement_proof_check');
            // A proof can only accompany a recorded disbursement. Goods may have no operator proof.
            // Transfer proof is still required by DistributionService and the authenticated API.
            DB::statement('ALTER TABLE distributions ADD CONSTRAINT distributions_disbursement_proof_check CHECK (disbursed_at IS NOT NULL OR operator_proof_path IS NULL)');
        }
    }
    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            if (DB::table('distributions')->whereNotNull('disbursed_at')->whereNull('operator_proof_path')->exists()) {
                throw new \RuntimeException('Penyaluran barang tanpa bukti admin telah dicatat; rollback memerlukan peninjauan data terlebih dahulu.');
            }
            DB::statement('ALTER TABLE distributions DROP CONSTRAINT IF EXISTS distributions_disbursement_proof_check');
            DB::statement('ALTER TABLE distributions ADD CONSTRAINT distributions_disbursement_proof_check CHECK ((disbursed_at IS NULL AND operator_proof_path IS NULL) OR (disbursed_at IS NOT NULL AND operator_proof_path IS NOT NULL))');
        }
    }
};
