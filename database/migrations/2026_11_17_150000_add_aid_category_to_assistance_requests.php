<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assistance_requests', function (Blueprint $table): void {
            $table->string('aid_category', 24)->nullable();
        });
    }
    public function down(): void
    {
        Schema::table('assistance_requests', fn (Blueprint $table) => $table->dropColumn('aid_category'));
    }
};
