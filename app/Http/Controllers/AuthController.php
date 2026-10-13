<?php
namespace App\Http\Controllers;

use App\Models\IdentityDocument;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $request->merge(['email'=>mb_strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'email'=>['required','email','max:255','unique:users,email'],
            'password'=>['required','confirmed',Password::min(8)],
            'full_name'=>['required','string','max:150'], 'phone'=>['required','string','max:30'],
            'ktp'=>['required','file','mimes:jpg,jpeg,png,webp','max:5120'],
            'nik'=>['nullable','regex:/^[0-9]{16}$/'],
            'staff_role'=>['prohibited'], 'account_status'=>['prohibited'], 'role'=>['prohibited'],
            'device_name'=>['nullable','string','max:100'],
        ]);
        $path = $request->file('ktp')->store('identity-documents', 'local');
        try {
            $user = DB::transaction(function () use ($data, $path): User {
                $user = User::create(['email'=>$data['email'], 'password'=>$data['password']]);
                Profile::create(['user_id'=>$user->id, 'full_name'=>$data['full_name'], 'phone'=>$data['phone']]);
                IdentityDocument::create(['user_id'=>$user->id, 'nik'=>$data['nik'] ?? null, 'ktp_path'=>$path, 'uploaded_at'=>now()]);
                return $user->refresh();
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }
        return response()->json(['user'=>$this->userData($user), 'token'=>$user->createToken($data['device_name'] ?? 'mobile', ['mobile'], now()->addDays(30))->plainTextToken], 201);
    }
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate(['email'=>['required','email'], 'password'=>['required','string'], 'device_name'=>['nullable','string','max:100']]);
        $user = User::where('email', mb_strtolower(trim($data['email'])))->first();
        if (!$user || !Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email'=>'Email atau password salah.']);
        }
        abort_unless($user->account_status === 'active', 403, 'Akun sedang dinonaktifkan.');
        abort_if($user->staff_role === 'super_admin', 403, 'Super Admin menggunakan login web.');
        return response()->json(['user'=>$this->userData($user), 'token'=>$user->createToken($data['device_name'] ?? 'mobile', ['mobile'], now()->addDays(30))->plainTextToken]);
    }
    public function me(Request $request): JsonResponse { return response()->json($this->userData($request->user())); }
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();
        return response()->json(['message'=>'Logout berhasil.']);
    }
    private function userData(User $user): array
    {
        return ['id'=>$user->id, 'email'=>$user->email, 'profile'=>$user->profile, 'staff_role'=>$user->staff_role, 'donor_enabled'=>$user->isDonor()];
    }
}
