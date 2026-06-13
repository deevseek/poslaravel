<?php

namespace App\Tenancy\Services;

use App\Events\TenantAuthStatusUpdated;
use App\Models\User;
use App\Tenancy\Models\Tenant;
use App\Tenancy\Support\TenantManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TenantAuthLogService
{
    public function __construct(private TenantManager $tenantManager)
    {
    }

    public function record(string $event, ?User $user, Request $request, ?string $guard = 'web'): ?array
    {
        $tenant = $this->resolveTenant($request);

        if (! $tenant || ! in_array($event, ['login', 'logout'], true)) {
            Log::warning('Tenant auth log skipped before insert', [
                'event' => $event,
                'tenant_id' => $tenant?->id,
                'user_id' => $user?->id,
                'guard' => $guard,
                'host' => $request->getHost(),
            ]);

            return null;
        }

        $occurredAt = now();
        $centralConnection = config('tenancy.central_connection', config('database.default'));

        $logId = DB::connection($centralConnection)
            ->table('tenant_auth_logs')
            ->insertGetId([
                'tenant_id' => $tenant->id,
                'tenant_user_id' => $user?->id,
                'user_name' => $user?->name,
                'user_email' => $user?->email,
                'event' => $event,
                'guard' => $guard,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'occurred_at' => $occurredAt,
                'created_at' => $occurredAt,
                'updated_at' => $occurredAt,
            ]);

        Log::info('Tenant auth log inserted', [
            'log_id' => $logId,
            'event' => $event,
            'tenant_id' => $tenant->id,
            'tenant_user_id' => $user?->id,
            'guard' => $guard,
            'host' => $request->getHost(),
        ]);

        $tenantOnline = $this->resolveTenantOnlineStatus($tenant->id, $user?->id, $event, $centralConnection);

        $logPayload = [
            'id' => $logId,
            'tenant' => [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'subdomain' => $tenant->subdomain,
            ],
            'user' => [
                'id' => $user?->id,
                'name' => $user?->name,
                'email' => $user?->email,
            ],
            'event' => $event,
            'event_label' => $event === 'login' ? 'Login' : 'Logout',
            'guard' => $guard,
            'ip_address' => $request->ip(),
            'occurred_at' => $occurredAt->toIso8601String(),
            'occurred_at_human' => $occurredAt->format('d M Y H:i:s'),
        ];

        $eventPayload = [
            'tenant' => $logPayload['tenant'],
            'log' => $logPayload,
            'tenant_online' => $tenantOnline,
            'broadcasted_at' => now()->toIso8601String(),
        ];

        Log::info('Tenant auth realtime broadcast queued', [
            'log_id' => $logId,
            'event' => $event,
            'tenant_id' => $tenant->id,
            'channel' => 'private-tenant.'.$tenant->id.'.dashboard',
            'tenant_online' => $tenantOnline,
        ]);

        broadcast(new TenantAuthStatusUpdated($tenant, $logPayload, $tenantOnline));

        return $eventPayload;
    }

    protected function resolveTenant(Request $request): ?Tenant
    {
        $tenant = $this->tenantManager->current();

        if ($tenant) {
            return $tenant;
        }

        return $this->tenantManager->resolve($request);
    }

    protected function resolveTenantOnlineStatus(int $tenantId, ?int $tenantUserId, string $event, string $centralConnection): bool
    {
        if ($event === 'login') {
            return true;
        }

        if (! $tenantUserId) {
            return false;
        }

        $latestEventsByUser = DB::connection($centralConnection)
            ->table('tenant_auth_logs')
            ->select('tenant_user_id', 'event')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->get();

        $seenUsers = [];

        foreach ($latestEventsByUser as $log) {
            $currentUserId = (int) ($log->tenant_user_id ?? 0);

            if ($currentUserId <= 0 || array_key_exists($currentUserId, $seenUsers)) {
                continue;
            }

            $seenUsers[$currentUserId] = $log->event;

            if ($log->event === 'login') {
                return true;
            }
        }

        return false;
    }

}
