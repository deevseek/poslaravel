<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AttendanceLateRemark;
use App\Models\Employee;
use App\Models\Setting;
use App\Exceptions\FaceApiBadResponseException;
use App\Exceptions\FaceApiUnavailableException;
use App\Services\FaceRecognitionService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    private const OUT_OF_RADIUS_MESSAGE = 'Anda berada di luar radius absensi (maksimal 20 meter).';
    private const FACE_MISMATCH_MESSAGE = 'Wajah tidak sesuai dengan akun login';
    private const MAX_EARLY_CHECKIN_MINUTES = 30;

    public function __construct(
        private readonly FaceRecognitionService $faceRecognition,
    )
    {
    }

    public function index(Request $request): View
    {
        $report = $this->buildAttendanceReportData($request);

        $attendances = Attendance::with(['employee.user', 'lateRemark'])
            ->whereBetween('attendance_date', [$report['startDate']->toDateString(), $report['endDate']->toDateString()])
            ->when($report['employeeId'], fn ($query) => $query->where('employee_id', $report['employeeId']))
            ->orderByDesc('attendance_date')
            ->orderByDesc('check_in_time')
            ->paginate(10)
            ->withQueryString();

        $employees = Employee::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('attendances.index', compact('attendances', 'employees', 'report'));
    }

    public function printReport(Request $request)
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
        $reportRows = $attendances->map(function (Attendance $attendance) use ($shiftSchedules) {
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
            'rows' => $reportRows,
            'printedAt' => now(),
        ])->setPaper('a4', 'landscape');

        $periodSlug = strtolower($report['periodLabel']);
        $periodSlug = str_replace([' ', '/'], '-', $periodSlug);

        return $pdf->stream('laporan-absensi-' . $periodSlug . '.pdf');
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

    public function create(): View
    {
        $employees = Employee::with('user')->where('is_active', true)->orderBy('name')->get();

        $shiftCount = Setting::configuredShiftCount();
        $shiftSchedules = Setting::getShiftSchedules();
        $currentShiftNumber = $this->detectCurrentShift($shiftSchedules, $shiftCount);
        $storeLatitude = Setting::getNumericValue(Setting::STORE_LATITUDE);
        $storeLongitude = Setting::getNumericValue(Setting::STORE_LONGITUDE);

        $faceRecognitionEnabled = Setting::faceRecognitionEnabled();

        return view('attendances.create', compact('employees', 'shiftCount', 'shiftSchedules', 'currentShiftNumber', 'storeLatitude', 'storeLongitude', 'faceRecognitionEnabled'));
    }

    private function detectCurrentShift(array $shiftSchedules, int $shiftCount): int
    {
        $now = Carbon::now();

        for ($shift = 1; $shift <= $shiftCount; $shift++) {
            $schedule = $shiftSchedules[$shift] ?? null;

            if (! is_array($schedule) || ! isset($schedule['start'], $schedule['end'])) {
                continue;
            }

            $startTime = $this->parseTimeValue((string) $schedule['start']);
            $endTime = $this->parseTimeValue((string) $schedule['end']);
            $start = $now->copy()->setTimeFrom($startTime);
            $end = $now->copy()->setTimeFrom($endTime);

            if ($end->lessThanOrEqualTo($start)) {
                $end->addDay();

                if ($now->lessThan($start)) {
                    $start->subDay();
                }
            }

            if ($now->betweenIncluded($start, $end)) {
                return $shift;
            }
        }

        return 1;
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'attendance_type' => ['required', Rule::in(['checkin', 'checkout'])],
            'employee_id' => [
                'required',
                'exists:employees,id',
            ],
            'attendance_date' => ['required_if:attendance_type,checkin', 'date'],
            'shift_number' => ['required', 'integer', Rule::in([1, 2, 3])],
            'check_in_time' => ['required_if:attendance_type,checkin', 'nullable', 'date_format:H:i'],
            'check_out_time' => ['nullable', 'date_format:H:i', 'prohibited_if:attendance_type,checkin'],
            'note' => ['nullable', 'string', 'max:500'],
            'face_recognition_snapshot' => [Setting::faceRecognitionEnabled() ? 'required' : 'nullable', 'string', 'regex:/^data:image\\/(png|jpeg|jpg|webp);base64,/'],
            'location_latitude' => ['required', 'numeric', 'between:-90,90'],
            'location_longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        try {
            $targetEmployeeId = (int) $validated['employee_id'];
            $employee = Employee::find($targetEmployeeId);

            if (! $employee) {
                return back()
                    ->withErrors(['employee_id' => 'Data karyawan tidak ditemukan.'])
                    ->withInput();
            }

            $faceRecognitionEnabled = Setting::faceRecognitionEnabled();

            if ($faceRecognitionEnabled && ! $employee->face_recognition_registered_at) {
                return back()
                    ->withErrors(['employee_id' => 'Pengenalan wajah karyawan belum terdaftar. Silakan daftar terlebih dahulu di profil karyawan.'])
                    ->withInput();
            }

            if ($faceRecognitionEnabled && ! $this->faceRecognition->health()) {
                return back()
                    ->withErrors(['face_recognition_snapshot' => $this->mapFaceRecognitionError('unavailable')])
                    ->withInput();
            }

            if ($faceRecognitionEnabled) {
                $verification = $this->faceRecognition->verifyFace(
                    $validated['face_recognition_snapshot'],
                    (string) $targetEmployeeId,
                    $this->faceTenantId(),
                    $this->faceThreshold(),
                    $this->faceMargin(),
                );

                $facesDetected = $verification['faces_detected'] ?? null;

                if ($facesDetected === 0) {
                    return back()
                        ->withErrors(['face_recognition_snapshot' => $this->mapFaceRecognitionError('no_face_detected')])
                        ->withInput();
                }

                if ($facesDetected !== null && $facesDetected > 1) {
                    return back()
                        ->withErrors(['face_recognition_snapshot' => $this->mapFaceRecognitionError('multiple_faces_detected')])
                        ->withInput();
                }

                if (! empty($verification['error'])) {
                    return back()
                        ->withErrors(['face_recognition_snapshot' => $this->mapFaceRecognitionError($verification['error'])])
                        ->withInput();
                }

                if (empty($verification['matched']) || empty($verification['user_id'])) {
                    return back()
                        ->withErrors(['face_recognition_snapshot' => $this->mapFaceRecognitionError('not_matched')])
                        ->withInput();
                }

                $confidenceThreshold = $this->faceThreshold();
                $confidenceScore = $verification['confidence'] ?? null;
                if ($confidenceScore === null || $confidenceScore < $confidenceThreshold) {
                    return back()
                        ->withErrors(['face_recognition_snapshot' => $this->mapFaceRecognitionError('not_matched')])
                        ->withInput();
                }

                if ((string) $verification['user_id'] !== (string) $targetEmployeeId) {
                    return redirect()
                        ->route('attendances.index')
                        ->with('error', self::FACE_MISMATCH_MESSAGE);
                }
            }
        } catch (FaceApiUnavailableException $exception) {
            Log::warning('Face API unavailable during attendance verify.', [
                'exception' => $exception->getMessage(),
            ]);

            return back()
                ->withErrors(['face_recognition_snapshot' => $this->mapFaceRecognitionError('unavailable')])
                ->withInput();
        } catch (FaceApiBadResponseException $exception) {
            Log::warning('Face API bad response during attendance verify.', [
                'status' => $exception->statusCode(),
                'body' => $exception->responseBody(),
            ]);

            return back()
                ->withErrors(['face_recognition_snapshot' => $this->mapFaceRecognitionError(null, $exception->getMessage())])
                ->withInput();
        }

        $locationError = $this->validateAttendanceLocation(
            (float) $validated['location_latitude'],
            (float) $validated['location_longitude'],
        );
        if ($locationError) {
            if ($locationError === self::OUT_OF_RADIUS_MESSAGE) {
                return redirect()
                    ->route('attendances.index')
                    ->with('error', $locationError);
            }

            return back()
                ->withErrors(['location_latitude' => $locationError])
                ->withInput();
        }

        if ($validated['attendance_type'] === 'checkin'
            && $validated['attendance_date'] !== $this->storeNow()->toDateString()) {
            return back()
                ->withErrors(['attendance_date' => 'Tanggal absensi harus tanggal bisnis hari ini.'])
                ->withInput();
        }

        $attendanceDate = $validated['attendance_type'] === 'checkout'
            ? $this->storeNow()->toDateString()
            : $validated['attendance_date'];

        $attendance = Attendance::where('employee_id', $employee->id)
            ->where('attendance_date', $attendanceDate)
            ->first();

        $shiftSchedule = $this->resolveShiftSchedule((int) $validated['shift_number']);
        $workStartTime = $this->parseTimeValue((string) $shiftSchedule['start']);
        $workEndTime = $this->parseTimeValue((string) $shiftSchedule['end']);

        if ($validated['attendance_type'] === 'checkout') {
            if (! $attendance || ! $attendance->check_in_time) {
                return back()
                    ->withErrors(['employee_id' => 'Anda belum melakukan check-in'])
                    ->withInput();
            }

            if ($attendance->check_out_time) {
                return back()
                    ->withErrors(['check_out_time' => 'Anda sudah melakukan check-out hari ini'])
                    ->withInput();
            }

            $checkIn = $this->parseTimeValue((string) $attendance->check_in_time);
            $checkOut = $this->storeNow()->startOfMinute();

            $minimumCheckoutTime = $workEndTime->copy();
            if ($minimumCheckoutTime->lessThanOrEqualTo($workStartTime)) {
                $minimumCheckoutTime->addDay();

                if ($checkOut->lessThan($workStartTime)) {
                    $checkOut = $checkOut->copy()->addDay();
                }
            }

            if ($checkOut->lessThan($minimumCheckoutTime)) {
                return back()
                    ->withErrors([
                        'check_out_time' => 'Checkout hanya bisa dilakukan mulai jam '. $minimumCheckoutTime->format('H:i') .'.',
                    ])
                    ->withInput();
            }

            $resolvedStatus = $this->resolveStatus($checkIn, $checkOut, $workStartTime, $workEndTime);

            $attendance->loadMissing('lateRemark');
            $resolvedStatus = $this->resolveStatusAfterLateRemarkDecision($attendance, $resolvedStatus);

            $attendance->update([
                'check_out_time' => $checkOut->format('H:i'),
                'status' => $resolvedStatus,
                'late_minutes' => $attendance->late_minutes ?? $this->calculateLateMinutes($checkIn, $workStartTime),
                'note' => $validated['note'] ?? $attendance->note,
            ]);

            return redirect()
                ->route('attendances.index')
                ->with('success', 'Checkout berhasil dicatat dengan metode '.(Setting::faceRecognitionEnabled() ? 'face recognition via webcam.' : 'foto tanpa identifikasi wajah.'))
                ->with('attendance_dialog', 'Terima Kasih sudah Check out, Hati Hati dalam perjalanan Pulang');
        }

        if ($attendance) {
            return back()
                ->withErrors(['employee_id' => 'Absensi untuk karyawan dan tanggal tersebut sudah ada.'])
                ->withInput();
        }

        $checkIn = $this->storeNow()->startOfMinute();

        if ($checkIn->lessThan($workStartTime->copy()->subMinutes(self::MAX_EARLY_CHECKIN_MINUTES))) {
            return back()
                ->withErrors([
                    'check_in_time' => 'Check-in maksimal '.self::MAX_EARLY_CHECKIN_MINUTES.' menit sebelum jam mulai shift.',
                ])
                ->withInput();
        }

        $lateMinutes = $this->calculateLateMinutes($checkIn, $workStartTime);
        $maxLateCheckinMinutes = Setting::maxLateCheckinMinutes();
        if ($lateMinutes > $maxLateCheckinMinutes) {
            return back()
                ->withErrors([
                    'check_in_time' => 'Batas keterlambatan check-in adalah '.Setting::maxLateCheckinHours().' jam setelah jam mulai shift.',
                ])
                ->withInput();
        }

        $status = $lateMinutes > 0 ? 'Terlambat' : 'Hadir';

        Attendance::create([
            'employee_id' => $employee->id,
            'attendance_date' => $validated['attendance_date'],
            'check_in_time' => $checkIn->format('H:i'),
            'check_out_time' => null,
            'method' => Setting::faceRecognitionEnabled() ? 'face_recognition' : 'photo',
            'status' => $status,
            'late_minutes' => $lateMinutes,
            'note' => $validated['note'] ?? null,
            'shift_number' => (int) $validated['shift_number'],
        ]);

        return redirect()
            ->route('attendances.index')
            ->with('success', 'Absensi berhasil dicatat dengan metode '.(Setting::faceRecognitionEnabled() ? 'face recognition via webcam.' : 'foto tanpa identifikasi wajah.'))
            ->with('attendance_dialog', 'Terima kasih sudah absen semoga pekerjaan hari ini menyenangkan.');
    }

    public function show(Attendance $attendance): View
    {
        $attendance = $this->resolveAttendance($attendance);
        $attendance->load(['employee.user', 'lateRemark.reviewer']);
        $lateDeductionAmount = $this->calculateAttendanceLateDeduction($attendance);

        return view('attendances.show', compact('attendance', 'lateDeductionAmount'));
    }

    private function resolveAttendance(Attendance $attendance): Attendance
    {
        $routeAttendance = request()->route('attendance');

        if ($routeAttendance instanceof Attendance && $routeAttendance->exists) {
            return $routeAttendance;
        }

        return Attendance::findOrFail(is_scalar($routeAttendance) ? $routeAttendance : $attendance->getKey());
    }

    public function submitLateRemark(Request $request, Attendance $attendance): RedirectResponse
    {
        $attendance = $this->resolveAttendance($attendance);
        abort_unless((int) $attendance->employee_id === (int) ($request->user()?->employee?->id ?? 0), 403);

        if ((int) ($attendance->late_minutes ?? 0) <= 0) {
            return back()->with('error', 'Remark hanya untuk absensi terlambat.');
        }

        $validated = $request->validate([
            'remark' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        AttendanceLateRemark::updateOrCreate(
            ['attendance_id' => $attendance->id],
            [
                'remark' => $validated['remark'],
                'decision_status' => 'pending',
                'decision_note' => null,
                'reviewed_by' => null,
                'reviewed_at' => null,
            ]
        );

        return back()->with('success', 'Remark keterlambatan berhasil diajukan ke HRD.');
    }

    public function decideLateRemark(Request $request, Attendance $attendance): RedirectResponse
    {
        $attendance = $this->resolveAttendance($attendance);
        abort_unless($request->user()->can('leave.approve'), 403);

        $remark = $attendance->lateRemark;
        if (! $remark) {
            return back()->with('error', 'Remark keterlambatan belum diajukan.');
        }

        if ($remark->decision_status !== 'pending') {
            return back()->with('error', 'Remark ini sudah diproses.');
        }

        $validated = $request->validate([
            'decision_status' => ['required', 'in:approved,deducted,rejected'],
            'decision_note' => ['nullable', 'string', 'max:500'],
        ]);

        $remark->update([
            'decision_status' => $validated['decision_status'],
            'decision_note' => $validated['decision_note'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        if ($validated['decision_status'] === 'rejected') {
            $attendance->update(['status' => 'Alpha']);
        } elseif (in_array($validated['decision_status'], ['approved', 'deducted'], true)) {
            $attendance->update(['status' => 'Hadir']);
        }

        return back()->with('success', 'Remark keterlambatan berhasil diproses.');
    }

    private function calculateAttendanceLateDeduction(Attendance $attendance): float
    {
        $lateMinutes = max(0, (int) ($attendance->late_minutes ?? 0));
        if ($lateMinutes === 0) {
            return 0;
        }

        $monthlySalary = (float) ($attendance->employee?->base_salary ?? 0);
        if ($monthlySalary <= 0) {
            return 0;
        }

        $attendanceDate = $attendance->attendance_date ?? now();
        $dailySalary = $monthlySalary / $this->payrollDivisorFromDate($attendanceDate->copy());

        $shiftSchedules = Setting::getShiftSchedules();
        $shiftNumber = (int) ($attendance->shift_number ?? 1);
        $shiftMinutes = $this->resolveShiftDurationMinutes($shiftSchedules, $shiftNumber);

        return ($dailySalary / $shiftMinutes) * $lateMinutes;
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

    public function identify(Request $request): JsonResponse
    {
        if (! Setting::faceRecognitionEnabled()) {
            return response()->json([
                'matched' => false,
                'error' => 'disabled',
                'message' => 'Face recognition sedang dinonaktifkan untuk tenant ini.',
            ], 422);
        }

        $validated = $request->validate([
            'face_recognition_snapshot' => ['required', 'string', 'regex:/^data:image\\/(png|jpeg|jpg|webp);base64,/'],
            'attendance_date' => ['nullable', 'date'],
            'shift_number' => ['required', 'integer', Rule::in(range(1, Setting::configuredShiftCount()))],
        ]);

        try {
            $identification = $this->faceRecognition->identifyFace(
                $validated['face_recognition_snapshot'],
                $this->faceTenantId(),
                $this->faceThreshold(),
                $this->faceMargin(),
            );

            $facesDetected = $identification['faces_detected'] ?? null;

            if ($facesDetected === 0) {
                return response()->json([
                    'matched' => false,
                    'faces_detected' => 0,
                    'error' => 'no_face_detected',
                    'message' => $this->mapFaceRecognitionError('no_face_detected'),
                ], 422);
            }

            if ($facesDetected !== null && $facesDetected > 1) {
                return response()->json([
                    'matched' => false,
                    'faces_detected' => $facesDetected,
                    'error' => 'multiple_faces_detected',
                    'message' => $this->mapFaceRecognitionError('multiple_faces_detected'),
                ], 422);
            }

            if (! empty($identification['error'])) {
                return response()->json([
                    'matched' => false,
                    'faces_detected' => $identification['faces_detected'] ?? 0,
                    'error' => $identification['error'],
                    'message' => $this->mapFaceRecognitionError($identification['error']),
                ], 422);
            }

            if (empty($identification['matched']) || empty($identification['user_id'])) {
                return response()->json([
                    'matched' => false,
                    'faces_detected' => $identification['faces_detected'] ?? 1,
                    'error' => 'face_not_matched',
                    'message' => $this->mapFaceRecognitionError('not_matched'),
                ], 422);
            }

            $employee = Employee::find($identification['user_id']);
            if (! $employee) {
                return response()->json([
                    'matched' => false,
                    'faces_detected' => $identification['faces_detected'] ?? 1,
                    'error' => 'employee_not_found',
                    'message' => 'Data karyawan tidak ditemukan.',
                ], 422);
            }

            $alreadyAttended = false;
            $hasCheckedOut = false;
            if (! empty($validated['attendance_date'])) {
                $attendance = Attendance::where('employee_id', $employee->id)
                    ->where('attendance_date', $validated['attendance_date'])
                    ->first();
                $alreadyAttended = (bool) $attendance;
                $hasCheckedOut = $attendance ? (bool) $attendance->check_out_time : false;
            }

            return response()->json([
                'matched' => true,
                'confidence' => $identification['confidence'] ?? null,
                'faces_detected' => $identification['faces_detected'] ?? 1,
                'employee' => [
                    'id' => $employee->id,
                    'name' => $employee->name,
                    'position' => $employee->position,
                ],
                'already_attended' => $alreadyAttended,
                'has_checked_out' => $hasCheckedOut,
            ]);
        } catch (FaceApiUnavailableException $exception) {
            Log::warning('Face API unavailable during attendance identify.', [
                'exception' => $exception->getMessage(),
            ]);

            return response()->json([
                'matched' => false,
                'error' => 'unavailable',
                'message' => $this->mapFaceRecognitionError('unavailable', $exception->getMessage()),
            ], 502);
        } catch (FaceApiBadResponseException $exception) {
            Log::warning('Face API bad response during attendance identify.', [
                'status' => $exception->statusCode(),
                'body' => $exception->responseBody(),
            ]);

            return response()->json([
                'matched' => false,
                'error' => 'unavailable',
                'message' => $this->mapFaceRecognitionError('unavailable', $exception->getMessage()),
            ], 502);
        }
    }


    private function resolveShiftSchedule(int $shiftNumber): array
    {
        $shiftCount = Setting::configuredShiftCount();

        if ($shiftNumber < 1 || $shiftNumber > $shiftCount) {
            abort(422, 'Shift yang dipilih tidak tersedia.');
        }

        return Setting::getShiftSchedules()[$shiftNumber];
    }

    private function mapFaceRecognitionError(?string $error, ?string $fallback = null): string
    {
        return match ($error) {
            'invalid_image' => 'Format foto tidak valid. Silakan ulangi pemindaian.',
            'no_face_detected' => 'Wajah tidak terdeteksi pada foto. Silakan ulangi pemindaian.',
            'face_not_found' => 'Wajah tidak terdeteksi pada foto. Silakan ulangi pemindaian.',
            'multiple_faces_detected' => 'Terdeteksi lebih dari satu wajah. Silakan ulangi pemindaian.',
            'liveness_failed' => 'Verifikasi gagal: kamera mendeteksi foto/layar, bukan wajah manusia langsung. Hadapkan wajah asli ke kamera lalu coba lagi.',
            'spoof_detected' => 'Verifikasi gagal: kamera mendeteksi foto/layar, bukan wajah manusia langsung. Hadapkan wajah asli ke kamera lalu coba lagi.',
            'photo_detected' => 'Verifikasi gagal: kamera mendeteksi foto/layar, bukan wajah manusia langsung. Hadapkan wajah asli ke kamera lalu coba lagi.',
            'screen_detected' => 'Verifikasi gagal: kamera mendeteksi foto/layar, bukan wajah manusia langsung. Hadapkan wajah asli ke kamera lalu coba lagi.',
            'fake_face_detected' => 'Verifikasi gagal: kamera mendeteksi foto/layar, bukan wajah manusia langsung. Hadapkan wajah asli ke kamera lalu coba lagi.',
            'not_matched' => 'Wajah terdeteksi tetapi tidak cocok dengan data terdaftar.',
            'face_not_matched' => 'Wajah terdeteksi tetapi tidak cocok dengan data terdaftar.',
            'rate_limited' => 'Terlalu banyak percobaan wajah. Tunggu beberapa detik lalu coba lagi.',
            'not_enrolled' => 'Wajah belum terdaftar untuk akun ini. Daftarkan wajah di profil karyawan terlebih dahulu.',
            'ambiguous_match' => 'Hasil pencarian wajah ambigu. Pastikan hanya Anda di frame lalu coba lagi.',
            'missing_employee_id' => 'Data karyawan tidak valid untuk verifikasi wajah.',
            'model_not_trained' => 'Model face recognition belum siap. Daftarkan wajah karyawan terlebih dahulu.',
            'unavailable' => 'Layanan face recognition tidak tersedia. Silakan coba beberapa saat lagi.',
            default => $fallback ?? 'Terjadi kesalahan saat memverifikasi wajah. Silakan ulangi.',
        };
    }

    private function faceTenantId(): ?string
    {
        $tenant = app(\App\Tenancy\Support\TenantManager::class)->current();

        return $tenant !== null ? (string) $tenant->id : null;
    }

    private function faceThreshold(): float
    {
        return (float) config('attendance.confidence_threshold', 0.45);
    }

    private function faceMargin(): float
    {
        return (float) config('attendance.match_margin', 0.10);
    }

    private function storeNow(): Carbon
    {
        return Carbon::now($this->storeTimezone());
    }

    private function storeTimezone(): string
    {
        $timezone = Setting::getValue(Setting::STORE_TIMEZONE, config('app.timezone'));

        return is_string($timezone) && in_array($timezone, ['Asia/Jakarta', 'Asia/Makassar', 'Asia/Jayapura'], true)
            ? $timezone
            : config('app.timezone', 'UTC');
    }

    private function parseTimeValue(string $value): Carbon
    {
        $timezone = $this->storeTimezone();

        foreach (['H:i:s', 'H:i'] as $format) {
            try {
                return Carbon::createFromFormat($format, $value, $timezone);
            } catch (\Throwable) {
                continue;
            }
        }

        return Carbon::parse($value, $timezone);
    }

    private function resolveStatus(Carbon $checkIn, ?Carbon $checkOut, Carbon $workStartTime, Carbon $workEndTime): string
    {
        if ($checkIn->greaterThan($workStartTime)) {
            return 'Terlambat';
        }

        if ($checkOut) {
            if ($workEndTime->lessThanOrEqualTo($workStartTime)) {
                $workEndTime->addDay();

                if ($checkOut->lessThan($checkIn)) {
                    $checkOut = $checkOut->copy()->addDay();
                }
            }

            return $checkOut->lessThan($workEndTime) ? 'Pulang cepat' : 'Hadir';
        }

        return 'Hadir';
    }

    private function resolveStatusAfterLateRemarkDecision(Attendance $attendance, string $currentStatus): string
    {
        $decisionStatus = $attendance->lateRemark?->decision_status;

        if ($decisionStatus === 'rejected') {
            return 'Alpha';
        }

        if (in_array($decisionStatus, ['approved', 'deducted'], true) && $currentStatus === 'Terlambat') {
            return 'Hadir';
        }

        return $currentStatus;
    }

    private function calculateLateMinutes(Carbon $checkIn, Carbon $workStartTime): int
    {
        if (! $checkIn->greaterThan($workStartTime)) {
            return 0;
        }

        return $workStartTime->diffInMinutes($checkIn);
    }

    private function validateAttendanceLocation(float $userLatitude, float $userLongitude): ?string
    {
        $storeLatitude = Setting::getNumericValue(Setting::STORE_LATITUDE);
        $storeLongitude = Setting::getNumericValue(Setting::STORE_LONGITUDE);

        if ($storeLatitude === null || $storeLongitude === null) {
            return 'Lokasi toko belum dikonfigurasi.';
        }

        $distance = $this->haversineDistance(
            $userLatitude,
            $userLongitude,
            $storeLatitude,
            $storeLongitude,
        );

        if ($distance > 20) {
            return self::OUT_OF_RADIUS_MESSAGE;
        }

        return null;
    }

    private function haversineDistance(float $latFrom, float $lonFrom, float $latTo, float $lonTo): float
    {
        $earthRadius = 6371000;

        $latFromRad = deg2rad($latFrom);
        $latToRad = deg2rad($latTo);
        $latDelta = deg2rad($latTo - $latFrom);
        $lonDelta = deg2rad($lonTo - $lonFrom);

        $angle = 2 * asin(sqrt(
            pow(sin($latDelta / 2), 2)
            + cos($latFromRad) * cos($latToRad) * pow(sin($lonDelta / 2), 2),
        ));

        return $angle * $earthRadius;
    }
}
