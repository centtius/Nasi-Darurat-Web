<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_case_actions', function (Blueprint $table) {
            $table->id();
            $table->string('case_type', 30);
            $table->foreignId('user_id')->nullable()->constrained('users');
            $table->foreignId('delivery_id')->nullable()->constrained('deliveries');
            $table->string('action', 30);
            $table->text('note')->nullable();
            $table->foreignId('acted_by')->constrained('users');
            $table->timestampsTz();

            $table->index(['case_type', 'user_id']);
            $table->index(['case_type', 'delivery_id']);
        });

        DB::statement("ALTER TABLE admin_case_actions ADD CONSTRAINT admin_case_actions_type_check CHECK (
            (case_type = 'duplicate_account' AND user_id IS NOT NULL AND delivery_id IS NULL AND action IN ('cleared','duplicate','held'))
            OR
            (case_type = 'delivery_issue' AND delivery_id IS NOT NULL AND user_id IS NULL AND action IN ('note','resolved'))
        )");
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_case_actions');
    }
};