<?php

namespace App\Services;

use App\Models\CashAccount;
use App\Models\CashSession;
use App\Models\EmployeeCashAdvance;
use App\Models\EmployeeCashAdvancePayment;
use App\Models\Finance;
use App\Models\Payroll;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EmployeeCashAdvanceService
{
    public function generateNumber(?Carbon $date = null): string
    {
        $date ??= now();
        $prefix = 'KSB-'.$date->format('Ymd').'-';
        $lastNumber = EmployeeCashAdvance::query()
            ->where('kasbon_number', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('kasbon_number')
            ->value('kasbon_number');

        $sequence = $lastNumber ? ((int) substr($lastNumber, -4)) + 1 : 1;

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    public function approve(EmployeeCashAdvance $kasbon, int $userId): EmployeeCashAdvance
    {
        if (! in_array($kasbon->status, [EmployeeCashAdvance::STATUS_DRAFT, EmployeeCashAdvance::STATUS_PENDING], true)) {
            throw ValidationException::withMessages(['status' => 'Kasbon hanya bisa disetujui dari status draft/pending.']);
        }

        $kasbon->update([
            'status' => EmployeeCashAdvance::STATUS_APPROVED,
            'approved_date' => now()->toDateString(),
            'approved_by' => $userId,
            'rejected_date' => null,
            'rejected_by' => null,
        ]);

        return $kasbon->refresh();
    }

    public function reject(EmployeeCashAdvance $kasbon, int $userId, ?string $note = null): EmployeeCashAdvance
    {
        if (! in_array($kasbon->status, [EmployeeCashAdvance::STATUS_DRAFT, EmployeeCashAdvance::STATUS_PENDING, EmployeeCashAdvance::STATUS_APPROVED], true)) {
            throw ValidationException::withMessages(['status' => 'Kasbon tidak bisa ditolak pada status saat ini.']);
        }

        $kasbon->update([
            'status' => EmployeeCashAdvance::STATUS_REJECTED,
            'rejected_date' => now()->toDateString(),
            'rejected_by' => $userId,
            'note' => $note ?: $kasbon->note,
        ]);

        return $kasbon->refresh();
    }

    public function disburse(EmployeeCashAdvance $kasbon, string $date, int $userId): EmployeeCashAdvance
    {
        if ($kasbon->status !== EmployeeCashAdvance::STATUS_APPROVED) {
            throw ValidationException::withMessages(['status' => 'Kasbon hanya bisa dicairkan jika status approved.']);
        }

        return DB::transaction(function () use ($kasbon, $date, $userId) {
            $kasbon->loadMissing('employee');
            $session = CashSession::active()->latest('opened_at')->first();

            Finance::create([
                'cash_session_id' => $session?->id,
                'type' => 'expense',
                'category' => 'Kasbon',
                'nominal' => $kasbon->amount,
                'note' => 'Pencairan kasbon '.($kasbon->employee?->name ?? 'Karyawan').' - '.$kasbon->kasbon_number,
                'recorded_at' => $date,
                'impact_cash' => true,
                'source' => 'kasbon',
                'reference_type' => 'employee_cash_advance',
                'reference_id' => $kasbon->id,
                'created_by' => $userId,
            ]);

            $cashAccount = CashAccount::query()->firstOrCreate(
                ['name' => 'Kas Toko'],
                ['balance' => 0]
            );
            $cashAccount->decrement('balance', $kasbon->amount);

            $kasbon->update([
                'status' => EmployeeCashAdvance::STATUS_DISBURSED,
                'disbursement_date' => $date,
                'disbursed_by' => $userId,
                'remaining_amount' => max(0, (float) $kasbon->remaining_amount ?: (float) $kasbon->amount),
            ]);

            return $kasbon->refresh();
        });
    }

    public function recordManualPayment(EmployeeCashAdvance $kasbon, array $data, int $userId): EmployeeCashAdvancePayment
    {
        if (! in_array($kasbon->status, [EmployeeCashAdvance::STATUS_DISBURSED, EmployeeCashAdvance::STATUS_PARTIALLY_PAID], true)) {
            throw ValidationException::withMessages(['status' => 'Pembayaran hanya bisa dicatat untuk kasbon yang sudah cair dan belum lunas.']);
        }

        $amount = (float) $data['amount'];
        if ($amount > (float) $kasbon->remaining_amount) {
            throw ValidationException::withMessages(['amount' => 'Nominal pembayaran tidak boleh melebihi sisa kasbon.']);
        }

        return DB::transaction(function () use ($kasbon, $data, $userId, $amount) {
            $kasbon->loadMissing('employee');
            $payment = EmployeeCashAdvancePayment::create([
                'employee_cash_advance_id' => $kasbon->id,
                'payment_date' => $data['payment_date'],
                'amount' => $amount,
                'payment_method' => $data['payment_method'],
                'note' => $data['note'] ?? null,
                'created_by' => $userId,
            ]);

            $session = CashSession::active()->latest('opened_at')->first();
            $finance = Finance::create([
                'cash_session_id' => $session?->id,
                'type' => 'income',
                'category' => 'Pembayaran Kasbon',
                'nominal' => $amount,
                'note' => 'Pembayaran kasbon '.($kasbon->employee?->name ?? 'Karyawan').' - '.$kasbon->kasbon_number,
                'recorded_at' => $data['payment_date'],
                'impact_cash' => true,
                'source' => 'kasbon_payment',
                'reference_type' => 'employee_cash_advance_payment',
                'reference_id' => $payment->id,
                'created_by' => $userId,
            ]);

            $cashAccount = CashAccount::query()->firstOrCreate(
                ['name' => 'Kas Toko'],
                ['balance' => 0]
            );
            $cashAccount->increment('balance', $amount);

            $payment->update(['finance_id' => $finance->id]);
            $kasbon->remaining_amount = max(0, (float) $kasbon->remaining_amount - $amount);
            $this->recalculateStatus($kasbon);

            return $payment->refresh();
        });
    }

    public function activePayrollDeductionAdvances(int|string|null $employeeId, string|Carbon|null $payDate, ?int $payrollId = null, bool $lock = false)
    {
        if (! $employeeId || ! $payDate) {
            return collect();
        }

        $payDateString = $payDate instanceof Carbon ? $payDate->toDateString() : Carbon::parse($payDate)->toDateString();

        return EmployeeCashAdvance::query()
            ->activeForPayroll($payDateString)
            ->where('employee_id', $employeeId)
            ->with(['payments' => fn ($query) => $query->when($payrollId, fn ($paymentQuery) => $paymentQuery->where('payroll_id', $payrollId))])
            ->orderBy('disbursement_date')
            ->orderBy('id')
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->get();
    }

    public function deductionAmountForAdvance(EmployeeCashAdvance $advance): float
    {
        $installmentAmount = (float) $advance->installment_amount;

        if ($installmentAmount <= 0) {
            return 0.0;
        }

        return min($installmentAmount, (float) $advance->remaining_amount);
    }

    public function calculatePayrollDeduction(int|string|null $employeeId, string|Carbon|null $payDate, ?float $requestedAmount = null): float
    {
        if (! $employeeId || ! $payDate) {
            return 0;
        }

        $target = $requestedAmount;
        $total = 0.0;

        foreach ($this->activePayrollDeductionAdvances($employeeId, $payDate) as $advance) {
            $amount = $this->deductionAmountForAdvance($advance);

            if ($target !== null) {
                if ($target <= 0) {
                    break;
                }
                $amount = min($amount, $target);
                $target -= $amount;
            }

            $total += max(0, $amount);
        }

        return $total;
    }

    public function applyPayrollDeduction(Payroll $payroll, ?float $requestedAmount = null): float
    {
        if ($requestedAmount !== null && $requestedAmount <= 0) {
            return 0;
        }

        return DB::transaction(function () use ($payroll, $requestedAmount) {
            $remainingTarget = $requestedAmount;
            $total = 0.0;
            $advances = $this->activePayrollDeductionAdvances($payroll->employee_id, $payroll->pay_date, null, true);

            foreach ($advances as $advance) {
                $amount = $this->deductionAmountForAdvance($advance);

                if ($remainingTarget !== null) {
                    if ($remainingTarget <= 0) {
                        break;
                    }
                    $amount = min($amount, $remainingTarget);
                }

                if ($amount <= 0) {
                    continue;
                }

                EmployeeCashAdvancePayment::create([
                    'employee_cash_advance_id' => $advance->id,
                    'payroll_id' => $payroll->id,
                    'payment_date' => $payroll->pay_date,
                    'amount' => $amount,
                    'payment_method' => 'payroll_deduction',
                    'note' => 'Potongan kasbon dari payroll',
                    'created_by' => $payroll->created_by,
                ]);

                $advance->remaining_amount = max(0, (float) $advance->remaining_amount - $amount);
                $this->recalculateStatus($advance);
                $total += $amount;

                if ($remainingTarget !== null) {
                    $remainingTarget -= $amount;
                }
            }

            if ((float) $payroll->cash_advance_deduction !== $total) {
                $payroll->forceFill([
                    'cash_advance_deduction' => $total,
                    'total' => (float) $payroll->base_salary + (float) $payroll->allowance - (float) $payroll->deduction - $total,
                ])->save();
            }

            return $total;
        });
    }

    public function rollbackPayrollDeduction(Payroll $payroll): void
    {
        DB::transaction(function () use ($payroll): void {
            $payments = EmployeeCashAdvancePayment::query()
                ->where('payroll_id', $payroll->id)
                ->with('cashAdvance')
                ->lockForUpdate()
                ->get();

            foreach ($payments as $payment) {
                $advance = $payment->cashAdvance;
                if ($advance) {
                    $advance->remaining_amount = min((float) $advance->amount, (float) $advance->remaining_amount + (float) $payment->amount);
                    $this->recalculateStatus($advance);
                }

                $payment->delete();
            }
        });
    }

    public function recalculateStatus(EmployeeCashAdvance $kasbon): EmployeeCashAdvance
    {
        $remaining = max(0, (float) $kasbon->remaining_amount);
        $kasbon->remaining_amount = $remaining;

        if ($remaining <= 0 && in_array($kasbon->status, [EmployeeCashAdvance::STATUS_DISBURSED, EmployeeCashAdvance::STATUS_PARTIALLY_PAID, EmployeeCashAdvance::STATUS_PAID], true)) {
            $kasbon->status = EmployeeCashAdvance::STATUS_PAID;
        } elseif ($remaining < (float) $kasbon->amount && in_array($kasbon->status, [EmployeeCashAdvance::STATUS_DISBURSED, EmployeeCashAdvance::STATUS_PARTIALLY_PAID, EmployeeCashAdvance::STATUS_PAID], true)) {
            $kasbon->status = EmployeeCashAdvance::STATUS_PARTIALLY_PAID;
        } elseif ($remaining >= (float) $kasbon->amount && in_array($kasbon->status, [EmployeeCashAdvance::STATUS_PARTIALLY_PAID, EmployeeCashAdvance::STATUS_PAID], true)) {
            $kasbon->status = EmployeeCashAdvance::STATUS_DISBURSED;
        }

        $kasbon->save();

        return $kasbon;
    }
}
