<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\XenditService;
use Illuminate\Http\Request;

class XenditWebhookController extends Controller
{
    public function handle(Request $request, XenditService $xendit)
    {
        $expected = (string) config('services.xendit.webhook_token');
        $given = (string) $request->header('x-callback-token');

        if ($expected === '' || ! hash_equals($expected, $given)) {
            abort(401);
        }

        $xendit->applyInvoice($request->json()->all());

        return response()->json(['ok' => true]);
    }
}
