<?php

namespace Tests\Feature;

use App\Models\CashSession;
use App\Models\Category;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use App\Tenancy\Middleware\InitializeTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class TransactionItemDiscountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([InitializeTenant::class]);

        CashSession::create(['opening_balance' => 0, 'active' => true]);

        \App\Models\Setting::updateOrCreate(
            ['key' => 'transaction_prefix'],
            ['value' => 'INV-'],
        );

        $user = User::factory()->create();
        $token = Str::random(60);
        $user->forceFill(['api_token' => hash('sha256', $token)])->save();
        $this->withHeader('Authorization', 'Bearer '.$token);
    }

    private function product(string $name, int $price): Product
    {
        $category = Category::create(['name' => 'Kategori '.$name]);

        return Product::create([
            'category_id' => $category->id,
            'name' => $name,
            'sku' => 'SKU-'.strtoupper(str_replace(' ', '-', $name)),
            'price' => $price,
            'cost_price' => (int) ($price / 2),
            'stock' => 20,
        ]);
    }

    public function test_item_discount_percent_and_nominal_then_transaction_discount(): void
    {
        $a = $this->product('Produk A', 50000);
        $b = $this->product('Produk B', 20000);

        $response = $this->postJson('/api/v1/transactions', [
            'payment_method' => 'cash',
            'paid_amount' => 100000,
            'discount_percent' => 10,
            'items' => [
                ['product_id' => $a->id, 'quantity' => 1, 'price' => 50000, 'discount_percent' => 10],
                ['product_id' => $b->id, 'quantity' => 1, 'price' => 20000, 'discount' => 5000],
            ],
        ]);

        $response->assertCreated();
        $transaction = $response->json('data');

        // 50.000 - 10% = 45.000; 20.000 - 5.000 = 15.000; base 60.000.
        // Diskon transaksi 10% dari base = 6.000; total 54.000.
        $this->assertSame(10000.0, (float) $transaction['item_discount']);
        $this->assertSame(6000.0, (float) $transaction['discount']);
        $this->assertSame(54000.0, (float) $transaction['total']);
        $this->assertSame(70000.0, (float) $transaction['subtotal']);

        $items = $transaction['items'];
        $this->assertSame(45000.0, (float) $items[0]['total']);
        $this->assertSame(5000.0, (float) $items[0]['discount']);
        $this->assertEquals(10.0, (float) $items[0]['discount_percent']);
        $this->assertSame(15000.0, (float) $items[1]['total']);
        $this->assertSame(5000.0, (float) $items[1]['discount']);
        $this->assertEquals(0.0, (float) $items[1]['discount_percent']);
    }

    public function test_item_nominal_above_subtotal_is_clamped_to_zero_line_total(): void
    {
        $a = $this->product('Produk Kecil', 10000);

        $response = $this->postJson('/api/v1/transactions', [
            'payment_method' => 'cash',
            'paid_amount' => 10000,
            'items' => [
                ['product_id' => $a->id, 'quantity' => 1, 'price' => 10000, 'discount' => 15000],
            ],
        ]);

        $response->assertCreated();
        $transaction = $response->json('data');

        $this->assertSame(10000.0, (float) $transaction['item_discount']);
        $this->assertSame(0.0, (float) $transaction['discount']);
        $this->assertSame(0.0, (float) $transaction['total']);
        $this->assertSame(0.0, (float) $transaction['items'][0]['total']);
    }

    public function test_client_total_and_subtotal_are_ignored_and_recalculated(): void
    {
        $a = $this->product('Produk C', 30000);

        $response = $this->postJson('/api/v1/transactions', [
            'payment_method' => 'cash',
            'paid_amount' => 54000,
            'subtotal' => 1,
            'total' => 1,
            'discount_percent' => 10,
            'items' => [
                ['product_id' => $a->id, 'quantity' => 2, 'price' => 30000],
            ],
        ]);

        $response->assertCreated();
        $transaction = $response->json('data');

        $this->assertSame(60000.0, (float) $transaction['subtotal']);
        $this->assertSame(6000.0, (float) $transaction['discount']);
        $this->assertSame(54000.0, (float) $transaction['total']);
        $this->assertSame(60000.0, (float) $transaction['items'][0]['total']);
    }

    public function test_receipt_exposes_item_discount_and_totals(): void
    {
        $a = $this->product('Produk D', 50000);

        $created = $this->postJson('/api/v1/transactions', [
            'payment_method' => 'cash',
            'paid_amount' => 50000,
            'items' => [
                ['product_id' => $a->id, 'quantity' => 1, 'price' => 50000, 'discount_percent' => 10],
            ],
        ])->assertCreated();

        $transactionId = $created->json('data.id');
        $receipt = $this->getJson("/api/v1/transactions/{$transactionId}/receipt")->assertOk();

        $item = $receipt->json('data.receipt.items.0');
        $this->assertSame(50000.0, (float) $item['gross_subtotal']);
        $this->assertSame(5000.0, (float) $item['discount']);
        $this->assertEquals(10.0, (float) $item['discount_percent']);
        $this->assertSame(45000.0, (float) $item['subtotal']);

        $totals = $receipt->json('data.receipt.totals');
        $this->assertSame(50000.0, (float) $totals['subtotal']);
        $this->assertSame(5000.0, (float) $totals['item_discount']);
        $this->assertSame(5000.0, (float) $totals['total_discount']);
        $this->assertSame(45000.0, (float) $totals['total']);
    }

    public function test_legacy_transaction_without_item_discount_still_receipts_correctly(): void
    {
        $a = $this->product('Produk Lama', 40000);

        $response = $this->postJson('/api/v1/transactions', [
            'payment_method' => 'cash',
            'paid_amount' => 35000,
            'discount' => 5000,
            'items' => [
                ['product_id' => $a->id, 'quantity' => 1, 'price' => 40000],
            ],
        ])->assertCreated();

        $transaction = $response->json('data');
        $this->assertSame(0.0, (float) $transaction['item_discount']);
        $this->assertSame(5000.0, (float) $transaction['discount']);
        $this->assertSame(35000.0, (float) $transaction['total']);

        $receipt = $this->getJson('/api/v1/transactions/'.$transaction['id'].'/receipt')->assertOk();
        $item = $receipt->json('data.receipt.items.0');
        $this->assertSame(40000.0, (float) $item['gross_subtotal']);
        $this->assertSame(0.0, (float) $item['discount']);
        $this->assertSame(40000.0, (float) $item['subtotal']);

        $totals = $receipt->json('data.receipt.totals');
        $this->assertSame(0.0, (float) $totals['item_discount']);
        $this->assertSame(5000.0, (float) $totals['total_discount']);
        $this->assertSame(35000.0, (float) $totals['total']);
    }
}