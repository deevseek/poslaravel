<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Supplier;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductSerialNumberTest extends TestCase
{
    use RefreshDatabase;

    public function test_multiple_optional_serial_numbers_can_be_added_to_a_product(): void
    {
        $this->withoutMiddleware();
        $category = Category::create(['name' => 'Elektronik']);

        $response = $this->post(route('products.store'), $this->productPayload($category, [
            'serial_numbers_text' => "SN-001\nSN-002, SN-003",
        ]));

        $response->assertRedirect(route('products.index'));
        $product = Product::where('name', 'Produk Serial')->firstOrFail();
        $this->assertSame(['SN-001', 'SN-002', 'SN-003'], $product->serialNumbers()->pluck('serial_number')->all());
    }

    public function test_serial_numbers_can_be_entered_optionally_from_purchasing(): void
    {
        $this->withoutMiddleware();
        $category = Category::create(['name' => 'Elektronik']);
        $product = Product::create($this->productPayload($category));
        $supplier = Supplier::create(['name' => 'Supplier Serial']);

        $response = $this->post(route('purchases.store'), [
            'supplier_id' => $supplier->id,
            'purchase_date' => now()->toDateString(),
            'payment_status' => Purchase::STATUS_DEBT,
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 2,
                'price' => 75000,
                'pricing_mode' => Product::PRICING_MODE_MANUAL,
                'selling_price' => 100000,
                'retail_pricing_mode' => Product::PRICING_MODE_MANUAL,
                'retail_price' => 100000,
                'wholesale_pricing_mode' => Product::PRICING_MODE_MANUAL,
                'wholesale_price' => 95000,
                'serial_numbers_text' => "BUY-001\nBUY-002",
            ]],
        ]);

        $response->assertRedirect(route('purchases.index'));
        $this->assertDatabaseHas('product_serial_numbers', ['product_id' => $product->id, 'serial_number' => 'BUY-001']);
        $this->assertDatabaseHas('product_serial_numbers', ['product_id' => $product->id, 'serial_number' => 'BUY-002']);
    }

    public function test_purchasing_rejects_more_serial_numbers_than_item_quantity(): void
    {
        $this->withoutMiddleware();
        $category = Category::create(['name' => 'Elektronik']);
        $product = Product::create($this->productPayload($category));
        $supplier = Supplier::create(['name' => 'Supplier Serial']);

        $response = $this->from(route('purchases.create'))->post(route('purchases.store'), [
            'supplier_id' => $supplier->id,
            'purchase_date' => now()->toDateString(),
            'payment_status' => Purchase::STATUS_DEBT,
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 1,
                'price' => 75000,
                'pricing_mode' => Product::PRICING_MODE_MANUAL,
                'selling_price' => 100000,
                'retail_pricing_mode' => Product::PRICING_MODE_MANUAL,
                'retail_price' => 100000,
                'wholesale_pricing_mode' => Product::PRICING_MODE_MANUAL,
                'wholesale_price' => 95000,
                'serial_numbers_text' => "BUY-001\nBUY-002",
            ]],
        ]);

        $response->assertRedirect(route('purchases.create'));
        $response->assertSessionHasErrors('items.0.serial_numbers_text');
        $this->assertDatabaseCount('purchases', 0);
    }

    public function test_serial_number_can_be_used_to_search_products_purchases_and_pos(): void
    {
        $this->withoutMiddleware();
        $category = Category::create(['name' => 'Elektronik']);
        $matchedProduct = Product::create($this->productPayload($category, [
            'name' => 'Produk Dengan Serial',
            'sku' => 'SERIAL-MATCH',
        ]));
        $otherProduct = Product::create($this->productPayload($category, [
            'name' => 'Produk Lain',
            'sku' => 'SERIAL-OTHER',
        ]));
        $supplier = Supplier::create(['name' => 'Supplier Pencarian']);
        $purchase = Purchase::create([
            'supplier_id' => $supplier->id,
            'invoice_number' => 'PURCHASE-SERIAL',
            'purchase_date' => now()->toDateString(),
            'payment_status' => Purchase::STATUS_DEBT,
            'total_amount' => 75000,
        ]);
        $purchaseItem = PurchaseItem::create([
            'purchase_id' => $purchase->id,
            'product_id' => $matchedProduct->id,
            'quantity' => 1,
            'price' => 75000,
            'subtotal' => 75000,
        ]);

        $matchedProduct->serialNumbers()->create([
            'purchase_item_id' => $purchaseItem->id,
            'serial_number' => 'DEVICE-SN-98765',
        ]);

        $this->get(route('products.index', ['search' => 'sn-987']))
            ->assertOk()
            ->assertSee($matchedProduct->name)
            ->assertDontSee($otherProduct->name);

        $this->get(route('purchases.index', ['search' => 'SN-987']))
            ->assertOk()
            ->assertSee($purchase->invoice_number);

        $this->get(route('pos.index', ['search' => 'SN-987']))
            ->assertOk()
            ->assertSee($matchedProduct->name)
            ->assertDontSee($otherProduct->name);
    }

    public function test_pos_displays_quantity_and_serial_number_in_separate_fields(): void
    {
        $this->withoutMiddleware();
        $category = Category::create(['name' => 'Elektronik']);
        $product = Product::create($this->productPayload($category));
        $product->serialNumbers()->create(['serial_number' => 'DEVICE-SN-123']);

        $response = $this->get(route('pos.index'));

        $response->assertOk();
        $response->assertSee('Serial Number');
        $response->assertSee('id="quantity-'.$product->id.'" name="quantity" value="1" min="1" max="1" readonly', false);
        $response->assertSee('id="serial-number-'.$product->id.'" name="serial_number"', false);
    }

    public function test_pos_accepts_browser_string_quantity_for_a_serialized_product(): void
    {
        $this->withoutMiddleware();
        $category = Category::create(['name' => 'Elektronik']);
        $product = Product::create($this->productPayload($category));
        $product->serialNumbers()->create(['serial_number' => 'DEVICE-SN-123']);

        $response = $this->post(route('pos.cart.add'), [
            'product_id' => (string) $product->id,
            'quantity' => '1',
            'serial_number' => 'DEVICE-SN-123',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
        $this->assertSame([
            'quantity' => 1,
            'price' => 100000.0,
            'manual_price' => false,
            'serial_numbers' => ['DEVICE-SN-123'],
        ], session('cart')[$product->id]);
    }

    public function test_pos_allows_manual_price_update_for_a_serialized_product(): void
    {
        $this->withoutMiddleware();
        $category = Category::create(['name' => 'Elektronik']);
        $product = Product::create($this->productPayload($category));
        $product->serialNumbers()->create(['serial_number' => 'DEVICE-SN-123']);

        $response = $this
            ->withSession([
                'cart' => [
                    $product->id => [
                        'quantity' => 1,
                        'price' => 100000.0,
                        'manual_price' => false,
                        'serial_numbers' => ['DEVICE-SN-123'],
                    ],
                ],
            ])
            ->patch(route('pos.cart.update', $product), [
                'quantity' => '1',
                'price' => '87500',
            ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
        $this->assertSame([
            'quantity' => 1,
            'price' => 87500.0,
            'manual_price' => true,
            'serial_numbers' => ['DEVICE-SN-123'],
        ], session('cart')[$product->id]);
    }

    public function test_pos_sale_removes_only_the_sold_serial_number_from_inventory(): void
    {
        $this->withoutMiddleware();
        $category = Category::create(['name' => 'Elektronik']);
        $product = Product::create($this->productPayload($category, ['stock' => 3]));
        $product->serialNumbers()->createMany([
            ['serial_number' => 'LPX453A123'],
            ['serial_number' => 'LPX453B123'],
            ['serial_number' => 'LPX453C123'],
        ]);

        $this->post(route('pos.cart.add'), [
            'product_id' => $product->id,
            'quantity' => 1,
            'serial_number' => 'LPX453A123',
        ])->assertRedirect();

        $response = $this->post(route('pos.checkout'), [
            'payment_method' => 'cash',
            'paid_amount' => 100000,
            'discount' => 0,
            'tax_rate' => 0,
            'delivery_method' => 'pickup',
        ]);

        $response->assertRedirect();
        $this->assertSame(2, $product->fresh()->stock);
        $this->assertDatabaseMissing('product_serial_numbers', ['serial_number' => 'LPX453A123']);
        $this->assertDatabaseHas('product_serial_numbers', ['serial_number' => 'LPX453B123']);
        $this->assertDatabaseHas('product_serial_numbers', ['serial_number' => 'LPX453C123']);
        $this->assertDatabaseHas('transaction_items', [
            'product_id' => $product->id,
            'serial_numbers' => json_encode(['LPX453A123']),
        ]);

        $transaction = Transaction::with(['items.product', 'customer'])->firstOrFail();

        $this->get(route('pos.receipt', $transaction))
            ->assertOk()
            ->assertSee('SN: LPX453A123');

        $invoicePdfHtml = view('pos.invoice-a4-pdf', [
            'transaction' => $transaction,
            'store' => [],
            'receiver' => null,
            'warrantyTermLines' => [],
        ])->render();

        $this->assertStringContainsString('SN: LPX453A123', $invoicePdfHtml);
    }

    private function productPayload(Category $category, array $overrides = []): array
    {
        return array_merge([
            'category_id' => $category->id,
            'name' => 'Produk Serial',
            'sku' => 'SERIAL-TEST',
            'cost_price' => 75000,
            'price' => 100000,
            'pricing_mode' => Product::PRICING_MODE_MANUAL,
            'wholesale_pricing_mode' => Product::PRICING_MODE_MANUAL,
            'retail_pricing_mode' => Product::PRICING_MODE_MANUAL,
            'stock' => 2,
        ], $overrides);
    }
}
