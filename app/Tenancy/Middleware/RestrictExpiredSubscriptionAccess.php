<?php

namespace App\Tenancy\Middleware;

use App\Tenancy\Support\TenantManager;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RestrictExpiredSubscriptionAccess
{
    public function __construct(private TenantManager $tenantManager)
    {
    }

    public function handle(Request $request, Closure $next)
    {
        $tenant = $this->tenantManager->current() ?? $this->tenantManager->resolve($request);

        if (! $tenant || $this->tenantManager->isSubscriptionActive()) {
            return $next($request);
        }

        if ($this->isAllowedRoute($request)) {
            $request->session()->now('subscription_expired_dialog', $this->dialogPayload());

            return $next($request);
        }

        return $this->redirectToSettings($request);
    }

    private function isAllowedRoute(Request $request): bool
    {
        return $request->routeIs('settings.*')
            || $request->routeIs('logout');
    }

    private function redirectToSettings(Request $request): RedirectResponse
    {
        return redirect()
            ->route('settings.index')
            ->with('subscription_expired_dialog', $this->dialogPayload());
    }

    private function dialogPayload(): array
    {
        return [
            'title' => 'Langganan Subdomain Kadaluarsa',
            'message' => 'Akses fitur dibatasi sementara. Silakan perpanjang langganan agar semua menu kembali aktif.',
        ];
    }
}
