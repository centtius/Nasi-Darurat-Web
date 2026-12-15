<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Donation;
use App\Support\DonationInvoice;
use App\Services\XenditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DonationController extends Controller
{
    /** Donasi uang via Xendit. */
    public function storeMoney(Request $request, XenditService $xendit)
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:10000', 'max:100000000'],
        ]);

        $user = $request->user();
        $this->assertDonor($request);

        if (blank(config('services.xendit.secret_key')) || blank(config('services.xendit.webhook_token'))) {
            return response()->json(['message' => 'Pembayaran belum tersedia. Coba lagi nanti.'], 503);
        }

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
            // A timeout or upstream 5xx may happen after the invoice was created.
            $definitive = $e instanceof \Illuminate\Http\Client\RequestException && $e->response->clientError();
            Donation::whereKey($donation->id)->where('status', 'awaiting_payment')->update([
                'status' => $definitive ? 'rejected' : 'awaiting_payment',
                'review_note' => $definitive ? 'Invoice ditolak gateway' : 'Menunggu konfirmasi pembuatan invoice',
            ]);
            return response()->json(['message' => $definitive ? 'Gagal membuat pembayaran, coba lagi.'
                : 'Status invoice belum pasti. Simpan nomor '.$donation->order_id.' dan periksa bersama pengelola sebelum membuat donasi lagi.'], 502);
        }

        $donation->forceFill([
            'gateway_transaction_id' => $inv['id'],
            'invoice_url'            => $inv['invoice_url'],
            'expires_at'             => !empty($inv['expiry_date'])
                ? \Illuminate\Support\Carbon::parse($inv['expiry_date'])->setTimezone(config('app.timezone'))
                : null,
        ])->save();

        return response()->json([
            'donation_id' => $donation->id,
            'order_id'    => $donation->order_id,
            'invoice_url' => $inv['invoice_url'],
        ], 201);
    }

    /** Donasi bahan pangan: dicatat, menunggu verifikasi admin. */
    public function storeGoods(Request $request)
    {
        $data = $request->validate([
            'items'            => ['required', 'array', 'min:1', 'max:20'],
            'items.*.item'     => ['required', 'string', 'max:30'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01', 'max:100000'],
            'items.*.unit'     => ['required', 'string', 'max:10'],
        ], [
            'items.required' => 'Tambahkan minimal satu bahan pangan.',
        ]);

        $this->assertDonor($request);

        $donation = DB::transaction(function () use ($request, $data) {
            $donation = new Donation();
            $donation->forceFill([
                'donor_id' => $request->user()->id,
                'type'     => 'goods',
                'amount'   => null,
                'status'   => 'pending_review',
                'order_id' => 'GDS-' . now()->format('ymd') . '-' . Str::upper(Str::random(8)),
            ])->save();

            DB::table('donation_items')->insert(array_map(fn ($i) => [
                'donation_id' => $donation->id,
                'item'        => trim($i['item']),
                'quantity'    => $i['quantity'],
                'unit'        => trim($i['unit']),
            ], $data['items']));

            return $donation;
        });

        return response()->json([
            'donation_id' => $donation->id,
            'order_id'    => $donation->order_id,
            'status'      => $donation->status,
        ], 201);
    }

    /** Status satu donasi (polling / lanjut bayar). */
    public function show(Request $request, Donation $donation, XenditService $xendit)
    {
        abort_unless($donation->donor_id === $request->user()->id, 404);

        $xendit->refreshInvoice($donation);
        $displayStatus = DonationInvoice::displayStatus($donation);
        return response()->json([
            'status'      => $donation->status,
            'display_status' => $displayStatus,
            'amount'      => (float) $donation->amount,
            'invoice_url' => $displayStatus === 'awaiting_payment' ? DonationInvoice::trustedUrl($donation->invoice_url) : null,
        ]);
    }

    /** Riwayat donasi (uang + bahan pangan). */
    public function index(Request $request, XenditService $xendit)
    {
        $this->assertDonor($request);

        // Recover a missed callback even when the donor reopens history after closing checkout.
        $pending = $this->mine($request)->where('status', 'awaiting_payment')->where('gateway', 'xendit')
            ->whereNotNull('order_id')->where('created_at', '>=', now()->subDays(2))->latest('id')->first();
        if ($pending) {
            $xendit->refreshInvoice($pending);
        }

        $rows = $this->mine($request)
            ->latest('created_at')
            ->limit(max(1, min($request->integer('limit', 50), 100)))
            ->get(['id', 'type', 'order_id', 'amount', 'status', 'gateway', 'expires_at', 'payment_method', 'paid_at', 'created_at']);

        $items = DB::table('donation_items')
            ->whereIn('donation_id', $rows->pluck('id'))
            ->orderBy('id')
            ->get(['donation_id', 'item', 'quantity', 'unit'])
            ->groupBy('donation_id');

        return response()->json(['data' => $rows->map(fn ($d) => [
            'id'             => $d->id,
            'type'           => $d->type,
            'order_id'       => $d->order_id,
            'amount'         => (float) $d->amount,
            'status'         => $d->status,
            'display_status' => DonationInvoice::displayStatus($d),
            'payment_method' => \App\Support\ServiceLabel::display($d->payment_method),
            'paid_at'        => $d->paid_at,
            'created_at'     => $d->created_at,
            'items'          => ($items[$d->id] ?? collect())->map(fn ($i) => [
                'item' => $i->item, 'quantity' => (float) $i->quantity, 'unit' => $i->unit,
            ])->values(),
        ])]);
    }

    /** Angka ringkasan untuk halaman donatur. */
    public function summary(Request $request)
    {
        $this->assertDonor($request);
        $uid = $request->user()->id;

        $confirmed = fn () => $this->mine($request)->where('status', 'confirmed');
        $now = now();
        $open = fn () => $this->mine($request)->where('type', 'money')->where('status', 'awaiting_payment')
            ->where(fn ($q) => $q->whereNull('gateway')->orWhere('gateway', '!=', 'xendit')
                ->orWhereNull('expires_at')->orWhere('expires_at', '>', $now));

        $goods = DB::table('donation_items as di')
            ->join('donations as dn', 'dn.id', '=', 'di.donation_id')
            ->where('dn.donor_id', $uid)->where('dn.status', 'confirmed')
            ->groupBy('di.item', 'di.unit')->orderBy('di.item')
            ->get(['di.item', 'di.unit', DB::raw('SUM(di.quantity) AS qty')])
            ->map(fn ($g) => ['item' => $g->item, 'unit' => $g->unit, 'qty' => (float) $g->qty])
            ->values();

        return response()->json([
            'confirmed_total' => (float) $confirmed()->where('type', 'money')->sum('amount'),
            'confirmed_count' => $confirmed()->count(),
            'pending_total'   => (float) $open()->sum('amount'),
            'pending_count'   => $open()->count(),
            'goods'           => $goods,
        ]);
    }

    private function assertDonor(Request $request): void
    {
        abort_unless($request->user()->isDonor(), 403, 'Pilih role Donatur dengan pendaftaran yang sudah disetujui.');
    }

    /** Uang: hanya yang invoice-nya terbentuk. Bahan pangan: semua. */
    private function mine(Request $request)
    {
        return Donation::where('donor_id', $request->user()->id)
            ->where(function ($q) {
                $q->where('type', 'goods')
                  ->orWhere(fn ($m) => $m->where('type', 'money')->whereNotNull('gateway_transaction_id'));
            });
    }
}
