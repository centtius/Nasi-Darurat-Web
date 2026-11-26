<?php

namespace App\Services;

use App\Models\Donation;
use App\Models\User;
use Illuminate\Support\Facades\Http;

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
        if (blank($invoice['id'] ?? null) || parse_url($invoice['invoice_url'] ?? '', PHP_URL_SCHEME) !== 'https') {
            throw new \UnexpectedValueException('Respons invoice Xendit tidak lengkap.');
        }
        return $invoice;
    }
}
