<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Service;
use App\Models\Setting;
use App\Models\ServiceItem;
use App\Services\ServiceWhatsAppNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceWhatsAppNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_in_progress_notification_shows_service_fee_when_only_service_fee_is_filled(): void
    {
        $service = $this->createServiceWithCosts(serviceFee: 120000, sparepartTotal: 0);

        $notification = app(ServiceWhatsAppNotification::class)->forService($service);
        $inProgressMessage = collect($notification['items'])->firstWhere('key', 'in_progress')['message'];

        $this->assertStringContainsString('Biaya jasa: Rp 120.000', $inProgressMessage);
        $this->assertStringNotContainsString('Biaya sparepart:', $inProgressMessage);
        $this->assertStringNotContainsString('Total biaya (jasa + sparepart):', $inProgressMessage);
    }

    public function test_in_progress_notification_shows_sparepart_cost_when_only_sparepart_is_filled(): void
    {
        $service = $this->createServiceWithCosts(serviceFee: 0, sparepartTotal: 85000);

        $notification = app(ServiceWhatsAppNotification::class)->forService($service);
        $inProgressMessage = collect($notification['items'])->firstWhere('key', 'in_progress')['message'];

        $this->assertStringContainsString('Biaya sparepart: Rp 85.000', $inProgressMessage);
        $this->assertStringNotContainsString('Biaya jasa:', $inProgressMessage);
        $this->assertStringNotContainsString('Total biaya (jasa + sparepart):', $inProgressMessage);
    }

    public function test_in_progress_notification_shows_total_cost_when_both_service_fee_and_sparepart_are_filled(): void
    {
        $service = $this->createServiceWithCosts(serviceFee: 50000, sparepartTotal: 125000);

        $notification = app(ServiceWhatsAppNotification::class)->forService($service);
        $inProgressMessage = collect($notification['items'])->firstWhere('key', 'in_progress')['message'];

        $this->assertStringContainsString('Total biaya (jasa + sparepart): Rp 175.000', $inProgressMessage);
        $this->assertStringNotContainsString('Biaya jasa:', $inProgressMessage);
        $this->assertStringNotContainsString('Biaya sparepart:', $inProgressMessage);
    }


    public function test_service_review_notification_contains_google_review_link(): void
    {
        Setting::setValue(Setting::GOOGLE_REVIEW_URL, 'https://g.page/r/service-review/review');

        $service = $this->createServiceWithCosts(serviceFee: 50000, sparepartTotal: 0);

        $notification = app(ServiceWhatsAppNotification::class)->forService($service);
        $reviewMessage = collect($notification['items'])->firstWhere('key', 'review')['message'];

        $this->assertStringContainsString('https://g.page/r/service-review/review', $reviewMessage);
    }

    private function createServiceWithCosts(float $serviceFee, float $sparepartTotal): Service
    {
        $customer = Customer::create([
            'name' => 'Budi',
            'phone' => '08123456789',
        ]);

        $service = Service::create([
            'customer_id' => $customer->id,
            'device' => 'Laptop',
            'complaint' => 'Tidak nyala',
            'service_fee' => $serviceFee,
            'status' => Service::STATUS_DIKERJAKAN,
        ]);

        if ($sparepartTotal > 0) {
            $category = Category::create(['name' => 'Sparepart']);
            $product = Product::create([
                'category_id' => $category->id,
                'name' => 'Part Tes',
                'sku' => 'SKU-' . uniqid(),
                'price' => $sparepartTotal,
                'stock' => 10,
            ]);

            ServiceItem::create([
                'service_id' => $service->id,
                'product_id' => $product->id,
                'quantity' => 1,
                'price' => $sparepartTotal,
                'total' => $sparepartTotal,
            ]);
        }

        return $service->fresh();
    }
}
