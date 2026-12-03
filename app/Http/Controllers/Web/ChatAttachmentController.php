<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\SupportMessage;
use Illuminate\Support\Facades\Storage;

class ChatAttachmentController extends Controller
{
    public function __invoke(SupportMessage $message)
    {
        $path = $message->attachment_path;
        abort_unless($path && str_starts_with($path, 'support-attachments/'), 404);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);
        $image = in_array($message->attachment_mime, ['image/jpeg', 'image/png', 'image/webp'], true);

        return $disk->response($path, $message->attachment_name, [
            'Content-Type' => $message->attachment_mime ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ], $image ? 'inline' : 'attachment');
    }
}
