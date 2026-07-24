<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductSkuEditTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_sku_is_generated_automatically_when_product_is_created(): void
    {
        $this->withoutMiddleware();

        $category = Category::create(['name' => 'Sparepart']);

        $response = $this->post(route('products.store'), [
            'category_id' => $category->id,
            'name' => 'Keyboard Otomatis',
            'sku' => '1234560000012',
            'cost_price' => 100000,
            'price' => 150000,
            'pricing_mode' => Product::PRICING_MODE_MANUAL,
            'wholesale_pricing_mode' => Product::PRICING_MODE_MANUAL,
            'retail_pricing_mode' => Product::PRICING_MODE_MANUAL,
            'stock' => 5,
        ]);

        $response->assertRedirect(route('products.index'));

        $product = Product::where('name', 'Keyboard Otomatis')->firstOrFail();

        $this->assertMatchesRegularExpression('/^[0-9]{13}$/', $product->sku);
        $this->assertTrue(Product::hasValidEan13CheckDigit($product->sku));
        $this->assertNotSame('1234560000012', $product->sku);
    }

    public function test_product_sku_can_be_updated_to_a_valid_ean13_value(): void
    {
        $this->withoutMiddleware();

        $category = Category::create(['name' => 'Sparepart']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'LCD Original',
            'sku' => '2107240000017',
            'cost_price' => 100000,
            'price' => 150000,
            'pricing_mode' => Product::PRICING_MODE_MANUAL,
            'wholesale_pricing_mode' => Product::PRICING_MODE_MANUAL,
            'retail_pricing_mode' => Product::PRICING_MODE_MANUAL,
            'stock' => 5,
        ]);

        $response = $this->put(route('products.update', $product), [
            'category_id' => $category->id,
            'name' => 'LCD Original',
            'sku' => '1234560000012',
            'cost_price' => 100000,
            'price' => 150000,
            'pricing_mode' => Product::PRICING_MODE_MANUAL,
            'wholesale_pricing_mode' => Product::PRICING_MODE_MANUAL,
            'wholesale_price' => null,
            'retail_pricing_mode' => Product::PRICING_MODE_MANUAL,
            'retail_price' => null,
            'stock' => 5,
        ]);

        $response->assertRedirect(route('products.index', ['page' => 1]));
        $this->assertSame('1234560000012', $product->refresh()->sku);
    }

    public function test_product_index_does_not_overwrite_an_edited_ean13_sku(): void
    {
        $this->withoutMiddleware();

        $category = Category::create(['name' => 'Sparepart']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Baterai Custom',
            'sku' => '1234560000029',
            'price' => 200000,
            'stock' => 3,
        ]);

        $this->get(route('products.index'))->assertOk();

        $this->assertSame('1234560000029', $product->refresh()->sku);
    }

    public function test_product_sku_update_rejects_invalid_ean13_check_digit(): void
    {
        $this->withoutMiddleware();

        $category = Category::create(['name' => 'Aksesoris']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Mouse Custom',
            'sku' => '2107240000017',
            'price' => 150000,
            'pricing_mode' => Product::PRICING_MODE_MANUAL,
            'wholesale_pricing_mode' => Product::PRICING_MODE_MANUAL,
            'retail_pricing_mode' => Product::PRICING_MODE_MANUAL,
            'stock' => 5,
        ]);

        $response = $this->from(route('products.edit', $product))->put(route('products.update', $product), [
            'category_id' => $category->id,
            'name' => 'Mouse Custom',
            'sku' => '1234560000013',
            'price' => 150000,
            'pricing_mode' => Product::PRICING_MODE_MANUAL,
            'wholesale_pricing_mode' => Product::PRICING_MODE_MANUAL,
            'retail_pricing_mode' => Product::PRICING_MODE_MANUAL,
            'stock' => 5,
        ]);

        $response->assertRedirect(route('products.edit', $product));
        $response->assertSessionHasErrors('sku');
        $this->assertSame('2107240000017', $product->refresh()->sku);
    }
}
