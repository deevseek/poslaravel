<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\CashSession;
use App\Models\Employee;
use App\Models\Finance;
use App\Models\Payroll;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PayrollController extends Controller
{
    private const PRESENT_STATUSES = ['Hadir', 'Izin Sakit'];

    public function index(Request $request): JsonResponse
    {
        $query = Payroll::with('employee.user')
            ->orderByDesc('pay_date')
            ->latest();

        if ($request->filled('search')) {
            $search = (string) $request->input('search');

            $query->where(function ($builder) use ($search): void {
                $builder->where('note', 'like', "%{$search}%")
                    ->orWhereHas('employee', function ($employeeQuery) use ($search): void {
                        $employeeQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->integer('employee_id'));
        }

        $perPage = $request->integer('per_page', 15);
        $paginator = $query->paginate($perPage);

        return response()->json([
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
            'links' => [
                'first' => $paginator->url(1),
                'last' => $paginator->url($paginator->lastPage()),
                'prev' => $paginator->previousPageUrl(),
                'next' => $paginator->nextPageUrl(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->rules());

        $payroll = DB::transaction(function () use ($validated) {
            $payload = $this->payrollPayload($validated) + [
                'created_by' => auth()->id(),
            ];

            $payroll = Payroll::create($payload);
            $this->syncFinance($payroll, $validated['note'] ?? null, true);

            return $payroll;
        });

        $payroll->load('employee.user');

        return response()->json([
            'message' => 'Payroll berhasil dicatat dan terhubung ke keuangan.',
            'data' => $payroll,
        ], 201);
    }

    public function show(Payroll $payroll): JsonResponse
    {
        $payroll->load('employee.user');

        return response()->json([
            'data' => $payroll,
        ]);
    }

    public function update(Request $request, Payroll $payroll): JsonResponse
    {
        $validated = $request->validate($this->rules());

        DB::transaction(function () use ($payroll, $validated): void {
            $payroll->update($this->payrollPayload($validated));
            $this->syncFinance($payroll->fresh('employee'), $validated['note'] ?? null, false);
        });

        $payroll->load('employee.user');

        return response()->json([
            'message' => 'Payroll berhasil diperbarui.',
            'data' => $payroll,
        ]);
    }

    public function destroy(Payroll $payroll): JsonResponse
    {
        DB::transaction(function () use ($payroll): void {
            Finance::query()
                ->where('reference_type', 'payroll')
                ->where('reference_id', $payroll->id)
                ->delete();

            $payroll->delete();
        });

        return response()->json([
            'message' => 'Payroll berhasil dihapus.',
        ]);
    }

    private function rules(): array
    {
        return [
            'employee_id' => ['required', 'exists:employees,id'],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'pay_date' => ['required', 'date'],
            'base_salary' => ['required', 'numeric', 'min:0'],
            'daily_salary' => ['nullable', 'numeric', 'min:0'],
            'allowance' => ['nullable', 'numeric', 'min:0'],
            'deduction' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    private function payrollPayload(array $validated): array
    {
        $allowance = (float) ($validated['allowance'] ?? 0);
        $baseSalary = $this->resolvePayrollBaseSalary($validated);
        $deduction = (float) ($validated['deduction'] ?? 0);

        return [
            'employee_id' => $validated['employee_id'],
            'period_start' => $validated['period_start'],
            'period_end' => $validated['period_end'],
            'pay_date' => $validated['pay_date'],
            'base_salary' => $baseSalary,
            'allowance' => $allowance,
            'deduction' => $deduction,
            'total' => $baseSalary + $allowance - $deduction,
            'note' => $validated['note'] ?? null,
        ];
    }

    private function resolvePayrollBaseSalary(array &$validated): float
    {
        if (! Setting::payrollByAttendanceEnabled()) {
            return (float) $validated['base_salary'];
        }

        $attendanceCount = $this->countAttendanceDays($validated);
        $dailySalary = $this->resolveEmployeeDailySalary($validated);
        $validated['deduction'] = $this->calculateLateDeduction($validated, $dailySalary);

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

    private function syncFinance(Payroll $payroll, ?string $note, bool $isCreate): void
    {
        $finance = Finance::query()
            ->where('reference_type', 'payroll')
            ->where('reference_id', $payroll->id)
            ->first();

        $session = CashSession::active()->latest('opened_at')->first();
        $employeeName = $payroll->employee?->name ?? 'Karyawan';

        $financePayload = [
            'cash_session_id' => $finance?->cash_session_id ?? $session?->id,
            'type' => 'expense',
            'category' => 'Payroll',
            'nominal' => $payroll->total,
            'note' => $note ?: sprintf(
                'Pembayaran gaji %s (%s - %s)',
                $employeeName,
                $payroll->period_start->format('d M Y'),
                $payroll->period_end->format('d M Y')
            ),
            'recorded_at' => $payroll->pay_date,
            'source' => 'payroll',
            'reference_id' => $payroll->id,
            'reference_type' => 'payroll',
        ];

        if ($finance) {
            $finance->update($financePayload);

            return;
        }

        Finance::create($financePayload + [
            'created_by' => $isCreate ? auth()->id() : ($payroll->created_by ?? auth()->id()),
        ]);
    }
}
