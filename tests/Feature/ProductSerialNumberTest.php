<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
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
