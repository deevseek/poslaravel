<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\FaceApiBadResponseException;
use App\Exceptions\FaceApiUnavailableException;
use App\Models\Employee;
use App\Models\Setting;
use App\Models\User;
use App\Services\FaceRecognitionService;
use App\Tenancy\Support\TenantManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class EmployeeController extends BaseApiResourceController
{
    protected string $model = Employee::class;

    protected array $searchable = ['name', 'email', 'phone'];

    public function __construct(
        private readonly FaceRecognitionService $faceRecognition,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $query = Employee::query()->with('user');

        if ($request->filled('search')) {
            $search = (string) $request->input('search');
            $query->where(function ($builder) use ($search): void {
                foreach ($this->searchable as $column) {
                    $builder->orWhere($column, 'like', "%{$search}%");
                }
            });
        }

        $perPage = $request->integer('per_page', 15);
        $paginator = $query->orderBy('name')->paginate($perPage);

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

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        $employee = Employee::with('user')->where('user_id', $user->id)->first();

        if (! $employee) {
            return response()->json([
                'message' => 'Akun login belum terhubung dengan data karyawan.',
            ], 404);
        }

        return response()->json(['data' => $employee]);
    }

    public function store(Request $request): JsonResponse
    {
        $karyawanUserIds = $this->getKaryawanUsers()->pluck('id')->all();

        $validated = $request->validate([
            'user_id' => ['nullable', 'integer', Rule::in($karyawanUserIds), 'unique:employees,user_id'],
            'name' => ['required', 'string', 'max:255'],
            'position' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', 'unique:employees,email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string'],
            'join_date' => ['nullable', 'date'],
            'base_salary' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'face_recognition_snapshot' => ['nullable', 'string', 'regex:/^data:image\\/(png|jpeg|jpg|webp);base64,/'],
        ]);

        $validated['is_active'] = (bool) ($validated['is_active'] ?? true);
        unset($validated['face_recognition_snapshot']);

        $employee = Employee::query()->create($validated);

        if (! empty($request->input('face_recognition_snapshot'))) {
            $snapshot = (string) $request->input('face_recognition_snapshot');
            $faceResponse = $this->handleFaceRegistration($employee, $snapshot, true);
            if ($faceResponse !== null) {
                return $faceResponse;
            }
        }

        return response()->json([
            'message' => 'Data karyawan berhasil ditambahkan.',
            'data' => $employee->fresh('user'),
        ], 201);
    }

    public function show(Request $request): JsonResponse
    {
        $employee = $this->findModel($request)->load('user', 'payrolls');

        return response()->json(['data' => $employee]);
    }

    public function update(Request $request): JsonResponse
    {
        $employee = $this->findModel($request);
        $karyawanUserIds = $this->getKaryawanUsers($employee)->pluck('id')->all();

        $validated = $request->validate([
            'user_id' => ['nullable', 'integer', Rule::in($karyawanUserIds), Rule::unique('employees', 'user_id')->ignore($employee->id)],
            'name' => ['required', 'string', 'max:255'],
            'position' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('employees', 'email')->ignore($employee->id)],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string'],
            'join_date' => ['nullable', 'date'],
            'base_salary' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'face_recognition_snapshot' => ['nullable', 'string', 'regex:/^data:image\\/(png|jpeg|jpg|webp);base64,/'],
            'reset_face_recognition' => ['nullable', 'boolean'],
            'remove_face_recognition_scan' => ['nullable', 'boolean'],
        ]);

        $validated['is_active'] = (bool) ($validated['is_active'] ?? false);

        $resetFaceRecognition = ! empty($validated['reset_face_recognition']);
        $removeFaceRecognitionScan = ! empty($validated['remove_face_recognition_scan']);

        if ($resetFaceRecognition || $removeFaceRecognitionScan) {
            if ($employee->face_recognition_scan_path) {
                Storage::disk('public')->delete($employee->face_recognition_scan_path);
            }

            $validated['face_recognition_scan_path'] = null;
            $validated['face_recognition_signature'] = null;
            $validated['face_recognition_registered_at'] = null;
        }

        if (! empty($validated['face_recognition_snapshot'])) {
            $snapshot = (string) $validated['face_recognition_snapshot'];
            $faceResponse = $this->handleFaceRegistration($employee, $snapshot);
            if ($faceResponse !== null) {
                return $faceResponse;
            }

            unset(
                $validated['face_recognition_scan_path'],
                $validated['face_recognition_signature'],
                $validated['face_recognition_registered_at'],
            );
        }

        unset($validated['face_recognition_snapshot'], $validated['reset_face_recognition'], $validated['remove_face_recognition_scan']);

        $employee->update($validated);

        return response()->json([
            'message' => 'Data karyawan berhasil diperbarui.',
            'data' => $employee->fresh('user'),
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $employee = $this->findModel($request);

        if ($employee->face_recognition_scan_path) {
            Storage::disk('public')->delete($employee->face_recognition_scan_path);
        }

        $employee->delete();

        return response()->json([
            'message' => 'Data karyawan berhasil dihapus.',
        ]);
    }

    private function faceTenantId(): string
    {
        $tenant = app(TenantManager::class)->current();

        if ($tenant === null) {
            throw new \RuntimeException('Tenant tidak terdeteksi untuk registrasi wajah.');
        }

        return (string) $tenant->id;
    }

    private function handleFaceRegistration(Employee $employee, string $snapshot, bool $deleteOnFailure = false): ?JsonResponse
    {
        $faceRecognitionEnabled = Setting::faceRecognitionEnabled();

        if (! $faceRecognitionEnabled) {
            if ($employee->face_recognition_scan_path) {
                Storage::disk('public')->delete($employee->face_recognition_scan_path);
            }

            try {
                $scanPath = $this->storeFaceSnapshot($snapshot);
            } catch (\InvalidArgumentException $exception) {
                if ($deleteOnFailure) {
                    $employee->delete();
                }

                return response()->json([
                    'message' => $exception->getMessage(),
                ], 422);
            }

            $employee->update([
                'face_recognition_scan_path' => $scanPath,
                'face_recognition_signature' => null,
                'face_recognition_registered_at' => null,
            ]);

            return null;
        }

        try {
            $registration = $this->faceRecognition->registerFace($snapshot, $employee->id, $this->faceTenantId());
            $facesDetected = $registration['faces_detected'] ?? null;

            if ($facesDetected === 0) {
                if ($deleteOnFailure) {
                    $employee->delete();
                }

                return response()->json([
                    'message' => $this->mapFaceRecognitionError('no_face_detected'),
                ], 422);
            }

            if ($facesDetected !== null && $facesDetected > 1) {
                if ($deleteOnFailure) {
                    $employee->delete();
                }

                return response()->json([
                    'message' => $this->mapFaceRecognitionError('multiple_faces_detected'),
                ], 422);
            }

            if (! empty($registration['error']) || empty($registration['registered'])) {
                if ($deleteOnFailure) {
                    $employee->delete();
                }

                return response()->json([
                    'message' => $this->mapFaceRecognitionError($registration['error'] ?? null, 'Registrasi wajah gagal diproses.'),
                ], 422);
            }
        } catch (FaceApiUnavailableException | FaceApiBadResponseException $exception) {
            if ($deleteOnFailure) {
                $employee->delete();
            }

            return response()->json([
                'message' => $this->mapFaceRecognitionError(null, $exception->getMessage()),
            ], 422);
        }

        $employee->update([
            'face_recognition_scan_path' => null,
            'face_recognition_signature' => null,
            'face_recognition_registered_at' => now(),
        ]);

        return null;
    }

    private function storeFaceSnapshot(string $snapshot): string
    {
        if (! preg_match('/^data:image\/(png|jpeg|jpg|webp);base64,/', $snapshot, $matches)) {
            throw new \InvalidArgumentException('Format snapshot tidak valid.');
        }

        $extension = $matches[1] === 'jpeg' ? 'jpg' : $matches[1];
        $base64Data = substr($snapshot, strpos($snapshot, ',') + 1);
        $binaryData = base64_decode($base64Data, true);

        if ($binaryData === false) {
            throw new \InvalidArgumentException('Snapshot tidak dapat diproses.');
        }

        $path = 'face-recognition/scans/'.date('Y/m').'/'.Str::uuid().'.'.$extension;
        Storage::disk('public')->put($path, $binaryData);

        return $path;
    }

    private function mapFaceRecognitionError(?string $error, ?string $fallback = null): string
    {
        return match ($error) {
            'invalid_image' => 'Format foto tidak valid. Silakan ulangi pemindaian.',
            'no_face_detected' => 'Wajah tidak terdeteksi pada foto. Silakan ulangi pemindaian.',
            'face_not_found' => 'Wajah tidak terdeteksi pada foto. Silakan ulangi pemindaian.',
            'multiple_faces_detected' => 'Terdeteksi lebih dari satu wajah. Silakan ulangi pemindaian.',
            'liveness_failed' => 'Verifikasi gagal: kamera mendeteksi foto/layar, bukan wajah manusia langsung. Hadapkan wajah asli ke kamera lalu coba lagi.',
            'not_matched' => 'Wajah terdeteksi tetapi tidak cocok dengan data terdaftar.',
            'face_not_matched' => 'Wajah terdeteksi tetapi tidak cocok dengan data terdaftar.',
            'model_not_trained' => 'Model face recognition belum siap. Daftarkan wajah karyawan terlebih dahulu.',
            'unavailable' => 'Layanan face recognition tidak tersedia. Silakan coba beberapa saat lagi.',
            default => $fallback ?? 'Terjadi kesalahan saat mendaftarkan wajah. Silakan ulangi.',
        };
    }

    private function getKaryawanUsers(?Employee $employee = null): Collection
    {
        $assignedUserIds = Employee::query()
            ->whereNotNull('user_id')
            ->when($employee, fn ($query) => $query->where('id', '!=', $employee->id))
            ->pluck('user_id');

        return User::query()
            ->whereHas('roles', fn ($query) => $query->where('slug', 'karyawan'))
            ->whereNotIn('id', $assignedUserIds)
            ->orderBy('name')
            ->get();
    }
}
