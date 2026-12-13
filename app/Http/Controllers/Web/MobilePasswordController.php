<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\GoogleIdentity;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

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

    public function resetWithGoogle(Request $request, GoogleIdentity $google)
    {
        $data = $request->validate([
            'google_id_token' => 'required|string|max:10000',
            'email' => 'required|email|max:255',
            'password' => 'required|string|min:8|max:72|confirmed',
        ]);
        $identity = $google->verify($data['google_id_token']);
        if ($identity['email'] !== Str::lower(trim($data['email']))) {
            throw ValidationException::withMessages(['email' => 'Pilih akun Google dengan email yang sama.']);
        }

        $user = DB::transaction(function () use ($identity, $data) {
            $user = User::where('email', $identity['email'])->whereNull('staff_role')
                ->where('account_status', 'active')->lockForUpdate()->first();
            if (! $user) {
                throw ValidationException::withMessages(['email' => 'Email Google ini tidak terhubung ke akun aplikasi yang aktif.']);
            }

            // Token refresh preserves auth_time. Require a fresh Google sign-in for each reset.
            $key = 'password-reset.google.'.hash('sha256', $identity['subject'].'|'.$identity['auth_time']);
            if ($identity['auth_time'] < time() - 300 || ! Cache::add($key, true, 310)) {
                throw ValidationException::withMessages(['google_id_token' => 'Verifikasi berakhir. Pilih kembali akun Google.']);
            }
            $this->replacePassword($user, $data['password']);
            Password::broker()->deleteToken($user);
            return $user;
        });
        event(new PasswordReset($user));

        return response()->json(['message' => 'Kata sandi berhasil diatur ulang. Silakan masuk dengan kata sandi baru.']);
    }

    private function replacePassword(User $user, string $password): void
    {
        $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
        $user->tokens()->delete();
    }

    public function reset(Request $request)
    {
        $data = $request->validate(['token' => 'required|string', 'email' => 'required|email', 'password' => 'required|string|min:8|max:72|confirmed']);
        $data['staff_role'] = null;
        $data['account_status'] = 'active';
        $result = Password::reset($data, function (User $user, string $password) {
            DB::transaction(fn () => $this->replacePassword($user, $password));
            event(new PasswordReset($user));
        });
        if ($result !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => 'Tautan tidak berlaku. Minta tautan baru dari aplikasi.']);
        }
        return redirect('/akun/pulihkan')->with('done', true);
    }
}
