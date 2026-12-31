<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Service;
use App\Tenancy\Middleware\InitializeTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiServiceDetailsAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // SQLite in-memory dipakai untuk test. Initial tenant connection adalah
        // MySQL, jadi middleware tenant dilepas; autentikasi api.token tetap aktif.
        $this->withoutMiddleware([InitializeTenant::class]);
    }

    public function test_api_update_details_requires_api_token(): void
    {
        $service = $this->makeService();

        $this->patchJson('/api/v1/services/'.$service->id, [
            'diagnosis' => 'Diagnosis tanpa token',
            'notes' => 'Catatan tanpa token',
            'service_fee' => 1000,
        ])
            ->assertUnauthorized();

        $service->refresh();
        $this->assertNotSame('Diagnosis tanpa token', $service->diagnosis);
        $this->assertNotSame('Catatan tanpa token', $service->notes);
        $this->assertSame(0.0, (float) $service->service_fee);
    }

    public function test_api_update_details_rejects_invalid_api_token(): void
    {
        $service = $this->makeService();

        $this->withHeader('Authorization', 'Bearer token-salah')
            ->patchJson('/api/v1/services/'.$service->id, [
                'diagnosis' => 'Diagnosis token salah',
                'notes' => 'Catatan token salah',
                'service_fee' => 1000,
            ])
            ->assertUnauthorized();

        $service->refresh();
        $this->assertNotSame('Diagnosis token salah', $service->diagnosis);
        $this->assertNotSame('Catatan token salah', $service->notes);
    }

    private function makeService(): Service
    {
        $customer = Customer::create([
            'name' => 'Customer Auth Detail',
            'phone' => '08120000001',
        ]);

        return Service::create([
            'customer_id' => $customer->id,
            'device' => 'iPhone 13',
            'complaint' => 'Layar mati',
            'service_fee' => 0,
            'tax_rate' => 0,
            'tax_amount' => 0,
            'warranty_days' => 0,
            'status' => Service::STATUS_MENUNGGU,
            'received_at' => now(),
        ]);
    }
}