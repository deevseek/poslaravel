<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CashAccount;
use App\Models\Customer;
use App\Models\Finance;
use App\Models\Product;
use App\Models\Service;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiTransactionCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_transactions_store_creates_transaction_with_items(): void
    {
        $this->withoutMiddleware();

        $customer = Customer::create([
            'name' => 'Pelanggan API',
            'phone' => '08120000001',
        ]);

        $category = Category::create(['name' => 'Aksesoris']);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Mouse Wireless',
            'sku' => 'MS-001',
            'price' => 100000,
            'cost_price' => 65000,
            'stock' => 10,
        ]);

        $response = $this->postJson('/api/v1/transactions', [
            'customer_id' => $customer->id,
            'payment_method' => 'cash',
            'paid_amount' => 200000,
            'discount' => 0,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 2,
                    'price' => 100000,
                ],
            ],
        ]);

        $response->assertCreated();
        $response->assertJsonPath('data.total', '200000.00');
        $response->assertJsonPath('data.items.0.quantity', 2);
        $this->assertDatabaseCount('transactions', 1);
        $this->assertDatabaseCount('transaction_items', 1);
        $this->assertDatabaseHas('transaction_items', [
            'product_id' => $product->id,
            'hpp' => 65000,
            'subtotal_hpp' => 130000,
        ]);
        $this->assertDatabaseHas('finances', [
            'type' => 'income',
            'category' => 'Penjualan',
            'nominal' => 200000,
            'source' => 'pos',
            'reference_type' => 'pos',
            'impact_cash' => true,
        ]);
        $this->assertDatabaseHas('finances', [
            'type' => 'expense',
            'category' => 'HPP',
            'nominal' => 130000,
            'source' => 'pos',
            'reference_type' => 'pos',
            'impact_cash' => false,
        ]);
        $this->assertSame(200000.0, (float) CashAccount::where('name', 'Kas Toko')->value('balance'));
    }

    public function test_api_transactions_store_uses_next_highest_invoice_number_after_deleted_gap(): void
    {
        $this->withoutMiddleware();

        $date = now()->format('Ymd');

        Transaction::create([
            'invoice_number' => 'INV-'.$date.'-0001',
            'subtotal' => 100000,
            'discount' => 0,
            'total' => 100000,
            'payment_method' => 'cash',
            'paid_amount' => 100000,
            'change_amount' => 0,
        ]);

        Transaction::create([
            'invoice_number' => 'INV-'.$date.'-0003',
            'subtotal' => 300000,
            'discount' => 0,
            'total' => 300000,
            'payment_method' => 'cash',
            'paid_amount' => 300000,
            'change_amount' => 0,
        ]);

        $response = $this->postJson('/api/v1/transactions', [
            'payment_method' => 'cash',
            'paid_amount' => 50000,
            'subtotal' => 50000,
            'discount' => 0,
        ]);

        $response->assertCreated();
        $response->assertJsonPath('data.invoice_number', 'INV-'.$date.'-0004');
        $this->assertDatabaseHas('transactions', [
            'invoice_number' => 'INV-'.$date.'-0004',
        ]);
    }

    public function test_api_transactions_store_records_debt_as_receivable_finance(): void
    {
        $this->withoutMiddleware();

        $category = Category::create(['name' => 'Aksesoris']);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Keyboard',
            'sku' => 'KB-001',
            'price' => 150000,
            'cost_price' => 90000,
            'stock' => 5,
        ]);

        $response = $this->postJson('/api/v1/transactions', [
            'payment_method' => 'debt',
            'paid_amount' => 0,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 1,
                    'price' => 150000,
                ],
            ],
        ]);

        $response->assertCreated();
        $response->assertJsonPath('data.payment_method', 'debt');
        $response->assertJsonPath('data.paid_amount', '0.00');
        $this->assertDatabaseHas('finances', [
            'type' => 'income',
            'category' => 'Hutang',
            'nominal' => 150000,
            'source' => 'pos',
            'reference_type' => 'pos',
            'impact_cash' => false,
            'debt_direction' => 'in',
        ]);
        $this->assertDatabaseHas('finances', [
            'type' => 'expense',
            'category' => 'HPP',
            'nominal' => 90000,
            'source' => 'pos',
            'reference_type' => 'pos',
        ]);
        $this->assertSame(0.0, (float) CashAccount::where('name', 'Kas Toko')->value('balance'));
    }

    public function test_api_transactions_store_records_debt_down_payment_separately(): void
    {
        $this->withoutMiddleware();

        $response = $this->postJson('/api/v1/transactions', [
            'payment_method' => 'debt',
            'paid_amount' => 1500000,
            'subtotal' => 3500000,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.paid_amount', '1500000.00');

        $this->assertDatabaseHas('finances', [
            'category' => 'Penjualan',
            'nominal' => 1500000,
            'impact_cash' => true,
            'source' => 'pos',
        ]);
        $this->assertDatabaseHas('finances', [
            'category' => 'Hutang',
            'nominal' => 2000000,
            'impact_cash' => false,
            'debt_direction' => 'in',
            'source' => 'pos',
        ]);
        $this->assertSame(1500000.0, (float) CashAccount::where('name', 'Kas Toko')->value('balance'));
    }

    public function test_api_transactions_destroy_removes_pos_finance_postings(): void
    {
        $this->withoutMiddleware();

        $transaction = Transaction::create([
            'invoice_number' => 'INV-TEST-0002',
            'subtotal' => 100000,
            'discount' => 0,
            'total' => 100000,
            'payment_method' => 'cash',
            'paid_amount' => 100000,
            'change_amount' => 0,
        ]);

        CashAccount::updateOrCreate(
            ['name' => 'Kas Toko'],
            ['balance' => 100000]
        );

        Finance::create([
            'type' => 'income',
            'category' => 'Penjualan',
            'nominal' => 100000,
            'note' => 'Pembayaran POS - INV-TEST-0002',
            'recorded_at' => now()->toDateString(),
            'impact_cash' => true,
            'source' => 'pos',
            'reference_id' => $transaction->id,
            'reference_type' => 'pos',
        ]);

        $response = $this->deleteJson('/api/v1/transactions/'.$transaction->id);

        $response->assertOk();
        $this->assertDatabaseMissing('finances', [
            'reference_id' => $transaction->id,
            'reference_type' => 'pos',
        ]);
        $this->assertSame(0.0, (float) CashAccount::where('name', 'Kas Toko')->value('balance'));
    }

    public function test_api_transactions_destroy_rejects_when_linked_to_service(): void
    {
        $this->withoutMiddleware();

        $transaction = Transaction::create([
            'invoice_number' => 'INV-TEST-0001',
            'subtotal' => 100000,
            'discount' => 0,
            'total' => 100000,
            'payment_method' => 'cash',
            'paid_amount' => 100000,
            'change_amount' => 0,
        ]);

        Service::create([
            'transaction_id' => $transaction->id,
            'device' => 'Laptop Asus',
            'complaint' => 'Mati total',
            'status' => Service::STATUS_MENUNGGU,
            'service_fee' => 0,
        ]);

        $response = $this->deleteJson('/api/v1/transactions/'.$transaction->id);

        $response->assertStatus(422);
        $response->assertJson([
            'message' => 'Transaksi ini terhubung dengan data service dan tidak dapat dihapus.',
        ]);
        $this->assertDatabaseHas('transactions', ['id' => $transaction->id]);
    }
}
