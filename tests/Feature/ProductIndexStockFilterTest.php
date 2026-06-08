<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductIndexStockFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_index_can_filter_out_of_stock_products(): void
    {
        $this->withoutMiddleware();

        $category = Category::create(['name' => 'Aksesoris']);

        $outOfStockProduct = Product::create([
            'category_id' => $category->id,
            'name' => 'Kabel HDMI Kosong',
            'sku' => '0000000000017',
            'price' => 50000,
            'stock' => 0,
        ]);

        $inStockProduct = Product::create([
            'category_id' => $category->id,
            'name' => 'Mouse Wireless Ready',
            'sku' => '0000000000024',
            'price' => 150000,
            'stock' => 8,
        ]);

        $response = $this->get(route('products.index', ['stock_scope' => 'out_of_stock']));

        $response->assertOk();
        $response->assertSee('Stok Habis');
        $response->assertSee($outOfStockProduct->name);
        $response->assertDontSee($inStockProduct->name);
    }

    public function test_api_product_index_can_filter_out_of_stock_products(): void
    {
        $this->withoutMiddleware();

        $category = Category::create(['name' => 'Sparepart']);

        $outOfStockProduct = Product::create([
            'category_id' => $category->id,
            'name' => 'Adaptor Kosong API',
            'sku' => '0000000000031',
            'price' => 75000,
            'stock' => 0,
        ]);

        $inStockProduct = Product::create([
            'category_id' => $category->id,
            'name' => 'Charger Ready API',
            'sku' => '0000000000048',
            'price' => 95000,
            'stock' => 5,
        ]);

        $response = $this->getJson('/api/v1/products?stock_scope=out_of_stock');

        $response->assertOk();
        $response->assertJsonFragment(['name' => $outOfStockProduct->name]);
        $response->assertJsonMissing(['name' => $inStockProduct->name]);
        $response->assertJsonPath('meta.total', 1);
    }
}
