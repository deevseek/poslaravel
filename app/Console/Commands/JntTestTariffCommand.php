<?php
namespace App\Console\Commands;
use App\Models\JntAreaMapping; use App\Services\Jnt\JntShipmentService; use App\Tenancy\Support\TenantManager;
class JntTestTariffCommand extends BaseJntTestCommand { protected $signature='jnt:test-tariff {--tenant=} {--mapping-id=} {--weight=1}'; protected $description='Test J&T tariff for a tenant and central mapping.'; public function handle(TenantManager $tenantManager,JntShipmentService $service): int { $this->switchTenant($tenantManager); $m=JntAreaMapping::where('is_active',true)->findOrFail($this->option('mapping-id')); $this->line(json_encode($this->safe($service->getRates(['weight_kg'=>$this->option('weight'),'dest_area_code'=>$m->dest_area_code])), JSON_PRETTY_PRINT)); return self::SUCCESS; } }
