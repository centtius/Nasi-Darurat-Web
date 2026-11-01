<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Donation;
use App\Services\XenditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DonationController extends Controller
{
    public function storeMoney(Request $request, XenditService $xendit)
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:10000', 'max:100000000'],
        ]);

        $user = $request->user();

        // hanya donatur yang sudah disetujui
        $approved = DB::table('donor_applications')
            ->where('user_id', $user->id)->where('status', 'approved')->exists();
        abort_unless($approved, 403, 'Akun belum disetujui sebagai donatur.');

        $donation = new Donation();
        $donation->forceFill([
            'donor_id' => $user->id,
            'type'     => 'money',
            'amount'   => $data['amount'],
            'status'   => 'awaiting_payment',
            'order_id' => 'DON-' . now()->format('ymd') . '-' . Str::upper(Str::random(8)),
            'gateway'  => 'xendit',
        ])->save();

        try {
            $inv = $xendit->createInvoice($donation, $user);
        } catch (\Throwable $e) {
            report($e);
            $donation->forceFill(['status' => 'rejected', 'review_note' => 'Gagal membuat invoice'])->save();
            return response()->json(['message' => 'Gagal membuat pembayaran, coba lagi.'], 502);
        }

        $donation->forceFill([
            'gateway_transaction_id' => $inv['id'],
            'invoice_url'            => $inv['invoice_url'],
            'expires_at'             => $inv['expiry_date'] ?? null,
        ])->save();

        return response()->json([
            'donation_id' => $donation->id,
            'order_id'    => $donation->order_id,
            'invoice_url' => $inv['invoice_url'], // buka di WebView / Custom Tab
        ], 201);
    }

    /** Dipakai app untuk polling status. */
    public function show(Request $request, Donation $donation)
    {
        abort_unless($donation->donor_id === $request->user()->id, 404);

        return response()->json([
            'status'      => $donation->status,
            'invoice_url' => $donation->status === 'awaiting_payment' ? $donation->invoice_url : null,
        ]);
    }
}