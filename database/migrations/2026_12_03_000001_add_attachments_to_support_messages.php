<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('support_messages', function (Blueprint $table): void {
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name')->nullable();
            $table->string('attachment_mime')->nullable();
            $table->unsignedInteger('attachment_size')->nullable();
            $table->string('attachment_hash', 64)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('support_messages', fn (Blueprint $table) => $table->dropColumn([
            'attachment_path', 'attachment_name', 'attachment_mime', 'attachment_size', 'attachment_hash',
        ]));
    }
};
