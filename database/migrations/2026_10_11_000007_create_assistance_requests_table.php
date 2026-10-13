<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assistance_requests', function (Blueprint $table): void {
            $table->id('id');
            $table->bigInteger('user_id');
            $table->string('assistance_type', 20);
            $table->text('need_description');
            $table->text('reason');
            $table->string('recipient_name', 150);
            $table->string('contact_phone', 30);
            $table->decimal('requested_amount', 14, 2)->nullable();
            $table->string('fulfillment_method', 20);
            $table->string('requested_provider', 100)->nullable();
            $table->text('delivery_address')->nullable();
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 10, 6)->nullable();
            $table->string('recipient_payment_channel', 20)->nullable();
            $table->string('recipient_payment_provider', 100)->nullable();
            $table->string('recipient_account_number', 100)->nullable();
            $table->string('recipient_account_name', 150)->nullable();
            $table->timestampTz('processing_started_at')->nullable();
            $table->date('quota_month')->nullable();
            $table->string('status', 30)->default('pending');
            $table->timestampTz('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->string('status_before_cancellation', 30)->nullable();
            $table->timestampTz('deleted_at')->nullable();
            $table->bigInteger('deleted_by')->nullable();
            $table->timestampTz('created_at');
            $table->timestampTz('updated_at');
            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
            $table->index('user_id');
            $table->foreign('deleted_by')->references('id')->on('users')->restrictOnDelete();
            $table->index('deleted_by');
            $table->index(['user_id', 'quota_month', 'status']);
            $table->index(['status', 'created_at']);
        });
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE assistance_requests ADD CONSTRAINT assistance_requests_assistance_type_values_check CHECK (assistance_type IN ('money', 'food', 'staples'))");
            DB::statement("ALTER TABLE assistance_requests ADD CONSTRAINT assistance_requests_fulfillment_method_values_check CHECK (fulfillment_method IN ('transfer', 'ranger', 'external_delivery'))");
            DB::statement("ALTER TABLE assistance_requests ADD CONSTRAINT assistance_requests_recipient_payment_channel_values_check CHECK (recipient_payment_channel IN ('bank_transfer', 'e_wallet'))");
            DB::statement("ALTER TABLE assistance_requests ADD CONSTRAINT assistance_requests_status_values_check CHECK (status IN ('pending', 'approved', 'rejected', 'processing', 'dispatched', 'completed', 'cancelled'))");
            DB::statement("ALTER TABLE assistance_requests ADD CONSTRAINT assistance_requests_status_before_cancellation_values_check CHECK (status_before_cancellation IN ('pending', 'approved', 'rejected', 'processing', 'dispatched', 'completed'))");
            DB::statement("ALTER TABLE assistance_requests ADD CONSTRAINT assistance_requests_money_or_goods_check CHECK ((assistance_type = 'money' AND fulfillment_method = 'transfer' AND requested_amount IS NOT NULL AND requested_amount > 0 AND recipient_payment_channel IS NOT NULL AND recipient_payment_provider IS NOT NULL AND recipient_account_number IS NOT NULL AND recipient_account_name IS NOT NULL) OR (assistance_type IN ('food', 'staples') AND fulfillment_method IN ('ranger', 'external_delivery') AND delivery_address IS NOT NULL AND requested_amount IS NULL))");
            DB::statement("ALTER TABLE assistance_requests ADD CONSTRAINT assistance_requests_external_provider_check CHECK (fulfillment_method <> 'external_delivery' OR requested_provider IS NOT NULL)");
            DB::statement("ALTER TABLE assistance_requests ADD CONSTRAINT assistance_requests_coordinates_check CHECK ((latitude IS NULL AND longitude IS NULL) OR (latitude IS NOT NULL AND longitude IS NOT NULL AND latitude BETWEEN -90 AND 90 AND longitude BETWEEN -180 AND 180))");
            DB::statement("ALTER TABLE assistance_requests ADD CONSTRAINT assistance_requests_processing_month_check CHECK ((processing_started_at IS NULL AND quota_month IS NULL) OR (processing_started_at IS NOT NULL AND quota_month IS NOT NULL AND quota_month = date_trunc('month', processing_started_at AT TIME ZONE 'Asia/Jakarta')::date))");
            DB::statement("ALTER TABLE assistance_requests ADD CONSTRAINT assistance_requests_processed_status_check CHECK (status NOT IN ('processing', 'dispatched', 'completed') OR processing_started_at IS NOT NULL)");
            DB::statement("ALTER TABLE assistance_requests ADD CONSTRAINT assistance_requests_soft_delete_pair_check CHECK ((deleted_at IS NULL AND deleted_by IS NULL) OR (deleted_at IS NOT NULL AND deleted_by IS NOT NULL))");
            DB::statement("ALTER TABLE assistance_requests ADD CONSTRAINT assistance_requests_cancellation_fields_check CHECK ((status = 'cancelled' AND cancelled_at IS NOT NULL AND status_before_cancellation IS NOT NULL) OR (status <> 'cancelled' AND cancelled_at IS NULL AND status_before_cancellation IS NULL))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('assistance_requests');
    }
};
