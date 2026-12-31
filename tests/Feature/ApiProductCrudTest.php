<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Finance;
use App\Models\Permission;
use App\Models\Product;
use App\Models\ProductSerialNumber;
use App\Models\Role;
use App\Models\StockMovement;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use App\Tenancy\Middleware\InitializeTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ApiProductCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Koneksi tenant MySQL tidak dipakai di test SQLite; auth API tetap aktif.
        $this->withoutMiddleware([InitializeTenant::class]);

        $user = User::factory()->create();
        $role = Role::create(['name' => 'Test Inventory', 'slug' => 'test-inventory']);

        foreach ([
            'inventory.view',
            'inventory.create',
            'inventory.update',
            'inventory.delete',
        ] as $slug) {
            $role->permissions()->attach(Permission::create([
                'name' => $slug,
                'slug' => $slug,
            ]));
        }

        $user->roles()->attach($role);

        $token = Str::random(60);
        $user->forceFill(['api_token' => hash('sha256', $token)])->save();
        $this->withHeader('Authorization', 'Bearer '.$token);
    }

    public function test_api_can_create_update_and_delete_product_with_tiers_and_serials(): void
    {
        $category = Category::create(['name' => 'Makanan', 'description' => '']);

        $create = $this->postJson('/api/v1/products', [
            'category_id' => $category->id,
            'name' => 'Nasi Padang',
            'cost_price' => 10000,
            'price' => 25000,
            'pricing_mode' => 'manual',
            'stock' => 10,
            'warranty_days' => 30,
            'description' => 'Uji API',
            'serial_numbers_text' => "SN-1\nSN-2",
            'wholesale_pricing_mode' => 'manual',
            'wholesale_price' => 22000,
            'wholesale_margin_percentage' => null,
            'retail_pricing_mode' => 'percentage',
            'retail_price' => null,
            'retail_margin_percentage' => 10,
        ]);

        $create->assertCreated();
        $create->assertJsonPath('data.name', 'Nasi Padang');
        $create->assertJsonPath('data.pricing_mode', 'manual');
        $create->assertJsonPath('data.retail_price', '11000.00');
        $create->assertJsonCount(2, 'data.serial_numbers');
        $create->assertJsonPath('data.serial_numbers.0.serial_number', 'SN-1');
        $create->assertJsonPath('data.serial_numbers.1.serial_number', 'SN-2');

        $product = Product::findOrFail($create->json('data.id'));

        $update = $this->putJson('/api/v1/products/'.$product->id, [
            'category_id' => $category->id,
            'name' => 'Nasi Padang Uduk',
            'cost_price' => 12000,
            'price' => 27000,
            'pricing_mode' => 'manual',
            'stock' => 8,
            'warranty_days' => 45,
            'description' => 'Uji update',
            'serial_numbers_text' => 'SN-3',
            'sku' => $product->sku,
            'wholesale_pricing_mode' => 'manual',
            'wholesale_price' => 24000,
            'wholesale_margin_percentage' => null,
            'retail_pricing_mode' => 'manual',
            'retail_price' => 30000,
            'retail_margin_percentage' => null,
        ]);

        $update->assertOk();
        $update->assertJsonPath('data.name', 'Nasi Padang Uduk');
        $update->assertJsonPath('data.stock', 8);
        $update->assertJsonCount(1, 'data.serial_numbers');
        $update->assertJsonPath('data.serial_numbers.0.serial_number', 'SN-3');
        $this->assertDatabaseMissing('product_serial_numbers', [
            'product_id' => $product->id,
            'serial_number' => 'SN-1',
        ]);
        $this->assertDatabaseHas('product_serial_numbers', [
            'product_id' => $product->id,
            'serial_number' => 'SN-3',
        ]);
    }

    public function test_api_product_index_and_show_include_serial_numbers(): void
    {
        $category = Category::create(['name' => 'Minuman', 'description' => '']);

        $create = $this->postJson('/api/v1/products', [
            'category_id' => $category->id,
            'name' => 'Kopi Susu',
            'cost_price' => 5000,
            'price' => 12000,
            'pricing_mode' => 'manual',
            'stock' => 3,
            'warranty_days' => 0,
            'serial_numbers_text' => 'SN-7',
            'wholesale_pricing_mode' => 'manual',
            'wholesale_price' => 11000,
            'retail_pricing_mode' => 'manual',
            'retail_price' => 13000,
        ]);

        $create->assertCreated();
        $productId = $create->json('data.id');

        $index = $this->getJson('/api/v1/products?per_page=100');
        $index->assertOk();
        $index->assertJsonPath('data.0.id', $productId);
        $index->assertJsonPath('data.0.serial_numbers.0.serial_number', 'SN-7');

        $show = $this->getJson('/api/v1/products/'.$productId);
        $show->assertOk();
        $show->assertJsonPath('data.serial_numbers.0.serial_number', 'SN-7');
    }

    public function test_api_delete_preserves_transaction_history_and_removes_stock_finance(): void
    {
        $category = Category::create(['name' => 'Haus', 'description' => '']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Air Mineral',
            'sku' => '0000000000001',
            'cost_price' => 5000,
            'price' => 8000,
            'pricing_mode' => 'manual',
            'stock' => 4,
            'warranty_days' => 0,
        ]);

        $transaction = Transaction::create([
            'number' => 'INV-TEST-001',
            'invoice_number' => 'INV-TEST-001',
            'status' => 'completed',
            'subtotal' => 8000,
            'discount' => 0,
            'total' => 8000,
            'paid_amount' => 8000,
            'change_amount' => 0,
        ]);

        $item = TransactionItem::create([
            'transaction_id' => $transaction->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => 8000,
            'total' => 8000,
            'hpp' => 5000,
        ]);

        StockMovement::create([
            'product_id' => $product->id,
            'type' => StockMovement::TYPE_IN,
            'source' => 'manual',
            'reference' => null,
            'quantity' => 4,
            'note' => 'Stok awal',
        ]);

        Finance::create([
            'type' => 'income',
            'category' => 'Penjualan',
            'nominal' => 8000,
            'recorded_at' => now(),
            'reference_type' => 'Product',
            'reference_id' => $product->id,
            'impact_cash' => true,
        ]);

        $this->deleteJson('/api/v1/products/'.$product->id)
            ->assertOk();

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $this->assertDatabaseMissing('stock_movements', ['product_id' => $product->id]);
        $this->assertDatabaseMissing('finances', [
            'reference_type' => 'Product',
            'reference_id' => $product->id,
        ]);
        $this->assertDatabaseHas('transaction_items', [
            'id' => $item->id,
            'product_name' => 'Air Mineral',
        ]);
    }

    public function test_api_product_endpoints_require_permissions(): void
    {
        $category = Category::create(['name' => 'Lain', 'description' => '']);
        $user = User::factory()->create();
        $token = Str::random(60);
        $user->forceFill(['api_token' => hash('sha256', $token)])->save();

        $this->withHeader('Authorization', 'Bearer '.$token);

        $this->getJson('/api/v1/products')->assertForbidden();
        $this->postJson('/api/v1/products', [
            'category_id' => $category->id,
            'name' => 'Tanpa izin',
            'cost_price' => 1,
            'price' => 2,
            'pricing_mode' => 'manual',
            'stock' => 1,
            'wholesale_pricing_mode' => 'manual',
            'wholesale_price' => 1,
            'retail_pricing_mode' => 'manual',
            'retail_price' => 1,
        ])->assertForbidden();
    }
}