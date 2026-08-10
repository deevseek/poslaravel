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
use App\Models\Transaction;
use App\Models\Warranty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_settling_legacy_service_debt_counts_deposit_and_does_not_create_negative_receivable(): void
    {
        $this->withoutMiddleware();

        $customer = Customer::create([
            'name' => 'Legacy Deposit Customer',
            'phone' => '081234567890',
        ]);
        $transaction = Transaction::create([
            'invoice_number' => 'SRV-LEGACY-DP',
            'customer_id' => $customer->id,
            'subtotal' => 950000,
            'total' => 950000,
            'payment_method' => 'debt',
            'paid_amount' => 0,
            'change_amount' => 0,
        ]);
        $service = Service::create([
            'customer_id' => $customer->id,
            'transaction_id' => $transaction->id,
            'device' => 'Laptop',
            'complaint' => 'Legacy transaction',
            'status' => Service::STATUS_DIAMBIL,
            'deposit' => 400000,
            'service_fee' => 950000,
        ]);
        Finance::create([
            'reference_type' => 'service',
            'reference_id' => $service->id,
            'type' => 'income',
            'category' => 'Hutang',
            'nominal' => 550000,
            'note' => 'Piutang Service - SRV-LEGACY-DP',
            'recorded_at' => now()->toDateString(),
            'impact_cash' => false,
            'source' => 'service',
            'debt_direction' => 'in',
        ]);

        $response = $this->post(route('services.settle-debt', $service));

        $response->assertRedirect();
        $this->assertSame(950000.0, (float) $transaction->refresh()->paid_amount);
        $this->assertSame(0.0, (float) Finance::query()
            ->where('reference_type', 'service')
            ->where('reference_id', $service->id)
            ->where('category', 'Hutang')
            ->sum('nominal'));
        $this->assertDatabaseHas('finances', [
            'reference_type' => 'service',
            'reference_id' => $service->id,
            'category' => 'Hutang',
            'nominal' => -550000,
        ]);
        $this->assertSame(550000.0, (float) CashAccount::where('name', 'Kas Toko')->value('balance'));
    }

    public function test_settled_service_is_not_shown_as_outstanding_when_legacy_ledger_is_stale(): void
    {
        $this->withoutMiddleware();

        $customer = Customer::create(['name' => 'Settled Customer', 'phone' => '081200000001']);
        $transaction = Transaction::create([
            'invoice_number' => 'SRV-SETTLED-STALE',
            'customer_id' => $customer->id,
            'subtotal' => 950000,
            'total' => 950000,
            'payment_method' => 'debt',
            'paid_amount' => 950000,
            'change_amount' => 0,
        ]);
        $service = Service::create([
            'customer_id' => $customer->id,
            'transaction_id' => $transaction->id,
            'device' => 'Laptop',
            'complaint' => 'Stale finance ledger',
            'status' => Service::STATUS_DIAMBIL,
            'deposit' => 400000,
            'service_fee' => 950000,
        ]);
        Finance::create([
            'reference_type' => 'service',
            'reference_id' => $service->id,
            'type' => 'income',
            'category' => 'Hutang',
            'nominal' => 550000,
            'note' => 'Piutang Service - SRV-SETTLED-STALE',
            'recorded_at' => now()->toDateString(),
            'impact_cash' => false,
            'source' => 'service',
            'debt_direction' => 'in',
        ]);

        $this->get(route('finances.index'))
            ->assertOk()
            ->assertViewHas('outstandingDebtCustomer', 0.0);

        $this->get(route('finances.debt-report', [
            'period' => 'year',
            'year' => now()->format('Y'),
        ]))
            ->assertOk()
            ->assertDontSee('SRV-SETTLED-STALE');
    }

    public function test_service_fee_is_recorded_without_creating_a_product(): void
    {
        $this->withoutMiddleware();

        $customer = Customer::create([
            'name' => 'Customer Jasa',
            'phone' => '081234567890',
        ]);
        $service = Service::create([
            'customer_id' => $customer->id,
            'device' => 'Laptop',
            'complaint' => 'Tidak menyala',
            'status' => Service::STATUS_MENUNGGU,
            'service_fee' => 150000,
        ]);

        $response = $this->post(route('services.status', $service), [
            'status' => Service::STATUS_DIAMBIL,
            'payment_method' => 'cash',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseCount('products', 0);
        $this->assertDatabaseHas('transaction_items', [
            'transaction_id' => $service->refresh()->transaction_id,
            'product_id' => null,
            'product_name' => 'Jasa Service',
            'product_sku' => 'SERVICE-FEE',
            'price' => 150000,
        ]);
    }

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

    public function test_services_destroy_restores_sparepart_stock_and_removes_finance_records(): void
    {
        $this->withoutMiddleware();

        $customer = Customer::create([
            'name' => 'Customer Delete Stock',
            'phone' => '0877777777',
        ]);
        $category = Category::create(['name' => 'Sparepart']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'LCD Panel',
            'sku' => 'LCD-DEL-001',
            'price' => 150000,
            'cost_price' => 100000,
            'stock' => 10,
        ]);
        $service = Service::create([
            'customer_id' => $customer->id,
            'device' => 'Dell Inspiron',
            'complaint' => 'LCD rusak',
            'status' => Service::STATUS_DIAMBIL,
            'service_fee' => 50000,
        ]);

        ServiceItem::create([
            'service_id' => $service->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => 150000,
            'hpp' => 100000,
        ]);
        StockMovement::create([
            'product_id' => $product->id,
            'type' => StockMovement::TYPE_OUT,
            'source' => 'service',
            'reference' => $service->id,
            'quantity' => 2,
            'note' => 'Penggunaan untuk service ' . $service->service_number,
        ]);
        Finance::create([
            'reference_type' => 'service',
            'reference_id' => $service->id,
            'type' => 'income',
            'category' => 'Penjualan',
            'nominal' => 350000,
            'note' => 'Pembayaran Service - TEST',
            'recorded_at' => now()->toDateString(),
            'impact_cash' => true,
            'source' => 'service',
        ]);
        CashAccount::query()->updateOrCreate(['name' => 'Kas Toko'], ['balance' => 350000]);

        $this->assertSame(8, (int) $product->refresh()->stock);

        $response = $this->delete(route('services.destroy', $service));

        $response->assertRedirect(route('services.index'));
        $this->assertDatabaseMissing('services', ['id' => $service->id]);
        $this->assertDatabaseMissing('service_items', ['service_id' => $service->id]);
        $this->assertDatabaseMissing('stock_movements', [
            'source' => 'service',
            'reference' => (string) $service->id,
        ]);
        $this->assertDatabaseMissing('finances', [
            'reference_type' => 'service',
            'reference_id' => $service->id,
        ]);
        $this->assertSame(10, (int) $product->refresh()->stock);
        $this->assertSame(0, (int) CashAccount::where('name', 'Kas Toko')->value('balance'));
    }

    public function test_updating_warranty_days_after_service_was_picked_up_creates_service_warranty(): void
    {
        $this->withoutMiddleware();

        $pickedUpAt = now()->subDays(2)->setTime(15, 30);
        $customer = Customer::create([
            'name' => 'Customer Warranty Late',
            'phone' => '0888888888',
        ]);
        $service = Service::create([
            'customer_id' => $customer->id,
            'device' => 'Laptop Acer',
            'complaint' => 'Mati total',
            'service_fee' => 600000,
            'warranty_days' => 0,
            'status' => Service::STATUS_DIAMBIL,
            'picked_up_at' => $pickedUpAt,
        ]);

        $response = $this->patch(route('services.update', $service), [
            'diagnosis' => 'Done',
            'notes' => 'OK',
            'service_fee' => 600000,
            'tax_rate' => 0,
            'warranty_days' => 30,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('warranties', [
            'type' => Warranty::TYPE_SERVICE,
            'reference_id' => $service->id,
            'customer_id' => $customer->id,
            'start_date' => $pickedUpAt->toDateString(),
            'end_date' => $pickedUpAt->copy()->addDays(30)->toDateString(),
            'status' => Warranty::STATUS_ACTIVE,
        ]);
    }

}
