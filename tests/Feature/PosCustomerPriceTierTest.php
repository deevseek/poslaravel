<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CashAccount;
use App\Models\Customer;
use App\Models\Finance;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosCustomerPriceTierTest extends TestCase
{
    use RefreshDatabase;

    public function test_debt_checkout_keeps_down_payment_and_records_cash_and_remaining_receivable(): void
    {
        $this->withoutMiddleware();

        $category = Category::create(['name' => 'Laptop']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Laptop DP',
            'sku' => 'POS-DP-001',
            'price' => 3500000,
            'cost_price' => 2800000,
            'stock' => 1,
        ]);

        $response = $this
            ->withSession([
                'cart' => [
                    $product->id => [
                        'quantity' => 1,
                        'price' => 3500000,
                    ],
                ],
            ])
            ->post(route('pos.checkout'), [
                'payment_method' => 'debt',
                'paid_amount' => 1500000,
                'discount' => 0,
                'tax_rate' => 0,
                'delivery_method' => 'pickup',
            ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('transactions', [
            'payment_method' => 'debt',
            'total' => 3500000,
            'paid_amount' => 1500000,
        ]);
        $this->assertDatabaseHas('finances', [
            'category' => 'Penjualan',
            'nominal' => 1500000,
            'impact_cash' => true,
            'source' => 'pos',
        ]);
        $this->assertDatabaseHas('finances', [
            'category' => 'Hutang',
            'nominal' => 2000000,
            'impact_cash' => false,
            'debt_direction' => 'in',
            'source' => 'pos',
        ]);
        $this->assertSame(1500000.0, (float) CashAccount::where('name', 'Kas Toko')->value('balance'));

        $transaction = \App\Models\Transaction::firstOrFail();
        $this->get(route('pos.receipt', $transaction))
            ->assertOk()
            ->assertSee('DP/UANG MUKA')
            ->assertSee('SISA PIUTANG')
            ->assertSee('1.500.000')
            ->assertSee('2.000.000');

        $financeNotes = Finance::where('source', 'pos')->pluck('note')->implode(' ');
        $this->assertStringContainsString('DP: Rp 1.500.000', $financeNotes);
        $this->assertStringContainsString('Sisa piutang: Rp 2.000.000', $financeNotes);
    }

    public function test_recalculate_cart_updates_existing_items_to_selected_customer_price_tier(): void
    {
        $this->withoutMiddleware();

        $category = Category::create(['name' => 'Aksesoris']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Mouse Grosir',
            'sku' => 'POS-TIER-001',
            'price' => 100000,
            'wholesale_price' => 80000,
            'retail_price' => 90000,
            'stock' => 10,
        ]);
        $customer = Customer::create([
            'name' => 'Toko Grosir',
            'category' => 'pelanggan pedagang besar',
            'phone' => '081234500001',
        ]);

        $response = $this
            ->withSession([
                'cart' => [
                    $product->id => [
                        'quantity' => 2,
                        'price' => 100000,
                    ],
                ],
            ])
            ->postJson(route('pos.cart.recalculate'), [
                'customer_id' => $customer->id,
            ]);

        $response->assertOk()
            ->assertJsonPath('cartItems.0.product_id', $product->id)
            ->assertJsonPath('cartItems.0.price', 80000)
            ->assertJsonPath('cartItems.0.subtotal', 160000)
            ->assertJsonPath('subtotal', 160000);

        $this->assertSame([
            $product->id => [
                'quantity' => 2,
                'price' => 80000.0,
            ],
        ], session('cart'));
    }

    public function test_checkout_recalculates_stale_cart_price_for_selected_customer(): void
    {
        $this->withoutMiddleware();

        $category = Category::create(['name' => 'Aksesoris']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Keyboard Grosir',
            'sku' => 'POS-TIER-002',
            'price' => 200000,
            'cost_price' => 120000,
            'wholesale_price' => 150000,
            'retail_price' => 175000,
            'stock' => 5,
        ]);
        $customer = Customer::create([
            'name' => 'Pedagang Besar',
            'category' => 'pelanggan pedagang besar',
            'phone' => '081234500002',
        ]);

        $response = $this
            ->withSession([
                'cart' => [
                    $product->id => [
                        'quantity' => 2,
                        'price' => 200000,
                    ],
                ],
            ])
            ->post(route('pos.checkout'), [
                'customer_id' => $customer->id,
                'payment_method' => 'cash',
                'paid_amount' => 300000,
                'discount' => 0,
                'tax_rate' => 0,
            ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('transactions', [
            'customer_id' => $customer->id,
            'subtotal' => 300000,
            'total' => 300000,
        ]);
        $this->assertDatabaseHas('transaction_items', [
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => 150000,
            'total' => 300000,
        ]);
    }

    public function test_recalculate_cart_preserves_manual_cart_price(): void
    {
        $this->withoutMiddleware();

        $category = Category::create(['name' => 'Aksesoris']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Mouse Custom',
            'sku' => 'POS-MANUAL-001',
            'price' => 100000,
            'wholesale_price' => 80000,
            'retail_price' => 90000,
            'stock' => 10,
        ]);
        $customer = Customer::create([
            'name' => 'Toko Grosir Manual',
            'category' => 'pelanggan pedagang besar',
            'phone' => '081234500003',
        ]);

        $response = $this
            ->withSession([
                'cart' => [
                    $product->id => [
                        'quantity' => 2,
                        'price' => 95000,
                        'manual_price' => true,
                    ],
                ],
            ])
            ->postJson(route('pos.cart.recalculate'), [
                'customer_id' => $customer->id,
            ]);

        $response->assertOk()
            ->assertJsonPath('cartItems.0.product_id', $product->id)
            ->assertJsonPath('cartItems.0.price', 95000)
            ->assertJsonPath('cartItems.0.subtotal', 190000)
            ->assertJsonPath('subtotal', 190000);

        $this->assertSame([
            $product->id => [
                'quantity' => 2,
                'price' => 95000.0,
                'manual_price' => true,
            ],
        ], session('cart'));
    }


    public function test_pos_cart_and_selected_customer_are_reset_when_returning_from_another_module(): void
    {
        $this->withoutMiddleware();

        $category = Category::create(['name' => 'Aksesoris']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Mouse Pending',
            'sku' => 'POS-PENDING-001',
            'price' => 100000,
            'stock' => 10,
        ]);
        $customer = Customer::create([
            'name' => 'Customer Pending',
            'phone' => '081234500005',
        ]);

        $response = $this
            ->withSession([
                'cart' => [
                    $product->id => [
                        'quantity' => 1,
                        'price' => 100000,
                    ],
                ],
                'pos_selected_customer_id' => $customer->id,
            ])
            ->withHeader('referer', route('services.index'))
            ->get(route('pos.index'));

        $response->assertOk();
        $response->assertSessionMissing('cart');
        $response->assertSessionMissing('pos_selected_customer_id');
        $response->assertViewHas('cartItems', []);
        $response->assertViewHas('selectedCustomerId', null);
    }

    public function test_pos_cart_is_kept_during_navigation_inside_pos_module(): void
    {
        $this->withoutMiddleware();

        $category = Category::create(['name' => 'Aksesoris']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Keyboard Pending',
            'sku' => 'POS-PENDING-002',
            'price' => 150000,
            'stock' => 10,
        ]);
        $customer = Customer::create([
            'name' => 'Customer POS Internal',
            'phone' => '081234500006',
        ]);

        $response = $this
            ->withSession([
                'cart' => [
                    $product->id => [
                        'quantity' => 1,
                        'price' => 150000,
                    ],
                ],
                'pos_selected_customer_id' => $customer->id,
            ])
            ->withHeader('referer', route('pos.index', ['search' => 'keyboard']))
            ->get(route('pos.index'));

        $response->assertOk();
        $response->assertSessionHas('cart');
        $response->assertSessionHas('pos_selected_customer_id', $customer->id);
        $response->assertViewHas('selectedCustomerId', $customer->id);
    }

    public function test_checkout_uses_price_updated_manually_in_cart(): void
    {
        $this->withoutMiddleware();

        $category = Category::create(['name' => 'Aksesoris']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Keyboard Manual',
            'sku' => 'POS-MANUAL-002',
            'price' => 200000,
            'cost_price' => 120000,
            'wholesale_price' => 150000,
            'retail_price' => 175000,
            'stock' => 5,
        ]);
        $customer = Customer::create([
            'name' => 'Pedagang Besar Manual',
            'category' => 'pelanggan pedagang besar',
            'phone' => '081234500004',
        ]);

        $updateResponse = $this
            ->withSession([
                'cart' => [
                    $product->id => [
                        'quantity' => 2,
                        'price' => 200000,
                    ],
                ],
            ])
            ->patch(route('pos.cart.update', $product), [
                'quantity' => 2,
                'price' => 123000,
            ]);

        $updateResponse->assertRedirect();

        $response = $this->post(route('pos.checkout'), [
            'customer_id' => $customer->id,
            'payment_method' => 'cash',
            'paid_amount' => 246000,
            'discount' => 0,
            'tax_rate' => 0,
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('transactions', [
            'customer_id' => $customer->id,
            'subtotal' => 246000,
            'total' => 246000,
        ]);
        $this->assertDatabaseHas('transaction_items', [
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => 123000,
            'total' => 246000,
        ]);
    }
}
