<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DonorApplication;
use App\Services\DonorApplicationReviewService;
use App\Services\IdentityDocumentStorage;
use App\Support\OperationalAlerts;
use Illuminate\Http\Request;

class OperatorDonorController extends Controller
{
    private function guard(Request $request): void
    {
        abort_unless(in_array($request->user()->staff_role, ['operator', 'super_admin'], true)
            && $request->user()->account_status === 'active', 403);
    }

    private function row(DonorApplication $application): array
    {
        $application->loadMissing('user.profile');
        return ['id' => $application->id, 'name' => $application->user?->profile?->full_name ?: $application->user?->email,
            'email' => $application->user?->email, 'phone' => $application->user?->profile?->phone,
            'status' => $application->status, 'submitted_at' => $application->submitted_at?->toIso8601String(),
            'reviewed_at' => $application->reviewed_at?->toIso8601String(), 'review_note' => $application->review_note];
    }

    public function index(Request $request)
    {
        $this->guard($request);
        $data = $request->validate(['page' => 'nullable|integer|min:1', 'q' => 'nullable|string|max:150',
            'status' => 'nullable|in:pending,approved,rejected']);
        $query = DonorApplication::with('user.profile')->whereHas('user');
        if ($request->filled('status')) $query->where('status', $data['status']);
        if ($request->filled('q')) {
            $search = '%'.$data['q'].'%';
            $query->whereHas('user', fn ($q) => $q->where('email', 'like', $search)
                ->orWhereHas('profile', fn ($p) => $p->where('full_name', 'like', $search)->orWhere('phone', 'like', $search)));
        }
        $items = $query->latest('id')->paginate(20);
        return ['data' => $items->getCollection()->map(fn ($item) => $this->row($item)),
            'current_page' => $items->currentPage(), 'last_page' => $items->lastPage()];
    }

    public function show(Request $request, DonorApplication $application)
    {
        $this->guard($request);
        $application->loadMissing('user.identityDocument', 'user.profile');
        abort_unless($application->user, 404);
        $document = $application->user->identityDocument;
        return response()->json(['data' => $this->row($application) + [
            'address' => $application->user->profile?->address,
            'account_status' => $application->user->account_status,
            'nik_masked' => $document?->nik ? OperationalAlerts::maskNik($document->nik) : null,
            'has_identity' => (bool) $document,
        ]])->header('Cache-Control', 'no-store, private');
    }

    public function identity(Request $request, DonorApplication $application, IdentityDocumentStorage $storage)
    {
        $this->guard($request);
        $document = $application->user?->identityDocument;
        abort_unless($document, 404);
        $response = $storage->response($document);
        \Illuminate\Support\Facades\Log::channel(config('logging.identity_audit_channel', config('logging.default')))
            ->info('identity_document_access', ['action' => 'view_file', 'document_id' => $document->id,
                'subject_user_id' => $document->user_id, 'staff_user_id' => $request->user()->id,
                'ip' => $request->ip(), 'user_agent' => substr((string) $request->userAgent(), 0, 200)]);
        return $response;
    }

    public function review(Request $request, DonorApplication $application, DonorApplicationReviewService $service)
    {
        $this->guard($request);
        $data = $request->validate(['decision' => 'required|in:approved,rejected', 'review_note' => 'nullable|string|max:2000']);
        $reviewed = $service->review($application, $request->user(), $data['decision'], $data['review_note'] ?? null);
        return ['data' => $this->row($reviewed), 'message' => 'Pendaftaran Donatur telah ditinjau.'];
    }
}
