<?php

namespace App\Http\Controllers;

use App\Tenancy\Services\TenantPresenceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class JarvisPresenceController extends Controller
{
    public function heartbeat(Request $request, TenantPresenceService $presenceService): JsonResponse
    {
        $request->validate([
            'page_url' => ['nullable', 'string', 'max:2048'],
            'visibility' => ['nullable', 'in:visible,hidden,prerender'],
            'client_time' => ['nullable', 'date'],
        ]);

        $presence = $presenceService->heartbeat(
            $request,
            $request->is('api/*') ? 'api' : 'web',
        );

        return response()->json([
            'ok' => $presence !== null,
            'presence' => $presence,
        ], $presence ? 200 : 422);
    }

    public function summary(Request $request, TenantPresenceService $presenceService): JsonResponse
    {
        $validated = $request->validate([
            'tenant' => ['nullable', 'string', 'max:255'],
            'limit' => ['nullable', 'integer', 'min:10', 'max:200'],
            'since_id' => ['nullable', 'integer', 'min:0'],
        ]);

        $presenceService->refreshStatuses();

        $connection = (string) config('tenancy.central_connection', config('database.default'));
        $limit = (int) ($validated['limit'] ?? config('jarvis.presence.default_limit', 50));
        $tenant = trim((string) ($validated['tenant'] ?? ''));
        $sinceId = (int) ($validated['since_id'] ?? 0);
        $domainSuffix = (string) config('app.domain');

        $sessionBase = DB::connection($connection)
            ->table('tenant_user_sessions as sessions')
            ->join('tenants', 'tenants.id', '=', 'sessions.tenant_id');
        $this->filterTenant($sessionBase, $tenant, 'sessions.tenant_id');

        $onlineRows = (clone $sessionBase)
            ->where('sessions.status', 'online')
            ->get(['sessions.tenant_id', 'sessions.tenant_user_id']);

        $todayBase = DB::connection($connection)
            ->table('tenant_auth_logs as logs')
            ->join('tenants', 'tenants.id', '=', 'logs.tenant_id')
            ->where('logs.occurred_at', '>=', now()->startOfDay());
        $this->filterTenant($todayBase, $tenant, 'logs.tenant_id');

        $domains = (clone $sessionBase)
            ->whereIn('sessions.status', ['online', 'idle'])
            ->selectRaw('tenants.id, tenants.name, tenants.subdomain')
            ->selectRaw("SUM(CASE WHEN sessions.status = 'online' THEN 1 ELSE 0 END) AS online_sessions")
            ->selectRaw("SUM(CASE WHEN sessions.status = 'idle' THEN 1 ELSE 0 END) AS idle_sessions")
            ->selectRaw('MAX(sessions.last_seen_at) AS last_seen_at')
            ->groupBy('tenants.id', 'tenants.name', 'tenants.subdomain')
            ->orderByDesc('online_sessions')
            ->orderByDesc('last_seen_at')
            ->get()
            ->map(fn ($row): array => [
                'id' => (int) $row->id,
                'name' => $row->name,
                'subdomain' => $row->subdomain,
                'domain' => $row->subdomain.'.'.$domainSuffix,
                'online_sessions' => (int) $row->online_sessions,
                'idle_sessions' => (int) $row->idle_sessions,
                'last_seen_at' => $this->iso($row->last_seen_at),
            ])->values();

        $sessions = (clone $sessionBase)
            ->whereIn('sessions.status', ['online', 'idle', 'disconnected'])
            ->where('sessions.last_seen_at', '>=', now()->subDay())
            ->orderByRaw("CASE sessions.status WHEN 'online' THEN 1 WHEN 'idle' THEN 2 ELSE 3 END")
            ->orderByDesc('sessions.last_seen_at')
            ->limit($limit)
            ->get([
                'sessions.id',
                'sessions.tenant_user_id',
                'sessions.user_name',
                'sessions.user_email',
                'sessions.guard',
                'sessions.status',
                'sessions.login_at',
                'sessions.last_seen_at',
                'sessions.logout_at',
                'tenants.id as tenant_id',
                'tenants.name as tenant_name',
                'tenants.subdomain',
            ])
            ->map(fn ($row): array => [
                'id' => (int) $row->id,
                'tenant' => [
                    'id' => (int) $row->tenant_id,
                    'name' => $row->tenant_name,
                    'subdomain' => $row->subdomain,
                    'domain' => $row->subdomain.'.'.$domainSuffix,
                ],
                'user' => [
                    'id' => $row->tenant_user_id ? (int) $row->tenant_user_id : null,
                    'name' => $row->user_name,
                    'email' => $row->user_email,
                ],
                'guard' => $row->guard,
                'status' => $row->status,
                'login_at' => $this->iso($row->login_at),
                'last_seen_at' => $this->iso($row->last_seen_at),
                'logout_at' => $this->iso($row->logout_at),
            ])->values();

        $eventBase = DB::connection($connection)
            ->table('tenant_auth_logs as logs')
            ->join('tenants', 'tenants.id', '=', 'logs.tenant_id');
        $this->filterTenant($eventBase, $tenant, 'logs.tenant_id');

        if ($sinceId > 0) {
            $eventBase->where('logs.id', '>', $sinceId);
        }

        $events = $eventBase
            ->orderByDesc('logs.id')
            ->limit($limit)
            ->get([
                'logs.id',
                'logs.tenant_id',
                'logs.tenant_user_id',
                'logs.user_name',
                'logs.user_email',
                'logs.event',
                'logs.guard',
                'logs.occurred_at',
                'tenants.name as tenant_name',
                'tenants.subdomain',
            ])
            ->map(fn ($row): array => [
                'id' => (int) $row->id,
                'tenant' => [
                    'id' => (int) $row->tenant_id,
                    'name' => $row->tenant_name,
                    'subdomain' => $row->subdomain,
                    'domain' => $row->subdomain.'.'.$domainSuffix,
                ],
                'user' => [
                    'id' => $row->tenant_user_id ? (int) $row->tenant_user_id : null,
                    'name' => $row->user_name,
                    'email' => $row->user_email,
                ],
                'event' => $row->event,
                'guard' => $row->guard,
                'occurred_at' => $this->iso($row->occurred_at),
            ])->values();

        return response()->json([
            'ok' => true,
            'generated_at' => now()->toIso8601String(),
            'thresholds' => [
                'heartbeat_seconds' => (int) config('jarvis.presence.heartbeat_seconds', 30),
                'online_seconds' => (int) config('jarvis.presence.online_seconds', 75),
                'idle_seconds' => (int) config('jarvis.presence.idle_seconds', 180),
            ],
            'counters' => [
                'online_sessions' => $onlineRows->count(),
                'online_users' => $onlineRows
                    ->map(fn ($row): string => $row->tenant_id.':'.$row->tenant_user_id)
                    ->unique()
                    ->count(),
                'active_domains' => $onlineRows->pluck('tenant_id')->unique()->count(),
                'idle_sessions' => (clone $sessionBase)->where('sessions.status', 'idle')->count(),
                'logins_today' => (clone $todayBase)->where('logs.event', 'login')->count(),
                'logouts_today' => (clone $todayBase)->where('logs.event', 'logout')->count(),
            ],
            'domains' => $domains,
            'sessions' => $sessions,
            'events' => $events,
            'last_event_id' => $events->max('id'),
        ]);
    }

    public function health(): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'service' => 'jarvis-account-presence',
            'time' => now()->toIso8601String(),
        ]);
    }

    public function script(): Response
    {
        $interval = max(15000, (int) config('jarvis.presence.heartbeat_seconds', 30) * 1000);
        $script = str_replace('__INTERVAL__', (string) $interval, <<<'JS'
(() => {
    if (window.__jarvisPresenceStarted) return;
    window.__jarvisPresenceStarted = true;
    const token = document.querySelector('meta[name="csrf-token"]')?.content;
    const send = () => fetch('/jarvis/presence/heartbeat', {
        method: 'POST',
        credentials: 'same-origin',
        keepalive: true,
        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            ...(token ? { 'X-CSRF-TOKEN': token } : {}),
        },
        body: JSON.stringify({
            page_url: location.href,
            visibility: document.visibilityState,
            client_time: new Date().toISOString(),
        }),
    }).catch(() => {});
    send();
    setInterval(send, __INTERVAL__);
    addEventListener('online', send);
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') send();
    });
})();
JS);

        return response($script, 200, [
            'Content-Type' => 'application/javascript; charset=UTF-8',
            'Cache-Control' => 'public, max-age=300',
        ]);
    }

    private function filterTenant($query, string $tenant, string $tenantIdColumn): void
    {
        if ($tenant === '') {
            return;
        }

        if (ctype_digit($tenant)) {
            $query->where($tenantIdColumn, (int) $tenant);
            return;
        }

        $query->where('tenants.subdomain', $tenant);
    }

    private function iso(mixed $value): ?string
    {
        return $value ? Carbon::parse($value)->toIso8601String() : null;
    }
}
