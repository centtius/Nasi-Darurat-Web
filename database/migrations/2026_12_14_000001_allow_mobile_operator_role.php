<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_staff_role_values_check');
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_staff_role_values_check CHECK (staff_role IS NULL OR staff_role IN ('super_admin', 'operator'))");
        }
    }
    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            if (DB::table('users')->where('staff_role', 'operator')->exists()) {
                throw new \RuntimeException('Pindahkan akun operator sebelum membatalkan migrasi ini.');
            }
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_staff_role_values_check');
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_staff_role_values_check CHECK (staff_role IS NULL OR staff_role = 'super_admin')");
        }
    }
};
