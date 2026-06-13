<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiPurchaseInvoiceNumberTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_purchases_store_accepts_manual_supplier_invoice_number(): void
    {
        $this->withoutMiddleware();

        [$supplier, $product] = $this->purchaseDependencies();

        $response = $this->postJson('/api/v1/purchases', [
            'supplier_id' => $supplier->id,
            'invoice_number' => 'SUP-INV-2026-001',
            'purchase_date' => now()->toDateString(),
            'payment_status' => Purchase::STATUS_PAID,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 2,
                    'price' => 25000,
                ],
            ],
        ]);

        $response->assertCreated();
        $response->assertJsonPath('data.invoice_number', 'SUP-INV-2026-001');
        $this->assertDatabaseHas('purchases', [
            'invoice_number' => 'SUP-INV-2026-001',
        ]);
    }

    public function test_api_purchases_store_generates_invoice_number_when_manual_invoice_is_empty(): void
    {
        $this->withoutMiddleware();

        [$supplier, $product] = $this->purchaseDependencies();

        $response = $this->postJson('/api/v1/purchases', [
            'supplier_id' => $supplier->id,
            'invoice_number' => '',
            'purchase_date' => now()->toDateString(),
            'payment_status' => Purchase::STATUS_PAID,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 1,
                    'price' => 10000,
                ],
            ],
        ]);

        $date = now()->format('Ymd');

        $response->assertCreated();
        $response->assertJsonPath('data.invoice_number', 'PB-'.$date.'-0001');
        $this->assertDatabaseHas('purchases', [
            'invoice_number' => 'PB-'.$date.'-0001',
        ]);
    }

    private function purchaseDependencies(): array
    {
        $supplier = Supplier::create([
            'name' => 'Supplier Test',
        ]);

        $category = Category::create([
            'name' => 'Kategori Test',
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Produk Test',
            'sku' => 'PRD-TEST',
            'price' => 50000,
            'cost_price' => 20000,
            'stock' => 5,
        ]);

        return [$supplier, $product];
    }
}
