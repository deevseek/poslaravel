<?php

namespace Tests\Feature;

use App\Models\Shipment;
use Tests\TestCase;

class JntShipmentStatusViewTest extends TestCase
{
    public function test_pickup_failure_takes_priority_over_pickup_service_type_badge(): void
    {
        $shipment = new Shipment([
            'awb_no' => 'JO0326489165',
            'service_type' => 1,
            'status' => Shipment::STATUS_PROBLEM,
            'internal_status' => Shipment::STATUS_PROBLEM,
            'jnt_status_code' => '151',
            'tracking_history' => [[
                'date_time' => '2026-07-30 09:18:58',
                'status' => 'Pickup Failed',
                'status_code' => 151,
                'note' => 'Paket sedang disiapkan',
            ]],
        ]);

        $indexStatus = view('shipments._status', ['shipment' => $shipment])->render();
        $detailStatus = view('shipments._status', ['shipment' => $shipment, 'showDetails' => true])->render();

        $this->assertStringContainsString('Pickup Gagal', $indexStatus);
        $this->assertStringNotContainsString('Pickup sudah diminta', $indexStatus);
        $this->assertStringContainsString('Pickup J&amp;T', $detailStatus);
        $this->assertStringContainsString('Status aktual', $detailStatus);
        $this->assertStringContainsString('151', $detailStatus);
        $this->assertStringContainsString('Pickup Failed', $detailStatus);
        $this->assertStringContainsString('2026-07-30 09:18:58', $detailStatus);
        $this->assertStringContainsString('Alasan', $detailStatus);
        $this->assertStringContainsString('Paket sedang disiapkan', $detailStatus);
    }
}
