<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Donation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DonationController extends Controller
{
    private const STATUSES = ['awaiting_payment', 'pending_review', 'confirmed', 'rejected'];

    public function index(Request $request): View
    {
        $status = $request->query('status', 'pending_review');

        $donations = Donation::query()
            ->with(['donor', 'paymentDestination', 'reviewer'])
            ->when(
                in_array($status, self::STATUSES, true),
                fn ($q) => $q->where('status', $status)
            )
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.donations.index', compact('donations', 'status'));
    }

    public function show(Donation $donation): View
    {
        $donation->load(['donor', 'paymentDestination', 'reviewer']);

        return view('admin.donations.show', compact('donation'));
    }

    /**
     * Bukti pembayaran disajikan lewat route terautentikasi (file privat).
     */
    public function proof(Donation $donation)
    {
        abort_if(! $donation->payment_proof_path, 404);

        $disk = Storage::disk('local'); // sesuaikan dengan disk penyimpanan bukti

        abort_unless($disk->exists($donation->payment_proof_path), 404);

        return $disk->response($donation->payment_proof_path);
    }

    /**
     * Konfirmasi atau tolak bukti pembayaran.
     * Constraint DB: confirmed/rejected wajib punya reviewed_by & reviewed_at.
     */
    public function review(Request $request, Donation $donation): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:confirmed,rejected'],
            'review_note' => ['nullable', 'string', 'max:2000', 'required_if:decision,rejected'],
        ]);

        DB::transaction(function () use ($donation, $data, $request): void {
            $locked = Donation::query()->lockForUpdate()->findOrFail($donation->id);

            if ($locked->status !== 'pending_review') {
                throw ValidationException::withMessages([
                    'decision' => 'Donasi ini tidak sedang menunggu review.',
                ]);
            }

            $locked->update([
                'status' => $data['decision'],
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_note' => $data['review_note'] ?? null,
            ]);
        });

        return redirect()
            ->route('admin.donations.show', $donation)
            ->with('status', 'Donasi berhasil direview.');
    }
}