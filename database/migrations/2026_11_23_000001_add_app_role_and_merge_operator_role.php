<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('app_role', 20)->default('recipient');
        });

        DB::table('users')
            ->whereIn('id', DB::table('donor_applications')->where('status', 'approved')->select('user_id'))
            ->update(['app_role' => 'donor']);

        DB::table('users')->where('staff_role', 'operator')->update(['staff_role' => 'super_admin']);

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE users DROP CONSTRAINT users_staff_role_values_check');
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_staff_role_values_check CHECK (staff_role IS NULL OR staff_role = 'super_admin')");
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_app_role_values_check CHECK (app_role IN ('recipient', 'donor'))");
        }

        if (Schema::hasTable('personal_access_tokens')) {
            DB::table('personal_access_tokens')
                ->where('tokenable_type', 'App\\Models\\User')
                ->whereIn('tokenable_id', DB::table('users')->whereNotNull('staff_role')->select('id'))
                ->delete();
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE users DROP CONSTRAINT users_app_role_values_check');
            DB::statement('ALTER TABLE users DROP CONSTRAINT users_staff_role_values_check');
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_staff_role_values_check CHECK (staff_role IN ('operator', 'super_admin'))");
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('app_role');
        });
    }
};
