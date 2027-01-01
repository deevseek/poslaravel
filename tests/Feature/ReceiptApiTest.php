<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReceiptApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_receipt_totals_separate_item_discount_and_transaction_discount(): void
    {
        $this->withoutMiddleware();

        $category = Category::create(['name' => 'Test']);
        $kulkas = Product::create([
            'category_id' => $category->id,
            'name' => 'Kulkas Samsung 2 Pintu',
            'sku' => 'TEST-RECEIPT-002',
            'price' => 1800000,
            'cost_price' => 1400000,
            'stock' => 5,
            'warranty_days' => 0,
        ]);
        $tv = Product::create([
            'category_id' => $category->id,
            'name' => 'Samsung 55" Smart TV',
            'sku' => 'TEST-RECEIPT-003',
            'price' => 3750000,
            'cost_price' => 2900000,
            'stock' => 3,
            'warranty_days' => 0,
        ]);

        $transaction = Transaction::create([
            'invoice_number' => 'INV-RECEIPT-002',
            'subtotal' => 5550000,
            'discount' => 100000,
            'item_discount' => 180000,
            'tax_rate' => 0,
            'tax_amount' => 0,
            'total' => 5270000,
            'payment_method' => 'cash',
            'paid_amount' => 5270000,
            'change_amount' => 0,
        ]);

        $transaction->items()->create([
            'product_id' => $kulkas->id,
            'product_name' => 'Kulkas Samsung 2 Pintu',
            'product_sku' => 'TEST-RECEIPT-002',
            'product_warranty_days' => 0,
            'quantity' => 1,
            'price' => 1800000,
            'discount' => 180000,
            'hpp' => 1400000,
            'subtotal_hpp' => 1400000,
            'total' => 1620000,
        ]);
        $transaction->items()->create([
            'product_id' => $tv->id,
            'product_name' => 'Samsung 55" Smart TV',
            'product_sku' => 'TEST-RECEIPT-003',
            'product_warranty_days' => 0,
            'quantity' => 1,
            'price' => 3750000,
            'discount' => 0,
            'hpp' => 2900000,
            'subtotal_hpp' => 2900000,
            'total' => 3750000,
        ]);

        $response = $this->getJson("/api/v1/transactions/{$transaction->id}/receipt");

        $response->assertOk()
            ->assertJsonPath('data.receipt.totals.subtotal', 5550000)
            ->assertJsonPath('data.receipt.totals.item_discount', 180000)
            ->assertJsonPath('data.receipt.totals.discount', 100000)
            ->assertJsonPath('data.receipt.totals.total_discount', 280000)
            ->assertJsonPath('data.receipt.totals.total', 5270000)
            ->assertJsonPath('data.receipt.items.0.discount', 180000)
            ->assertJsonPath('data.receipt.items.0.subtotal', 1620000)
            ->assertJsonPath('data.receipt.items.1.discount', 0)
            ->assertJsonPath('data.receipt.items.1.subtotal', 3750000);
    }

    public function test_receipt_items_include_discount_percent_and_item_discount(): void
    {
        $this->withoutMiddleware();

        $category = Category::create(['name' => 'Test Receipt Percent']);
        $sofa = Product::create([
            'category_id' => $category->id,
            'name' => 'Sofa Kulit 3 Seater',
            'sku' => 'TEST-RECEIPT-004',
            'price' => 5625000,
            'cost_price' => 4200000,
            'stock' => 4,
            'warranty_days' => 0,
        ]);
        $tv = Product::create([
            'category_id' => $category->id,
            'name' => 'Samsung 55" Smart TV',
            'sku' => 'TEST-RECEIPT-005',
            'price' => 3750000,
            'cost_price' => 2900000,
            'stock' => 3,
            'warranty_days' => 0,
        ]);

        $transaction = Transaction::create([
            'invoice_number' => 'INV-RECEIPT-003',
            'subtotal' => 15000000,
            'discount' => 0,
            'item_discount' => 1125000,
            'tax_rate' => 0,
            'tax_amount' => 0,
            'total' => 13875000,
            'payment_method' => 'cash',
            'paid_amount' => 13875000,
            'change_amount' => 0,
        ]);

        $transaction->items()->create([
            'product_id' => $sofa->id,
            'product_name' => 'Sofa Kulit 3 Seater',
            'product_sku' => 'TEST-RECEIPT-004',
            'product_warranty_days' => 0,
            'quantity' => 2,
            'price' => 5625000,
            'discount' => 1125000,
            'discount_percent' => 10,
            'hpp' => 4200000,
            'subtotal_hpp' => 8400000,
            'total' => 10125000,
        ]);
        $transaction->items()->create([
            'product_id' => $tv->id,
            'product_name' => 'Samsung 55" Smart TV',
            'product_sku' => 'TEST-RECEIPT-005',
            'product_warranty_days' => 0,
            'quantity' => 1,
            'price' => 3750000,
            'discount' => 0,
            'discount_percent' => 0,
            'hpp' => 2900000,
            'subtotal_hpp' => 2900000,
            'total' => 3750000,
        ]);

        $response = $this->getJson("/api/v1/transactions/{$transaction->id}/receipt");

        $response->assertOk()
            ->assertJsonPath('data.receipt.items.0.discount', 1125000)
            ->assertJsonPath('data.receipt.items.0.discount_percent', 10)
            ->assertJsonPath('data.receipt.items.0.subtotal', 10125000)
            ->assertJsonPath('data.receipt.items.1.discount', 0)
            ->assertJsonPath('data.receipt.items.1.discount_percent', 0)
            ->assertJsonPath('data.receipt.items.1.subtotal', 3750000)
            ->assertJsonPath('data.receipt.totals.subtotal', 15000000)
            ->assertJsonPath('data.receipt.totals.item_discount', 1125000)
            ->assertJsonPath('data.receipt.totals.discount', 0)
            ->assertJsonPath('data.receipt.totals.total', 13875000);
    }

    public function test_receipt_api_returns_template_with_items_totals_and_warranty(): void
    {
        $this->withoutMiddleware();

        $category = Category::create(['name' => 'Test']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Laptop Test',
            'sku' => 'TEST-RECEIPT-001',
            'price' => 100000,
            'cost_price' => 70000,
            'stock' => 5,
            'warranty_days' => 7,
        ]);

        $transaction = Transaction::create([
            'invoice_number' => 'INV-RECEIPT-001',
            'subtotal' => 200000,
            'discount' => 0,
            'tax_rate' => 0,
            'tax_amount' => 0,
            'total' => 200000,
            'payment_method' => 'cash',
            'paid_amount' => 200000,
            'change_amount' => 0,
        ]);

        $transaction->items()->create([
            'product_id' => $product->id,
            'product_name' => 'Laptop Test',
            'product_sku' => 'TEST-RECEIPT-001',
            'product_warranty_days' => 7,
            'quantity' => 2,
            'price' => 100000,
            'discount' => 0,
            'hpp' => 70000,
            'subtotal_hpp' => 140000,
            'total' => 200000,
            'serial_numbers' => ['SN001', 'SN002'],
        ]);

        Setting::setValue(Setting::STORE_LOGO_PATH, 'logo.png');

        $response = $this->getJson("/api/v1/transactions/{$transaction->id}/receipt");

        $response->assertOk()
            ->assertJsonPath('data.receipt.template', 'pos_receipt')
            ->assertJsonPath('data.receipt.header.invoice_number', 'INV-RECEIPT-001')
            ->assertJsonPath('data.receipt.header.payment_method', 'cash')
            ->assertJsonPath('data.receipt.items.0.quantity', 2)
            ->assertJsonPath('data.receipt.items.0.name', 'Laptop Test')
            ->assertJsonPath('data.receipt.items.0.serial_numbers.0', 'SN001')
            ->assertJsonPath('data.receipt.warranty_items.0.days', 7)
            ->assertJsonPath('data.receipt.footer.signature_admin', 'ADMIN')
            ->assertJsonPath('data.receipt.timezone', config('app.timezone'))
            ->assertJsonPath('data.receipt.paper_profiles.58.chars', 32)
            ->assertJsonPath('data.receipt.paper_profiles.80.chars', 48)
            ->assertJsonPath('data.receipt.terms_numbered', true);

        $issuedAt = $response->json('data.receipt.header.issued_at_formatted');
        $this->assertIsString($issuedAt);
        $this->assertMatchesRegularExpression('/^\d{2}\/\d{2}\/\d{4} \d{2}:\d{2}$/', $issuedAt);

        $logoUrl = $response->json('data.receipt.store.logo_url');
        $this->assertIsString($logoUrl);
        $this->assertStringStartsWith('http', $logoUrl);
        $this->assertStringContainsString('logo.png', $logoUrl);

        $this->assertSame(200000.0, (float) $response->json('data.receipt.totals.total'));
        $this->assertSame(200000.0, (float) $response->json('data.receipt.totals.paid'));
        $this->assertSame(0.0, (float) $response->json('data.receipt.totals.remaining'));
    }
}