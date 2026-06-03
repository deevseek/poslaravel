<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Employee;
use App\Models\EmployeePartLoan;
use App\Models\EmployeePartLoanItem;
use App\Models\Finance;
use App\Models\Payroll;
use App\Models\Product;
use App\Services\EmployeePartLoanService;
use App\Services\FinancialReportService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeePartLoanAccountingTest extends TestCase
{
    use RefreshDatabase;

    public function test_issued_employee_part_loan_posts_income_hpp_and_receivable_without_operational_expense(): void
    {
        [$loan, $product] = $this->createApprovedLoan();
        $service = app(EmployeePartLoanService::class);

        $service->issue($loan, null, '2026-06-02');

        $this->assertSame(4, $product->refresh()->stock);
        $this->assertDatabaseCount('stock_movements', 1);
        $this->assertDatabaseCount('finances', 3);

        $this->assertDatabaseHas('finances', [
            'type' => 'income',
            'category' => 'Pendapatan Bon Sparepart Karyawan',
            'source' => 'employee_part_loan_revenue',
            'reference_type' => 'employee_part_loan',
            'reference_id' => $loan->id,
            'nominal' => 650000,
            'impact_cash' => false,
        ]);

        $this->assertDatabaseHas('finances', [
            'type' => 'expense',
            'category' => 'HPP Bon Sparepart Karyawan',
            'source' => 'employee_part_loan_hpp',
            'reference_type' => 'employee_part_loan',
            'reference_id' => $loan->id,
            'nominal' => 500000,
            'impact_cash' => false,
        ]);

        $this->assertDatabaseHas('finances', [
            'type' => 'income',
            'category' => 'Piutang Bon Sparepart Karyawan',
            'source' => 'employee_part_loan_receivable',
            'reference_type' => 'employee_part_loan',
            'reference_id' => $loan->id,
            'nominal' => 650000,
            'impact_cash' => false,
            'debt_direction' => 'in',
        ]);

        $report = app(FinancialReportService::class)->buildPdfData(Carbon::parse('2026-06-01'), Carbon::parse('2026-06-30'));

        $this->assertEquals(650000.0, (float) $report['employeePartLoanIncome']);
        $this->assertEquals(500000.0, (float) $report['employeePartLoanHpp']);
        $this->assertEquals(650000.0, (float) $report['employeePartLoanReceivable']);
        $this->assertEquals(150000.0, (float) $report['employeePartLoanGrossProfit']);
        $this->assertEquals(0.0, (float) $report['operationalExpense']);
        $this->assertEquals(150000.0, (float) $report['grossProfit']);
        $this->assertEquals(150000.0, (float) $report['netProfit']);
    }

    public function test_report_falls_back_to_issued_loan_totals_when_legacy_finance_postings_are_missing(): void
    {
        [$loan] = $this->createApprovedLoan();
        $service = app(EmployeePartLoanService::class);
        $service->issue($loan, null, '2026-06-02');

        Finance::query()
            ->where('reference_type', 'employee_part_loan')
            ->where('reference_id', $loan->id)
            ->whereIn('source', ['employee_part_loan_revenue', 'employee_part_loan_hpp'])
            ->delete();

        Finance::create([
            'type' => 'expense',
            'category' => 'Bon Sparepart Karyawan',
            'nominal' => 650000,
            'note' => 'Legacy bon sparepart karyawan - '.$loan->loan_number,
            'recorded_at' => '2026-06-02',
            'impact_cash' => false,
            'source' => 'employee_part_loan',
            'reference_type' => 'employee_part_loan',
            'reference_id' => $loan->id,
        ]);

        $report = app(FinancialReportService::class)->buildPdfData(Carbon::parse('2026-06-01'), Carbon::parse('2026-06-30'));

        $this->assertEquals(650000.0, (float) $report['employeePartLoanIncome']);
        $this->assertEquals(500000.0, (float) $report['employeePartLoanHpp']);
        $this->assertEquals(150000.0, (float) $report['employeePartLoanGrossProfit']);
        $this->assertEquals(150000.0, (float) $report['grossProfit']);
        $this->assertEquals(150000.0, (float) $report['netProfit']);
    }

    public function test_manual_payment_is_cash_collection_not_new_profit_income(): void
    {
        [$loan] = $this->createApprovedLoan();
        $service = app(EmployeePartLoanService::class);
        $service->issue($loan, null, '2026-06-02');

        $payment = $service->recordManualPayment($loan->refresh(), [
            'payment_date' => '2026-06-03',
            'amount' => 650000,
            'payment_method' => 'cash',
        ]);

        $this->assertSame(EmployeePartLoan::STATUS_PAID, $loan->refresh()->status);
        $this->assertEquals(0.0, (float) $loan->remaining_amount);
        $this->assertDatabaseHas('finances', [
            'id' => $payment->finance_id,
            'type' => 'income',
            'category' => 'Pembayaran Piutang Bon Sparepart Karyawan',
            'source' => 'employee_part_loan_payment',
            'reference_type' => 'employee_part_loan_payment',
            'reference_id' => $payment->id,
            'nominal' => 650000,
            'impact_cash' => true,
        ]);

        $report = app(FinancialReportService::class)->buildPdfData(Carbon::parse('2026-06-01'), Carbon::parse('2026-06-30'));

        $this->assertEquals(650000.0, (float) $report['employeePartLoanIncome']);
        $this->assertEquals(650000.0, (float) $report['employeePartLoanPayment']);
        $this->assertEquals(0.0, (float) $report['employeePartLoanReceivable']);
        $this->assertEquals(150000.0, (float) $report['employeePartLoanGrossProfit']);
        $this->assertEquals(150000.0, (float) $report['netProfit']);
    }

    public function test_payroll_deduction_uses_min_installment_and_remaining_without_finance_income(): void
    {
        [$loan] = $this->createApprovedLoan(installmentAmount: 700000);
        $service = app(EmployeePartLoanService::class);
        $service->issue($loan, null, '2026-06-02');

        $payroll = Payroll::create([
            'employee_id' => $loan->employee_id,
            'period_start' => '2026-06-01',
            'period_end' => '2026-06-30',
            'pay_date' => '2026-06-30',
            'base_salary' => 2000000,
            'allowance' => 0,
            'deduction' => 0,
            'cash_advance_deduction' => 0,
            'part_loan_deduction' => 650000,
            'total' => 1350000,
        ]);

        $service->applyPayrollDeduction($payroll);

        $this->assertSame(EmployeePartLoan::STATUS_PAID, $loan->refresh()->status);
        $this->assertEquals(0.0, (float) $loan->remaining_amount);
        $this->assertDatabaseHas('employee_part_loan_payments', [
            'employee_part_loan_id' => $loan->id,
            'payroll_id' => $payroll->id,
            'amount' => 650000,
            'payment_method' => 'payroll_deduction',
        ]);
        $this->assertSame(0, Finance::where('source', 'employee_part_loan_payment')->count());

        $service->rollbackPayrollDeduction($payroll);
        $this->assertSame(EmployeePartLoan::STATUS_ISSUED, $loan->refresh()->status);
        $this->assertEquals(650000.0, (float) $loan->remaining_amount);
    }

    private function createApprovedLoan(float $chargePrice = 650000, float $costPrice = 500000, float $installmentAmount = 650000): array
    {
        $category = Category::create(['name' => 'Sparepart']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'LCD Acer',
            'sku' => 'LCD-ACER-001',
            'price' => $chargePrice,
            'cost_price' => $costPrice,
            'stock' => 5,
        ]);
        $employee = Employee::create(['name' => 'Teknisi A', 'base_salary' => 2000000, 'is_active' => true]);
        $loan = EmployeePartLoan::create([
            'loan_number' => 'BSP-20260602-0001',
            'employee_id' => $employee->id,
            'request_date' => '2026-06-01',
            'approved_date' => '2026-06-01',
            'issued_date' => null,
            'total_cost_price' => $costPrice,
            'total_charge_price' => $chargePrice,
            'remaining_amount' => 0,
            'installment_amount' => $installmentAmount,
            'installment_type' => EmployeePartLoan::INSTALLMENT_PAYROLL,
            'status' => EmployeePartLoan::STATUS_APPROVED,
        ]);
        EmployeePartLoanItem::create([
            'employee_part_loan_id' => $loan->id,
            'product_id' => $product->id,
            'qty' => 1,
            'cost_price' => $costPrice,
            'charge_price' => $chargePrice,
            'subtotal_cost' => $costPrice,
            'subtotal_charge' => $chargePrice,
        ]);

        return [$loan, $product, $employee];
    }
}
