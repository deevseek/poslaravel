<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiServiceCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_services_index_can_filter_by_status(): void
    {
        $this->withoutMiddleware();

        $customer = Customer::create([
            'name' => 'Customer API',
            'phone' => '0811111111',
        ]);

        $waitingService = Service::create([
            'customer_id' => $customer->id,
            'device' => 'Laptop Lenovo',
            'complaint' => 'No display',
            'status' => Service::STATUS_MENUNGGU,
            'service_fee' => 0,
        ]);

        $doneService = Service::create([
            'customer_id' => $customer->id,
            'device' => 'Laptop Dell',
            'complaint' => 'Keyboard issue',
            'status' => Service::STATUS_SELESAI,
            'service_fee' => 0,
        ]);

        $response = $this->getJson('/api/v1/services?status=' . Service::STATUS_SELESAI);

        $response->assertOk();
        $response->assertJsonFragment(['id' => $doneService->id]);
        $response->assertJsonMissing(['id' => $waitingService->id]);
    }

    public function test_api_services_destroy_deletes_service(): void
    {
        $this->withoutMiddleware();

        $customer = Customer::create([
            'name' => 'Customer Delete',
            'phone' => '0822222222',
        ]);

        $service = Service::create([
            'customer_id' => $customer->id,
            'device' => 'Printer HP',
            'complaint' => 'Paper jam',
            'status' => Service::STATUS_MENUNGGU,
            'service_fee' => 0,
        ]);

        $response = $this->deleteJson('/api/v1/services/' . $service->id);

        $response->assertOk();
        $response->assertJson([
            'message' => 'Service berhasil dihapus.',
        ]);
        $this->assertDatabaseMissing('services', ['id' => $service->id]);
    }
}
