<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Service;
use App\Models\ServiceItem;
use App\Models\Transaction;
use App\Support\ServiceReceiptTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceReceiptTemplateContractTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: Service, 1: Transaction, 2: array<string, mixed>, 3: list<string>}
     */
    private function serviceWithTransaction(): array
    {
        $customer = Customer::create([
            'name' => 'Customer Template',
            'phone' => '081234567890',
        ]);

        $category = Category::create(['name' => 'Sparepart Template']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Cooling Fan Template',
            'sku' => 'FAN-TPL-001',
            'price' => 56000,
            'stock' => 10,
        ]);

        $service = Service::create([
            'customer_id' => $customer->id,
            'device' => 'iPhone 13',
            'complaint' => 'Layarnya rusak',
            'status' => Service::STATUS_DIAMBIL,
            'service_fee' => 75000,
            'tax_rate' => 0,
            'tax_amount' => 0,
            'warranty_days' => 30,
            'deposit' => 20000,
        ]);

        ServiceItem::create([
            'service_id' => $service->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => 56000,
            'total' => 56000,
        ]);

        $transaction = Transaction::create([
            'invoice_number' => 'INV-SVC-001',
            'subtotal' => 131000,
            'discount' => 0,
            'tax_rate' => 0,
            'tax_amount' => 0,
            'total' => 131000,
            'payment_method' => 'cash',
            'paid_amount' => 131000,
            'change_amount' => 0,
        ]);
        $service->transaction_id = $transaction->id;
        $service->save();

        $store = [
            'name' => 'Toko Test',
            'address' => 'Jl. Test No. 1',
            'phone' => '081200000000',
            'bank_account_number' => '',
            'bank_account_numbers' => ['12345678'],
            'npwp_number' => '12.345.678.9-123.456',
            'hours' => '09.00-17.00',
            'logo_url' => null,
        ];
        $terms = ['Syarat satu', 'Syarat dua'];

        return [$service, $transaction, $store, $terms];
    }

    public function test_receipt_template_contract(): void
    {
        [$service, , $store, $terms] = $this->serviceWithTransaction();

        $template = ServiceReceiptTemplate::buildReceipt($service, $store, $terms);

        $this->assertSame('service_receipt', $template['template']);
        $this->assertSame(1, $template['version']);
        $this->assertSame(['58', '80'], $template['paper_sizes']);
        $this->assertSame(32, $template['paper_profiles']['58']['chars']);
        $this->assertSame(48, $template['paper_profiles']['80']['chars']);
        $this->assertSame(config('app.timezone'), $template['timezone']);
        $this->assertFalse($template['terms_numbered']);
        $this->assertSame([], $template['tracking']);
        $this->assertNotEmpty($template['header']['issued_at_formatted']);
        $this->assertSame($service->service_number, $template['header']['service_number']);
        $this->assertSame('iPhone 13', $template['header']['device']);
        $this->assertSame('Layarnya rusak', $template['header']['complaint']);
        $this->assertSame(20000.0, (float) $template['header']['deposit']);
        $this->assertSame('Cooling Fan Template', $template['items'][0]['name']);
        $this->assertSame(56000.0, (float) $template['items'][0]['unit_price']);
        $this->assertSame('Jasa Service', $template['items'][1]['name']);
        $this->assertSame(75000.0, (float) $template['items'][1]['unit_price']);
        $this->assertSame(131000.0, (float) $template['totals']['total']);
        $this->assertSame(20000.0, (float) $template['totals']['deposit']);
        $this->assertSame(111000.0, (float) $template['totals']['payable']);
        $this->assertSame($terms, $template['warranty_terms']);
        $this->assertSame('Toko Test', $template['footer']['store_name']);
    }

    public function test_invoice_template_contract_uses_transaction_totals(): void
    {
        [$service, , $store, $terms] = $this->serviceWithTransaction();

        $template = ServiceReceiptTemplate::buildInvoice($service, $store, $terms);

        $this->assertSame('service_invoice', $template['template']);
        $this->assertTrue($template['terms_numbered']);
        $this->assertSame('INV-SVC-001', $template['header']['invoice_number']);
        $this->assertSame('cash', $template['header']['payment_method']);
        $this->assertSame('CASH', $template['header']['payment_method_label']);
        $this->assertSame(20000.0, (float) $template['header']['deposit']);
        $this->assertSame(30, $template['header']['warranty_days']);
        $this->assertNotEmpty($template['header']['warranty_end']);
        $this->assertSame(131000.0, (float) $template['totals']['subtotal']);
        $this->assertSame(131000.0, (float) $template['totals']['total']);
        $this->assertSame(131000.0, (float) $template['totals']['paid']);
        $this->assertSame(20000.0, (float) $template['totals']['deposit']);
        $this->assertSame(111000.0, (float) $template['totals']['payable']);
        $this->assertSame(0.0, (float) $template['totals']['remaining']);
        $this->assertSame('Jasa Service', $template['items'][1]['name']);
        $this->assertSame($terms, $template['warranty_terms']);
    }

    public function test_receipt_endpoint_adds_tracking_and_contract_fields(): void
    {
        $this->withoutMiddleware();
        [$service] = $this->serviceWithTransaction();

        $response = $this->getJson('/api/v1/services/' . $service->id . '/receipt')
            ->assertOk();

        $response->assertJsonPath('data.template.template', 'service_receipt');
        $response->assertJsonPath('data.template.paper_sizes.0', '58');
        $response->assertJsonPath('data.template.paper_sizes.1', '80');
        $response->assertJsonPath('data.template.paper_profiles.58.chars', 32);
        $response->assertJsonPath('data.template.paper_profiles.80.chars', 48);
        $response->assertJsonPath('data.template.timezone', config('app.timezone'));
        $response->assertJsonPath('data.template.terms_numbered', false);
        $response->assertJsonPath('data.template.header.deposit', 20000);
        $response->assertJsonPath('data.template.totals.deposit', 20000);
        $response->assertJsonPath('data.template.totals.payable', 111000);
        $response->assertJsonStructure([
            'data' => [
                'tracking' => ['progress_url', 'qr_url'],
                'template' => [
                    'store',
                    'header',
                    'items',
                    'warranty_items',
                    'totals',
                    'warranty_terms',
                    'footer',
                    'paper_sizes',
                    'paper_profiles',
                    'timezone',
                    'terms_numbered',
                    'tracking',
                ],
            ],
        ]);
        $this->assertIsString($response->json('data.template.tracking.progress_url'));
        $this->assertStringContainsString('service-progress', $response->json('data.template.tracking.progress_url'));
        $this->assertSame(
            $response->json('data.template.tracking.progress_url'),
            $response->json('data.tracking.progress_url'),
        );
    }
}