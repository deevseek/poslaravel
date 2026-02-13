<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceIndexFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_service_index_can_filter_by_status(): void
    {
        $this->withoutMiddleware();

        $customer = Customer::create([
            'name' => 'Customer A',
            'phone' => '08123456789',
        ]);

        $waitingService = Service::create([
            'customer_id' => $customer->id,
            'device' => 'Laptop Acer',
            'complaint' => 'Tidak menyala',
            'status' => Service::STATUS_MENUNGGU,
            'service_fee' => 0,
        ]);

        $doneService = Service::create([
            'customer_id' => $customer->id,
            'device' => 'Laptop Asus',
            'complaint' => 'Ganti keyboard',
            'status' => Service::STATUS_SELESAI,
            'service_fee' => 0,
        ]);

        $response = $this->get(route('services.index', ['status' => Service::STATUS_SELESAI]));

        $response->assertOk();
        $response->assertSee($doneService->device);
        $response->assertDontSee($waitingService->device);
    }

    public function test_service_index_ignores_unknown_status_filter(): void
    {
        $this->withoutMiddleware();

        $customer = Customer::create([
            'name' => 'Customer B',
            'phone' => '08120000000',
        ]);

        $serviceA = Service::create([
            'customer_id' => $customer->id,
            'device' => 'Printer Canon',
            'complaint' => 'Paper jam',
            'status' => Service::STATUS_DIKERJAKAN,
            'service_fee' => 0,
        ]);

        $serviceB = Service::create([
            'customer_id' => $customer->id,
            'device' => 'Printer Epson',
            'complaint' => 'Lampu blink',
            'status' => Service::STATUS_BATAL,
            'service_fee' => 0,
        ]);

        $response = $this->get(route('services.index', ['status' => 'unknown']));

        $response->assertOk();
        $response->assertSee($serviceA->device);
        $response->assertSee($serviceB->device);
    }
}
