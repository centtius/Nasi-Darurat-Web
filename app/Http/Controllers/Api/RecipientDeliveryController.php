<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AssistanceRequest;
use App\Services\Biteship;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class RecipientDeliveryController extends Controller
{
    private function owner(Request $request, AssistanceRequest $assistance): void
    {
        abort_unless($request->user()->staff_role === null && $request->user()->app_role === 'recipient', 403);
        abort_unless($assistance->deleted_at === null && $assistance->user_id === $request->user()->id, 404);
    }

    public function tracking(Request $request, AssistanceRequest $assistance, Biteship $api)
    {
        $this->owner($request, $assistance);
        $delivery = DB::table('deliveries as d')->join('distributions as s', 's.id', '=', 'd.distribution_id')
            ->where('s.request_id', $assistance->id)->whereNotNull('d.biteship_order_id')->select('d.*')->first();
        return ['data' => $delivery ? $api->tracking($delivery) : null];
    }

    public function receipt(Request $request, AssistanceRequest $assistance)
    {
        $this->owner($request, $assistance);
        $receipt = DB::table('receipt_submissions as p')->join('distributions as d', 'd.id', '=', 'p.distribution_id')
            ->where('d.request_id', $assistance->id)->latest('p.id')->first(['p.status', 'p.review_note']);
        return ['data' => $receipt];
    }

    public function upload(Request $request, AssistanceRequest $assistance)
    {
        $this->owner($request, $assistance);
        $request->validate(['photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120']]);
        $path = null;
        try {
            DB::transaction(function () use ($request, $assistance, &$path) {
                $d = DB::table('distributions')->where('request_id', $assistance->id)->lockForUpdate()->first();
                abort_unless($d && $d->disbursed_at && ! $d->stopped_at, 409, 'Bantuan belum disalurkan.');
                abort_if(DB::table('receipt_submissions')->where('distribution_id', $d->id)
                    ->whereIn('status', ['pending', 'accepted'])->exists(), 409, 'Bukti sudah dikirim.');
                $path = $request->file('photo')->store('receipts/'.$d->id, 'local');
                abort_unless($path, 503, 'Foto belum tersimpan.');
                DB::table('receipt_submissions')->insert(['distribution_id' => $d->id, 'submitted_by' => $request->user()->id,
                    'proof_path' => $path, 'submitted_at' => now(), 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
            });
        } catch (\Throwable $e) {
            if ($path) Storage::disk('local')->delete($path);
            throw $e;
        }
        return response()->json(['data' => ['status' => 'pending']], 201);
    }
}
