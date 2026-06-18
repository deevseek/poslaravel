<?php

namespace App\Console\Commands;

use App\Services\Jnt\JntClient;
use App\Tenancy\Support\TenantManager;

class JntTestTrackCommand extends BaseJntTestCommand
{
    protected $signature = 'jnt:test-track {--tenant= : Tenant subdomain} {--awb= : AWB number}';
    protected $description = 'Test J&T tracking for a tenant.';

    public function handle(TenantManager $tenantManager, JntClient $client): int
    {
        $this->switchTenant($tenantManager);
        $this->line(json_encode($this->safe($client->track((string) $this->option('awb'))), JSON_PRETTY_PRINT));

        return self::SUCCESS;
    }
}
