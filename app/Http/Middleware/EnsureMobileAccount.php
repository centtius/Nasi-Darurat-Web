<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMobileAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $role = $request->user()?->staff_role;
        $operatorRoute = $request->is('api/operator/*', 'api/support-inbox', 'api/support-inbox/*',
            'api/me', 'api/auth/me', 'api/logout', 'api/auth/logout', 'api/auth/change-password', 'api/firebase/*');
        abort_unless($role === null || (in_array($role, ['operator', 'super_admin'], true) && $operatorRoute), 403, 'Akun ini tidak memiliki akses ke API tersebut.');

        return $next($request);
    }
}
