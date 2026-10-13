<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id('id');
            $table->string('email', 255)->unique();
            $table->string('password', 255);
            $table->string('staff_role', 20)->nullable();
            $table->string('account_status', 20)->default('active');
            $table->timestampTz('email_verified_at')->nullable();
            $table->string('remember_token', 100)->nullable();
            $table->timestampTz('deleted_at')->nullable();
            $table->timestampTz('created_at');
            $table->timestampTz('updated_at');
        });
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_staff_role_values_check CHECK (staff_role IN ('operator', 'super_admin'))");
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_account_status_values_check CHECK (account_status IN ('active', 'blocked'))");
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_email_lowercase_check CHECK (email = lower(email))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
