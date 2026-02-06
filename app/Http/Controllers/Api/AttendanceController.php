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

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'attendance_type' => ['required', Rule::in(['checkin', 'checkout'])],
            'employee_id' => ['required', 'exists:employees,id'],
            'attendance_date' => ['required', 'date'],
            'check_in_time' => ['required_if:attendance_type,checkin', 'nullable', 'date_format:H:i'],
            'check_out_time' => [
                'required_if:attendance_type,checkout',
                'nullable',
                'date_format:H:i',
                'prohibited_if:attendance_type,checkin',
            ],
            'note' => ['nullable', 'string', 'max:500'],
            'face_recognition_snapshot' => ['required', 'string', 'regex:/^data:image\/(png|jpeg|jpg|webp);base64,/'],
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
                'face_recognition_snapshot' => 'Wajah tidak sesuai dengan akun login',
            ]);
        }

        $employee = Employee::find($authEmployeeId);

        if (! $employee?->face_recognition_registered_at) {
            throw ValidationException::withMessages([
                'employee_id' => 'Pengenalan wajah karyawan belum terdaftar. Silakan daftar terlebih dahulu di profil karyawan.',
            ]);
        }

        try {
            if (! $this->faceRecognition->health()) {
                throw ValidationException::withMessages([
                    'face_recognition_snapshot' => $this->mapFaceRecognitionError('unavailable'),
                ]);
            }

            $identification = $this->faceRecognition->identifyFace(
                $validated['face_recognition_snapshot']
            );

            $facesDetected = $identification['faces_detected'] ?? null;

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

            if (! empty($identification['error'])) {
                throw ValidationException::withMessages([
                    'face_recognition_snapshot' => $this->mapFaceRecognitionError($identification['error']),
                ]);
            }

            if (empty($identification['matched']) || empty($identification['user_id'])) {
                throw ValidationException::withMessages([
                    'face_recognition_snapshot' => $this->mapFaceRecognitionError('not_matched'),
                ]);
            }

            $confidenceThreshold = max(0.75, (float) config('attendance.confidence_threshold', 0.8));
            $confidenceScore = $identification['confidence'] ?? null;
            if ($confidenceScore === null || $confidenceScore < $confidenceThreshold) {
                throw ValidationException::withMessages([
                    'face_recognition_snapshot' => $this->mapFaceRecognitionError('not_matched'),
                ]);
            }

            if ((string) $identification['user_id'] !== (string) $authEmployeeId) {
                throw ValidationException::withMessages([
                    'face_recognition_snapshot' => 'Wajah tidak sesuai dengan akun login',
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

        $locationError = $this->validateAttendanceLocation(
            (float) $validated['location_latitude'],
            (float) $validated['location_longitude'],
        );

        if ($locationError) {
            throw ValidationException::withMessages([
                'location_latitude' => $locationError,
            ]);
        }

        $attendance = Attendance::where('employee_id', $employee->id)
            ->where('attendance_date', $validated['attendance_date'])
            ->first();

        $workStart = Setting::getValue(Setting::HRD_WORK_START, '09:00');
        $workEnd = Setting::getValue(Setting::HRD_WORK_END, '17:00');
        $workStartTime = Carbon::createFromFormat('H:i', $workStart);
        $workEndTime = Carbon::createFromFormat('H:i', $workEnd);

        if ($validated['attendance_type'] === 'checkout') {
            if (! $attendance) {
                throw ValidationException::withMessages([
                    'employee_id' => 'Belum ada data check-in untuk karyawan dan tanggal tersebut.',
                ]);
            }

            if ($attendance->check_out_time) {
                throw ValidationException::withMessages([
                    'check_out_time' => 'Checkout untuk karyawan dan tanggal tersebut sudah tercatat.',
                ]);
            }

            $checkIn = Carbon::parse($attendance->check_in_time);
            $checkOut = Carbon::parse($validated['check_out_time']);

            if ($checkOut->lessThan($checkIn)) {
                throw ValidationException::withMessages([
                    'check_out_time' => 'Jam check-out harus setelah jam check-in.',
                ]);
            }

            $attendance->update([
                'check_out_time' => $validated['check_out_time'],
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

        $checkIn = Carbon::createFromFormat('H:i', $validated['check_in_time']);
        $lateMinutes = $this->calculateLateMinutes($checkIn, $workStartTime);
        $status = $lateMinutes > 0 ? 'Terlambat' : 'Hadir';

        $attendance = Attendance::create([
            'employee_id' => $employee->id,
            'attendance_date' => $validated['attendance_date'],
            'check_in_time' => $validated['check_in_time'],
            'check_out_time' => null,
            'method' => 'face_recognition',
            'status' => $status,
            'late_minutes' => $lateMinutes,
            'note' => $validated['note'] ?? null,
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
            'check_in_time' => ['nullable', 'date_format:H:i'],
            'check_out_time' => ['nullable', 'date_format:H:i'],
            'method' => ['sometimes', 'string', 'max:50'],
            'status' => ['sometimes', 'string', 'max:50'],
            'late_minutes' => ['sometimes', 'integer', 'min:0'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $attendance->fill($validated);

        if ($attendance->check_in_time && $attendance->check_out_time) {
            $checkIn = Carbon::parse($attendance->check_in_time);
            $checkOut = Carbon::parse($attendance->check_out_time);

            if ($checkOut->lessThan($checkIn)) {
                throw ValidationException::withMessages([
                    'check_out_time' => 'Jam check-out harus setelah jam check-in.',
                ]);
            }
        }

        if ($attendance->check_in_time) {
            $workStart = Setting::getValue(Setting::HRD_WORK_START, '09:00');
            $workEnd = Setting::getValue(Setting::HRD_WORK_END, '17:00');
            $workStartTime = Carbon::createFromFormat('H:i', $workStart);
            $workEndTime = Carbon::createFromFormat('H:i', $workEnd);
            $checkIn = Carbon::parse($attendance->check_in_time);
            $checkOut = $attendance->check_out_time ? Carbon::parse($attendance->check_out_time) : null;

            $attendance->late_minutes = $this->calculateLateMinutes($checkIn, $workStartTime);
            $attendance->status = $this->resolveStatus($checkIn, $checkOut, $workStartTime, $workEndTime);
        }

        $attendance->save();

        return response()->json([
            'data' => $attendance->fresh('employee.user'),
        ]);
    }

    private function mapFaceRecognitionError(?string $error, ?string $fallback = null): string
    {
        return match ($error) {
            'invalid_image' => 'Format foto tidak valid. Silakan ulangi pemindaian.',
            'no_face_detected' => 'Wajah tidak terdeteksi pada foto. Silakan ulangi pemindaian.',
            'face_not_found' => 'Wajah tidak terdeteksi pada foto. Silakan ulangi pemindaian.',
            'multiple_faces_detected' => 'Terdeteksi lebih dari satu wajah. Silakan ulangi pemindaian.',
            'not_matched' => 'Wajah terdeteksi tetapi tidak cocok dengan data terdaftar.',
            'face_not_matched' => 'Wajah terdeteksi tetapi tidak cocok dengan data terdaftar.',
            'model_not_trained' => 'Model face recognition belum siap. Daftarkan wajah karyawan terlebih dahulu.',
            'unavailable' => 'Layanan face recognition tidak tersedia. Silakan coba beberapa saat lagi.',
            default => $fallback ?? 'Terjadi kesalahan saat memverifikasi wajah. Silakan ulangi.',
        };
    }

    private function resolveStatus(Carbon $checkIn, ?Carbon $checkOut, Carbon $workStartTime, Carbon $workEndTime): string
    {
        if ($checkIn->greaterThan($workStartTime)) {
            return 'Terlambat';
        }

        if ($checkOut) {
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
        $storeLatitude = Setting::getValue(Setting::STORE_LATITUDE);
        $storeLongitude = Setting::getValue(Setting::STORE_LONGITUDE);

        if (! is_numeric($storeLatitude) || ! is_numeric($storeLongitude)) {
            return 'Lokasi toko belum dikonfigurasi.';
        }

        $distance = $this->haversineDistance(
            $userLatitude,
            $userLongitude,
            (float) $storeLatitude,
            (float) $storeLongitude,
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
