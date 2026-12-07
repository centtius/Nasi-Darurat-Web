<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

class PublishedReportController
{
    public function __invoke(Request $request)
    {
        abort_unless($request->user()->isDonor(), 403);

        return ['data' => DB::table('published_reports')->latest('id')->limit(12)->get(['id', 'payload'])->map(function ($report) {
            $payload = json_decode($report->payload, true);
            foreach ($payload['cost_items'] ?? [] as $index => $item) {
                $item['proof_url'] = empty($item['proof_path']) ? null : URL::temporarySignedRoute('report.proof', now()->addMinutes(10), ['report' => $report->id, 'item' => $index]);
                unset($item['proof_path']);
                $payload['cost_items'][$index] = $item;
            }

            return $payload;
        })];
    }
}
