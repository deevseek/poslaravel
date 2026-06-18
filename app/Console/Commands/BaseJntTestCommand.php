<?php

namespace App\Console\Commands;

use App\Tenancy\Models\Tenant;
use App\Tenancy\Support\TenantManager;
use Illuminate\Console\Command;

abstract class BaseJntTestCommand extends Command
{
    protected function switchTenant(TenantManager $tenantManager): void
    {
        $slug = (string) $this->option('tenant');
        if ($slug === '') {
            throw new \InvalidArgumentException('Option --tenant=slug wajib diisi.');
        }

        $tenant = Tenant::where('subdomain', $slug)->firstOrFail();
        $tenantManager->setTenant($tenant);
        $tenantManager->switchToTenantConnection($tenant);
    }

    protected function safe(array $data): array
    {
        array_walk_recursive($data, function (&$value, $key) {
            if (str_contains(strtolower((string) $key), 'key') || str_contains(strtolower((string) $key), 'sign') || str_contains(strtolower((string) $key), 'password')) $value = '***masked***';
        });
        return $data;
    }
}
