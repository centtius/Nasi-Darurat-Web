<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Distribution;
use Illuminate\Support\Facades\Storage;

class DistributionProofController extends Controller
{
    public function __invoke(Distribution $distribution)
    {
        $path = $distribution->operator_proof_path;
        abort_unless(is_string($path) && str_starts_with($path, 'distribution-proofs/'.$distribution->id.'/')
            && ! str_contains($path, '..') && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
