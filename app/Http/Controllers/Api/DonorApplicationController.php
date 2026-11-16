<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DonorApplication;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DonorApplicationController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $request->validate(['donor_terms_accepted'=>['required','accepted']], [
            'donor_terms_accepted.required'=>'Setujui Syarat dan Ketentuan Donatur terlebih dahulu.',
            'donor_terms_accepted.accepted'=>'Setujui Syarat dan Ketentuan Donatur terlebih dahulu.',
        ]);
        $application = DB::transaction(function () use ($request): DonorApplication {
            User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            abort_if(DonorApplication::where('user_id', $request->user()->id)->whereIn('status', ['pending','approved'])->exists(), 409, 'Pendaftaran Donatur sudah ada.');
            return DonorApplication::forceCreate(['user_id'=>$request->user()->id, 'status'=>'pending', 'submitted_at'=>now()]);
        });
        return response()->json($application, 201);
    }
    public function review(Request $request, DonorApplication $application): JsonResponse
    {
        abort_unless($request->user()->staff_role === 'operator', 403, 'Hanya Operator dapat memeriksa pendaftaran Donatur.');
        $data = $request->validate(['decision'=>['required',Rule::in(['approved','rejected'])], 'review_note'=>['nullable','string','required_if:decision,rejected']]);
        $application = DB::transaction(function () use ($request, $application, $data): DonorApplication {
            $locked = DonorApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();
            abort_if($locked->status !== 'pending', 409, 'Pendaftaran sudah diperiksa.');
            abort_if($locked->user_id === $request->user()->id, 403, 'Tidak dapat memeriksa pendaftaran sendiri.');
            $locked->forceFill(['status'=>$data['decision'], 'reviewed_by'=>$request->user()->id, 'reviewed_at'=>now(), 'review_note'=>$data['review_note'] ?? null])->save();
            return $locked;
        });
        return response()->json($application);
    }
}
