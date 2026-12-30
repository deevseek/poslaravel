<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\FaceApiBadResponseException;
use App\Exceptions\FaceApiUnavailableException;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Setting;
use App\Services\FaceRecognitionService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;

class AttendanceController extends BaseApiResourceController
{
    private const MAX_EARLY_CHECKIN_MINUTES = 30;
    private const FACE_MISMATCH_MESSAGE = 'Wajah tidak sesuai dengan akun login';

    public function __construct(
        private readonly FaceRecognitionService $faceRecognition,
    )
    {
        $this->model = Attendance::class;
    }

    protected array $searchable = ['employee_id', 'attendance_date', 'status', 'method'];

    public function index(Request $request): JsonResponse
    {
        $query = Attendance::with('employee.user');

        if ($request->filled('search') && ! empty($this->searchable)) {
            $search = (string) $request->input('search');
            $query->where(function ($query) use ($search): void {
                foreach ($this->searchable as $column) {
                    $query->orWhere($column, 'like', "%{$search}%");
                }
            });
        }

        $perPage = $request->integer('per_page', 15);
        $paginator = $query->orderByDesc('attendance_date')
            ->orderByDesc('check_in_time')
            ->paginate($perPage);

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

    public function rekap(Request $request): JsonResponse
    {
        $periodType = (string) $request->query('period_type', 'harian');
        if (! in_array($periodType, ['harian', 'mingguan', 'bulanan'], true)) {
            $periodType = 'harian';
        }

        $selectedDate = $request->filled('date')
            ? Carbon::parse((string) $request->query('date'))
            : now();
        $selectedWeek = (string) $request->query('week', $selectedDate->format('o-\WW'));
        $selectedMonth = (string) $request->query('month', $selectedDate->format('Y-m'));

        $startDate = $selectedDate->copy()->startOfDay();
        $endDate = $selectedDate->copy()->endOfDay();
        $periodLabel = 'Harian ' . $selectedDate->translatedFormat('d M Y');

        if ($periodType === 'mingguan') {
            if (preg_match('/^(\d{4})-W(\d{2})$/', $selectedWeek, $matches)) {
                $startDate = Carbon::now()->setISODate((int) $matches[1], (int) $matches[2])->startOfWeek();
                $endDate = $startDate->copy()->endOfWeek();
            } else {
                $startDate = now()->startOfWeek();
                $endDate = now()->endOfWeek();
                $selectedWeek = now()->format('o-\WW');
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

        $selectedEmployeeId = $request->filled('employee_id') ? (int) $request->query('employee_id') : null;

        $query = Attendance::with('employee.user')
            ->whereBetween('attendance_date', [$startDate->toDateString(), $endDate->toDateString()]);

        if ($selectedEmployeeId !== null) {
            $query->where('employee_id', $selectedEmployeeId);
        }

        $attendances = $query->orderBy('attendance_date')->orderBy('employee_id')->get();

        $rows = $attendances->groupBy('employee_id')->map(function ($items, $employeeId) {
            $first = $items->first();
            $employee = $first?->employee;
            $lateMinutes = (int) $items->sum('late_minutes');
            $checkIns = $items->whereNotNull('check_in_time')->count();
            $checkOuts = $items->whereNotNull('check_out_time')->count();

            $status = $lateMinutes > 0
                ? 'Terlambat'
                : ($checkOuts < $checkIns ? 'Belum Pulang' : 'Hadir');

            return [
                'employee_id' => (int) $employeeId,
                'employee_name' => $employee?->name ?? '-',
                'position' => $employee?->position ?? '-',
                'email' => $employee?->user?->email,
                'records' => $items->count(),
                'check_ins' => $checkIns,
                'check_outs' => $checkOuts,
                'late_minutes' => $lateMinutes,
                'status' => $status,
            ];
        })->values();

        $daily = $attendances->groupBy(fn (Attendance $item) => $item->attendance_date->toDateString())
            ->map(function ($items, $date) {
                return [
                    'date' => $date,
                    'records' => $items->count(),
                    'late' => $items->filter(fn (Attendance $item) => (int) $item->late_minutes > 0)->count(),
                    'check_outs' => $items->whereNotNull('check_out_time')->count(),
                ];
            })->values();

        return response()->json([
            'data' => [
                'period_type' => $periodType,
                'period_label' => $periodLabel,
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
                'summary' => [
                    'total_records' => $attendances->count(),
                    'total_employees' => $rows->count(),
                    'check_ins' => $attendances->whereNotNull('check_in_time')->count(),
                    'check_outs' => $attendances->whereNotNull('check_out_time')->count(),
                    'late_records' => $attendances->filter(fn (Attendance $item) => (int) $item->late_minutes > 0)->count(),
                    'total_late_minutes' => (int) $attendances->sum('late_minutes'),
                ],
                'rows' => $rows,
                'daily' => $daily,
            ],
            'meta' => [
                'total_rows' => $rows->count(),
                'total_daily' => $daily->count(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $faceRecognitionEnabled = Setting::faceRecognitionEnabled();

        $validated = $request->validate([
            'attendance_type' => ['required', Rule::in(['checkin', 'checkout'])],
            'employee_id' => ['required', 'exists:employees,id'],
            'attendance_date' => ['required_if:attendance_type,checkin', 'date'],
            'shift_number' => ['required', 'integer', Rule::in([1, 2, 3])],
            'check_in_time' => ['required_if:attendance_type,checkin', 'nullable', 'date_format:H:i'],
            'check_out_time' => ['nullable', 'date_format:H:i', 'prohibited_if:attendance_type,checkin'],
            'note' => ['nullable', 'string', 'max:500'],
            'face_recognition_snapshot' => [$faceRecognitionEnabled ? 'required' : 'nullable', 'string', 'regex:/^data:image\/(png|jpeg|jpg|webp);base64,/'],
            'location_latitude' => ['required', 'numeric', 'between:-90,90'],
            'location_longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $authEmployeeId = $request->user()?->employee?->id;
        if (! $authEmployeeId) {
            throw ValidationException::withMessages([
                'employee_id' => 'Akun login belum terhubung dengan data karyawan.',
            ]);
        }

        if ((int) $validated['employee_id'] !== (int) $authEmployeeId) {
            throw ValidationException::withMessages([
                'face_recognition_snapshot' => self::FACE_MISMATCH_MESSAGE,
            ]);
        }

        $employee = Employee::find($authEmployeeId);

        if ($faceRecognitionEnabled && ! $employee?->face_recognition_registered_at) {
            throw ValidationException::withMessages([
                'employee_id' => 'Pengenalan wajah karyawan belum terdaftar. Silakan daftar terlebih dahulu di profil karyawan.',
            ]);
        }

        if ($faceRecognitionEnabled) {
            try {
                if (! $this->faceRecognition->health()) {
                    throw ValidationException::withMessages([
                        'face_recognition_snapshot' => $this->mapFaceRecognitionError('unavailable'),
                    ]);
                }

                $verification = $this->faceRecognition->verifyFace(
                    $validated['face_recognition_snapshot'],
                    (string) $authEmployeeId,
                    $this->faceTenantId(),
                    $this->faceThreshold(),
                    $this->faceMargin(),
                );

                $facesDetected = $verification['faces_detected'] ?? null;

                if ($facesDetected === 0) {
                    throw ValidationException::withMessages([
                        'face_recognition_snapshot' => $this->mapFaceRecognitionError('no_face_detected'),
                    ]);
                }

                if ($facesDetected !== null && $facesDetected > 1) {
                    throw ValidationException::withMessages([
                        'face_recognition_snapshot' => $this->mapFaceRecognitionError('multiple_faces_detected'),
                    ]);
                }

                if (! empty($verification['error'])) {
                    throw ValidationException::withMessages([
                        'face_recognition_snapshot' => $this->mapFaceRecognitionError($verification['error']),
                    ]);
                }

                if (empty($verification['matched']) || empty($verification['user_id'])) {
                    throw ValidationException::withMessages([
                        'face_recognition_snapshot' => $this->mapFaceRecognitionError('not_matched'),
                    ]);
                }

                $confidenceThreshold = $this->faceThreshold();
                $confidenceScore = $verification['confidence'] ?? null;
                if ($confidenceScore === null || $confidenceScore < $confidenceThreshold) {
                    throw ValidationException::withMessages([
                        'face_recognition_snapshot' => $this->mapFaceRecognitionError('not_matched'),
                    ]);
                }

                if ((string) $verification['user_id'] !== (string) $authEmployeeId) {
                    throw ValidationException::withMessages([
                        'face_recognition_snapshot' => self::FACE_MISMATCH_MESSAGE,
                    ]);
                }
            } catch (FaceApiUnavailableException $exception) {
                Log::warning('Face API unavailable during attendance verify.', [
                    'exception' => $exception->getMessage(),
                ]);

                return response()->json([
                    'message' => $this->mapFaceRecognitionError('unavailable', $exception->getMessage()),
                ], 502);
            } catch (FaceApiBadResponseException $exception) {
                Log::warning('Face API bad response during attendance verify.', [
                    'status' => $exception->statusCode(),
                    'body' => $exception->responseBody(),
                ]);

                return response()->json([
                    'message' => $this->mapFaceRecognitionError(null, $exception->getMessage()),
                ], 502);
            }
        }

        $locationError = $this->validateAttendanceLocation(
            (float) $validated['location_latitude'],
            (float) $validated['location_longitude'],
        );

        if ($locationError) {
            throw ValidationException::withMessages([
                'location_latitude' => $locationError,
            ]);
        }

        if ($validated['attendance_type'] === 'checkin') {
            $businessToday = $this->storeNow()->toDateString();

            if ($validated['attendance_date'] !== $businessToday) {
                throw ValidationException::withMessages([
                    'attendance_date' => 'Tanggal absensi harus tanggal bisnis hari ini.',
                ]);
            }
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
                throw ValidationException::withMessages([
                    'employee_id' => 'Anda belum melakukan check-in',
                ]);
            }

            if ($attendance->check_out_time) {
                throw ValidationException::withMessages([
                    'check_out_time' => 'Anda sudah melakukan check-out hari ini',
                ]);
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
                throw ValidationException::withMessages([
                    'check_out_time' => 'Checkout hanya bisa dilakukan mulai jam '. $minimumCheckoutTime->format('H:i') .'.',
                ]);
            }

            $attendance->update([
                'check_out_time' => $checkOut->format('H:i'),
                'status' => $this->resolveStatus($checkIn, $checkOut, $workStartTime, $workEndTime),
                'late_minutes' => $attendance->late_minutes ?? $this->calculateLateMinutes($checkIn, $workStartTime),
                'note' => $validated['note'] ?? $attendance->note,
            ]);

            return response()->json([
                'message' => 'Checkout berhasil dicatat dengan metode face recognition.',
                'data' => $attendance->fresh('employee.user'),
            ]);
        }

        if ($attendance) {
            throw ValidationException::withMessages([
                'employee_id' => 'Absensi untuk karyawan dan tanggal tersebut sudah ada.',
            ]);
        }

        $checkIn = $this->storeNow()->startOfMinute();

        if ($checkIn->lessThan($workStartTime->copy()->subMinutes(self::MAX_EARLY_CHECKIN_MINUTES))) {
            throw ValidationException::withMessages([
                'check_in_time' => 'Check-in maksimal '.self::MAX_EARLY_CHECKIN_MINUTES.' menit sebelum jam mulai shift.',
            ]);
        }

        $lateMinutes = $this->calculateLateMinutes($checkIn, $workStartTime);
        $maxLateCheckinMinutes = Setting::maxLateCheckinMinutes();
        if ($lateMinutes > $maxLateCheckinMinutes) {
            throw ValidationException::withMessages([
                'check_in_time' => 'Batas keterlambatan check-in adalah '.Setting::maxLateCheckinHours().' jam setelah jam mulai shift.',
            ]);
        }

        $status = $lateMinutes > 0 ? 'Terlambat' : 'Hadir';

        $attendance = Attendance::create([
            'employee_id' => $employee->id,
            'attendance_date' => $validated['attendance_date'],
            'check_in_time' => $checkIn->format('H:i'),
            'check_out_time' => null,
            'method' => 'face_recognition',
            'status' => $status,
            'late_minutes' => $lateMinutes,
            'note' => $validated['note'] ?? null,
            'shift_number' => (int) $validated['shift_number'],
        ]);

        return response()->json([
            'message' => 'Absensi berhasil dicatat dengan metode face recognition.',
            'data' => $attendance->load('employee.user'),
        ], 201);
    }

    public function show(Request $request): JsonResponse
    {
        $model = $this->findModel($request)->load('employee.user');

        return response()->json([
            'data' => $model,
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $attendance = $this->findModel($request);
        $validated = $request->validate([
            'employee_id' => ['sometimes', 'exists:employees,id'],
            'attendance_date' => ['sometimes', 'date'],
            'shift_number' => ['sometimes', 'integer', Rule::in([1, 2, 3])],
            'check_in_time' => ['nullable', 'date_format:H:i'],
            'check_out_time' => ['nullable', 'date_format:H:i'],
            'method' => ['sometimes', 'string', 'max:50'],
            'status' => ['sometimes', 'string', 'max:50'],
            'late_minutes' => ['sometimes', 'integer', 'min:0'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $attendance->fill($validated);

        if ($attendance->check_in_time && $attendance->check_out_time) {
            $checkIn = $this->parseTimeValue((string) $attendance->check_in_time);
            $checkOut = $this->parseTimeValue((string) $attendance->check_out_time);

            if ($checkOut->lessThan($checkIn)) {
                throw ValidationException::withMessages([
                    'check_out_time' => 'Jam check-out harus setelah jam check-in.',
                ]);
            }
        }

        if ($attendance->check_in_time) {
            $shiftSchedule = $this->resolveShiftSchedule((int) ($attendance->shift_number ?? 1));
            $workStartTime = $this->parseTimeValue((string) $shiftSchedule['start']);
            $workEndTime = $this->parseTimeValue((string) $shiftSchedule['end']);
            $checkIn = $this->parseTimeValue((string) $attendance->check_in_time);
            $checkOut = $attendance->check_out_time ? $this->parseTimeValue((string) $attendance->check_out_time) : null;

            $attendance->late_minutes = $this->calculateLateMinutes($checkIn, $workStartTime);
            $attendance->status = $this->resolveStatus($checkIn, $checkOut, $workStartTime, $workEndTime);
        }

        $attendance->save();

        return response()->json([
            'data' => $attendance->fresh('employee.user'),
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $attendance = $this->findModel($request);
        $attendance->delete();

        return response()->json([
            'message' => 'Data absensi berhasil dihapus.',
        ]);
    }


    private function resolveShiftSchedule(int $shiftNumber): array
    {
        $shiftCount = Setting::configuredShiftCount();

        if ($shiftNumber < 1 || $shiftNumber > $shiftCount) {
            throw ValidationException::withMessages([
                'shift_number' => 'Shift yang dipilih tidak tersedia.',
            ]);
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
            return 'Anda berada di luar radius absensi (maksimal 20 meter).';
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
