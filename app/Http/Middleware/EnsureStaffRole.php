<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStaffRole
{
    /**
     * Pemakaian: ->middleware('staff.role:super_admin') atau 'staff.role:operator,super_admin'
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user
            || $user->account_status !== 'active'
            || ! in_array($user->staff_role, $roles, true)) {
            abort(403, 'Akses ditolak.');
        }

        return $next($request);
    }
}