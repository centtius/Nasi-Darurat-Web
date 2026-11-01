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
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION preserve_assistance_processing_month() RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
    IF OLD.processing_started_at IS NOT NULL AND
       (NEW.processing_started_at IS DISTINCT FROM OLD.processing_started_at OR
        NEW.quota_month IS DISTINCT FROM OLD.quota_month) THEN
        RAISE EXCEPTION 'Bulan jatah tidak dapat dipindahkan setelah proses dimulai';
    END IF;
    RETURN NEW;
END;
$$;
DROP TRIGGER IF EXISTS assistance_processing_month_immutable ON assistance_requests;
CREATE TRIGGER assistance_processing_month_immutable
BEFORE UPDATE ON assistance_requests FOR EACH ROW
EXECUTE FUNCTION preserve_assistance_processing_month();
SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared('DROP TRIGGER IF EXISTS assistance_processing_month_immutable ON assistance_requests; DROP FUNCTION IF EXISTS preserve_assistance_processing_month();');
        }
    }
};