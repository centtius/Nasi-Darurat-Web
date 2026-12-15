<?php

namespace App\Services;

use App\Models\Donation;
use App\Models\User;
use App\Support\DonationInvoice;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class XenditService
{
    /** @return array{id:string, invoice_url:string, expiry_date:string} */
    public function createInvoice(Donation $donation, User $donor): array
    {
        $returnUrl = rtrim(config('services.xendit.return_url') ?: config('app.url'), '/');
        $res = Http::withBasicAuth((string) config('services.xendit.secret_key'), '')
            ->acceptJson()
            ->timeout(15)
            ->post(config('services.xendit.base_url') . '/v2/invoices', [
                'external_id'          => $donation->order_id,
                'amount'               => (int) $donation->amount,
                'currency'             => 'IDR',
                'description'          => 'Donasi ' . $donation->order_id,
                'payer_email'          => $donor->email,
                'invoice_duration'     => 86400, // detik (24 jam)
                'success_redirect_url' => $returnUrl . '/donasi/selesai',
                'failure_redirect_url' => $returnUrl . '/donasi/gagal',
            ])
            ->throw();

        $invoice = $res->json();
        if (blank($invoice['id'] ?? null) || !DonationInvoice::trustedUrl($invoice['invoice_url'] ?? null)) {
            throw new \UnexpectedValueException('Data tagihan belum lengkap.');
        }
        return $invoice;
    }

    // Redirecting to the thank-you page is not proof of payment.
    public function refreshInvoice(Donation $donation): void
    {
        $id = $donation->gateway_transaction_id;
        $key = config('services.xendit.secret_key');
        if ($donation->gateway !== 'xendit' || $donation->type !== 'money'
            || $donation->status !== 'awaiting_payment' || blank($id) || blank($donation->order_id)
            || blank($key) || ! Cache::add('invoice-refresh:'.hash('sha256', $id), true, 10)) {
            return;
        }

        try {
            $response = Http::withBasicAuth($key, '')->acceptJson()->withoutRedirecting()
                ->connectTimeout(3)->timeout(5)
                ->get(rtrim(config('services.xendit.base_url'), '/').'/v2/invoices/'.rawurlencode($id));
        } catch (ConnectionException) {
            Log::warning('Xendit tidak terjangkau saat sinkronisasi.', ['donation' => $donation->id]);
            return;
        }

        $p = $response->json();
        if (! $response->successful() || ($p['id'] ?? null) !== $id
            || ($p['external_id'] ?? null) !== $donation->order_id || ($p['currency'] ?? null) !== 'IDR'
            || ! is_numeric($p['amount'] ?? null) || (float) $p['amount'] !== (float) $donation->amount) {
            Log::warning('Invoice Xendit tidak cocok atau tidak dapat dibaca.', [
                'donation' => $donation->id, 'http' => $response->status(),
            ]);
            return;
        }
        if (in_array($p['status'] ?? null, ['PAID', 'SETTLED'], true) && ! is_numeric($p['paid_amount'] ?? null)) {
            return;
        }
        $this->applyInvoice(\Illuminate\Support\Arr::only($p, [
            'id', 'external_id', 'status', 'currency', 'amount', 'paid_amount', 'paid_at', 'payment_channel', 'payment_method',
        ]));
        $donation->refresh();
    }

    // Both verified webhooks and server lookups pass through the same locked transition.
    public function applyInvoice(array $p): void
    {
        $orderId = $p['external_id'] ?? null;
        $status = strtoupper((string) ($p['status'] ?? ''));

        if (! is_string($orderId) || $orderId === '') {
            return;
        }

        DB::transaction(function () use ($orderId, $status, $p) {
            $d = Donation::where('order_id', $orderId)->lockForUpdate()->first();

            // donasi tak dikenal / sudah final -> abaikan (idempoten), tetap balas 200
            if (! $d || in_array($d->status, ['confirmed', 'rejected', 'expired'], true)) {
                return;
            }
            if ($d->gateway !== 'xendit' || $d->type !== 'money' || ($p['currency'] ?? 'IDR') !== 'IDR'
                || (isset($p['id'], $d->gateway_transaction_id) && $p['id'] !== $d->gateway_transaction_id)) {
                return;
            }

            if (in_array($status, ['PAID', 'SETTLED'], true)) {
                $paid = (float) ($p['paid_amount'] ?? $p['amount'] ?? 0);
                if ($paid !== (float) $d->amount || (isset($p['amount']) && (float) $p['amount'] !== (float) $d->amount)) {
                    Log::warning('Xendit: nominal tidak sesuai', ['order' => $orderId, 'paid' => $paid]);
                    return;
                }

                $d->forceFill([
                    'status'         => 'confirmed',
                    'gateway_transaction_id' => $d->gateway_transaction_id ?? ($p['id'] ?? null),
                    'paid_at'        => !empty($p['paid_at'])
                        ? \Illuminate\Support\Carbon::parse($p['paid_at'])->setTimezone(config('app.timezone'))
                        : now(),
                    'payment_method' => $p['payment_channel'] ?? $p['payment_method'] ?? null,
                    'gateway_payload' => $p,
                ])->save();
            } elseif ($status === 'EXPIRED') {
                $d->forceFill(['status' => 'expired', 'gateway_payload' => $p])->save();
            }
        });
    }
}
