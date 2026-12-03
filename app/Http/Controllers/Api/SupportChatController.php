<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SupportMessage;
use App\Support\SupportInbox;
use Illuminate\Http\Request;

class SupportChatController extends Controller
{
    public function index(Request $request, SupportInbox $inbox, string $channel)
    {
        return $this->history($request, $inbox, $request->user()->id, $channel);
    }

    public function store(Request $request, SupportInbox $inbox, string $channel)
    {
        abort_if($request->user()->staff_role !== null, 403);
        return $this->send($request, $inbox, $request->user()->id, $channel);
    }

    public function markRead(Request $request, SupportInbox $inbox, string $channel)
    {
        return $this->read($request, $inbox, $request->user()->id, $channel);
    }

    public function threads(Request $request, SupportInbox $inbox)
    {
        return ['data' => $inbox->threads($request->user(), (string) $request->query('q', ''))];
    }

    public function staffIndex(Request $request, SupportInbox $inbox, int $owner, string $channel)
    {
        $inbox->staff($request->user());
        return $this->history($request, $inbox, $owner, $channel);
    }

    public function staffStore(Request $request, SupportInbox $inbox, int $owner, string $channel)
    {
        $inbox->staff($request->user());
        return $this->send($request, $inbox, $owner, $channel);
    }

    public function staffRead(Request $request, SupportInbox $inbox, int $owner, string $channel)
    {
        $inbox->staff($request->user());
        return $this->read($request, $inbox, $owner, $channel);
    }

    private function history(Request $request, SupportInbox $inbox, int $owner, string $channel): array
    {
        $data = $request->validate(['before_id' => ['nullable', 'integer', 'min:1']]);
        return ['data' => $inbox->messages($owner, $channel, $data['before_id'] ?? null)->map->payload()];
    }

    private function send(Request $request, SupportInbox $inbox, int $owner, string $channel)
    {
        $data = $request->validate(['body' => ['nullable', 'required_without:attachment', 'string', 'max:2000'], 'attachment' => ['nullable', ...\App\Support\ChatAttachment::rules()], 'client_id' => ['nullable', 'uuid']]);
        return response()->json(['data' => $inbox->send($request->user(), $owner, $channel, $data['body'] ?? '', $data['client_id'] ?? null, $request->file('attachment'))->payload()], 201);
    }

    private function read(Request $request, SupportInbox $inbox, int $owner, string $channel): array
    {
        $data = $request->validate(['ids' => ['required', 'array', 'max:100'], 'ids.*' => ['integer', 'min:1']]);
        $inbox->read($request->user(), $owner, $channel, $data['ids']);
        return ['status' => 'ok'];
    }

    public function notifications(Request $request)
    {
        $data = $request->validate(['channel' => ['required', 'in:recipient,donor']]);
        $query = SupportMessage::where('user_id', $request->user()->id)->where('channel', $data['channel'])
            ->whereColumn('sender_id', '<>', 'user_id');
        return [
            'unread_count' => (clone $query)->whereNull('read_at')->count(),
            'data' => $query->when($request->boolean('unread_only'), fn ($q) => $q->whereNull('read_at'))
                ->orderByDesc('id')->limit(100)->get()->map(fn ($m) => [
                'id' => (string) $m->id, 'title' => 'Pesan baru dari Super Admin', 'body' => $m->body,
                'channel' => $m->channel, 'read' => $m->read_at !== null,
                'created_at' => $m->created_at->toIso8601String(),
            ]),
        ];
    }
}
