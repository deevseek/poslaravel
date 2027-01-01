<?php

namespace Tests\Feature;

use App\Models\CashSession;
use App\Models\Category;
use App\Models\Finance;
use App\Models\Permission;
use App\Models\Product;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CashSessionExpectedCashTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::updateOrCreate(['key' => 'transaction_prefix'], ['value' => 'INV-']);
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $role = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin']);

        $permissionSlugs = [
            'pos.access',
            'pos.create',
            'finance.view',
            'finance.create_income',
            'finance.create_expense',
            'finance.close_cash',
        ];
        $permissionIds = collect($permissionSlugs)
            ->map(fn (string $slug): int => Permission::firstOrCreate(
                ['slug' => $slug],
                ['name' => $slug],
            )->id)
            ->all();

        $role->permissions()->syncWithoutDetaching($permissionIds);
        $user->roles()->syncWithoutDetaching([$role->id]);

        $token = Str::random(60);
        $user->forceFill(['api_token' => hash('sha256', $token)])->save();
        $this->withHeader('Authorization', 'Bearer '.$token);

        return $user;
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

    private function openSession(float $opening): array
    {
        return $this->postJson('/api/v1/cash-sessions', ['opening_balance' => $opening])
            ->assertCreated()
            ->json('data');
    }

    private function sale(Product $product, string $paymentMethod, int $paidAmount): array
    {
        return $this->postJson('/api/v1/transactions', [
            'payment_method' => $paymentMethod,
            'paid_amount' => $paidAmount,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1, 'price' => $product->price],
            ],
        ])->assertCreated()->json('data');
    }

    public function test_expected_cash_includes_cash_sales_and_excludes_transfer_and_pre_session(): void
    {
        $this->admin();

        Finance::create([
            'type' => 'income',
            'category' => 'Penjualan',
            'nominal' => 999999,
            'recorded_at' => now()->toDateString(),
            'impact_cash' => true,
            'source' => 'pos',
            'reference_type' => 'pos',
            'reference_id' => 999999,
        ]);

        $this->openSession(200000);

        $this->sale($this->product('TV', 13875000), 'cash', 13875000);
        $this->sale($this->product('Sofa', 8812500), 'cash', 8812500);
        $this->sale($this->product('Transfer', 1000000), 'transfer', 1000000);

        $session = $this->getJson('/api/v1/cash-sessions?per_page=50')
            ->assertOk()
            ->json('data.0');

        $this->assertSame(22687500.0, (float) $session['cash_sales']);
        $this->assertSame(0.0, (float) $session['cash_expenses']);
        $this->assertSame(22887500.0, (float) $session['expected_cash']);
    }

    public function test_cash_expense_reduces_expected_and_non_cash_expense_does_not(): void
    {
        $this->admin();
        $this->openSession(200000);

        $this->sale($this->product('Beras', 1000000), 'cash', 1000000);

        $this->postJson('/api/v1/finances', [
            'type' => 'expense',
            'category' => 'Beli Bahan',
            'nominal' => 50000,
            'recorded_at' => now()->toDateString(),
        ])->assertCreated();

        $this->postJson('/api/v1/finances', [
            'type' => 'expense',
            'category' => 'HPP',
            'nominal' => 70000,
            'recorded_at' => now()->toDateString(),
        ])->assertCreated();

        $session = $this->getJson('/api/v1/cash-sessions?per_page=50')
            ->assertOk()
            ->json('data.0');

        $this->assertSame(1000000.0, (float) $session['cash_sales']);
        $this->assertSame(50000.0, (float) $session['cash_expenses']);
        $this->assertSame(1150000.0, (float) $session['expected_cash']);
    }
}
