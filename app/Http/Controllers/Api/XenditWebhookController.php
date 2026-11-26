<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Donation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class XenditWebhookController extends Controller
{
    public function handle(Request $request)
    {
        $expected = (string) config('services.xendit.webhook_token');
        $given = (string) $request->header('x-callback-token');

        if ($expected === '' || ! hash_equals($expected, $given)) {
            abort(401);
        }

        $p = $request->json()->all();
        $orderId = $p['external_id'] ?? null;
        $status = strtoupper((string) ($p['status'] ?? ''));

        if (! $orderId) {
            return response()->json(['ok' => true]);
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
                if ($paid < (float) $d->amount) {
                    Log::warning('Xendit: nominal tidak sesuai', ['order' => $orderId, 'paid' => $paid]);
                    return;
                }

                $d->forceFill([
                    'status'         => 'confirmed',
                    'gateway_transaction_id' => $d->gateway_transaction_id ?? ($p['id'] ?? null),
                    'paid_at'        => $p['paid_at'] ?? now(),
                    'payment_method' => $p['payment_channel'] ?? $p['payment_method'] ?? null,
                    'gateway_payload' => $p,
                ])->save();
            } elseif ($status === 'EXPIRED') {
                $d->forceFill(['status' => 'expired', 'gateway_payload' => $p])->save();
            }
        });

        return response()->json(['ok' => true]);
    }
}
