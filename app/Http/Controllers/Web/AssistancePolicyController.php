<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AssistancePolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class AssistancePolicyController extends Controller
{
    private const POLICY_ID = 1;

    public function edit(): View
    {
        $policy = $this->policy();

        return view('admin.assistance_policy.edit', compact('policy'));
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'monthly_request_limit' => ['required', 'integer', 'min:1', 'max:100'],
            // decimal(14,2): batas atas 999.999.999.999,99
            'max_request_cost' => ['required', 'numeric', 'min:1', 'max:999999999999.99', 'decimal:0,2'],
        ], [
            'monthly_request_limit.min' => 'Batas permintaan per bulan minimal 1.',
            'monthly_request_limit.max' => 'Batas permintaan per bulan maksimal 100.',
            'max_request_cost.min' => 'Biaya maksimal permintaan harus lebih dari 0.',
            'max_request_cost.decimal' => 'Biaya maksimal permintaan hanya boleh sampai 2 angka desimal.',
        ]);

        DB::transaction(function () use ($data, $request): void {
    
            $this->policy();
            $policy = AssistancePolicy::query()->lockForUpdate()->findOrFail(self::POLICY_ID);

            $before = $policy->only(['monthly_request_limit', 'max_request_cost']);

            $policy->forceFill([
                'monthly_request_limit' => $data['monthly_request_limit'],
                'max_request_cost' => $data['max_request_cost'],
                'updated_by' => $request->user()->id,
            ])->save();

            // Perubahan aturan memengaruhi seluruh pengguna, jadi dicatat.
            Log::info('assistance_policy_updated', [
                'staff_user_id' => $request->user()->id,
                'before' => $before,
                'after' => [
                    'monthly_request_limit' => (int) $data['monthly_request_limit'],
                    'max_request_cost' => $data['max_request_cost'],
                ],
                'ip' => $request->ip(),
            ]);
        });

        return redirect()
            ->route('admin.assistance-policy.edit')
            ->with('status', 'Aturan bantuan diperbarui. Berlaku untuk permintaan berikutnya.');
    }

    private function policy(): AssistancePolicy
    {
        return AssistancePolicy::query()->firstOrCreate(
            ['id' => self::POLICY_ID],
            ['monthly_request_limit' => 3, 'max_request_cost' => 30000]
        );
    }
}