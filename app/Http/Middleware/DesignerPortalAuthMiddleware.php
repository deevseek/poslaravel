<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class DesignerPortalAuthMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $contributor = auth('photobook_contributor')->user();
        $centralUser = auth()->user();

        if (! $contributor && ! $centralUser) {
            return redirect()->route('desainer.login');
        }

        return $next($request);
    }
}
