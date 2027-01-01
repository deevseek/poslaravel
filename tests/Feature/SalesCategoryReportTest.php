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

class SalesCategoryReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        CashSession::create(['opening_balance' => 0]);

        Setting::updateOrCreate(['key' => 'transaction_prefix'], ['value' => 'INV-']);

        $user = User::factory()->create();
        $admin = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin']);
        $user->roles()->syncWithoutDetaching([$admin->id]);
        $token = Str::random(60);
        $user->forceFill(['api_token' => hash('sha256', $token)])->save();
        $this->withHeader('Authorization', 'Bearer '.$token);
    }

    private function product(string $name, int $price, ?Category $category = null): Product
    {
        $category ??= Category::create(['name' => 'Kategori '.$name]);

        return Product::create([
            'category_id' => $category->id,
            'name' => $name,
            'sku' => 'SKU-'.strtoupper(str_replace(' ', '-', $name)),
            'price' => $price,
            'cost_price' => (int) ($price / 2),
            'stock' => 20,
        ]);
    }

    public function test_report_groups_categories_and_allocates_transaction_discount(): void
    {
        $productA = $this->product('Produk A', 50000);
        $productB = $this->product('Produk B', 20000);

        $response = $this->postJson('/api/v1/transactions', [
            'payment_method' => 'cash',
            'paid_amount' => 100000,
            'discount_percent' => 10,
            'items' => [
                ['product_id' => $productA->id, 'quantity' => 1, 'price' => 50000, 'discount_percent' => 10],
                ['product_id' => $productB->id, 'quantity' => 1, 'price' => 20000, 'discount' => 5000],
            ],
        ])->assertCreated();

        $this->assertNotNull($response->json('data.id'));

        $report = $this->getJson('/api/v1/reports/sales-per-category')
            ->assertOk()
            ->json('data');

        $this->assertSame(70000.0, (float) $report['grand_total']['gross']);
        $this->assertSame(10000.0, (float) $report['grand_total']['item_discount']);
        $this->assertSame(6000.0, (float) $report['grand_total']['transaction_discount']);
        $this->assertSame(54000.0, (float) $report['grand_total']['net']);

        $byName = collect($report['categories'])->keyBy('name');
        $this->assertArrayHasKey('Kategori Produk A', $byName->all());
        $this->assertSame(50000.0, (float) $byName['Kategori Produk A']['gross']);
        $this->assertSame(5000.0, (float) $byName['Kategori Produk A']['item_discount']);
        $this->assertSame(4285.71, (float) $byName['Kategori Produk A']['transaction_discount']);
        $this->assertSame(40714.29, (float) $byName['Kategori Produk A']['net']);

        $this->assertSame(20000.0, (float) $byName['Kategori Produk B']['gross']);
        $this->assertSame(5000.0, (float) $byName['Kategori Produk B']['item_discount']);
        $this->assertSame(1714.29, (float) $byName['Kategori Produk B']['transaction_discount']);
        $this->assertSame(13285.71, (float) $byName['Kategori Produk B']['net']);
    }

    public function test_report_csv_xlsx_pdf_are_downloadable(): void
    {
        $productC = $this->product('Produk C', 10000);

        $this->postJson('/api/v1/transactions', [
            'payment_method' => 'cash',
            'paid_amount' => 10000,
            'items' => [
                ['product_id' => $productC->id, 'quantity' => 1, 'price' => 10000],
            ],
        ])->assertCreated();

        $this->get('/api/v1/reports/sales-per-category/csv')
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8')
            ->assertSee('PENJUALAN PER KATEGORI')
            ->assertSee('TOTAL');

        $this->get('/api/v1/reports/sales-per-category/xlsx')
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->get('/api/v1/reports/sales-per-category/pdf')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }
}