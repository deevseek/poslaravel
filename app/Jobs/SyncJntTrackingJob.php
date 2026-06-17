<?php

namespace App\Jobs;

use App\Models\Shipment;
use App\Services\Jnt\JntShipmentService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SyncJntTrackingJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public function __construct(public int $shipmentId) {}
    public function handle(JntShipmentService $service): void
    {
        $shipment = Shipment::with('transaction')->find($this->shipmentId);
        if (! $shipment?->awb_no) return;
        $service->syncTracking($shipment);
        $shipment->transaction?->update(['shipping_status'=>$shipment->status, 'shipping_awb_no'=>$shipment->awb_no, 'shipping_provider'=>'jnt']);
    }
}
