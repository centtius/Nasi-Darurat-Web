<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupportMessage extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function payload(): array
    {
        return [
            'id' => (string) $this->id,
            'sender_id' => (string) $this->sender_id,
            'sender_role' => $this->sender_id == $this->user_id ? 'user' : 'admin',
            'content' => $this->body,
            'attachment' => \App\Support\ChatAttachment::payload($this),
            'channel' => $this->channel,
            'created_at' => $this->created_at->toIso8601String(),
            'status' => $this->read_at ? 'read' : 'sent',
        ];
    }
}
