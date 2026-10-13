<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_destinations', function (Blueprint $table): void {
            $table->id('id');
            $table->string('channel', 20);
            $table->string('provider_name', 100);
            $table->string('account_name', 150);
            $table->string('account_number', 100)->nullable();
            $table->text('qr_image_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->bigInteger('updated_by')->nullable();
            $table->timestampTz('created_at');
            $table->timestampTz('updated_at');
            $table->foreign('updated_by')->references('id')->on('users')->restrictOnDelete();
            $table->index('updated_by');
        });
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE payment_destinations ADD CONSTRAINT payment_destinations_channel_values_check CHECK (channel IN ('bank_transfer', 'qris', 'e_wallet'))");
            DB::statement("ALTER TABLE payment_destinations ADD CONSTRAINT payment_destinations_payment_details_check CHECK ((channel = 'qris' AND qr_image_path IS NOT NULL) OR (channel IN ('bank_transfer', 'e_wallet') AND account_number IS NOT NULL))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_destinations');
    }
};
