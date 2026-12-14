<?php

namespace App\Support;

class DonationInvoice
{
    public static function displayStatus(object $donation): string
    {
        if ($donation->status === 'awaiting_payment' && ($donation->gateway ?? null) === 'xendit'
            && $donation->expires_at && now()->greaterThanOrEqualTo(\Illuminate\Support\Carbon::parse($donation->expires_at))) {
            return 'payment_window_closed';
        }

        return $donation->status;
    }

    public static function from(object $donation, string $statusLabel): ?array
    {
        if ($donation->type !== 'money' || ($donation->gateway ?? null) !== 'xendit') return null;
        $url = $donation->invoice_url ?? null;
        $parts = is_string($url) ? parse_url($url) : false;
        $host = strtolower($parts['host'] ?? '');
        $safe = $parts && ($parts['scheme'] ?? '') === 'https'
            && ($host === 'xendit.co' || str_ends_with($host, '.xendit.co'))
            && !isset($parts['user']) && !isset($parts['pass']);
        return [
            'order_id' => $donation->order_id,
            'trx_id' => $donation->gateway_transaction_id,
            'status' => $statusLabel,
            'paid' => $donation->status === 'confirmed',
            'amount' => 'Rp '.number_format((float) $donation->amount, 0, ',', '.'),
            'method' => ServiceLabel::display($donation->payment_method),
            'paid_at' => $donation->paid_at ? OperationalAlerts::fmt($donation->paid_at).' WIB' : null,
            'expires_at' => $donation->expires_at ? OperationalAlerts::fmt($donation->expires_at).' WIB' : null,
            'url' => $safe && self::displayStatus($donation) !== 'payment_window_closed' ? $url : null,
        ];
    }
}
