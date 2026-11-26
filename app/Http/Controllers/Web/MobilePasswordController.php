<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class MobilePasswordController extends Controller
{
    public function send(Request $request)
    {
        $request->validate(['email' => 'required|email|max:255']);
        if (in_array(config('mail.default'), ['log', 'array'], true) && ! app()->environment('testing')) {
            return response()->json(['message' => 'Email pemulihan belum diaktifkan oleh pengelola.'], 503);
        }
        $email = Str::lower($request->string('email')->trim()->toString());
        Password::sendResetLink(['email' => $email, 'staff_role' => null, 'account_status' => 'active'], function (User $user, string $token) {
            $base = rtrim(config('app.url'), '/');
            $url = $base.'/akun/pulihkan?'.http_build_query(['token' => $token, 'email' => $user->email]);
            Mail::raw("Buka tautan ini untuk mengganti kata sandi Nasi Darurat:\n".$url, fn ($mail) => $mail->to($user->email)->subject('Pulihkan akun Nasi Darurat'));
        });
        return ['message' => 'Jika email terdaftar, tautan pemulihan akan dikirim.'];
    }

    public function reset(Request $request)
    {
        $data = $request->validate(['token' => 'required|string', 'email' => 'required|email', 'password' => 'required|string|min:8|max:72|confirmed']);
        $data['staff_role'] = null;
        $data['account_status'] = 'active';
        $result = Password::reset($data, function (User $user, string $password) {
            DB::transaction(function () use ($user, $password) {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                $user->tokens()->delete();
            });
            event(new PasswordReset($user));
        });
        if ($result !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => 'Tautan tidak berlaku. Minta tautan baru dari aplikasi.']);
        }
        return redirect('/akun/pulihkan')->with('done', true);
    }
}
