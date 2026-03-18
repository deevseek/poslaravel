<?php

namespace Tests\Feature;

use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_services_store_calculates_inclusive_tax_from_service_fee(): void
    {
        $this->withoutMiddleware();

        $customer = Customer::create([
            'name' => 'Customer Web Tax',
            'phone' => '0866666666',
        ]);

        $response = $this->post(route('services.store'), [
            'customer_id' => $customer->id,
            'device' => 'ThinkPad X1',
            'complaint' => 'No display',
            'service_fee' => 224000,
            'tax_rate' => 12,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('services', [
            'customer_id' => $customer->id,
            'device' => 'ThinkPad X1',
            'tax_amount' => 24000,
        ]);
    }
}
