<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_sales_report_qualifies_transaction_filters_when_summary_joins_users(): void
    {
        $this->withoutMiddleware();

        $sales = User::factory()->create(['name' => 'Sales Regression']);

        Transaction::create([
            'invoice_number' => 'INV-SALES-REPORT-001',
            'sales_user_id' => $sales->id,
            'subtotal' => 125000,
            'discount' => 5000,
            'total' => 120000,
            'payment_method' => 'cash',
            'paid_amount' => 120000,
            'change_amount' => 0,
        ]);

        $response = $this->get(route('sales-reports.index', [
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'sales_user_id' => $sales->id,
        ]));

        $response->assertOk();
        $response->assertSee('Sales Regression');
        $response->assertSee('Rp 120.000');
    }
}
