<?php

namespace App\Services;

use App\Models\CashAccount;
use App\Models\CashSession;
use App\Models\Finance;
use App\Models\Payroll;
use Illuminate\Support\Facades\DB;

class PayrollFinanceService
{
    public function sync(Payroll $payroll, ?string $note = null, ?int $userId = null): void
    {
        DB::transaction(function () use ($payroll, $note, $userId): void {
            $payroll->loadMissing('employee');
            $session = CashSession::active()->latest('opened_at')->first();
            $salaryExpense = $this->salaryExpenseAmount($payroll);
            $cashPayment = $this->cashPaymentAmount($payroll);

            $expenseFinance = Finance::query()
                ->where('reference_type', 'payroll')
                ->where('reference_id', $payroll->id)
                ->first();

            $paymentFinance = Finance::query()
                ->where('reference_type', 'payroll_payment')
                ->where('reference_id', $payroll->id)
                ->first();

            $oldCashPayment = $paymentFinance && $paymentFinance->impact_cash
                ? (float) $paymentFinance->nominal
                : 0.0;

            $expensePayload = [
                'cash_session_id' => $expenseFinance?->cash_session_id ?? $session?->id,
                'type' => 'expense',
                'category' => 'Payroll',
                'nominal' => $salaryExpense,
                'note' => $note ?: $this->salaryExpenseNote($payroll),
                'recorded_at' => $payroll->pay_date,
                'impact_cash' => false,
                'source' => 'payroll',
                'reference_id' => $payroll->id,
                'reference_type' => 'payroll',
            ];

            if ($expenseFinance) {
                $expenseFinance->update($expensePayload);
            } else {
                Finance::create($expensePayload + ['created_by' => $userId]);
            }

            if ($cashPayment > 0) {
                $paymentPayload = [
                    'cash_session_id' => $paymentFinance?->cash_session_id ?? $session?->id,
                    'type' => 'expense',
                    'category' => 'Pembayaran Payroll',
                    'nominal' => $cashPayment,
                    'note' => $this->cashPaymentNote($payroll),
                    'recorded_at' => $payroll->pay_date,
                    'impact_cash' => true,
                    'source' => 'payroll_payment',
                    'reference_id' => $payroll->id,
                    'reference_type' => 'payroll_payment',
                ];

                if ($paymentFinance) {
                    $paymentFinance->update($paymentPayload);
                } else {
                    Finance::create($paymentPayload + ['created_by' => $userId]);
                }
            } elseif ($paymentFinance) {
                $paymentFinance->delete();
            }

            $this->adjustCashAccount($oldCashPayment, $cashPayment);
        });
    }

    public function delete(Payroll $payroll): void
    {
        DB::transaction(function () use ($payroll): void {
            $paymentFinance = Finance::query()
                ->where('reference_type', 'payroll_payment')
                ->where('reference_id', $payroll->id)
                ->first();

            $oldCashPayment = $paymentFinance && $paymentFinance->impact_cash
                ? (float) $paymentFinance->nominal
                : 0.0;

            if ($oldCashPayment > 0) {
                $this->adjustCashAccount($oldCashPayment, 0.0);
            }

            Finance::query()
                ->whereIn('reference_type', ['payroll', 'payroll_payment'])
                ->where('reference_id', $payroll->id)
                ->delete();
        });
    }

    public function salaryExpenseAmount(Payroll $payroll): float
    {
        return max(0, (float) $payroll->base_salary + (float) $payroll->allowance - (float) $payroll->deduction);
    }

    public function cashPaymentAmount(Payroll $payroll): float
    {
        return max(0, (float) $payroll->total);
    }

    private function salaryExpenseNote(Payroll $payroll): string
    {
        return sprintf(
            'Beban gaji %s (%s - %s)',
            $payroll->employee?->name ?? 'Karyawan',
            $payroll->period_start->format('d M Y'),
            $payroll->period_end->format('d M Y')
        );
    }

    private function cashPaymentNote(Payroll $payroll): string
    {
        $deduction = (float) $payroll->cash_advance_deduction + (float) $payroll->part_loan_deduction;

        return sprintf(
            'Kas keluar gaji %s sebesar Rp %s%s',
            $payroll->employee?->name ?? 'Karyawan',
            number_format($this->cashPaymentAmount($payroll), 0, ',', '.'),
            $deduction > 0 ? ' setelah potongan kasbon/bon Rp '.number_format($deduction, 0, ',', '.') : ''
        );
    }

    private function adjustCashAccount(float $oldCashPayment, float $newCashPayment): void
    {
        $delta = $newCashPayment - $oldCashPayment;
        if (abs($delta) < 0.01) {
            return;
        }

        $cashAccount = CashAccount::query()->firstOrCreate(
            ['name' => 'Kas Toko'],
            ['balance' => 0]
        );

        if ($delta > 0) {
            $cashAccount->decrement('balance', $delta);
        } else {
            $cashAccount->increment('balance', abs($delta));
        }
    }
}
