<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_messages', function (Blueprint $table): void {
            $table->id('id');
            $table->bigInteger('request_id');
            $table->bigInteger('sender_id');
            $table->text('body');
            $table->timestampTz('created_at');
            $table->timestampTz('updated_at');
            $table->foreign('request_id')->references('id')->on('assistance_requests')->restrictOnDelete();
            $table->index('request_id');
            $table->foreign('sender_id')->references('id')->on('users')->restrictOnDelete();
            $table->index('sender_id');
            $table->index(['request_id', 'created_at', 'id']);
        });
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE chat_messages ADD CONSTRAINT chat_messages_body_nonempty_check CHECK (length(btrim(body)) > 0)");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_messages');
    }
};
