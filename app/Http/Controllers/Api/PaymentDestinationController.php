<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PaymentDestination;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

class PaymentDestinationController extends Controller
{
    /**
     * Daftar tujuan pembayaran aktif untuk donatur.
     * Opsional: ?channel=bank_transfer|qris|e_wallet
     */
    public function index(Request $request): JsonResponse
    {
        $this->assertDonor($request);
        $channel = request()->query('channel');

        $destinations = PaymentDestination::query()
            ->where('is_active', true)
            ->when(
                in_array($channel, ['bank_transfer', 'qris', 'e_wallet'], true),
                fn ($q) => $q->where('channel', $channel)
            )
            ->orderBy('channel')
            ->orderBy('provider_name')
            ->get()
            ->map(fn (PaymentDestination $d) => $this->transform($d));

        return response()->json(['data' => $destinations]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $this->assertDonor($request);
        $destination = PaymentDestination::query()
            ->where('is_active', true)
            ->findOrFail($id);

        return response()->json(['data' => $this->transform($destination)]);
    }

    private function assertDonor(Request $request): void
    {
        abort_unless($request->user()->isDonor(), 403, 'Fitur ini hanya tersedia untuk role Donatur yang disetujui.');
    }

    private function transform(PaymentDestination $d): array
    {
        return [
            'id' => $d->id,
            'channel' => $d->channel,
            'provider_name' => \App\Support\ServiceLabel::display($d->provider_name, 'Pembayaran online'),
            'account_name' => $d->account_name,
            'account_number' => $d->account_number,
            // Sesuaikan disk dengan tempat QR disimpan.
            'qr_image_url' => $d->qr_image_path
                ? Storage::disk('public')->url($d->qr_image_path)
                : null,
        ];
    }
}
