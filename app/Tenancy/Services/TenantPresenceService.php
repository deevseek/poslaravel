<?php

namespace App\Tenancy\Services;

use App\Models\User;
use App\Tenancy\Models\Tenant;
use App\Tenancy\Support\TenantManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TenantPresenceService
{
    public function __construct(private TenantManager $tenantManager)
    {
    }

    public function login(
        Tenant $tenant,
        ?User $user,
        Request $request,
        string $guard = 'web',
        ?string $explicitKey = null,
    ): ?array {
        if (! $user || ! $this->available()) {
            return null;
        }

        return $this->touch($tenant, $user, $request, $guard, $explicitKey, true);
    }

    public function heartbeat(Request $request, string $guard = 'web'): ?array
    {
        if (! $this->available()) {
            return null;
        }

        $tenant = $this->tenantManager->current() ?? $this->tenantManager->resolve($request);
        $user = $request->user();

        if (! $tenant || ! $user instanceof User) {
            return null;
        }

        return $this->touch($tenant, $user, $request, $guard, null, false);
    }

    public function logoutCurrent(Request $request, string $guard = 'web'): ?array
    {
        $tenant = $this->tenantManager->current() ?? $this->tenantManager->resolve($request);
        $user = $request->user();

        if (! $tenant || ! $user instanceof User) {
            return null;
        }

        return $this->logout($tenant, $user, $request, $guard);
    }

    public function logout(
        Tenant $tenant,
        ?User $user,
        Request $request,
        string $guard = 'web',
        ?string $explicitKey = null,
    ): ?array {
        if (! $user || ! $this->available()) {
            return null;
        }

        $now = now();
        $table = DB::connection($this->connection())->table('tenant_user_sessions');
        $key = $this->key($tenant, $user, $request, $guard, $explicitKey);
        $updated = (clone $table)->where('presence_key', $key)->update([
            'status' => 'logged_out',
            'last_seen_at' => $now,
            'logout_at' => $now,
            'updated_at' => $now,
        ]);

        if ($updated === 0) {
            $id = (clone $table)
                ->where('tenant_id', $tenant->id)
                ->where('tenant_user_id', $user->id)
                ->where('guard', $guard)
                ->whereNull('logout_at')
                ->latest('last_seen_at')
                ->value('id');

            if ($id) {
                (clone $table)->where('id', $id)->update([
                    'status' => 'logged_out',
                    'last_seen_at' => $now,
                    'logout_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        return [
            'status' => 'logged_out',
            'last_seen_at' => $now->toIso8601String(),
        ];
    }

    public function refreshStatuses(): void
    {
        if (! $this->available()) {
            return;
        }

        $now = now();
        $onlineCutoff = $now->copy()->subSeconds((int) config('jarvis.presence.online_seconds', 75));
        $idleCutoff = $now->copy()->subSeconds((int) config('jarvis.presence.idle_seconds', 180));
        $table = DB::connection($this->connection())
            ->table('tenant_user_sessions')
            ->whereNull('logout_at');

        (clone $table)->where('last_seen_at', '>=', $onlineCutoff)->update(['status' => 'online']);
        (clone $table)
            ->where('last_seen_at', '<', $onlineCutoff)
            ->where('last_seen_at', '>=', $idleCutoff)
            ->update(['status' => 'idle']);
        (clone $table)->where('last_seen_at', '<', $idleCutoff)->update(['status' => 'disconnected']);
    }

    public function available(): bool
    {
        return Schema::connection($this->connection())->hasTable('tenant_user_sessions');
    }

    private function touch(
        Tenant $tenant,
        User $user,
        Request $request,
        string $guard,
        ?string $explicitKey,
        bool $newLogin,
    ): array {
        $now = now();
        $table = DB::connection($this->connection())->table('tenant_user_sessions');
        $key = $this->key($tenant, $user, $request, $guard, $explicitKey);
        $existing = (clone $table)->where('presence_key', $key)->first();
        $values = [
            'tenant_id' => $tenant->id,
            'tenant_user_id' => $user->id,
            'user_name' => $user->name,
            'user_email' => $user->email,
            'guard' => $guard,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'status' => 'online',
            'last_seen_at' => $now,
            'logout_at' => null,
            'last_page' => $request->fullUrl(),
            'page_visibility' => $request->input('visibility'),
            'updated_at' => $now,
        ];

        if ($existing) {
            if ($newLogin || ! $existing->login_at) {
                $values['login_at'] = $now;
            }

            (clone $table)->where('id', $existing->id)->update($values);
            $id = (int) $existing->id;
        } else {
            $values['presence_key'] = $key;
            $values['login_at'] = $now;
            $values['created_at'] = $now;
            $id = (int) (clone $table)->insertGetId($values);
        }

        return [
            'id' => $id,
            'status' => 'online',
            'last_seen_at' => $now->toIso8601String(),
        ];
    }

    private function key(
        Tenant $tenant,
        User $user,
        Request $request,
        string $guard,
        ?string $explicitKey,
    ): string {
        $raw = trim((string) $explicitKey);

        if ($raw === '' && $guard === 'web' && $request->hasSession()) {
            $raw = (string) $request->session()->getId();
        }

        if ($raw === '') {
            $raw = (string) ($request->bearerToken() ?: $request->header('X-Api-Token'));
        }

        if ($raw === '') {
            $raw = $user->id.'|'.($request->ip() ?: 'unknown').'|'.($request->userAgent() ?: 'unknown');
        }

        return hash('sha256', $tenant->id.'|'.$guard.'|'.$raw);
    }

    private function connection(): string
    {
        return (string) config('tenancy.central_connection', config('database.default'));
    }
}
