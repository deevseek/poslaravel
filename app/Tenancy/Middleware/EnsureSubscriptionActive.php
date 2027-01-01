<?php

namespace App\Tenancy\Middleware;

use App\Tenancy\Support\TenantManager;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EnsureSubscriptionActive
{
    public function __construct(private TenantManager $tenantManager)
    {
    }

    public function handle(Request $request, Closure $next)
    {
        $tenant = $this->tenantManager->current() ?? $this->tenantManager->resolve($request);

        if (! $tenant) {
            return $next($request);
        }

        if (! $this->tenantManager->isSubscriptionActive()) {
            return response()->json([
                'message' => 'Langganan toko telah kedaluwarsa. Perpanjang untuk melanjutkan akses.',
                'code' => 'subscription_expired',
            ], 402);
        }

        return $next($request);
    }
}
