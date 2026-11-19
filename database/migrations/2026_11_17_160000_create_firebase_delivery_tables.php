<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('firebase_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('target_hash', 64)->unique();
            $table->text('target_encrypted');
            $table->string('platform', 16);
            $table->timestampTz('last_seen_at');
            $table->timestampsTz();
        });
        Schema::create('firebase_deliveries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('event_key', 140);
            $table->string('channel', 16);
            $table->boolean('notify');
            $table->unsignedInteger('attempts')->default(0);
            $table->timestampTz('next_attempt_at')->nullable()->index();
            $table->timestampTz('delivered_at')->nullable()->index();
            $table->string('last_error', 100)->nullable();
            $table->timestampsTz();
            $table->unique(['user_id', 'event_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('firebase_deliveries');
        Schema::dropIfExists('firebase_devices');
    }
};
