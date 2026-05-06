<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureContributor
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() || ! $request->user()->hasRole('contributor')) {
            abort(403, 'Hanya contributor yang dapat mengakses halaman ini.');
        }

        return $next($request);
    }
}
