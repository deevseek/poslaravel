<?php

namespace App\Services;

use App\Models\CashSession;
use App\Models\EmployeePartLoan;
use App\Models\EmployeePartLoanPayment;
use App\Models\Finance;
use App\Models\Payroll;
use App\Models\StockMovement;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EmployeePartLoanService
{
    public function generateNumber(): string
    {
        $prefix = 'BSP-'.now()->format('Ymd').'-';
        $next = EmployeePartLoan::where('loan_number', 'like', $prefix.'%')->count() + 1;
        do {
            $number = $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            $next++;
        } while (EmployeePartLoan::where('loan_number', $number)->exists());

        return $number;
    }

    public function calculateTotals(EmployeePartLoan $loan): EmployeePartLoan
    {
        $loan->loadMissing('items', 'payments');
        $totalCost = $loan->items->sum(fn ($item) => (float) $item->subtotal_cost);
        $totalCharge = $loan->items->sum(fn ($item) => (float) $item->subtotal_charge);
        $paid = $loan->payments->sum(fn ($payment) => (float) $payment->amount);
        $loan->forceFill([
            'total_cost_price' => $totalCost,
            'total_charge_price' => $totalCharge,
            'remaining_amount' => max(0, $totalCharge - $paid),
        ])->save();

        return $this->recalculateStatus($loan->refresh());
    }

    public function approve(EmployeePartLoan $loan, ?int $userId = null): EmployeePartLoan
    {
        throw_if(! in_array($loan->status, [EmployeePartLoan::STATUS_PENDING, EmployeePartLoan::STATUS_DRAFT], true), ValidationException::withMessages(['status' => 'Bon sparepart tidak bisa disetujui.']));
        $loan->update(['status' => EmployeePartLoan::STATUS_APPROVED, 'approved_date' => now()->toDateString(), 'approved_by' => $userId ?? auth()->id()]);
        return $loan;
    }

    public function reject(EmployeePartLoan $loan, ?string $note = null, ?int $userId = null): EmployeePartLoan
    {
        throw_if(in_array($loan->status, [EmployeePartLoan::STATUS_ISSUED, EmployeePartLoan::STATUS_PARTIALLY_PAID, EmployeePartLoan::STATUS_PAID, EmployeePartLoan::STATUS_RETURNED], true), ValidationException::withMessages(['status' => 'Bon yang sudah barang keluar tidak bisa ditolak.']));
        $loan->update(['status' => EmployeePartLoan::STATUS_REJECTED, 'rejected_date' => now()->toDateString(), 'rejected_by' => $userId ?? auth()->id(), 'note' => $note ? trim(($loan->note ? $loan->note."\n" : '').$note) : $loan->note]);
        return $loan;
    }

    public function issue(EmployeePartLoan $loan, ?int $userId = null, ?string $issuedDate = null): EmployeePartLoan
    {
        throw_if($loan->items()->doesntExist(), ValidationException::withMessages(['items' => 'Minimal satu item wajib diisi.']));
        throw_if(! in_array($loan->status, [EmployeePartLoan::STATUS_APPROVED], true), ValidationException::withMessages(['status' => 'Bon hanya bisa diproses barang keluar setelah disetujui.']));
        $loan->load('items.product', 'employee');

        foreach ($loan->items as $item) {
            if ((int) $item->qty > (int) ($item->product?->stock ?? 0)) {
                throw ValidationException::withMessages(['stock' => 'Stok '.$item->product?->name.' tidak cukup.']);
            }
        }

        return DB::transaction(function () use ($loan, $userId, $issuedDate) {
            $date = $issuedDate ?: now()->toDateString();
            $note = 'Bon sparepart karyawan '.$loan->employee->name.' - '.$loan->loan_number;
            foreach ($loan->items as $item) {
                StockMovement::create([
                    'product_id' => $item->product_id,
                    'type' => StockMovement::TYPE_OUT,
                    'source' => 'employee_part_loan',
                    'movement_type' => StockMovement::MOVEMENT_TYPE_EMPLOYEE_PART_LOAN,
                    'reference' => $loan->id,
                    'reference_type' => 'employee_part_loan',
                    'reference_id' => $loan->id,
                    'quantity' => (int) $item->qty,
                    'note' => $note,
                ]);
            }

            $loan->update(['status' => EmployeePartLoan::STATUS_ISSUED, 'issued_date' => $date, 'issued_by' => $userId ?? auth()->id(), 'remaining_amount' => $loan->total_charge_price]);
            $session = CashSession::active()->latest('opened_at')->first();
            Finance::create([
                'cash_session_id' => $session?->id,
                'type' => 'expense',
                'category' => 'Bon Sparepart Karyawan',
                'nominal' => $loan->total_charge_price,
                'note' => $note,
                'recorded_at' => $date,
                'impact_cash' => false,
                'source' => 'employee_part_loan',
                'reference_type' => 'employee_part_loan',
                'reference_id' => $loan->id,
                'debt_direction' => 'in',
                'created_by' => $userId ?? auth()->id(),
            ]);

            return $loan->refresh();
        });
    }

    public function returnItems(EmployeePartLoan $loan, ?int $userId = null): EmployeePartLoan
    {
        throw_if(! in_array($loan->status, [EmployeePartLoan::STATUS_ISSUED, EmployeePartLoan::STATUS_PARTIALLY_PAID], true), ValidationException::withMessages(['status' => 'Hanya bon yang sudah barang keluar dan belum lunas yang bisa dikembalikan.']));
        $loan->load('items', 'employee');

        return DB::transaction(function () use ($loan, $userId) {
            $note = 'Pengembalian bon sparepart karyawan '.$loan->employee->name.' - '.$loan->loan_number;
            foreach ($loan->items as $item) {
                StockMovement::create([
                    'product_id' => $item->product_id,
                    'type' => StockMovement::TYPE_IN,
                    'source' => 'employee_part_loan',
                    'movement_type' => StockMovement::MOVEMENT_TYPE_EMPLOYEE_PART_LOAN,
                    'reference' => $loan->id,
                    'reference_type' => 'employee_part_loan',
                    'reference_id' => $loan->id,
                    'quantity' => (int) $item->qty,
                    'note' => $note,
                ]);
            }
            $paid = $loan->payments()->sum('amount');
            $loan->update(['status' => EmployeePartLoan::STATUS_RETURNED, 'returned_date' => now()->toDateString(), 'returned_by' => $userId ?? auth()->id(), 'remaining_amount' => $paid > 0 ? max(0, (float) $loan->total_charge_price - (float) $paid) : 0]);
            return $loan->refresh();
        });
    }

    public function recordManualPayment(EmployeePartLoan $loan, array $data, ?int $userId = null): EmployeePartLoanPayment
    {
        throw_if(! in_array($loan->status, [EmployeePartLoan::STATUS_ISSUED, EmployeePartLoan::STATUS_PARTIALLY_PAID], true), ValidationException::withMessages(['status' => 'Pembayaran hanya bisa dicatat untuk bon yang sudah barang keluar.']));
        $amount = (float) $data['amount'];
        throw_if($amount <= 0 || $amount > (float) $loan->remaining_amount, ValidationException::withMessages(['amount' => 'Pembayaran manual tidak boleh melebihi sisa tagihan.']));

        return DB::transaction(function () use ($loan, $data, $amount, $userId) {
            $payment = EmployeePartLoanPayment::create([
                'employee_part_loan_id' => $loan->id,
                'payment_date' => $data['payment_date'],
                'amount' => $amount,
                'payment_method' => $data['payment_method'],
                'note' => $data['note'] ?? null,
                'created_by' => $userId ?? auth()->id(),
            ]);
            $session = CashSession::active()->latest('opened_at')->first();
            $finance = Finance::create([
                'cash_session_id' => $session?->id,
                'type' => 'income',
                'category' => 'Pembayaran Bon Sparepart Karyawan',
                'nominal' => $amount,
                'note' => 'Pembayaran bon sparepart '.$loan->employee->name.' - '.$loan->loan_number,
                'recorded_at' => $data['payment_date'],
                'impact_cash' => true,
                'source' => 'employee_part_loan_payment',
                'reference_type' => 'employee_part_loan_payment',
                'reference_id' => $payment->id,
                'created_by' => $userId ?? auth()->id(),
            ]);
            $payment->update(['finance_id' => $finance->id]);
            $this->recalculateStatus($loan->refresh());
            return $payment->refresh();
        });
    }

    public function activePayrollDeductionLoans($employeeId, string|Carbon|null $payDate, ?int $payrollId = null)
    {
        $date = $payDate ? Carbon::parse($payDate)->toDateString() : now()->toDateString();
        return EmployeePartLoan::query()
            ->where('employee_id', $employeeId)
            ->whereIn('status', [EmployeePartLoan::STATUS_ISSUED, EmployeePartLoan::STATUS_PARTIALLY_PAID])
            ->where('remaining_amount', '>', 0)
            ->where('installment_type', EmployeePartLoan::INSTALLMENT_PAYROLL)
            ->whereNotNull('issued_date')
            ->whereDate('issued_date', '<=', $date)
            ->with('employee')
            ->orderBy('issued_date')
            ->get();
    }

    public function deductionAmountForLoan(EmployeePartLoan $loan): float
    {
        $installment = (float) $loan->installment_amount;
        return $installment > 0 ? min($installment, (float) $loan->remaining_amount) : 0;
    }

    public function calculatePayrollDeduction($employeeId, string|Carbon|null $payDate): float
    {
        return $this->activePayrollDeductionLoans($employeeId, $payDate)->sum(fn ($loan) => $this->deductionAmountForLoan($loan));
    }

    public function applyPayrollDeduction(Payroll $payroll): void
    {
        foreach ($this->activePayrollDeductionLoans($payroll->employee_id, $payroll->pay_date) as $loan) {
            $amount = $this->deductionAmountForLoan($loan);
            if ($amount <= 0) continue;
            EmployeePartLoanPayment::create([
                'employee_part_loan_id' => $loan->id,
                'payroll_id' => $payroll->id,
                'payment_date' => $payroll->pay_date,
                'amount' => $amount,
                'payment_method' => 'payroll_deduction',
                'note' => 'Potongan bon sparepart dari payroll',
                'created_by' => $payroll->created_by,
            ]);
            $this->recalculateStatus($loan->refresh());
        }
    }

    public function rollbackPayrollDeduction(Payroll $payroll): void
    {
        EmployeePartLoanPayment::where('payroll_id', $payroll->id)->get()->each(function (EmployeePartLoanPayment $payment): void {
            $loan = $payment->employeePartLoan;
            $payment->delete();
            if ($loan) $this->recalculateStatus($loan->refresh());
        });
    }

    public function recalculateStatus(EmployeePartLoan $loan): EmployeePartLoan
    {
        $paid = (float) $loan->payments()->sum('amount');
        $remaining = max(0, (float) $loan->total_charge_price - $paid);
        $status = $loan->status;
        if (in_array($status, [EmployeePartLoan::STATUS_ISSUED, EmployeePartLoan::STATUS_PARTIALLY_PAID, EmployeePartLoan::STATUS_PAID], true)) {
            $status = $remaining <= 0 ? EmployeePartLoan::STATUS_PAID : ($paid > 0 ? EmployeePartLoan::STATUS_PARTIALLY_PAID : EmployeePartLoan::STATUS_ISSUED);
        }
        $loan->forceFill(['remaining_amount' => $remaining, 'status' => $status])->save();
        return $loan;
    }
}
