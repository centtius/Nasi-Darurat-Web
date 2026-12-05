<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\FirebaseGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class FirebaseController extends Controller
{
    public function session(Request $request, FirebaseGateway $firebase)
    {
        abort_unless($firebase->ready(), 503, 'Layanan Firebase belum dikonfigurasi di server.');
        return response()->json(['data' => [
            'token' => $firebase->customToken($request->user()->id),
            'uid' => 'user_'.$request->user()->id,
            'preferences' => ['incoming_message' => $request->user()->staff_role !== 'super_admin' || \App\Support\AdminNotificationSettings::enabled($request->user()->id, 'incoming_message')],
            'config' => config('firebase.web'), 'vapid_key' => config('firebase.vapid_key'),
        ]])->header('Cache-Control', 'no-store, private');
    }

    public function device(Request $request)
    {
        abort_unless(config('firebase.enabled'), 503);
        $data = $request->validate(['target' => ['required', 'string', 'min:10', 'max:4096'], 'platform' => ['required', 'in:android,web,ios'], 'remove' => ['sometimes', 'boolean']]);
        $hash = hash('sha256', $data['target']);
        if ($data['remove'] ?? false) {
            DB::table('firebase_devices')->where('target_hash', $hash)->where('user_id', $request->user()->id)->delete();
        } else {
            DB::table('firebase_devices')->upsert([
                'target_hash' => $hash, 'user_id' => $request->user()->id,
                'target_encrypted' => Crypt::encryptString($data['target']), 'platform' => $data['platform'],
                'last_seen_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ], ['target_hash'], ['user_id', 'target_encrypted', 'platform', 'last_seen_at', 'updated_at']);
        }
        return ['status' => 'ok'];
    }
}
