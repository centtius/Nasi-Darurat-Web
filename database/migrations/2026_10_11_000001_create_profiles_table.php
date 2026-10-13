<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profiles', function (Blueprint $table): void {
            $table->bigInteger('user_id')->primary();
            $table->string('full_name', 150);
            $table->string('phone', 30);
            $table->text('avatar_path')->nullable();
            $table->timestampTz('created_at');
            $table->timestampTz('updated_at');
            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('profiles');
    }
};
