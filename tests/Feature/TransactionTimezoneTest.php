<?php

namespace Tests\Feature;

use App\Models\CashSession;
use App\Models\Category;
use App\Models\Product;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class TransactionTimezoneTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::updateOrCreate(['key' => 'transaction_prefix'], ['value' => 'INV-']);
        CashSession::create(['opening_balance' => 0]);

        $user = User::factory()->create();
        $admin = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin']);
        $user->roles()->syncWithoutDetaching([$admin->id]);
        $token = Str::random(60);
        $user->forceFill(['api_token' => hash('sha256', $token)])->save();
        $this->withHeader('Authorization', 'Bearer '.$token);
    }

    public function test_api_created_at_carries_store_timezone(): void
    {
        $category = Category::create(['name' => 'Kategori WIB']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Produk WIB',
            'sku' => 'SKU-WIB-1',
            'price' => 10000,
            'cost_price' => 5000,
            'stock' => 5,
        ]);

        $this->postJson('/api/v1/cash-sessions', ['opening_balance' => 0])->assertCreated();

        $response = $this->postJson('/api/v1/transactions', [
            'payment_method' => 'cash',
            'paid_amount' => 10000,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1, 'price' => 10000],
            ],
        ])->assertCreated();

        $createdAt = (string) $response->json('data.created_at');
        $this->assertMatchesRegularExpression(
            '/(Z|[+-]\d{2}:\d{2})$/',
            $createdAt,
            'API harus mengirim ISO 8601 dengan offset, bukan UTC naive.',
        );
    }
}