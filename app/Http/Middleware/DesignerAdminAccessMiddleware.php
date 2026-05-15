<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class DesignerAdminAccessMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $contributor = auth('photobook_contributor')->user();
        $centralUser = auth()->user();

        $isDesignerAdmin = $contributor && $contributor->role === 'admin_desainer';
        $isCentralSuper = $centralUser && method_exists($centralUser, 'hasRole') && $centralUser->hasRole(['owner', 'admin']);

        if (! $isDesignerAdmin && ! $isCentralSuper) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        return $next($request);
    }
}
