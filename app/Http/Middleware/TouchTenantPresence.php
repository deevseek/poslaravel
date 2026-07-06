<?php

namespace App\Http\Middleware;

use App\Tenancy\Services\TenantPresenceService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TouchTenantPresence
{
    public function __construct(private TenantPresenceService $presenceService)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()) {
            $this->presenceService->heartbeat($request, 'web');
        }

        return $next($request);
    }
}
