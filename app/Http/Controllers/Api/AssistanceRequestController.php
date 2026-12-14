<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AssistancePolicy;
use App\Models\AssistanceRequest;
use App\Services\AssistanceQuota;
use App\Support\QuotaReviewAlerts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AssistanceRequestController extends Controller
{
    private const STATUSES = ['pending', 'approved', 'rejected', 'processing', 'dispatched', 'completed', 'cancelled'];

    public function index(Request $request): JsonResponse
    {
        $this->assertRecipient($request);
        $request->validate(['status' => ['nullable', Rule::in(self::STATUSES)]]);

        $query = AssistanceRequest::active()
            ->with('currentReview')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->orderByDesc('created_at');

        $query->where('user_id', $request->user()->id);

        return response()->json($query->paginate(20));
    }

    public function store(Request $request): JsonResponse
    {
        abort_if($request->user()->account_status !== 'active', 403, 'Akun tidak aktif.');
        $this->assertRecipient($request);

        $isMoney = $request->input('assistance_type') === 'money';
        $max = $isMoney ? AssistancePolicy::maxCostFor('money', AssistancePolicy::find(1)) : 0;

        $data = $request->validate([
            'assistance_type' => ['required', Rule::in(['money', 'food', 'staples'])],
            'aid_category' => ['nullable', Rule::in(match ($request->input('assistance_type')) {
                'staples' => ['staples'], 'money' => ['food_funds', 'medicine'], default => ['food_funds'],
            })],
            'need_description' => ['required', 'string', 'max:2000'],
            'reason' => ['required', 'string', 'max:2000'],
            'recipient_name' => ['required', 'string', 'max:150'],
            'contact_phone' => ['required', 'string', 'max:30'],
            'fulfillment_method' => ['required', Rule::in($isMoney ? ['transfer'] : ['ranger', 'external_delivery'])],
            'requested_provider' => ['nullable', 'string', 'max:100', 'required_if:fulfillment_method,external_delivery'],

            // uang
            'requested_amount' => [Rule::requiredIf($isMoney), 'nullable', 'numeric', 'gt:0', 'max:'.$max, 'prohibited_unless:assistance_type,money'],
            'recipient_payment_channel' => [Rule::requiredIf($isMoney), 'nullable', Rule::in(['bank_transfer', 'e_wallet'])],
            'recipient_payment_provider' => [Rule::requiredIf($isMoney), 'nullable', 'string', 'max:100'],
            'recipient_account_number' => [Rule::requiredIf($isMoney), 'nullable', 'string', 'max:100'],
            'recipient_account_name' => [Rule::requiredIf($isMoney), 'nullable', 'string', 'max:150'],

            // barang
            'delivery_address' => [Rule::requiredIf(! $isMoney), 'nullable', 'string', 'max:1000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
        ], [
            'fulfillment_method.in' => $isMoney
                ? 'Bantuan uang hanya dapat dikirim lewat transfer.'
                : 'Bantuan makanan/sembako hanya dapat lewat ranger atau pengiriman eksternal.',
            'requested_amount.prohibited_unless' => 'Nominal hanya untuk bantuan uang.',
            'requested_amount.max' => 'Dana makan atau obat maksimal Rp'.number_format($max, 0, ',', '.').' per pengajuan.',
            'requested_provider.required_if' => 'Penyedia pengiriman wajib diisi untuk pengiriman eksternal.',
        ]);

        $assistance = DB::transaction(function () use ($request, $data, $isMoney) {
            DB::table('users')->where('id', $request->user()->id)->lockForUpdate()->firstOrFail();
            if ($data['assistance_type'] === 'staples'
                && app(AssistanceQuota::class)->staplesInUse((int) $request->user()->id) >= AssistancePolicy::STAPLES_LIMIT) {
                throw ValidationException::withMessages([
                    'assistance_type' => 'Kuota Sembako bulan ini sudah penuh (maksimal '.AssistancePolicy::STAPLES_LIMIT.' kali). Cek riwayat pengajuanmu.',
                ]);
            }
            $assistance = AssistanceRequest::forceCreate([
                'user_id' => $request->user()->id,
                'assistance_type' => $data['assistance_type'],
                'aid_category' => $data['aid_category'] ?? null,
                'need_description' => $data['need_description'],
                'reason' => $data['reason'],
                'recipient_name' => $data['recipient_name'],
                'contact_phone' => $data['contact_phone'],
                'fulfillment_method' => $data['fulfillment_method'],
                'requested_provider' => $data['fulfillment_method'] === 'external_delivery' ? $data['requested_provider'] : null,
                'requested_amount' => $isMoney ? $data['requested_amount'] : null,
                'recipient_payment_channel' => $isMoney ? $data['recipient_payment_channel'] : null,
                'recipient_payment_provider' => $isMoney ? $data['recipient_payment_provider'] : null,
                'recipient_account_number' => $isMoney ? $data['recipient_account_number'] : null,
                'recipient_account_name' => $isMoney ? $data['recipient_account_name'] : null,
                'delivery_address' => $isMoney ? null : $data['delivery_address'],
                'latitude' => $isMoney ? null : ($data['latitude'] ?? null),
                'longitude' => $isMoney ? null : ($data['longitude'] ?? null),
                'status' => 'pending',
            ]);

            app(QuotaReviewAlerts::class)->syncForUser((int) $assistance->user_id);

            return $assistance;
        });

        return response()->json($assistance->refresh(), 201);
    }

    public function show(Request $request, AssistanceRequest $assistanceRequest): JsonResponse
    {
        $this->authorizeView($request, $assistanceRequest);

        return response()->json($assistanceRequest->load('currentReview'));
    }

    public function cancel(Request $request, AssistanceRequest $assistanceRequest): JsonResponse
    {
        abort_if($request->user()->account_status !== 'active', 403, 'Akun tidak aktif.');
        $this->assertRecipient($request);
        abort_unless($assistanceRequest->user_id === $request->user()->id, 403, 'Hanya pemilik pengajuan yang dapat membatalkan.');

        $data = $request->validate(['cancellation_reason' => ['required', 'string', 'max:1000']]);

        $result = DB::transaction(function () use ($assistanceRequest, $data): AssistanceRequest {
            $locked = AssistanceRequest::active()->whereKey($assistanceRequest->id)->lockForUpdate()->firstOrFail();

            abort_unless(in_array($locked->status, ['pending', 'approved'], true), 409, 'Pengajuan yang sudah diproses tidak dapat dibatalkan.');

            $locked->forceFill([
                'status_before_cancellation' => $locked->status,
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancellation_reason' => $data['cancellation_reason'],
            ])->save();

            return $locked;
        });

        return response()->json($result);
    }

    private function authorizeView(Request $request, AssistanceRequest $assistanceRequest): void
    {
        abort_if($assistanceRequest->deleted_at !== null, 404);

        $this->assertRecipient($request);
        abort_unless($assistanceRequest->user_id === $request->user()->id, 403, 'Tidak berhak melihat pengajuan ini.');
    }

    private function assertRecipient(Request $request): void
    {
        abort_unless(
            $request->user()->staff_role === null && $request->user()->app_role === 'recipient',
            403,
            'Fitur ini hanya tersedia untuk role Penerima.'
        );
    }
}
