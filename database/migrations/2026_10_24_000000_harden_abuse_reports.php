<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Pengaman tambahan (opsional) untuk abuse_reports dan account_warnings.
 * Semua aturan CHECK memakai NOT VALID: baris lama tidak diperiksa, hanya data baru.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        // Tidak boleh melaporkan diri sendiri
        DB::statement('ALTER TABLE abuse_reports ADD CONSTRAINT abuse_reports_not_self_check CHECK (reported_user_id IS NULL OR reporter_id <> reported_user_id) NOT VALID');

        // Alasan tidak boleh kosong
        DB::statement('ALTER TABLE abuse_reports ADD CONSTRAINT abuse_reports_reason_nonempty_check CHECK (length(btrim(reason)) > 0) NOT VALID');
        DB::statement('ALTER TABLE account_warnings ADD CONSTRAINT account_warnings_message_nonempty_check CHECK (length(btrim(message)) > 0) NOT VALID');

        // Satu pelapor hanya punya satu laporan yang masih terbuka untuk target yang sama (cegah spam)
        DB::statement("CREATE UNIQUE INDEX abuse_reports_open_user_unique ON abuse_reports (reporter_id, reported_user_id)
                       WHERE reported_user_id IS NOT NULL AND status IN ('pending', 'reviewing')");
        DB::statement("CREATE UNIQUE INDEX abuse_reports_open_request_unique ON abuse_reports (reporter_id, request_id)
                       WHERE request_id IS NOT NULL AND status IN ('pending', 'reviewing')");

        // Satu laporan menghasilkan paling banyak satu peringatan
        DB::statement('CREATE UNIQUE INDEX account_warnings_report_unique ON account_warnings (report_id) WHERE report_id IS NOT NULL');
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('DROP INDEX IF EXISTS account_warnings_report_unique');
        DB::statement('DROP INDEX IF EXISTS abuse_reports_open_request_unique');
        DB::statement('DROP INDEX IF EXISTS abuse_reports_open_user_unique');
        DB::statement('ALTER TABLE account_warnings DROP CONSTRAINT IF EXISTS account_warnings_message_nonempty_check');
        DB::statement('ALTER TABLE abuse_reports DROP CONSTRAINT IF EXISTS abuse_reports_reason_nonempty_check');
        DB::statement('ALTER TABLE abuse_reports DROP CONSTRAINT IF EXISTS abuse_reports_not_self_check');
    }
};