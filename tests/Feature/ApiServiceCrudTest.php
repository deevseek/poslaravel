<?php

namespace Tests\Feature;

use App\Models\CashAccount;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Finance;
use App\Models\Product;
use App\Models\Service;
use App\Models\ServiceItem;
use App\Models\StockMovement;
use App\Models\Warranty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiServiceCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_service_fee_is_recorded_without_creating_a_product(): void
    {
        $this->withoutMiddleware();

        $customer = Customer::create([
            'name' => 'Customer Jasa API',
            'phone' => '081234567891',
        ]);
        $service = Service::create([
            'customer_id' => $customer->id,
            'device' => 'Printer',
            'complaint' => 'Hasil bergaris',
            'status' => Service::STATUS_MENUNGGU,
            'service_fee' => 75000,
        ]);

        $response = $this->patchJson('/api/v1/services/'.$service->id.'/status', [
            'status' => Service::STATUS_DIAMBIL,
        ]);

        $response->assertOk();
        $this->assertDatabaseCount('products', 0);
        $this->assertDatabaseHas('transaction_items', [
            'transaction_id' => $service->refresh()->transaction_id,
            'product_id' => null,
            'product_name' => 'Jasa Service',
            'product_sku' => 'SERVICE-FEE',
            'price' => 75000,
        ]);
    }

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

    public function test_api_services_store_calculates_inclusive_tax_from_service_fee(): void
    {
        $this->withoutMiddleware();

        $customer = Customer::create([
            'name' => 'Customer Tax',
            'phone' => '0855555555',
        ]);

        $response = $this->postJson('/api/v1/services', [
            'customer_id' => $customer->id,
            'device' => 'Asus ROG',
            'complaint' => 'Overheat',
            'service_fee' => 112000,
            'tax_rate' => 12,
        ]);

        $response->assertCreated();
        $response->assertJsonPath('data.service_fee', '112000.00');
        $response->assertJsonPath('data.tax_rate', '12.00');
        $response->assertJsonPath('data.tax_amount', '12000.00');
        $this->assertDatabaseHas('services', [
            'customer_id' => $customer->id,
            'device' => 'Asus ROG',
            'tax_amount' => 12000,
        ]);
    }

    public function test_api_services_add_item_recalculates_inclusive_tax_from_service_and_sparepart(): void
    {
        $this->withoutMiddleware();

        $customer = Customer::create([
            'name' => 'Customer Sparepart Tax',
            'phone' => '0855555556',
        ]);

        $service = Service::create([
            'customer_id' => $customer->id,
            'device' => 'Asus TUF',
            'complaint' => 'Fan noise',
            'service_fee' => 112000,
            'tax_rate' => 12,
            'tax_amount' => 12000,
            'status' => Service::STATUS_MENUNGGU,
        ]);

        $category = Category::create(['name' => 'Sparepart']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Cooling Fan',
            'sku' => 'FAN-001',
            'price' => 56000,
            'stock' => 10,
        ]);

        $response = $this->postJson('/api/v1/services/' . $service->id . '/items', [
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $response->assertCreated();
        $response->assertJsonPath('data.tax_amount', '18000.00');
        $this->assertDatabaseHas('services', [
            'id' => $service->id,
            'tax_amount' => 18000,
        ]);
    }

    public function test_api_services_add_item_uses_customer_category_price_when_price_tier_not_sent(): void
    {
        $this->withoutMiddleware();

        $customer = Customer::create([
            'name' => 'Customer Pedagang Besar',
            'phone' => '0855555557',
            'category' => 'pelanggan pedagang besar',
        ]);

        $service = Service::create([
            'customer_id' => $customer->id,
            'device' => 'Asus TUF',
            'complaint' => 'Fan noise',
            'service_fee' => 0,
            'tax_rate' => 0,
            'tax_amount' => 0,
            'status' => Service::STATUS_MENUNGGU,
        ]);

        $category = Category::create(['name' => 'Sparepart']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Cooling Fan Pro',
            'sku' => 'FAN-002',
            'price' => 100000,
            'wholesale_price' => 80000,
            'retail_price' => 90000,
            'stock' => 10,
        ]);

        $response = $this->postJson('/api/v1/services/' . $service->id . '/items', [
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('service_items', [
            'service_id' => $service->id,
            'product_id' => $product->id,
            'price' => 80000,
            'total' => 80000,
        ]);
    }

    public function test_api_services_add_item_can_override_price_tier_from_request(): void
    {
        $this->withoutMiddleware();

        $customer = Customer::create([
            'name' => 'Customer Biasa',
            'phone' => '0855555558',
            'category' => 'pelanggan biasa',
        ]);

        $service = Service::create([
            'customer_id' => $customer->id,
            'device' => 'Asus TUF',
            'complaint' => 'Fan noise',
            'service_fee' => 0,
            'tax_rate' => 0,
            'tax_amount' => 0,
            'status' => Service::STATUS_MENUNGGU,
        ]);

        $category = Category::create(['name' => 'Sparepart']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Cooling Fan Max',
            'sku' => 'FAN-003',
            'price' => 100000,
            'wholesale_price' => 75000,
            'retail_price' => 85000,
            'stock' => 10,
        ]);

        $response = $this->postJson('/api/v1/services/' . $service->id . '/items', [
            'product_id' => $product->id,
            'quantity' => 1,
            'price_tier' => 'retail',
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('service_items', [
            'service_id' => $service->id,
            'product_id' => $product->id,
            'price' => 85000,
            'total' => 85000,
        ]);
    }

    public function test_api_service_notify_whatsapp_returns_whatsapp_link_from_system_template(): void
    {
        $this->withoutMiddleware();

        $customer = Customer::create([
            'name' => 'Customer Notify',
            'phone' => '08123456789',
        ]);

        $service = Service::create([
            'customer_id' => $customer->id,
            'device' => 'Samsung A54',
            'complaint' => 'Mati total',
            'status' => Service::STATUS_MENUNGGU,
            'service_fee' => 0,
        ]);

        $response = $this->postJson('/api/v1/services/' . $service->id . '/notify-whatsapp', [
            'template' => 'created',
        ]);

        $response->assertOk();
        $response->assertJsonPath('data.service_id', $service->id);
        $response->assertJsonPath('data.template', 'created');
        $response->assertJsonPath('data.recipient_phone', '08123456789');
        $response->assertJsonPath('data.notification.key', 'created');
        $response->assertJsonPath('data.notification.link', 'https://wa.me/628123456789?text=' . urlencode($response->json('data.notification.message')));
        $response->assertJsonPath('data.notification.web_link', 'https://web.whatsapp.com/send?phone=628123456789&text=' . urlencode($response->json('data.notification.message')));
    }


    public function test_api_service_notify_whatsapp_returns_error_when_customer_phone_invalid(): void
    {
        $this->withoutMiddleware();

        $customer = Customer::create([
            'name' => 'Customer No Phone',
            'phone' => null,
        ]);

        $service = Service::create([
            'customer_id' => $customer->id,
            'device' => 'Samsung A14',
            'complaint' => 'Layar blank',
            'status' => Service::STATUS_MENUNGGU,
            'service_fee' => 0,
        ]);

        $response = $this->postJson('/api/v1/services/' . $service->id . '/notify-whatsapp', [
            'template' => 'created',
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'message' => 'Nomor WhatsApp customer tidak valid.',
        ]);
    }

    public function test_api_service_notify_whatsapp_returns_validation_error_when_template_invalid(): void
    {
        $this->withoutMiddleware();

        $customer = Customer::create([
            'name' => 'Customer Notify Invalid',
            'phone' => '08111111111',
        ]);

        $service = Service::create([
            'customer_id' => $customer->id,
            'device' => 'Samsung S21',
            'complaint' => 'Restart sendiri',
            'status' => Service::STATUS_MENUNGGU,
            'service_fee' => 0,
        ]);

        $response = $this->postJson('/api/v1/services/' . $service->id . '/notify-whatsapp', [
            'template' => 'invalid-template',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['template']);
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

    public function test_api_services_destroy_restores_sparepart_stock_and_removes_finance_records(): void
    {
        $this->withoutMiddleware();

        $customer = Customer::create([
            'name' => 'Customer API Delete Stock',
            'phone' => '0888888888',
        ]);
        $category = Category::create(['name' => 'Sparepart']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Speaker Module',
            'sku' => 'SPK-API-001',
            'price' => 75000,
            'cost_price' => 45000,
            'stock' => 6,
        ]);
        $service = Service::create([
            'customer_id' => $customer->id,
            'device' => 'iPhone XR',
            'complaint' => 'Speaker mati',
            'status' => Service::STATUS_DIAMBIL,
            'service_fee' => 25000,
        ]);

        ServiceItem::create([
            'service_id' => $service->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => 75000,
            'hpp' => 45000,
        ]);
        StockMovement::create([
            'product_id' => $product->id,
            'type' => StockMovement::TYPE_OUT,
            'source' => 'service',
            'reference' => $service->id,
            'quantity' => 1,
            'note' => 'Penggunaan untuk service ' . $service->service_number,
        ]);
        Finance::create([
            'reference_type' => 'service',
            'reference_id' => $service->id,
            'type' => 'income',
            'category' => 'Penjualan',
            'nominal' => 100000,
            'note' => 'Pembayaran Service - API',
            'recorded_at' => now()->toDateString(),
            'impact_cash' => true,
            'source' => 'service',
        ]);
        CashAccount::query()->updateOrCreate(['name' => 'Kas Toko'], ['balance' => 100000]);

        $response = $this->deleteJson('/api/v1/services/' . $service->id);

        $response->assertOk();
        $this->assertDatabaseMissing('services', ['id' => $service->id]);
        $this->assertDatabaseMissing('stock_movements', [
            'source' => 'service',
            'reference' => (string) $service->id,
        ]);
        $this->assertDatabaseMissing('finances', [
            'reference_type' => 'service',
            'reference_id' => $service->id,
        ]);
        $this->assertSame(6, (int) $product->refresh()->stock);
        $this->assertSame(0, (int) CashAccount::where('name', 'Kas Toko')->value('balance'));
    }

    public function test_api_updating_warranty_days_after_service_was_picked_up_creates_service_warranty(): void
    {
        $this->withoutMiddleware();

        $pickedUpAt = now()->subDays(2)->setTime(15, 30);
        $customer = Customer::create([
            'name' => 'Customer API Warranty Late',
            'phone' => '0899999999',
        ]);
        $service = Service::create([
            'customer_id' => $customer->id,
            'device' => 'Laptop Acer API',
            'complaint' => 'Mati total',
            'service_fee' => 600000,
            'warranty_days' => 0,
            'status' => Service::STATUS_DIAMBIL,
            'picked_up_at' => $pickedUpAt,
        ]);

        $response = $this->putJson('/api/v1/services/' . $service->id, [
            'diagnosis' => 'Done',
            'notes' => 'OK',
            'service_fee' => 600000,
            'tax_rate' => 0,
            'warranty_days' => 30,
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('warranties', [
            'type' => Warranty::TYPE_SERVICE,
            'reference_id' => $service->id,
            'customer_id' => $customer->id,
            'start_date' => $pickedUpAt->toDateString(),
            'end_date' => $pickedUpAt->copy()->addDays(30)->toDateString(),
            'status' => Warranty::STATUS_ACTIVE,
        ]);
    }

    public function test_api_service_receipt_and_invoice_use_same_58_80_template(): void
    {
        $this->withoutMiddleware();

        $customer = Customer::create([
            'name' => 'Customer Template 58 80',
            'phone' => '0877777777',
        ]);
        $category = Category::create(['name' => 'Sparepart Template']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Cooling Fan Template',
            'sku' => 'FAN-TPL-001',
            'price' => 56000,
            'stock' => 10,
        ]);
        $service = Service::create([
            'customer_id' => $customer->id,
            'device' => 'iPhone 13',
            'complaint' => 'Layarnya rusak',
            'status' => Service::STATUS_MENUNGGU,
            'service_fee' => 75000,
            'tax_rate' => 0,
            'tax_amount' => 0,
            'warranty_days' => 30,
        ]);

        $this->postJson('/api/v1/services/' . $service->id . '/items', [
            'product_id' => $product->id,
            'quantity' => 1,
        ])->assertCreated();

        $this->patchJson('/api/v1/services/' . $service->id . '/status', [
            'status' => Service::STATUS_DIAMBIL,
        ])->assertOk();

        $receipt = $this->getJson('/api/v1/services/' . $service->id . '/receipt')
            ->assertOk();

        $receipt->assertJsonPath('data.template.template', 'service_receipt');
        $receipt->assertJsonPath('data.template.paper_sizes.0', '58');
        $receipt->assertJsonPath('data.template.paper_sizes.1', '80');
        $receipt->assertJsonPath('data.template.header.deposit', 0);
        $receipt->assertJsonPath('data.template.items.0.name', 'Cooling Fan Template');
        $receipt->assertJsonPath('data.template.items.0.unit_price', 56000);
        $receipt->assertJsonPath('data.template.items.1.name', 'Jasa Service');
        $receipt->assertJsonPath('data.template.items.1.unit_price', 75000);
        $receipt->assertJsonPath('data.template.totals.total', 131000);
        $receipt->assertJsonStructure([
            'data' => [
                'template' => [
                    'store',
                    'header',
                    'items',
                    'warranty_items',
                    'totals',
                    'warranty_terms',
                    'footer',
                    'paper_sizes',
                ],
            ],
        ]);

        $invoice = $this->getJson('/api/v1/services/' . $service->id . '/invoice')
            ->assertOk();

        $invoice->assertJsonPath('data.template.template', 'service_invoice');
        $invoice->assertJsonPath('data.template.paper_sizes.0', '58');
        $invoice->assertJsonPath('data.template.paper_sizes.1', '80');
        $invoice->assertJsonPath('data.template.items.1.name', 'Jasa Service');
        $invoice->assertJsonPath('data.template.items.1.unit_price', 75000);
        $invoice->assertJsonPath('data.template.totals.total', 131000);
        $invoice->assertJsonPath('data.template.warranty_items.0.days', 30);
        $invoice->assertJsonStructure([
            'data' => [
                'template' => [
                    'store',
                    'header',
                    'items',
                    'warranty_items',
                    'totals',
                    'warranty_terms',
                    'footer',
                    'paper_sizes',
                ],
            ],
        ]);
    }

}
