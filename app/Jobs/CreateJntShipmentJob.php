<?php

namespace App\Jobs;

use App\Models\Shipment;
use App\Services\Jnt\JntShipmentService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class CreateJntShipmentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public function __construct(public int $shipmentId) {}
    public function handle(JntShipmentService $service): void
    {
        DB::transaction(function () use ($service): void {
            $shipment = Shipment::query()->with('transaction')->lockForUpdate()->find($this->shipmentId);
            if (! $shipment || $shipment->awb_no) return;
            $service->createBilling($shipment);
            $shipment->transaction?->update(['shipping_awb_no'=>$shipment->awb_no,'shipping_status'=>$shipment->status,'shipping_provider'=>'jnt']);
        });
    }
}
