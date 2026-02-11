<?php

namespace App\Tenancy\Services;

use App\Models\User;
use App\Tenancy\Models\Tenant;
use App\Tenancy\Support\TenantManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TenantAuthLogService
{
    public function __construct(private TenantManager $tenantManager)
    {
    }

    public function record(string $event, ?User $user, Request $request, ?string $guard = 'web'): void
    {
        $tenant = $this->resolveTenant($request);

        if (! $tenant || ! in_array($event, ['login', 'logout'], true)) {
            return;
        }

        DB::connection(config('tenancy.central_connection', config('database.default')))
            ->table('tenant_auth_logs')
            ->insert([
                'tenant_id' => $tenant->id,
                'tenant_user_id' => $user?->id,
                'user_name' => $user?->name,
                'user_email' => $user?->email,
                'event' => $event,
                'guard' => $guard,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'occurred_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
    }

    protected function resolveTenant(Request $request): ?Tenant
    {
        $tenant = $this->tenantManager->current();

        if ($tenant) {
            return $tenant;
        }

        return $this->tenantManager->resolve($request);
    }

}
