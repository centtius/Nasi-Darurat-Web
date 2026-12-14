<?php

namespace App\Http\Controllers\Api;

use App\Support\PublishedReport;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class PublishedReportController
{
    public function __invoke(Request $request)
    {
        abort_unless($request->user()->isDonor(), 403);

        $reports = DB::table('published_reports')->latest('id')
            ->limit($request->boolean('latest') ? 1 : 12)->pluck('payload');

        return response()->json(['data' => $reports->map(fn ($json) => PublishedReport::decode($json))
            ->filter()->values()->map(function ($report) {
            // Filter old snapshots too. Free text, transaction references and receipts stay internal.
            $summary = Arr::only($report['summary'], [
                'income', 'expense', 'operational', 'total_expense', 'remaining',
                'available_for_assistance', 'operational_reserve', 'friday_reserve',
                'friday_spent', 'staples_reserved',
            ]);
            $summary['expense_breakdown'] = array_map(
                fn ($row) => Arr::only($row, ['label', 'paid', 'reserved']),
                array_values(array_filter((array) ($report['summary']['expense_breakdown'] ?? []), 'is_array')),
            );

            return [
                'schema_version' => $report['schema_version'] ?? 1,
                'period' => Arr::only($report['period'], ['from', 'until']),
                'summary' => $summary,
                'trend' => array_map(fn ($row) => Arr::only($row, ['label', 'income']),
                    array_values(array_filter((array) ($report['trend'] ?? []), 'is_array'))),
            ];
        })])->header('Cache-Control', 'private, no-store');
    }
}
