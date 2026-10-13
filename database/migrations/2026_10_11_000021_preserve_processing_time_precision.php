<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            // Laravel defaults to seconds. Preserve microseconds so 23:59:59.9
            // cannot round into the next month before the quota CHECK runs.
            DB::statement('ALTER TABLE assistance_requests ALTER COLUMN processing_started_at TYPE timestamptz(6)');
        }
    }

    public function down(): void
    {
        // Keep the safer precision on rollback; lowering it can move quota time.
    }
};
