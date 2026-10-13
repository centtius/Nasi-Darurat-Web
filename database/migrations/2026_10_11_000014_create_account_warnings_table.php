<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_warnings', function (Blueprint $table): void {
            $table->id('id');
            $table->bigInteger('user_id');
            $table->bigInteger('report_id')->nullable();
            $table->bigInteger('issued_by');
            $table->text('message');
            $table->timestampTz('read_at')->nullable();
            $table->timestampTz('created_at');
            $table->timestampTz('updated_at');
            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
            $table->index('user_id');
            $table->foreign('report_id')->references('id')->on('abuse_reports')->restrictOnDelete();
            $table->index('report_id');
            $table->foreign('issued_by')->references('id')->on('users')->restrictOnDelete();
            $table->index('issued_by');
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('account_warnings');
    }
};
