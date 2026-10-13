<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('identity_documents', function (Blueprint $table): void {
            $table->id('id');
            $table->bigInteger('user_id')->unique();
            $table->string('nik', 16)->nullable();
            $table->text('ktp_path');
            $table->timestampTz('uploaded_at');
            $table->timestampTz('created_at');
            $table->timestampTz('updated_at');
            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
        });
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE identity_documents ADD CONSTRAINT identity_documents_nik_digits_check CHECK (nik IS NULL OR nik ~ '^[0-9]{16}$')");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('identity_documents');
    }
};
