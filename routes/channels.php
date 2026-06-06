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

Broadcast::channel('tenant.{tenantId}.service.{serviceId}', function ($user, int $tenantId, int $serviceId) {
    if (! auth()->check()) {
        return false;
    }

    $currentTenantId = app(TenantManager::class)->current()?->id;

    return $currentTenantId !== null && $currentTenantId === $tenantId;
});

Broadcast::channel('tenant.{tenantId}.dashboard', function ($user, int $tenantId) {
    if (! auth()->check()) {
        return false;
    }

    $currentTenantId = app(TenantManager::class)->current()?->id;

    return $currentTenantId !== null && $currentTenantId === $tenantId;
});

Broadcast::channel('tenant.{tenantId}.modules', function ($user, int $tenantId) {
    if (! auth()->check()) {
        return false;
    }

    $currentTenantId = app(TenantManager::class)->current()?->id;

    return $currentTenantId !== null && $currentTenantId === $tenantId;
});
