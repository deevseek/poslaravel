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
use Illuminate\Support\Facades\Log;

class CreateJntShipmentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public string $tenantSlug, public int $shipmentId, public int $serviceType = 1) {}

    public function handle(JntShipmentService $service, TenantManager $tenantManager): void
    {
        $tenantQuery = Tenant::query()->where('subdomain', $this->tenantSlug);

        if (ctype_digit($this->tenantSlug)) {
            $tenantQuery->orWhere((new Tenant)->getKeyName(), (int) $this->tenantSlug);
        }

        $tenant = $tenantQuery->firstOrFail();
        $tenantManager->setTenant($tenant);
        $tenantManager->switchToTenantConnection($tenant);

        DB::connection('tenant')->transaction(function () use ($service): void {
            $shipment = Shipment::query()->with('transaction')->lockForUpdate()->find($this->shipmentId);
            if (! $shipment) {
                Log::warning('J&T create shipment job shipment not found', [
                    'tenant_slug' => $this->tenantSlug,
                    'shipment_id' => $this->shipmentId,
                ]);
                return;
            }

            if ($shipment->awb_no) {
                Log::info('J&T create shipment job skipped existing AWB', [
                    'tenant_slug' => $this->tenantSlug,
                    'shipment_id' => $shipment->id,
                    'awb_no' => $shipment->awb_no,
                ]);
                return;
            }

            $service->createBilling($shipment, $this->serviceType);
            $shipment->refresh()->transaction?->update(['shipping_awb_no'=>$shipment->awb_no,'shipping_status'=>$shipment->status,'shipping_provider'=>'jnt']);
        });
    }
}
