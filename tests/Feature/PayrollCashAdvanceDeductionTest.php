<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\EmployeeCashAdvance;
use App\Models\EmployeeCashAdvancePayment;
use App\Models\Payroll;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayrollCashAdvanceDeductionTest extends TestCase
{
    use RefreshDatabase;

    public function test_cash_advance_endpoint_uses_employee_pay_date_and_payroll_installment_type(): void
    {
        $this->withoutMiddleware();

        $user = User::factory()->create();
        $employee = $this->createEmployee();
        $otherEmployee = $this->createEmployee('Karyawan Lain');

        EmployeeCashAdvance::create([
            'employee_id' => $employee->id,
            'kasbon_number' => 'KSB-20260602-0001',
            'request_date' => '2026-06-01',
            'disbursement_date' => '2026-06-02',
            'amount' => 500000,
            'remaining_amount' => 500000,
            'installment_amount' => 500000,
            'installment_type' => 'payroll_deduction',
            'status' => EmployeeCashAdvance::STATUS_DISBURSED,
        ]);

        EmployeeCashAdvance::create([
            'employee_id' => $otherEmployee->id,
            'kasbon_number' => 'KSB-20260602-0002',
            'request_date' => '2026-06-01',
            'disbursement_date' => '2026-06-02',
            'amount' => 750000,
            'remaining_amount' => 750000,
            'installment_amount' => 750000,
            'installment_type' => 'payroll_deduction',
            'status' => EmployeeCashAdvance::STATUS_DISBURSED,
        ]);

        $response = $this->actingAs($user)->getJson(route('payrolls.cash-advances', [
            'employee_id' => $employee->id,
            'pay_date' => '2026-06-02',
        ]));

        $response->assertOk()
            ->assertJsonPath('total_cash_advance_deduction', 500000)
            ->assertJsonPath('advances.0.kasbon_number', 'KSB-20260602-0001')
            ->assertJsonPath('advances.0.deduction_amount', 500000);

        $this->assertCount(1, $response->json('advances'));
    }

    public function test_payroll_store_deducts_cash_advance_and_marks_it_paid(): void
    {
        $this->withoutMiddleware();

        Setting::setValue(Setting::HRD_PAYROLL_AUTO_CASH_ADVANCE_DEDUCTION_ENABLED, '1');

        $user = User::factory()->create();
        $employee = $this->createEmployee('aditya nugraha');
        $advance = EmployeeCashAdvance::create([
            'employee_id' => $employee->id,
            'kasbon_number' => 'KSB-20260602-0003',
            'request_date' => '2026-06-01',
            'disbursement_date' => '2026-06-02',
            'amount' => 500000,
            'remaining_amount' => 500000,
            'installment_amount' => 500000,
            'installment_type' => 'payroll_deduction',
            'status' => EmployeeCashAdvance::STATUS_DISBURSED,
        ]);

        $response = $this->actingAs($user)->post(route('payrolls.store'), [
            'employee_id' => $employee->id,
            'period_start' => '2026-05-01',
            'period_end' => '2026-05-31',
            'pay_date' => '2026-06-02',
            'base_salary' => 2000000,
            'allowance' => 0,
            'deduction' => 0,
            'cash_advance_deduction' => 0,
        ]);

        $response->assertRedirect(route('payrolls.index'));

        $payroll = Payroll::first();
        $this->assertNotNull($payroll);
        $this->assertSame('500000.00', $payroll->cash_advance_deduction);
        $this->assertSame('1500000.00', $payroll->total);

        $this->assertDatabaseHas('employee_cash_advance_payments', [
            'employee_cash_advance_id' => $advance->id,
            'payroll_id' => $payroll->id,
            'amount' => 500000,
            'payment_method' => 'payroll_deduction',
        ]);

        $advance->refresh();
        $this->assertSame('0.00', $advance->remaining_amount);
        $this->assertSame(EmployeeCashAdvance::STATUS_PAID, $advance->status);
    }

    public function test_payroll_update_rolls_back_old_cash_advance_payment_before_reapplying(): void
    {
        $this->withoutMiddleware();

        Setting::setValue(Setting::HRD_PAYROLL_AUTO_CASH_ADVANCE_DEDUCTION_ENABLED, '1');

        $user = User::factory()->create();
        $employee = $this->createEmployee();
        $advance = EmployeeCashAdvance::create([
            'employee_id' => $employee->id,
            'kasbon_number' => 'KSB-20260602-0004',
            'request_date' => '2026-06-01',
            'disbursement_date' => '2026-06-02',
            'amount' => 500000,
            'remaining_amount' => 0,
            'installment_amount' => 500000,
            'installment_type' => 'payroll_deduction',
            'status' => EmployeeCashAdvance::STATUS_PAID,
        ]);
        $payroll = Payroll::create([
            'employee_id' => $employee->id,
            'period_start' => '2026-05-01',
            'period_end' => '2026-05-31',
            'pay_date' => '2026-06-02',
            'base_salary' => 2000000,
            'allowance' => 0,
            'deduction' => 0,
            'cash_advance_deduction' => 500000,
            'total' => 1500000,
            'created_by' => $user->id,
        ]);
        EmployeeCashAdvancePayment::create([
            'employee_cash_advance_id' => $advance->id,
            'payroll_id' => $payroll->id,
            'payment_date' => '2026-06-02',
            'amount' => 500000,
            'payment_method' => 'payroll_deduction',
        ]);

        $response = $this->actingAs($user)->put(route('payrolls.update', $payroll), [
            'employee_id' => $employee->id,
            'period_start' => '2026-05-01',
            'period_end' => '2026-05-31',
            'pay_date' => '2026-06-02',
            'base_salary' => 2500000,
            'allowance' => 0,
            'deduction' => 0,
            'cash_advance_deduction' => 0,
        ]);

        $response->assertRedirect(route('payrolls.show', $payroll));

        $payroll->refresh();
        $advance->refresh();

        $this->assertSame('500000.00', $payroll->cash_advance_deduction);
        $this->assertSame('2000000.00', $payroll->total);
        $this->assertSame('0.00', $advance->remaining_amount);
        $this->assertSame(EmployeeCashAdvance::STATUS_PAID, $advance->status);
        $this->assertSame(1, EmployeeCashAdvancePayment::where('payroll_id', $payroll->id)->count());
    }

    private function createEmployee(string $name = 'Karyawan'): Employee
    {
        return Employee::create([
            'name' => $name,
            'email' => uniqid('employee_', true).'@example.com',
            'base_salary' => 2000000,
            'is_active' => true,
        ]);
    }
}
