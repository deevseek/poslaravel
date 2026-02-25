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

    public function test_api_service_show_includes_tracking_meta(): void
    {
        $this->withoutMiddleware();

        $customer = Customer::create([
            'name' => 'Customer Show',
            'phone' => '0833333333',
        ]);

        $service = Service::create([
            'customer_id' => $customer->id,
            'device' => 'Macbook Air',
            'complaint' => 'No power',
            'status' => Service::STATUS_MENUNGGU,
            'service_fee' => 0,
        ]);

        $response = $this->getJson('/api/v1/services/' . $service->id);

        $response->assertOk();
        $response->assertJsonPath('meta.tracking.service_number', $service->service_number);
        $response->assertJsonPath('meta.tracking.progress_url', url(route('services.progress', $service, false)));
        $response->assertJsonPath(
            'meta.tracking.qr_url',
            'https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=' . urlencode(url(route('services.progress', $service, false)))
        );
    }

    public function test_api_service_tracking_endpoint_returns_tracking_payload(): void
    {
        $this->withoutMiddleware();

        $customer = Customer::create([
            'name' => 'Customer Tracking',
            'phone' => '0844444444',
        ]);

        $service = Service::create([
            'customer_id' => $customer->id,
            'device' => 'iPhone 12',
            'complaint' => 'Face ID error',
            'status' => Service::STATUS_DIKERJAKAN,
            'service_fee' => 100000,
        ]);

        $response = $this->getJson('/api/v1/services/' . $service->id . '/tracking');

        $response->assertOk();
        $response->assertJsonPath('data.service.id', $service->id);
        $response->assertJsonPath('data.tracking.service_number', $service->service_number);
        $response->assertJsonPath('data.tracking.progress_url', url(route('services.progress', $service, false)));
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
