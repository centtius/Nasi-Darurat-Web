<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('deliveries', function (Blueprint $table) {
            $table->string('biteship_order_id')->nullable()->unique();
            $table->string('biteship_tracking_id')->nullable();
            $table->string('biteship_status')->nullable();
        });
        Schema::create('published_reports', function (Blueprint $table) {
            $table->id();
            $table->date('period_from');
            $table->date('period_until');
            $table->json('payload');
            $table->foreignId('published_by')->constrained('users');
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('published_reports');
        Schema::table('deliveries', fn (Blueprint $t) => $t->dropColumn(['biteship_order_id', 'biteship_tracking_id', 'biteship_status']));
    }
};
