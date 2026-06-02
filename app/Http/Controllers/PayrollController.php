<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\CashSession;
use App\Models\Employee;
use App\Models\EmployeeCashAdvance;
use App\Models\EmployeePartLoan;
use App\Models\Finance;
use App\Models\Payroll;
use App\Models\Setting;
use App\Services\EmployeeCashAdvanceService;
use App\Services\EmployeePartLoanService;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class PayrollController extends Controller
{
    public function __construct(
        private readonly EmployeeCashAdvanceService $cashAdvanceService,
        private readonly EmployeePartLoanService $partLoanService,
    ) {
    }

    private const PRESENT_STATUSES = ['Hadir', 'Izin Sakit'];

    public function index(): View
    {
        $payrolls = Payroll::with('employee.user')
            ->orderByDesc('pay_date')
            ->latest()
            ->paginate(10);

        return view('payrolls.index', compact('payrolls'));
    }

    public function create(): View
    {
        $employees = Employee::with('user')->where('is_active', true)->orderBy('name')->get();
        $selectedEmployeeId = request('employee_id', $employees->first()?->id);
        $defaultPayDate = request('pay_date', now()->toDateString());
        $useAttendancePayroll = Setting::payrollByAttendanceEnabled();
        $useAutoDeduction = Setting::payrollAutoDeductionEnabled();
        $useCashAdvanceDeduction = Setting::payrollAutoCashAdvanceDeductionEnabled();
        $usePartLoanDeduction = Setting::payrollAutoPartLoanDeductionEnabled();
        $defaultDailySalary = 0;
        $activePartLoans = $this->activePartLoansForEmployee($selectedEmployeeId, $defaultPayDate);
        $defaultPartLoanDeduction = $usePartLoanDeduction ? $this->calculatePartLoanDeduction($selectedEmployeeId, $defaultPayDate) : 0;
        $partLoanDebug = $this->partLoanDebugPayload($selectedEmployeeId, $defaultPayDate, $activePartLoans->count());
        $activeCashAdvances = $this->activeCashAdvancesForEmployee($selectedEmployeeId, $defaultPayDate);
        $defaultCashAdvanceDeduction = $useCashAdvanceDeduction ? $this->calculateCashAdvanceDeduction($selectedEmployeeId, $defaultPayDate) : 0;
        $cashAdvanceDebug = $this->cashAdvanceDebugPayload($selectedEmployeeId, $defaultPayDate, $activeCashAdvances->count());

        return view('payrolls.create', compact('employees', 'selectedEmployeeId', 'defaultPayDate', 'useAttendancePayroll', 'useAutoDeduction', 'useCashAdvanceDeduction', 'usePartLoanDeduction', 'defaultDailySalary', 'activeCashAdvances', 'defaultCashAdvanceDeduction', 'cashAdvanceDebug', 'activePartLoans', 'defaultPartLoanDeduction', 'partLoanDebug'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'pay_date' => ['required', 'date'],
            'base_salary' => ['required', 'numeric', 'min:0'],
            'daily_salary' => ['nullable', 'numeric', 'min:0'],
            'allowance' => ['nullable', 'numeric', 'min:0'],
            'deduction' => ['nullable', 'numeric', 'min:0'],
            'cash_advance_deduction' => ['nullable', 'numeric', 'min:0'],
            'part_loan_deduction' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $validated['base_salary'] = $this->resolvePayrollBaseSalary($validated);
        $validated['allowance'] = $validated['allowance'] ?? 0;
        $validated['deduction'] = $validated['deduction'] ?? 0;
        $validated['cash_advance_deduction'] = Setting::payrollAutoCashAdvanceDeductionEnabled()
            ? $this->calculateCashAdvanceDeduction($validated['employee_id'], $validated['pay_date'])
            : 0;
        $validated['part_loan_deduction'] = Setting::payrollAutoPartLoanDeductionEnabled()
            ? $this->calculatePartLoanDeduction($validated['employee_id'], $validated['pay_date'])
            : 0;
        $validated['total'] = $validated['base_salary'] + $validated['allowance'] - $validated['deduction'] - $validated['cash_advance_deduction'] - $validated['part_loan_deduction'];
        $validated['created_by'] = auth()->id();
        unset($validated['daily_salary']);

        $payroll = DB::transaction(function () use ($validated) {
            $payroll = Payroll::create($validated);
            if ($validated['cash_advance_deduction'] > 0) {
                $this->cashAdvanceService->applyPayrollDeduction($payroll, (float) $validated['cash_advance_deduction']);
            }
            if ($validated['part_loan_deduction'] > 0) {
                $this->partLoanService->applyPayrollDeduction($payroll);
            }

            return $payroll->refresh();
        });

        $employee = $payroll->employee;
        $session = CashSession::active()->latest('opened_at')->first();

        Finance::create([
            'cash_session_id' => $session?->id,
            'type' => 'expense',
            'category' => 'Payroll',
            'nominal' => $payroll->total,
            'note' => $validated['note']
                ? $validated['note']
                : 'Pembayaran gaji ' . ($employee?->name ?? 'Karyawan') . ' (' . $payroll->period_start->format('d M Y') . ' - ' . $payroll->period_end->format('d M Y') . ')',
            'recorded_at' => $payroll->pay_date,
            'source' => 'payroll',
            'reference_id' => $payroll->id,
            'reference_type' => 'payroll',
            'created_by' => auth()->id(),
        ]);

        return redirect()->route('payrolls.index')->with('success', 'Payroll berhasil dicatat dan terhubung ke keuangan.');
    }

    public function show(Payroll $payroll): View
    {
        $payroll->load('employee.user');

        return view('payrolls.show', compact('payroll'));
    }

    public function slip(Payroll $payroll): View
    {
        $payroll->load('employee.user');

        $store = [
            'name' => Setting::getValue(Setting::STORE_NAME, config('app.name')),
            'address' => Setting::getValue(Setting::STORE_ADDRESS),
            'phone' => Setting::getValue(Setting::STORE_PHONE),
            'logo' => Setting::getValue(Setting::STORE_LOGO_PATH),
        ];

        return view('payrolls.slip', compact('payroll', 'store'));
    }

    public function edit(Payroll $payroll): View
    {
        $employees = Employee::with('user')
            ->where('is_active', true)
            ->orWhere('id', $payroll->employee_id)
            ->orderBy('name')
            ->get();

        $useAttendancePayroll = Setting::payrollByAttendanceEnabled();
        $useAutoDeduction = Setting::payrollAutoDeductionEnabled();
        $useCashAdvanceDeduction = Setting::payrollAutoCashAdvanceDeductionEnabled();
        $usePartLoanDeduction = Setting::payrollAutoPartLoanDeductionEnabled();
        $defaultDailySalary = 0;
        $defaultPayDate = old('pay_date', $payroll->pay_date->toDateString());
        $activePartLoans = $this->activePartLoansForEmployee($payroll->employee_id, $defaultPayDate, $payroll->id);
        $defaultPartLoanDeduction = $usePartLoanDeduction ? $this->calculatePartLoanDeduction($payroll->employee_id, $defaultPayDate) : 0;
        $partLoanDebug = $this->partLoanDebugPayload($payroll->employee_id, $defaultPayDate, $activePartLoans->count());
        $activeCashAdvances = $this->activeCashAdvancesForEmployee($payroll->employee_id, $defaultPayDate, $payroll->id);
        $defaultCashAdvanceDeduction = $useCashAdvanceDeduction ? $this->calculateCashAdvanceDeduction($payroll->employee_id, $defaultPayDate) : 0;
        $cashAdvanceDebug = $this->cashAdvanceDebugPayload($payroll->employee_id, $defaultPayDate, $activeCashAdvances->count());

        return view('payrolls.edit', compact('payroll', 'employees', 'defaultPayDate', 'useAttendancePayroll', 'useAutoDeduction', 'useCashAdvanceDeduction', 'usePartLoanDeduction', 'defaultDailySalary', 'activeCashAdvances', 'defaultCashAdvanceDeduction', 'cashAdvanceDebug', 'activePartLoans', 'defaultPartLoanDeduction', 'partLoanDebug'));
    }

    public function update(Request $request, Payroll $payroll): RedirectResponse
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'pay_date' => ['required', 'date'],
            'base_salary' => ['required', 'numeric', 'min:0'],
            'daily_salary' => ['nullable', 'numeric', 'min:0'],
            'allowance' => ['nullable', 'numeric', 'min:0'],
            'deduction' => ['nullable', 'numeric', 'min:0'],
            'cash_advance_deduction' => ['nullable', 'numeric', 'min:0'],
            'part_loan_deduction' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $validated['base_salary'] = $this->resolvePayrollBaseSalary($validated);
        $validated['allowance'] = $validated['allowance'] ?? 0;
        $validated['deduction'] = $validated['deduction'] ?? 0;
        $validated['cash_advance_deduction'] = 0;
        $validated['part_loan_deduction'] = 0;
        $validated['total'] = $validated['base_salary'] + $validated['allowance'] - $validated['deduction'];
        unset($validated['daily_salary']);

        DB::transaction(function () use ($payroll, &$validated): void {
            $this->cashAdvanceService->rollbackPayrollDeduction($payroll);
            $this->partLoanService->rollbackPayrollDeduction($payroll);
            $validated['cash_advance_deduction'] = Setting::payrollAutoCashAdvanceDeductionEnabled()
                ? $this->calculateCashAdvanceDeduction($validated['employee_id'], $validated['pay_date'])
                : 0;
            $validated['part_loan_deduction'] = Setting::payrollAutoPartLoanDeductionEnabled()
                ? $this->calculatePartLoanDeduction($validated['employee_id'], $validated['pay_date'])
                : 0;
            $validated['total'] = $validated['base_salary'] + $validated['allowance'] - $validated['deduction'] - $validated['cash_advance_deduction'] - $validated['part_loan_deduction'];
            $payroll->update($validated);
            if ($validated['cash_advance_deduction'] > 0) {
                $this->cashAdvanceService->applyPayrollDeduction($payroll, (float) $validated['cash_advance_deduction']);
            }
            if ($validated['part_loan_deduction'] > 0) {
                $this->partLoanService->applyPayrollDeduction($payroll);
            }
        });
        $payroll->refresh();

        $payroll->load('employee');
        $employee = $payroll->employee;
        $finance = Finance::where('reference_type', 'payroll')
            ->where('reference_id', $payroll->id)
            ->first();

        $session = CashSession::active()->latest('opened_at')->first();
        $financeData = [
            'cash_session_id' => $finance?->cash_session_id ?? $session?->id,
            'type' => 'expense',
            'category' => 'Payroll',
            'nominal' => $payroll->total,
            'note' => $validated['note']
                ? $validated['note']
                : 'Pembayaran gaji ' . ($employee?->name ?? 'Karyawan') . ' (' . $payroll->period_start->format('d M Y') . ' - ' . $payroll->period_end->format('d M Y') . ')',
            'recorded_at' => $payroll->pay_date,
            'source' => 'payroll',
            'reference_id' => $payroll->id,
            'reference_type' => 'payroll',
        ];

        if ($finance) {
            $finance->update($financeData);
        } else {
            Finance::create($financeData + ['created_by' => auth()->id()]);
        }

        return redirect()->route('payrolls.show', $payroll)->with('success', 'Payroll berhasil diperbarui.');
    }

    public function destroy(Payroll $payroll): RedirectResponse
    {
        DB::transaction(function () use ($payroll): void {
            $this->cashAdvanceService->rollbackPayrollDeduction($payroll);
            $this->partLoanService->rollbackPayrollDeduction($payroll);

            Finance::where('reference_type', 'payroll')
                ->where('reference_id', $payroll->id)
                ->delete();

            $payroll->delete();
        });

        return redirect()->route('payrolls.index')->with('success', 'Payroll berhasil dihapus.');
    }

    public function attendanceSummary(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
        ]);

        $dailySalary = $this->resolveEmployeeDailySalary($validated);

        return response()->json([
            'attendance_days' => $this->countAttendanceDays($validated),
            'daily_salary' => $dailySalary,
            'late_deduction' => $this->calculateLateDeduction($validated, $dailySalary),
            'auto_deduction_enabled' => Setting::payrollAutoDeductionEnabled(),
            'cash_advance_deduction_enabled' => Setting::payrollAutoCashAdvanceDeductionEnabled(),
            'part_loan_deduction_enabled' => Setting::payrollAutoPartLoanDeductionEnabled(),
            'part_loan_deduction' => Setting::payrollAutoPartLoanDeductionEnabled() ? $this->calculatePartLoanDeduction($validated['employee_id'], now()->toDateString()) : 0,
            'cash_advance_deduction' => Setting::payrollAutoCashAdvanceDeductionEnabled() ? $this->calculateCashAdvanceDeduction($validated['employee_id'], now()->toDateString()) : 0,
        ]);
    }

    private function resolvePayrollBaseSalary(array &$validated): float
    {
        if (! Setting::payrollByAttendanceEnabled()) {
            return (float) $validated['base_salary'];
        }

        $attendanceCount = $this->countAttendanceDays($validated);
        $dailySalary = $this->resolveEmployeeDailySalary($validated);
        if (Setting::payrollAutoDeductionEnabled()) {
            $validated['deduction'] = $this->calculateLateDeduction($validated, $dailySalary);
        }

        return $attendanceCount * $dailySalary;
    }

    private function resolveEmployeeDailySalary(array $validated): float
    {
        $employee = Employee::query()->find($validated['employee_id']);
        $monthlySalary = (float) ($employee?->base_salary ?? 0);
        if ($monthlySalary <= 0) {
            return 0;
        }

        $periodStart = Carbon::parse($validated['period_start']);
        $divisor = $this->payrollDivisorFromDate($periodStart);

        return $monthlySalary / $divisor;
    }


    private function calculateLateDeduction(array $validated, float $dailySalary): float
    {
        if ($dailySalary <= 0) {
            return 0;
        }

        $shiftSchedules = Setting::getShiftSchedules();

        return Attendance::query()
            ->where('employee_id', $validated['employee_id'])
            ->whereBetween('attendance_date', [$validated['period_start'], $validated['period_end']])
            ->whereNotNull('check_out_time')
            ->where(function ($query): void {
                $query->whereIn('status', self::PRESENT_STATUSES)
                    ->orWhere(function ($lateQuery): void {
                        $lateQuery->where('status', 'Terlambat')
                            ->whereHas('lateRemark', fn ($remarkQuery) => $remarkQuery->where('decision_status', 'approved'));
                    });
            })
            ->with('lateRemark:id,attendance_id,decision_status')
            ->get(['id', 'late_minutes', 'shift_number'])
            ->sum(function (Attendance $attendance) use ($dailySalary, $shiftSchedules): float {
                $lateMinutes = max(0, (int) $attendance->late_minutes);
                if ($lateMinutes === 0) {
                    return 0;
                }

                if ($attendance->lateRemark?->decision_status === 'approved') {
                    return 0;
                }

                $shiftNumber = (int) ($attendance->shift_number ?? 1);
                $shiftMinutes = $this->resolveShiftDurationMinutes($shiftSchedules, $shiftNumber);

                return ($dailySalary / $shiftMinutes) * $lateMinutes;
            });
    }

    private function resolveShiftDurationMinutes(array $shiftSchedules, int $shiftNumber): int
    {
        $schedule = $shiftSchedules[$shiftNumber] ?? ['start' => '09:00', 'end' => '17:00'];

        $shiftStart = Carbon::parse((string) $schedule['start']);
        $shiftEnd = Carbon::parse((string) $schedule['end']);

        if ($shiftEnd->lessThanOrEqualTo($shiftStart)) {
            $shiftEnd->addDay();
        }

        return max(1, $shiftStart->diffInMinutes($shiftEnd));
    }

    private function payrollDivisorFromDate(Carbon $date): int
    {
        return match ($date->daysInMonth) {
            28 => 24,
            29 => 25,
            30 => 26,
            31 => 27,
            default => max(1, $date->daysInMonth),
        };
    }

    public function cashAdvances(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'pay_date' => ['required', 'date'],
        ]);

        $payDate = Carbon::parse($validated['pay_date'])->toDateString();
        $advances = $this->activeCashAdvancesForEmployee($validated['employee_id'], $payDate);
        $payloadAdvances = $advances->map(function (EmployeeCashAdvance $advance): array {
            $deductionAmount = $this->cashAdvanceService->deductionAmountForAdvance($advance);

            return [
                'id' => $advance->id,
                'kasbon_number' => $advance->kasbon_number,
                'remaining_amount' => (float) $advance->remaining_amount,
                'installment_amount' => (float) $advance->installment_amount,
                'deduction_amount' => $deductionAmount,
                'warning' => $deductionAmount <= 0 ? 'Nominal cicilan kasbon belum diisi' : null,
            ];
        })->values();

        $response = [
            'advances' => $payloadAdvances,
            'total_cash_advance_deduction' => $payloadAdvances->sum('deduction_amount'),
        ];

        if (config('app.debug')) {
            $response['debug'] = $this->cashAdvanceDebugPayload($validated['employee_id'], $payDate, $payloadAdvances->count());
        }

        return response()->json($response);
    }

    public function partLoans(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'pay_date' => ['required', 'date'],
        ]);

        $payDate = Carbon::parse($validated['pay_date'])->toDateString();
        $loans = $this->activePartLoansForEmployee($validated['employee_id'], $payDate);
        $payloadLoans = $loans->map(function (EmployeePartLoan $loan): array {
            $deductionAmount = $this->partLoanService->deductionAmountForLoan($loan);
            return [
                'id' => $loan->id,
                'loan_number' => $loan->loan_number,
                'issued_date' => $loan->issued_date?->toDateString(),
                'remaining_amount' => (float) $loan->remaining_amount,
                'installment_amount' => (float) $loan->installment_amount,
                'deduction_amount' => $deductionAmount,
                'warning' => $deductionAmount <= 0 ? 'Nominal cicilan bon sparepart belum diisi' : null,
            ];
        })->values();

        $response = [
            'loans' => $payloadLoans,
            'total_part_loan_deduction' => $payloadLoans->sum('deduction_amount'),
        ];

        if (config('app.debug')) {
            $response['debug'] = $this->partLoanDebugPayload($validated['employee_id'], $payDate, $payloadLoans->count());
        }

        return response()->json($response);
    }

    private function activeCashAdvancesForEmployee($employeeId, string|Carbon|null $payDate, ?int $payrollId = null)
    {
        return $this->cashAdvanceService->activePayrollDeductionAdvances($employeeId, $payDate, $payrollId);
    }

    private function calculateCashAdvanceDeduction($employeeId, string|Carbon|null $payDate, ?float $requestedAmount = null): float
    {
        return $this->cashAdvanceService->calculatePayrollDeduction($employeeId, $payDate, $requestedAmount);
    }

    private function cashAdvanceDebugPayload($employeeId, ?string $payDate, int $count): array
    {
        return [
            'employee_id' => $employeeId,
            'pay_date' => $payDate,
            'jumlah_kasbon_ditemukan' => $count,
            'query_filter' => [
                'employee_id' => $employeeId,
                'status_in' => [EmployeeCashAdvance::STATUS_DISBURSED, EmployeeCashAdvance::STATUS_PARTIALLY_PAID],
                'remaining_amount' => '> 0',
                'installment_type' => EmployeeCashAdvance::INSTALLMENT_TYPE_PAYROLL_DEDUCTION,
                'disbursement_date' => '<= '.$payDate,
            ],
        ];
    }

    private function activePartLoansForEmployee($employeeId, string|Carbon|null $payDate, ?int $payrollId = null)
    {
        return $this->partLoanService->activePayrollDeductionLoans($employeeId, $payDate, $payrollId);
    }

    private function calculatePartLoanDeduction($employeeId, string|Carbon|null $payDate): float
    {
        return $this->partLoanService->calculatePayrollDeduction($employeeId, $payDate);
    }

    private function partLoanDebugPayload($employeeId, ?string $payDate, int $count): array
    {
        return [
            'employee_id' => $employeeId,
            'pay_date' => $payDate,
            'jumlah_bon_aktif_ditemukan' => $count,
            'query_filter' => [
                'employee_id' => $employeeId,
                'status_in' => [EmployeePartLoan::STATUS_ISSUED, EmployeePartLoan::STATUS_PARTIALLY_PAID],
                'remaining_amount' => '> 0',
                'installment_type' => EmployeePartLoan::INSTALLMENT_PAYROLL,
                'issued_date' => '<= '.$payDate,
            ],
        ];
    }

    private function countAttendanceDays(array $validated): int
    {
        return Attendance::query()
            ->where('employee_id', $validated['employee_id'])
            ->whereBetween('attendance_date', [$validated['period_start'], $validated['period_end']])
            ->whereNotNull('check_out_time')
            ->where(function ($query): void {
                $query->whereIn('status', self::PRESENT_STATUSES)
                    ->orWhere(function ($lateQuery): void {
                        $lateQuery->where('status', 'Terlambat')
                            ->whereHas('lateRemark', fn ($remarkQuery) => $remarkQuery->where('decision_status', 'approved'));
                    });
            })
            ->count();
    }
}
