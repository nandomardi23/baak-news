<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminAccess
{
    /**
     * Allow access to admin panel for super-admin or any user with at least one permission.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || (!$user->hasRole('admin') && $user->getAllPermissions()->isEmpty())) {
            abort(403, 'Anda tidak memiliki hak akses ke panel admin.');
        }

        return $next($request);
    }
}
