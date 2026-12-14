<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\DB;
use App\Models\Donation;
use App\Services\Biteship;
use App\Services\XenditService;

Schedule::command('firebase:deliver')->everyMinute()->withoutOverlapping();

// Reconcile missed callbacks even if the donor closes the app after checkout.
Artisan::command('donations:sync', function (XenditService $xendit) {
    Donation::where('gateway', 'xendit')->where('status', 'awaiting_payment')
        ->whereNotNull('gateway_transaction_id')->whereNotNull('order_id')
        ->where('created_at', '>=', now()->subDays(3))
        ->eachById(function (Donation $donation) use ($xendit) {
            $xendit->refreshInvoice($donation);
        }, 20);
})->purpose('Cocokkan invoice tertunda dengan Xendit');

Artisan::command('deliveries:sync', function (Biteship $biteship) {
    // Only retrieve existing internal tracking IDs. Never quote or book from the scheduler.
    DB::table('deliveries')->whereNotNull('biteship_order_id')->whereNotNull('biteship_tracking_id')
        ->whereIn('status', ['pending', 'in_transit'])
        ->whereNotIn('biteship_status', ['delivered', 'cancelled', 'rejected', 'returned', 'disposed'])
        ->where('created_at', '>=', now()->subDays(30))
        ->eachById(function ($delivery) use ($biteship) {
            try {
                $biteship->tracking($delivery);
            } catch (\Illuminate\Validation\ValidationException) {
                logger()->warning('Pelacakan Biteship akan dicoba kembali.', ['delivery' => $delivery->id]);
            }
        }, 20);
})->purpose('Perbarui resi dan status pengiriman aktif');

Schedule::command('donations:sync')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('deliveries:sync')->everyFifteenMinutes()->withoutOverlapping();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
