<?php

use App\Tenancy\Support\TenantManager;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('dashboard', function ($user) {
    return $user !== null;
});

Broadcast::channel('modules', function ($user) {
    return $user !== null;
});

Broadcast::channel('landing-growth', function ($user) {
    return $user !== null;
});

Broadcast::channel('service.{id}', function ($user, int $id) {
    return auth()->check();
});

$userCanAccessTenantChannel = static function (int $tenantId): bool {
    if (! auth()->check()) {
        return false;
    }

    $tenantManager = app(TenantManager::class);
    $currentTenantId = $tenantManager->current()?->id
        ?? $tenantManager->resolve(request())?->id;

    return $currentTenantId !== null && (int) $currentTenantId === $tenantId;
};

Broadcast::channel('tenant.{tenantId}.service.{serviceId}', fn ($user, int $tenantId, int $serviceId): bool => $userCanAccessTenantChannel($tenantId));

Broadcast::channel('tenant.{tenantId}.dashboard', fn ($user, int $tenantId): bool => $userCanAccessTenantChannel($tenantId));

Broadcast::channel('tenant.{tenantId}.modules', fn ($user, int $tenantId): bool => $userCanAccessTenantChannel($tenantId));
