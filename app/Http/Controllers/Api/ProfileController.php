<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Profile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        $profile = Profile::find($user->id);

        return response()->json(['data' => $this->transform($user, $profile)]);
    }

    /**
     * Buat atau perbarui profil milik user yang sedang login.
     * profiles.user_id adalah primary key, jadi updateOrCreate by user_id.
     */
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'address' => ['sometimes', 'string', 'min:10', 'max:1000'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $profile = Profile::find($user->id);
        $attributes = [
            'full_name' => $data['full_name'],
            'phone' => $data['phone'],
            ...(array_key_exists('address', $data) ? ['address' => $data['address']] : []),
        ];

        if ($request->hasFile('avatar')) {
            $newPath = $request->file('avatar')->store('avatars', 'public');

            if ($profile?->avatar_path) {
                Storage::disk('public')->delete($profile->avatar_path);
            }

            $attributes['avatar_path'] = $newPath;
        }

        $profile = Profile::updateOrCreate(['user_id' => $user->id], $attributes);

        return response()->json(['data' => $this->transform($user, $profile)]);
    }

    private function transform($user, ?Profile $profile): array
    {
        return [
            'user_id' => $user->id,
            'email' => $user->email,
            'full_name' => $profile?->full_name,
            'phone' => $profile?->phone,
            'address' => $profile?->address,
            'avatar_url' => $profile?->avatar_path
                ? Storage::disk('public')->url($profile->avatar_path)
                : null,
            'is_complete' => $profile !== null,
        ];
    }
}
