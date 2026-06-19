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

class SyncJntTrackingJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public string $tenantSlug, public int $shipmentId) {}

    public function handle(JntShipmentService $service, TenantManager $tenantManager): void
    {
        $tenantQuery = Tenant::query()->where('subdomain', $this->tenantSlug);

        if (ctype_digit($this->tenantSlug)) {
            $tenantQuery->orWhere((new Tenant)->getKeyName(), (int) $this->tenantSlug);
        }

        $tenant = $tenantQuery->firstOrFail();
        $tenantManager->setTenant($tenant);
        $tenantManager->switchToTenantConnection($tenant);

        $shipment = Shipment::with('transaction')->find($this->shipmentId);
        if (! $shipment?->awb_no) return;
        $service->syncTracking($shipment);
        $shipment->refresh()->transaction?->update(['shipping_status'=>$shipment->status, 'shipping_awb_no'=>$shipment->awb_no, 'shipping_provider'=>'jnt']);
    }
}
