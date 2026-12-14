<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;

use App\Models\IdentityDocument;
use App\Models\DonorApplication;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Services\IdentityDocumentStorage;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $google = null;
        if ($request->filled('google_id_token')) {
            $request->validate(['google_id_token' => ['required', 'string', 'max:10000']]);
            $google = app(\App\Services\GoogleIdentity::class)->verify($request->string('google_id_token')->toString());
            if (mb_strtolower(trim((string) $request->input('email'))) !== $google['email']) {
                throw ValidationException::withMessages(['email' => 'Email harus sesuai akun Google yang dipilih.']);
            }
        }
        $request->merge(['email'=>mb_strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'email'=>['required','email','max:255','unique:users,email'],
            'password'=>['required','confirmed',Password::min(8)],
            'full_name'=>['required','string','max:150'], 'phone'=>['required','string','max:30'],
            'address'=>['required','string','min:10','max:500'],
            'ktp'=>['required','file','mimetypes:image/jpeg,image/png,image/webp','mimes:jpg,jpeg,png,webp','max:5120'],
            'nik'=>['required','regex:/^[0-9]{16}$/'],
            'terms_accepted'=>['required','accepted'],
            'staff_role'=>['prohibited'], 'account_status'=>['prohibited'], 'role'=>['prohibited'], 'app_role'=>['prohibited'],
            'device_name'=>['nullable','string','max:100'],
        ], [
            'address.required'=>'Alamat wajib diisi.',
            'address.min'=>'Alamat minimal 10 karakter, sertakan jalan dan kota/kabupaten.',
            'address.max'=>'Alamat maksimal 500 karakter.',
            'nik.required'=>'NIK wajib diisi.',
            'nik.regex'=>'NIK harus terdiri dari 16 digit.',
            'terms_accepted.required'=>'Setujui Syarat dan Ketentuan untuk membuat akun.',
            'terms_accepted.accepted'=>'Setujui Syarat dan Ketentuan untuk membuat akun.',
        ]);
        $storage = app(IdentityDocumentStorage::class);
        $stored = $storage->store($request->file('ktp'));
        try {
            $user = DB::transaction(function () use ($data, $stored): User {
                $user = User::create(['email'=>$data['email'], 'password'=>$data['password']]);
                Profile::create(['user_id'=>$user->id, 'full_name'=>$data['full_name'], 'phone'=>$data['phone'], 'address'=>trim($data['address'])]);
                IdentityDocument::create(['user_id'=>$user->id, 'nik'=>$data['nik'], 'uploaded_at'=>now()] + $stored);
                return $user->refresh();
            });
        } catch (\Throwable $e) {
            $storage->discard($stored);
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
        abort_unless(in_array($user->staff_role, [null, 'operator', 'super_admin'], true), 403, 'Peran akun tidak didukung aplikasi.');
        return response()->json(['user'=>$this->userData($user), 'token'=>$user->createToken($data['device_name'] ?? 'mobile', ['mobile'], now()->addDays(30))->plainTextToken]);
    }
    public function google(Request $request): JsonResponse
    {
        $data = $request->validate(['google_id_token' => ['required', 'string', 'max:10000'], 'device_name' => ['nullable', 'string', 'max:100']]);
        $identity = app(\App\Services\GoogleIdentity::class)->verify($data['google_id_token']);
        $user = User::withTrashed()->where('email', $identity['email'])->first();
        if (! $user) {
            return response()->json(['registration_required' => true, 'email' => $identity['email'], 'full_name' => $identity['name'],
                'message' => 'Lengkapi pendaftaran dengan NIK dan foto KTP terlebih dahulu.'], 404);
        }
        abort_unless(! $user->trashed() && $user->account_status === 'active', 403, 'Akun sedang dinonaktifkan.');
        abort_unless(in_array($user->staff_role, [null, 'operator', 'super_admin'], true), 403, 'Peran akun tidak didukung aplikasi.');
        return response()->json(['user' => $this->userData($user), 'token' => $user->createToken($data['device_name'] ?? 'mobile', ['mobile'], now()->addDays(30))->plainTextToken]);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed', 'different:current_password'],
        ]);
        $user = $request->user();
        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages(['current_password' => 'Kata sandi saat ini salah.']);
        }
        DB::transaction(function () use ($user, $data) {
            $user->forceFill(['password' => $data['password'], 'remember_token' => \Illuminate\Support\Str::random(60)])->save();
            $user->tokens()->where('id', '!=', $user->currentAccessToken()?->id)->delete();
        });
        return response()->json(['message' => 'Kata sandi berhasil diganti. Sesi perangkat lain telah dikeluarkan.']);
    }
    public function me(Request $request): JsonResponse { return response()->json($this->userData($request->user())); }
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();
        return response()->json(['message'=>'Logout berhasil.']);
    }
    private function userData(User $user): array
    {
        $application = DonorApplication::where('user_id', $user->id)
            ->orderByDesc('submitted_at')->first();
        return [
            'id'=>$user->id, 'email'=>$user->email, 'profile'=>$user->profile,
            'staff_role'=>$user->staff_role, 'app_role'=>$user->app_role, 'donor_enabled'=>$user->isDonor(),
            'identity_uploaded'=>$user->identityDocument()->exists(),
            'donor_application'=>$application?->only(['id','status','submitted_at','reviewed_at','review_note']),
        ];
    }
}
