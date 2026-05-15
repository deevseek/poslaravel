<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class DesignerRoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = auth('photobook_contributor')->user();

        if (! $user || ($roles !== [] && ! in_array($user->role, $roles, true))) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        return $next($request);
    }
}
