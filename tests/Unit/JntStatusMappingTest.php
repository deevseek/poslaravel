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

    public function test_tracking_response_arrays_are_normalized_before_status_mapping(): void
    {
        $service = app(JntShipmentService::class);
        $method = new \ReflectionMethod($service, 'trackingString');
        $method->setAccessible(true);

        $this->assertSame('200', $method->invoke($service, ['status_code' => ['code' => '200']]));
        $this->assertSame('Package delivered', $method->invoke($service, [['scanstatus' => 'Package delivered']]));
    }
}
