<?php

namespace Tests\Unit;

use App\Models\Shipment;
use App\Services\Jnt\JntShipmentService;
use Tests\TestCase;

class JntStatusMappingTest extends TestCase
{
    public function test_status_code_200_maps_to_delivered(): void
    {
        $this->assertSame(Shipment::STATUS_DELIVERED, app(JntShipmentService::class)->mapJntStatus('200', null));
    }
}
