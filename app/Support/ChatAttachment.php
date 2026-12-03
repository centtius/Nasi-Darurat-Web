<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\URL;

class ChatAttachment
{
    public static function rules(): array
    {
        return ['file', 'mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx,ppt,pptx,txt,csv,zip', 'max:10240'];
    }

    public static function store(UploadedFile $file): array
    {
        validator(['attachment' => $file], ['attachment' => self::rules()])->validate();
        $name = basename(str_replace('\\', '/', $file->getClientOriginalName()));
        $name = mb_substr(preg_replace('/[\x00-\x1F\x7F]/u', '', $name), 0, 200);

        return [
            'attachment_path' => $file->store('support-attachments', 'local'),
            'attachment_name' => $name ?: 'Lampiran',
            'attachment_mime' => $file->getMimeType(),
            'attachment_size' => $file->getSize(),
            'attachment_hash' => hash_file('sha256', $file->getRealPath()),
        ];
    }

    public static function payload($message): ?array
    {
        if (! $message->attachment_path) {
            return null;
        }

        return [
            'name' => $message->attachment_name,
            'mime' => $message->attachment_mime,
            'size' => (int) $message->attachment_size,
            // A short-lived capability, issued only through the participant's chat history.
            'url' => URL::temporarySignedRoute('chat.attachment', now()->addMinutes(10), ['message' => $message->id]),
        ];
    }
}
