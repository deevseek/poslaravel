<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Setting;
use App\Models\LeaveRequest;
use App\Services\FaceRecognitionService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HrdDashboardController extends Controller
{
    private const PRESENT_STATUSES = ['Hadir', 'Izin Sakit'];

    public function __construct(
        private readonly FaceRecognitionService $faceRecognition,
    )
    {
    }

    public function index(Request $request): View
    {
        $today = Carbon::today()->toDateString();
        $faceRecognitionEnabled = Setting::faceRecognitionEnabled();

        $totalEmployees = Employee::count();
        $activeEmployees = Employee::where('is_active', true)->count();
        $registeredFaces = $faceRecognitionEnabled
            ? Employee::whereNotNull('face_recognition_registered_at')->count()
            : Employee::whereNotNull('face_recognition_scan_path')->count();
        $pendingFaces = $faceRecognitionEnabled
            ? Employee::where('is_active', true)
                ->whereNull('face_recognition_registered_at')
                ->count()
            : Employee::where('is_active', true)
                ->whereNull('face_recognition_scan_path')
                ->count();

        $attendanceToday = Attendance::where('attendance_date', $today)->count();
        $checkedOutToday = Attendance::where('attendance_date', $today)
            ->whereNotNull('check_out_time')
            ->count();


        $pendingLeaveRequests = LeaveRequest::where('status', 'pending')->count();
        $approvedLeaveRequests = LeaveRequest::where('status', 'approved')->count();
        $leaveToday = Attendance::where('attendance_date', $today)
            ->where('status', 'Izin')
            ->count();

        $shiftCount = Setting::configuredShiftCount();
        $shiftSchedules = Setting::getShiftSchedules();
        $workStart = $shiftSchedules[1]['start'];
        $workEnd = $shiftSchedules[1]['end'];

        $faceRecognitionStatus = $this->faceRecognition->statusSummary();

        if (! $faceRecognitionEnabled) {
            $faceRecognitionStatus['healthy'] = false;
            $faceRecognitionStatus['status'] = 'disabled';
            $faceRecognitionStatus['message'] = 'Face recognition dimatikan untuk tenant ini. Absensi berjalan dengan foto akun login.';
        }

        $report = $this->buildAttendanceReportData($request);
        $salarySummary = $this->buildSalarySummary($report);
        $reportEmployees = Employee::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('hrd.index', [
            'totalEmployees' => $totalEmployees,
            'activeEmployees' => $activeEmployees,
            'registeredFaces' => $registeredFaces,
            'pendingFaces' => $pendingFaces,
            'attendanceToday' => $attendanceToday,
            'checkedOutToday' => $checkedOutToday,
            'pendingLeaveRequests' => $pendingLeaveRequests,
            'approvedLeaveRequests' => $approvedLeaveRequests,
            'leaveToday' => $leaveToday,
            'workStart' => $workStart,
            'workEnd' => $workEnd,
            'shiftCount' => $shiftCount,
            'faceRecognitionEnabled' => $faceRecognitionEnabled,
            'faceRecognitionStatus' => $faceRecognitionStatus,
            'report' => $report,
            'salarySummary' => $salarySummary,
            'reportEmployees' => $reportEmployees,
        ]);
    }

    public function printAttendanceReport(Request $request)
    {
        $report = $this->buildAttendanceReportData($request);

        $attendances = Attendance::with('employee.user')
            ->whereBetween('attendance_date', [$report['startDate']->toDateString(), $report['endDate']->toDateString()])
            ->when($report['employeeId'], fn ($query) => $query->where('employee_id', $report['employeeId']))
            ->orderBy('attendance_date')
            ->orderBy('employee_id')
            ->orderBy('check_in_time')
            ->get();

        $shiftSchedules = Setting::getShiftSchedules();
        $rows = $attendances->map(function (Attendance $attendance) use ($shiftSchedules) {
            $shiftNumber = (int) ($attendance->shift_number ?? 1);
            $schedule = $shiftSchedules[$shiftNumber] ?? ['start' => '08:00', 'end' => '17:00'];

            $workStart = $this->parseTimeValue((string) $schedule['start']);
            $workEnd = $this->parseTimeValue((string) $schedule['end']);

            $checkIn = $attendance->check_in_time
                ? $this->parseTimeValue((string) $attendance->check_in_time)
                : null;
            $checkOut = $attendance->check_out_time
                ? $this->parseTimeValue((string) $attendance->check_out_time)
                : null;

            if ($checkOut && $workEnd->lessThanOrEqualTo($workStart)) {
                $workEnd->addDay();
                if ($checkIn && $checkOut->lessThan($checkIn)) {
                    $checkOut = $checkOut->copy()->addDay();
                }
            }

            $lateMinutes = $checkIn && $checkIn->greaterThan($workStart)
                ? $workStart->diffInMinutes($checkIn)
                : 0;

            $earlyMinutes = $checkOut && $checkOut->lessThan($workEnd)
                ? $checkOut->diffInMinutes($workEnd)
                : 0;

            $overtimeMinutes = $checkOut && $checkOut->greaterThan($workEnd)
                ? $workEnd->diffInMinutes($checkOut)
                : 0;

            return [
                'date' => $attendance->attendance_date,
                'employee_name' => $attendance->employee?->name ?? '-',
                'shift_number' => $shiftNumber,
                'check_in_time' => $attendance->check_in_time ?? '-',
                'check_out_time' => $attendance->check_out_time ?? '-',
                'status' => $attendance->status ?? '-',
                'late_minutes' => $lateMinutes,
                'early_minutes' => $earlyMinutes,
                'overtime_minutes' => $overtimeMinutes,
                'note' => $attendance->note ?: '-',
            ];
        });

        $store = [
            'name' => Setting::getValue(Setting::STORE_NAME, config('app.name')),
            'address' => Setting::getValue(Setting::STORE_ADDRESS),
            'phone' => Setting::getValue(Setting::STORE_PHONE),
            'email' => Setting::getValue(Setting::STORE_EMAIL),
            'logo_path' => $this->resolveLogoPath(Setting::getValue(Setting::STORE_LOGO_PATH)),
        ];

        $pdf = Pdf::loadView('attendances.report-pdf', [
            'report' => $report,
            'store' => $store,
            'rows' => $rows,
            'printedAt' => now(),
        ])->setPaper('a4', 'landscape');

        $periodSlug = strtolower($report['periodLabel']);
        $periodSlug = str_replace([' ', '/'], '-', $periodSlug);

        return $pdf->stream('laporan-absensi-' . $periodSlug . '.pdf');
    }

    private function resolveLogoPath(?string $logoPath): ?string
    {
        if (! $logoPath) {
            return null;
        }

        if (is_file($logoPath)) {
            return $logoPath;
        }

        $normalized = ltrim($logoPath, '/');
        $candidate = public_path($normalized);

        return is_file($candidate) ? $candidate : null;
    }

    private function parseTimeValue(string $value): Carbon
    {
        foreach (['H:i:s', 'H:i'] as $format) {
            try {
                return Carbon::createFromFormat($format, $value);
            } catch (\Throwable) {
                continue;
            }
        }

        return Carbon::parse($value);
    }

    private function buildAttendanceReportData(Request $request): array
    {
        $periodType = (string) $request->query('period_type', 'harian');
        if (! in_array($periodType, ['harian', 'mingguan', 'bulanan'], true)) {
            $periodType = 'harian';
        }

        $employeeId = $request->filled('employee_id') ? (int) $request->query('employee_id') : null;

        $selectedDate = $request->filled('date')
            ? Carbon::parse((string) $request->query('date'))
            : now();

        $selectedWeek = (string) $request->query('week', now()->format('o-\\WW'));
        $selectedMonth = (string) $request->query('month', now()->format('Y-m'));

        $startDate = $selectedDate->copy()->startOfDay();
        $endDate = $selectedDate->copy()->endOfDay();
        $periodLabel = 'Harian ' . $selectedDate->translatedFormat('d M Y');

        if ($periodType === 'mingguan') {
            if (preg_match('/^(\\d{4})-W(\\d{2})$/', $selectedWeek, $matches)) {
                $startDate = Carbon::now()->setISODate((int) $matches[1], (int) $matches[2])->startOfWeek();
                $endDate = $startDate->copy()->endOfWeek();
            } else {
                $startDate = now()->startOfWeek();
                $endDate = now()->endOfWeek();
                $selectedWeek = now()->format('o-\\WW');
            }
            $periodLabel = 'Mingguan ' . $startDate->translatedFormat('d M Y') . ' - ' . $endDate->translatedFormat('d M Y');
        }

        if ($periodType === 'bulanan') {
            try {
                $monthDate = Carbon::createFromFormat('Y-m', $selectedMonth);
            } catch (\Throwable) {
                $monthDate = now();
                $selectedMonth = $monthDate->format('Y-m');
            }

            $startDate = $monthDate->copy()->startOfMonth();
            $endDate = $monthDate->copy()->endOfMonth();
            $periodLabel = 'Bulanan ' . $monthDate->translatedFormat('F Y');
        }

        return [
            'periodType' => $periodType,
            'periodLabel' => $periodLabel,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'selectedDate' => $selectedDate->toDateString(),
            'selectedWeek' => $selectedWeek,
            'selectedMonth' => $selectedMonth,
            'employeeId' => $employeeId,
        ];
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

    private function buildSalarySummary(array $report): array
    {
        $attendanceSummary = Attendance::query()
            ->selectRaw('employee_id, COUNT(DISTINCT attendance_date) as attendance_days')
            ->whereBetween('attendance_date', [$report['startDate']->toDateString(), $report['endDate']->toDateString()])
            ->when($report['employeeId'], fn ($query) => $query->where('employee_id', $report['employeeId']))
            ->whereNotNull('check_out_time')
            ->where(function ($query): void {
                $query->whereIn('status', self::PRESENT_STATUSES)
                    ->orWhere(function ($lateQuery): void {
                        $lateQuery->where('status', 'Terlambat')
                            ->whereHas('lateRemark', fn ($remarkQuery) => $remarkQuery->where('decision_status', 'approved'));
                    });
            })
            ->groupBy('employee_id')
            ->pluck('attendance_days', 'employee_id');

        $employees = Employee::query()
            ->when(
                $report['employeeId'],
                fn ($query) => $query->where('id', $report['employeeId']),
                fn ($query) => $query->where('is_active', true)
            )
            ->orderBy('name')
            ->get(['id', 'name', 'base_salary']);

        $periodDays = $this->payrollDivisorFromDate($report['startDate']);

        $details = $employees->map(function (Employee $employee) use ($attendanceSummary, $periodDays) {
            $attendanceDays = (int) ($attendanceSummary[$employee->id] ?? 0);
            $dailySalary = ((float) ($employee->base_salary ?? 0)) / $periodDays;
            $salaryTotal = $attendanceDays * $dailySalary;

            return [
                'employee_name' => $employee->name,
                'attendance_days' => $attendanceDays,
                'daily_salary' => $dailySalary,
                'salary_total' => $salaryTotal,
            ];
        });

        return [
            'periodDays' => $periodDays,
            'totalAttendanceDays' => $details->sum('attendance_days'),
            'totalSalary' => $details->sum('salary_total'),
            'details' => $details,
        ];
    }
}
