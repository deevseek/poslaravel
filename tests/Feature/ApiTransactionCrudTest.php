<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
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
