<?php

namespace App\Console\Commands;

use App\Services\Jnt\JntClient;
use App\Tenancy\Support\TenantManager;

class JntTestCancelCommand extends BaseJntTestCommand
{
    protected $signature = 'jnt:test-cancel {--tenant= : Tenant subdomain} {--orderid= : Provider order id}';
    protected $description = 'Test J&T cancel for a tenant order id.';

    public function handle(TenantManager $tenantManager, JntClient $client): int
    {
        $this->switchTenant($tenantManager);
        $response = $client->cancel((string) $this->option('orderid'), 'Test cancel from artisan');
        $this->line(json_encode($this->safe($response), JSON_PRETTY_PRINT));

        return self::SUCCESS;
    }
}
