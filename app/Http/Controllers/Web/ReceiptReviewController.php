<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Distribution;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ReceiptReviewController extends Controller
{
    public function show(Distribution $distribution)
    {
        return redirect(\App\Filament\Pages\ReceiptReview::getUrl(['distribution' => $distribution->id]));
    }

    public function photo(int $receipt)
    {
        $path = DB::table('receipt_submissions')->where('id', $receipt)->value('proof_path');
        abort_unless($path && Storage::disk('local')->exists($path), 404);
        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function review(Request $request, Distribution $distribution, int $receipt)
    {
        $data = $request->validate(['decision' => 'required|in:accepted,needs_revision',
            'note' => 'nullable|required_if:decision,needs_revision|string|max:1000'], [
                'note.required_if' => 'Tuliskan bagian foto yang perlu diperbaiki.',
                'note.max' => 'Catatan maksimal 1.000 karakter.',
            ]);
        $changed = DB::table('receipt_submissions')->where('id', $receipt)->where('distribution_id', $distribution->id)->where('status','pending')
            ->update(['status' => $data['decision'], 'review_note' => $data['note'] ?? null, 'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(), 'updated_at' => now()]);
        abort_unless($changed, 409, 'Bukti sudah diperiksa atau tidak tersedia.');
        return redirect(\App\Filament\Pages\ReceiptReview::getUrl(['distribution' => $distribution->id]));
    }
}
