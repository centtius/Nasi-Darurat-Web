<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/** Details explain existing disbursements; only standalone operational entries add expenses. */
class ReportCosts
{
    public const LABELS = ['assistance' => 'Bantuan', 'shipping' => 'Kurir / pengiriman', 'transfer' => 'Biaya transfer', 'operational' => 'Operasional terdahulu', 'jumat_berkah' => 'Jumat Berkah'];

    public function voidOperational(int $id): void
    {
        $user = auth()->user();
        abort_unless($user && $user->staff_role === 'super_admin' && $user->account_status === 'active' && ! $user->trashed(), 403);
        DB::transaction(function () use ($id, $user) {
            $item = DB::table('report_cost_items')->where('id', $id)->whereNull('distribution_id')->whereIn('category', ['operational', 'jumat_berkah'])->whereNull('voided_at')->lockForUpdate()->first();
            abort_unless($item, 404);
            DB::table('report_cost_items')->where('id', $id)->update(['voided_at' => now(), 'voided_by' => $user->id, 'updated_at' => now()]);
        });
    }

    public function record(array $data, bool $operational): ?string
    {
        $user = auth()->user();
        abort_unless($user && $user->staff_role === 'super_admin' && $user->account_status === 'active' && ! $user->trashed(), 403);
        $data = validator($data, [
            'distribution_id' => [$operational ? 'nullable' : 'required', 'integer'],
            'spent_date' => [$operational ? 'required' : 'nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:'.CarbonImmutable::now(ReportData::TZ)->toDateString()],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.category' => ['required', 'in:'.($operational ? 'jumat_berkah' : 'assistance,shipping,transfer')],
            'items.*.description' => ['required', 'string', 'max:200'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.unit' => ['required', 'string', 'max:30'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0.01', 'max:1000000000', 'decimal:0,2'],
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
        ])->validate();
        $proof = $data['proof'] ?? null;
        $path = null;
        try {
            DB::transaction(function () use ($data, $operational, $user, $proof, &$path) {
                $distribution = $operational ? null : DB::table('distributions')->where('id', $data['distribution_id'])->lockForUpdate()->first();
                if (! $operational && (! $distribution || ! $distribution->disbursed_at)) {
                    throw ValidationException::withMessages(['distribution_id' => 'Pilih penyaluran yang sudah dicairkan.']);
                }
                $rows = [];
                $totals = ['assistance' => 0, 'shipping' => 0, 'transfer' => 0];
                foreach ($data['items'] as $item) {
                    $cents = (int) round((float) $item['unit_price'] * 100);
                    $amount = $cents * (int) $item['quantity'];
                    if ($amount > 9999999999999) {
                        throw ValidationException::withMessages(['items' => 'Total rincian terlalu besar.']);
                    }
                    $totals[$item['category']] = ($totals[$item['category']] ?? 0) + $amount;
                    $rows[] = [
                        'distribution_id' => $distribution?->id, 'category' => $item['category'],
                        'description' => trim($item['description']), 'quantity' => (int) $item['quantity'],
                        'unit' => trim($item['unit']), 'unit_price' => $cents / 100, 'amount' => $amount / 100,
                        'spent_at' => $distribution?->disbursed_at ?? CarbonImmutable::parse($data['spent_date'], ReportData::TZ)->startOfDay()->utc(),
                        'recorded_by' => $user->id, 'created_at' => now(), 'updated_at' => now(),
                    ];
                }
                if ($distribution) {
                    foreach (['assistance' => 'assistance_amount', 'shipping' => 'shipping_fee', 'transfer' => 'transfer_fee'] as $category => $column) {
                        if ($totals[$category] !== (int) round((float) $distribution->$column * 100)) {
                            throw ValidationException::withMessages(['items' => self::LABELS[$category].' harus berjumlah '.ReportData::rp($distribution->$column).', sesuai biaya penyaluran tercatat.']);
                        }
                    }
                }
                if ($proof instanceof UploadedFile) {
                    $path = $proof->store('report-proofs', 'local');
                }
                foreach ($rows as &$row) {
                    $row['proof_path'] = $path;
                }
                unset($row);
                if ($distribution) {
                    DB::table('report_cost_items')->where('distribution_id', $distribution->id)->delete();
                }
                DB::table('report_cost_items')->insert($rows);
            });
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }

        return $path;
    }
}
