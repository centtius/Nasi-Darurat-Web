<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('identity_documents', fn (Blueprint $table) => $table->string('ktp_disk', 20)->default('local'));
    }

    public function down(): void
    {
        if (DB::table('identity_documents')->where('ktp_disk', '!=', 'local')->exists()) {
            throw new RuntimeException('Move cloud documents back before removing their storage metadata.');
        }
        Schema::table('identity_documents', fn (Blueprint $table) => $table->dropColumn('ktp_disk'));
    }
};
