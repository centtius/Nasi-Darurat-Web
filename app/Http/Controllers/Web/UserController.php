<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $search = trim((string) $request->query('q', ''));

        $users = User::query()
            ->with('profile')
            ->whereNull('deleted_at')
            ->when(
                in_array($status, ['active', 'blocked'], true),
                fn ($q) => $q->where('account_status', $status)
            )
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.$search.'%';
                $q->where(function ($w) use ($like) {
                    $w->where('email', 'ilike', $like)
                        ->orWhereHas('profile', fn ($p) => $p->where('full_name', 'ilike', $like)
                            ->orWhere('phone', 'ilike', $like));
                });
            })
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', compact('users', 'status', 'search'));
    }

    public function show(User $user): View
    {
        $user->load('profile');

        return view('admin.users.show', compact('user'));
    }

    public function block(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'Tidak bisa menonaktifkan akun sendiri.']);
        }

        if ($user->staff_role === 'super_admin') {
            return back()->withErrors(['user' => 'Akun super admin tidak bisa dinonaktifkan.']);
        }

        $user->update(['account_status' => 'blocked']);

        // Cabut token API (Sanctum) agar sesi APK langsung berhenti.
        if (method_exists($user, 'tokens')) {
            $user->tokens()->delete();
        }

        return back()->with('status', 'Akun dinonaktifkan.');
    }

    public function unblock(User $user): RedirectResponse
    {
        $user->update(['account_status' => 'active']);

        return back()->with('status', 'Akun diaktifkan kembali.');
    }
}