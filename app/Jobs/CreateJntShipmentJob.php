<?php

namespace App\Jobs;

use App\Models\Shipment;
use App\Services\Jnt\JntShipmentService;
use App\Tenancy\Models\Tenant;
use App\Tenancy\Support\TenantManager;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class CreateJntShipmentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public string $tenantSlug, public int $shipmentId) {}

    public function handle(JntShipmentService $service, TenantManager $tenantManager): void
    {
        $tenant = Tenant::query()->where('subdomain', $this->tenantSlug)->orWhereKey($this->tenantSlug)->firstOrFail();
        $tenantManager->setTenant($tenant);
        $tenantManager->switchToTenantConnection($tenant);

        DB::connection('tenant')->transaction(function () use ($service): void {
            $shipment = Shipment::query()->with('transaction')->lockForUpdate()->find($this->shipmentId);
            if (! $shipment || $shipment->awb_no) return;
            $service->createBilling($shipment);
            $shipment->refresh()->transaction?->update(['shipping_awb_no'=>$shipment->awb_no,'shipping_status'=>$shipment->status,'shipping_provider'=>'jnt']);
        });
    }
}
