<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Service;
use App\Models\ServiceItem;
use App\Models\User;
use App\Tenancy\Middleware\InitializeTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ApiServiceDetailsUpdateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // SQLite in-memory dipakai untuk test. Initial tenant connection adalah
        // MySQL, jadi middleware tenant dilepas; autentikasi api.token tetap aktif.
        $this->withoutMiddleware([InitializeTenant::class]);

        $user = User::factory()->create();
        $token = Str::random(60);
        $user->forceFill(['api_token' => hash('sha256', $token)])->save();
        $this->withHeader('Authorization', 'Bearer '.$token);
    }

    public function test_api_update_details_saves_diagnosis_notes_and_fee_and_recalculates_tax(): void
    {
        $service = $this->makeService();

        $response = $this->patchJson('/api/v1/services/'.$service->id, [
            'diagnosis' => 'Mati total, cek kapasitor',
            'notes' => 'Ganti kapasitor dan uji',
            'service_fee' => 200000,
        ]);

        $service->refresh();
        $this->assertSame(350000.0, (float) $service->subtotalBeforeTax());

        $response->assertOk()
            ->assertJsonPath('data.diagnosis', 'Mati total, cek kapasitor')
            ->assertJsonPath('data.notes', 'Ganti kapasitor dan uji')
            ->assertJsonPath('data.service_fee', '200000.00')
            ->assertJsonPath('data.tax_amount', '34684.68');

        $this->assertDatabaseHas('services', [
            'id' => $service->id,
            'diagnosis' => 'Mati total, cek kapasitor',
            'notes' => 'Ganti kapasitor dan uji',
            'service_fee' => 200000,
        ]);

        $service->refresh();
        $this->assertSame(350000.0, (float) $service->subtotalBeforeTax());
        $this->assertSame(34684.68, (float) $service->tax_amount);

        $statusResponse = $this->patchJson('/api/v1/services/'.$service->id.'/status', [
            'status' => Service::STATUS_DIAMBIL,
        ]);

        $statusResponse->assertOk();

        $transaction = $service->refresh()->transaction;
        $this->assertNotNull($transaction);
        $this->assertSame(350000.0, (float) $transaction->subtotal);
        $this->assertSame(350000.0, (float) $transaction->total);
        $this->assertSame(34684.68, (float) $transaction->tax_amount);
    }

    public function test_api_update_details_rejects_negative_service_fee(): void
    {
        $service = $this->makeService();

        $this->patchJson('/api/v1/services/'.$service->id, [
            'service_fee' => -1,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('service_fee');

        $this->assertSame(0.0, (float) $service->refresh()->service_fee);
    }

    public function test_api_update_details_enforces_diagnosis_and_notes_limits(): void
    {
        $service = $this->makeService();

        $this->patchJson('/api/v1/services/'.$service->id, [
            'diagnosis' => str_repeat('a', 2001),
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('diagnosis');

        $this->patchJson('/api/v1/services/'.$service->id, [
            'notes' => str_repeat('b', 5001),
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('notes');
    }

    public function test_api_update_details_is_locked_after_selesai_diambil_or_batal(): void
    {
        $lockedStatuses = [
            Service::STATUS_SELESAI,
            Service::STATUS_DIAMBIL,
            Service::STATUS_BATAL,
        ];

        foreach ($lockedStatuses as $status) {
            $service = $this->makeService($status);
            $beforeDiagnosis = $service->diagnosis;
            $beforeNotes = $service->notes;
            $beforeFee = (float) $service->service_fee;

            $this->patchJson('/api/v1/services/'.$service->id, [
                'diagnosis' => 'Diagnosis baru',
                'notes' => 'Catatan baru',
                'service_fee' => 999999,
            ])
                ->assertStatus(422)
                ->assertJsonValidationErrors('detail');

            $service->refresh();
            $this->assertSame($beforeDiagnosis, $service->diagnosis);
            $this->assertSame($beforeNotes, $service->notes);
            $this->assertSame($beforeFee, (float) $service->service_fee);
        }
    }

    public function test_api_update_warranty_days_still_allowed_after_diambil(): void
    {
        $service = $this->makeService(Service::STATUS_DIAMBIL);
        $service->picked_up_at = now()->subDay();
        $service->save();

        $this->patchJson('/api/v1/services/'.$service->id, [
            'warranty_days' => 30,
        ])
            ->assertOk();

        $this->assertSame(30, (int) $service->refresh()->warranty_days);
        $this->assertDatabaseHas('warranties', [
            'type' => 'service',
            'reference_id' => $service->id,
            'status' => 'active',
        ]);
    }

    public function test_api_update_unknown_service_returns_404(): void
    {
        $this->patchJson('/api/v1/services/999999', [
            'diagnosis' => 'Diagnosis',
            'notes' => 'Catatan',
            'service_fee' => 1000,
        ])->assertNotFound();
    }

    private function makeService(
        string $status = Service::STATUS_MENUNGGU,
        float $serviceFee = 0,
        int $taxRate = 11,
    ): Service {
        $customer = Customer::create([
            'name' => 'Customer Detail',
            'phone' => '08123456789',
        ]);
        $category = Category::create(['name' => 'Sparepart '.Str::lower(Str::random(8))]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Layar',
            'sku' => 'LCD-'.Str::upper(Str::random(8)),
            'price' => 150000,
            'stock' => 10,
        ]);

        $service = Service::create([
            'customer_id' => $customer->id,
            'device' => 'iPhone 13',
            'complaint' => 'Layar mati',
            'diagnosis' => 'Layar rusak',
            'notes' => '',
            'service_fee' => $serviceFee,
            'tax_rate' => $taxRate,
            'tax_amount' => 0,
            'warranty_days' => 0,
            'status' => $status,
            'received_at' => now(),
        ]);

        ServiceItem::create([
            'service_id' => $service->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => 150000,
            'hpp' => 100000,
        ]);

        $subtotal = (float) $service->subtotalBeforeTax();
        $service->tax_amount = $taxRate <= 0
            ? 0.0
            : round($subtotal - ($subtotal * (100 / (100 + $taxRate))), 2);
        $service->save();

        return $service->refresh();
    }
}