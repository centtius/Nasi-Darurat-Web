<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_cost_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('distribution_id')->nullable()->constrained('distributions')->restrictOnDelete();
            $t->string('category', 20);
            $t->string('description', 200);
            $t->unsignedInteger('quantity');
            $t->string('unit', 30);
            $t->decimal('unit_price', 14, 2);
            $t->decimal('amount', 14, 2);
            $t->timestampTz('spent_at')->index();
            $t->string('proof_path')->nullable();
            $t->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $t->timestampTz('voided_at')->nullable();
            $t->foreignId('voided_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->timestampsTz();
            $t->index(['distribution_id', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_cost_items');
    }
};
