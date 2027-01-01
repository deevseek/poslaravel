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

class CashSessionGateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::updateOrCreate(['key' => 'transaction_prefix'], ['value' => 'INV-']);

        $user = User::factory()->create();
        $admin = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin']);
        $user->roles()->syncWithoutDetaching([$admin->id]);
        $token = Str::random(60);
        $user->forceFill(['api_token' => hash('sha256', $token)])->save();
        $this->withHeader('Authorization', 'Bearer '.$token);
    }

    private function product(): Product
    {
        $category = Category::create(['name' => 'Kategori Kas']);

        return Product::create([
            'category_id' => $category->id,
            'name' => 'Produk Kas',
            'sku' => 'SKU-KAS-1',
            'price' => 50000,
            'cost_price' => 25000,
            'stock' => 10,
        ]);
    }

    public function test_cash_sale_requires_open_session_and_close_records_counted_cash(): void
    {
        $product = $this->product();

        $this->postJson('/api/v1/transactions', [
            'payment_method' => 'cash',
            'paid_amount' => 50000,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1, 'price' => 50000],
            ],
        ])->assertStatus(422)
            ->assertJsonPath('errors.payment_method.0', 'Buka kas dahulu sebelum transaksi tunai.');

        $session = $this->postJson('/api/v1/cash-sessions', [
            'opening_balance' => 50000,
            'note' => 'Buka kas pagi',
        ])->assertCreated()
            ->json('data');

        $this->assertSame(50000.0, (float) $session['opening_balance']);
        $this->assertNull($session['closed_at']);

        $this->postJson('/api/v1/transactions', [
            'payment_method' => 'cash',
            'paid_amount' => 50000,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1, 'price' => 50000],
            ],
        ])->assertCreated();

        $this->assertSame(1, CashSession::active()->count());

        $this->postJson('/api/v1/cash-sessions', [
            'opening_balance' => 0,
        ])->assertStatus(422)
            ->assertJsonFragment(['message' => 'Masih ada kas yang belum ditutup.']);

        $this->putJson('/api/v1/cash-sessions/'.$session['id'], [
            'closed_at' => now()->toDateString().' 10:00:00',
            'counted_cash' => 100000,
            'closing_note' => 'Menutup kas',
        ])->assertOk()
            ->assertJsonPath('data.expected_cash', '100000.00')
            ->assertJsonPath('data.discrepancy', '0.00')
            ->assertJsonPath('data.closed_by_id', fn ($value) => $value !== null)
            ->assertJsonPath('data.closed_at', fn ($value) => ! is_null($value));

        $this->assertSame(0, CashSession::active()->count());

        $this->postJson('/api/v1/cash-sessions', [
            'opening_balance' => 0,
        ])->assertCreated();
    }

    public function test_close_requires_counted_cash(): void
    {
        $session = $this->postJson('/api/v1/cash-sessions', [
            'opening_balance' => 0,
        ])->assertCreated()
            ->json('data');

        $this->putJson('/api/v1/cash-sessions/'.$session['id'], [
            'closed_at' => now()->toDateString().' 11:00:00',
        ])->assertStatus(422)
            ->assertJsonFragment(['message' => 'Uang diterima di meja wajib diisi saat menutup kas.']);
    }
}