<?php

namespace App\Http\Controllers\Web;

use App\Support\PublishedReport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ReportProofController
{
    public function __invoke(int $report, int $item)
    {
        $payload = DB::table('published_reports')->where('id', $report)->value('payload');
        abort_unless($payload, 404);
        $row = PublishedReport::decode($payload)['cost_items'][$item] ?? [];
        abort_unless(is_string($row['proof_path'] ?? null), 404);

        return self::file($row['proof_path'] ?? null);
    }

    public static function file(?string $path)
    {
        abort_unless($path && str_starts_with($path, 'report-proofs/') && ! str_contains($path, '..') && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
