<?php

namespace Tests\Feature;

use App\Models\CashAccount;
use App\Models\Employee;
use App\Models\EmployeeCashAdvance;
use App\Models\Finance;
use App\Models\User;
use App\Services\EmployeeCashAdvanceService;
use App\Services\FinancialReportService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashAdvanceFinancialReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_cash_advance_disbursement_and_payment_are_reported_without_changing_profit(): void
    {
        $user = User::factory()->create();
        $employee = Employee::create([
            'name' => 'Karyawan Kasbon',
            'email' => 'kasbon@example.com',
            'base_salary' => 2000000,
            'is_active' => true,
        ]);
        CashAccount::query()->updateOrCreate(['name' => 'Kas Toko'], ['balance' => 1000000]);

        $advance = EmployeeCashAdvance::create([
            'employee_id' => $employee->id,
            'kasbon_number' => 'KSB-20260602-0001',
            'request_date' => '2026-06-01',
            'approved_date' => '2026-06-01',
            'amount' => 500000,
            'remaining_amount' => 500000,
            'installment_amount' => 250000,
            'installment_type' => 'manual',
            'status' => EmployeeCashAdvance::STATUS_APPROVED,
            'approved_by' => $user->id,
        ]);

        $service = app(EmployeeCashAdvanceService::class);
        $service->disburse($advance, '2026-06-02', $user->id);
        $service->recordManualPayment($advance->refresh(), [
            'payment_date' => '2026-06-03',
            'amount' => 200000,
            'payment_method' => 'manual_cash',
            'note' => 'Bayar sebagian',
        ], $user->id);

        Finance::create([
            'type' => 'income',
            'category' => 'Pendapatan Manual',
            'nominal' => 100000,
            'recorded_at' => '2026-06-04',
            'impact_cash' => true,
        ]);
        Finance::create([
            'type' => 'expense',
            'category' => 'Operasional',
            'nominal' => 25000,
            'recorded_at' => '2026-06-04',
            'impact_cash' => true,
        ]);

        $data = app(FinancialReportService::class)->buildPdfData(
            Carbon::parse('2026-06-01')->startOfDay(),
            Carbon::parse('2026-06-30')->endOfDay()
        );

        $this->assertSame('700000.00', CashAccount::where('name', 'Kas Toko')->value('balance'));
        $this->assertDatabaseHas('finances', ['source' => 'kasbon', 'nominal' => 500000]);
        $this->assertDatabaseHas('finances', ['source' => 'kasbon_payment', 'nominal' => 200000]);
        $this->assertSame(100000.0, (float) $data['totalIncome']);
        $this->assertSame(25000.0, (float) $data['operationalExpense']);
        $this->assertSame(75000.0, (float) $data['netProfit']);
        $this->assertSame(200000.0, (float) $data['cashAdvanceRepayment']);
        $this->assertSame(500000.0, (float) $data['cashAdvanceDisbursement']);
        $this->assertSame(300000.0, (float) $data['cashAdvanceReceivable']);
        $this->assertSame(1000000.0, (float) $data['totalAssets']);
    }
}
