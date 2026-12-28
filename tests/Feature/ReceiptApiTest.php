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