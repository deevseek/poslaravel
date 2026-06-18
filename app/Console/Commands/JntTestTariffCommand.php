<?php

namespace App\Console\Commands;

use App\Models\JntAreaMapping;
use App\Services\Jnt\JntShipmentService;
use App\Tenancy\Support\TenantManager;

class JntTestTariffCommand extends BaseJntTestCommand
{
    protected $signature = 'jnt:test-tariff {--tenant= : Tenant subdomain} {--mapping-id= : Central J&T mapping id} {--weight=1 : Package weight in kg}';
    protected $description = 'Test J&T tariff for a tenant and central mapping.';

    public function handle(TenantManager $tenantManager, JntShipmentService $service): int
    {
        $this->switchTenant($tenantManager);

        $mapping = JntAreaMapping::where('is_active', true)->findOrFail($this->option('mapping-id'));
        $response = $service->getRates([
            'weight_kg' => $this->option('weight'),
            'dest_area_code' => $mapping->dest_area_code,
        ]);

        $this->line(json_encode($this->safe($response), JSON_PRETTY_PRINT));

        return self::SUCCESS;
    }
}
