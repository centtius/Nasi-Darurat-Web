<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DonorApplication;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->staff_role === null, 403, 'Akun admin tidak memakai role APK.');

        $data = $request->validate([
            'app_role' => ['required', Rule::in(['recipient', 'donor'])],
        ]);

        if ($data['app_role'] === 'donor') {
            abort_unless(
                DonorApplication::query()->where('user_id', $user->id)->where('status', 'approved')->exists(),
                403,
                'Role Donatur hanya tersedia setelah pendaftaran disetujui.'
            );
        }

        $user->forceFill(['app_role' => $data['app_role']])->save();

        return response()->json([
            'app_role' => $user->app_role,
            'donor_enabled' => $user->isDonor(),
        ]);
    }
}
