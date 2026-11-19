<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AssistanceRequest;
use App\Models\ChatMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatMessageController extends Controller
{
    /**
     * Chat per pengajuan bantuan: hanya pemilik pengajuan dan Operator yang boleh ikut.
     *
     * Parameter query:
     *  - limit      : 1-100 (default 50)
     *  - after_id   : ambil pesan baru setelah id ini (untuk polling), urut lama -> baru
     *  - before_id  : ambil pesan lebih lama dari id ini (untuk scroll ke atas)
     * Tanpa after_id/before_id: mengembalikan pesan terbaru.
     */
    public function index(Request $request, AssistanceRequest $assistanceRequest): JsonResponse
    {
        $this->authorizeParticipant($request, $assistanceRequest);

        $params = $request->validate([
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
            'after_id' => ['nullable', 'integer', 'min:1'],
            'before_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $limit = (int) ($params['limit'] ?? 50);

        $query = ChatMessage::query()
            ->where('request_id', $assistanceRequest->id)
            ->with(['sender:id,staff_role', 'sender.profile:user_id,full_name']);

        if (isset($params['after_id'])) {
            $messages = $query->where('id', '>', $params['after_id'])
                ->orderBy('id')
                ->limit($limit)
                ->get();
        } else {
            if (isset($params['before_id'])) {
                $query->where('id', '<', $params['before_id']);
            }

            $messages = $query->orderByDesc('id')->limit($limit)->get()->reverse()->values();
        }

        return response()->json([
            'data' => $messages->map(fn (ChatMessage $m) => $this->transform($m, $request->user()->id)),
        ]);
    }

    public function store(Request $request, AssistanceRequest $assistanceRequest): JsonResponse
    {
        $user = $request->user();

        abort_if($user->account_status !== 'active', 403, 'Akun tidak aktif.');
        $this->authorizeParticipant($request, $assistanceRequest);

        // Asumsi: pengajuan yang sudah dibatalkan tidak menerima pesan baru (riwayat tetap bisa dibaca).
        abort_if($assistanceRequest->status === 'cancelled', 409, 'Pengajuan sudah dibatalkan, chat ditutup.');

        $data = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ], [
            'body.required' => 'Pesan tidak boleh kosong.',
            'body.max' => 'Pesan maksimal 2000 karakter.',
        ]);

        // Constraint DB menolak pesan yang hanya berisi spasi.
        $body = trim($data['body']);
        abort_if($body === '', 422, 'Pesan tidak boleh kosong.');

        $message = \Illuminate\Support\Facades\DB::transaction(function () use ($assistanceRequest, $user, $body) {
        $message = ChatMessage::forceCreate([
            'request_id' => $assistanceRequest->id,
            'sender_id' => $user->id,
            'body' => $body,
        ]);
        app(\App\Support\FirebaseRelay::class)->record($assistanceRequest->user_id, $user->id, 'recipient', 'request-chat:'.$message->id);
        return $message;
        });

        $message->load(['sender:id,staff_role', 'sender.profile:user_id,full_name']);

        return response()->json(['data' => $this->transform($message, $user->id)], 201);
    }

    /**
     * 404 yang sama untuk "tidak ada" dan "bukan pesertanya" agar ID pengajuan tidak bisa ditebak.
     */
    private function authorizeParticipant(Request $request, AssistanceRequest $assistanceRequest): void
    {
        $user = $request->user();

        abort_if($assistanceRequest->deleted_at !== null, 404);

        $isParticipant = $assistanceRequest->user_id === $user->id || $user->staff_role === 'operator';

        abort_unless($isParticipant, 404);
    }

    private function transform(ChatMessage $m, int $viewerId): array
    {
        $isStaff = $m->sender?->staff_role === 'operator';

        return [
            'id' => $m->id,
            'body' => $m->body,
            'sent_at' => $m->created_at,
            'is_mine' => $m->sender_id === $viewerId,
            'sender_role' => $isStaff ? 'operator' : 'user',
            'sender_name' => $m->sender?->profile?->full_name ?? ($isStaff ? 'Operator' : 'Pengguna'),
        ];
    }
}
