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

    public static function trustedUrl(mixed $url): ?string
    {
        if (!is_string($url) || !filter_var($url, FILTER_VALIDATE_URL) || str_contains($url, '\\')) {
            return null;
        }
        $parts = parse_url($url);
        $host = strtolower($parts['host'] ?? '');
        $safe = $parts && ($parts['scheme'] ?? '') === 'https'
            && ($host === 'xendit.co' || str_ends_with($host, '.xendit.co'))
            && ($parts['port'] ?? 443) === 443
            && !isset($parts['user']) && !isset($parts['pass']);

        return $safe ? $url : null;
    }

    public static function from(object $donation, string $statusLabel): ?array
    {
        if ($donation->type !== 'money' || ($donation->gateway ?? null) !== 'xendit') return null;
        return [
            'order_id' => $donation->order_id,
            'trx_id' => $donation->gateway_transaction_id,
            'status' => $statusLabel,
            'paid' => $donation->status === 'confirmed',
            'amount' => 'Rp '.number_format((float) $donation->amount, 0, ',', '.'),
            'method' => ServiceLabel::display($donation->payment_method),
            'paid_at' => $donation->paid_at ? OperationalAlerts::fmt($donation->paid_at).' WIB' : null,
            'expires_at' => $donation->expires_at ? OperationalAlerts::fmt($donation->expires_at).' WIB' : null,
            'url' => self::displayStatus($donation) === 'payment_window_closed' ? null : self::trustedUrl($donation->invoice_url ?? null),
        ];
    }
}
