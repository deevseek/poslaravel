<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Exceptions\FaceApiBadResponseException;
use App\Exceptions\FaceApiUnavailableException;
use App\Models\Setting;
use App\Models\User;
use App\Services\FaceRecognitionService;
use App\Tenancy\Support\TenantManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function __construct(
        private readonly FaceRecognitionService $faceRecognition,
    )
    {
    }

    public function index(): View
    {
        $employees = Employee::with('user')->orderBy('name')->paginate(10);

        return view('employees.index', compact('employees'));
    }

    public function create(): View
    {
        $karyawanUsers = $this->getKaryawanUsers();
        $faceRecognitionEnabled = Setting::faceRecognitionEnabled();

        return view('employees.create', compact('karyawanUsers', 'faceRecognitionEnabled'));
    }

    public function store(Request $request): RedirectResponse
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

        $employee = Employee::create($validated);
        $faceRecognitionEnabled = Setting::faceRecognitionEnabled();

        if (! empty($request->input('face_recognition_snapshot'))) {
            if (! $faceRecognitionEnabled) {
                try {
                    $scanPath = $this->storeFaceSnapshot((string) $request->input('face_recognition_snapshot'));
                } catch (\InvalidArgumentException $exception) {
                    $employee->delete();

                    return back()
                        ->withErrors(['face_recognition_snapshot' => $exception->getMessage()])
                        ->withInput();
                }

                $employee->update([
                    'face_recognition_scan_path' => $scanPath,
                    'face_recognition_signature' => null,
                    'face_recognition_registered_at' => null,
                ]);

                return redirect()->route('employees.index')->with('success', 'Data karyawan berhasil ditambahkan.');
            }

            try {
                $registration = $this->faceRecognition->registerFace(
                    (string) $request->input('face_recognition_snapshot'),
                    $employee->id,
                    $this->faceTenantId()
                );

                $facesDetected = $registration['faces_detected'] ?? null;

                if ($facesDetected === 0) {
                    $employee->delete();

                    return back()
                        ->withErrors(['face_recognition_snapshot' => $this->mapFaceRecognitionError('no_face_detected')])
                        ->withInput();
                }

                if ($facesDetected !== null && $facesDetected > 1) {
                    $employee->delete();

                    return back()
                        ->withErrors(['face_recognition_snapshot' => $this->mapFaceRecognitionError('multiple_faces_detected')])
                        ->withInput();
                }

                if (! empty($registration['error']) || empty($registration['registered'])) {
                    $employee->delete();

                    return back()
                        ->withErrors(['face_recognition_snapshot' => $this->mapFaceRecognitionError(
                            $registration['error'] ?? null,
                            'Registrasi wajah gagal diproses.',
                        )])
                        ->withInput();
                }
            } catch (FaceApiUnavailableException | FaceApiBadResponseException $exception) {
                $employee->delete();

                return back()
                    ->withErrors(['face_recognition_snapshot' => $this->mapFaceRecognitionError(
                        null,
                        $exception->getMessage(),
                    )])
                    ->withInput();
            }
            $employee->update([
                'face_recognition_scan_path' => null,
                'face_recognition_signature' => null,
                'face_recognition_registered_at' => now(),
            ]);
        }

        return redirect()->route('employees.index')->with('success', 'Data karyawan berhasil ditambahkan.');
    }

    public function show(Employee $employee): View
    {
        $employee->load('payrolls', 'user');

        $identityUrl = URL::signedRoute('employees.identity', ['employee' => $employee->id], null, false);
        $qrCodeUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=360x360&data=' . urlencode($identityUrl);

        $employeePhotoUrl = $employee->face_recognition_scan_path
            ? Storage::url($employee->face_recognition_scan_path)
            : 'https://ui-avatars.com/api/?name=' . urlencode($employee->name) . '&background=0f172a&color=ffffff&size=512';

        $storeName = Setting::getValue(Setting::STORE_NAME, config('app.name'));
        $storeLogo = Setting::getValue(Setting::STORE_LOGO_PATH);
        $storeLogoUrl = null;

        if ($storeLogo) {
            if (Str::startsWith($storeLogo, ['http://', 'https://'])) {
                $storeLogoUrl = $storeLogo;
            } elseif (Str::startsWith($storeLogo, ['/storage/', 'storage/'])) {
                $storeLogoUrl = asset(ltrim($storeLogo, '/'));
            } else {
                $storeLogoUrl = Storage::url($storeLogo);
            }
        }

        return view('employees.show', compact(
            'employee',
            'identityUrl',
            'qrCodeUrl',
            'employeePhotoUrl',
            'storeName',
            'storeLogoUrl',
        ));
    }

    public function identity(Employee $employee): View
    {
        abort_unless(request()->hasValidSignature(), 403);

        $employee->load('user');

        $employeePhotoUrl = $employee->face_recognition_scan_path
            ? Storage::url($employee->face_recognition_scan_path)
            : 'https://ui-avatars.com/api/?name=' . urlencode($employee->name) . '&background=0f172a&color=ffffff&size=512';

        return view('employees.identity', compact('employee', 'employeePhotoUrl'));
    }

    public function edit(Employee $employee): View
    {
        $karyawanUsers = $this->getKaryawanUsers($employee);
        $faceRecognitionEnabled = Setting::faceRecognitionEnabled();

        return view('employees.edit', compact('employee', 'karyawanUsers', 'faceRecognitionEnabled'));
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $karyawanUserIds = $this->getKaryawanUsers($employee)->pluck('id')->all();

        $validated = $request->validate([
            'user_id' => ['nullable', 'integer', Rule::in($karyawanUserIds), Rule::unique('employees', 'user_id')->ignore($employee->id)],
            'name' => ['required', 'string', 'max:255'],
            'position' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', 'unique:employees,email,' . $employee->id],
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
        $faceRecognitionEnabled = Setting::faceRecognitionEnabled();

        if ($resetFaceRecognition || $removeFaceRecognitionScan) {
            if ($employee->face_recognition_scan_path) {
                Storage::disk('public')->delete($employee->face_recognition_scan_path);
            }

            $validated['face_recognition_scan_path'] = null;
            $validated['face_recognition_signature'] = null;
            $validated['face_recognition_registered_at'] = null;
        }

        if ($resetFaceRecognition) {
            $validated['face_recognition_signature'] = null;
            $validated['face_recognition_registered_at'] = null;
        }

        if (! empty($validated['face_recognition_snapshot'])) {
            if (! $faceRecognitionEnabled) {
                if ($employee->face_recognition_scan_path) {
                    Storage::disk('public')->delete($employee->face_recognition_scan_path);
                }

                try {
                    $validated['face_recognition_scan_path'] = $this->storeFaceSnapshot((string) $validated['face_recognition_snapshot']);
                } catch (\InvalidArgumentException $exception) {
                    return back()
                        ->withErrors(['face_recognition_snapshot' => $exception->getMessage()])
                        ->withInput();
                }

                $validated['face_recognition_signature'] = null;
                $validated['face_recognition_registered_at'] = null;
            } else {
                try {
                    $registration = $this->faceRecognition->registerFace($validated['face_recognition_snapshot'], $employee->id, $this->faceTenantId());

                    $facesDetected = $registration['faces_detected'] ?? null;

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

                    if (! empty($registration['error']) || empty($registration['registered'])) {
                        return back()
                            ->withErrors(['face_recognition_snapshot' => $this->mapFaceRecognitionError(
                                $registration['error'] ?? null,
                                'Registrasi wajah gagal diproses.',
                            )])
                            ->withInput();
                    }
                } catch (FaceApiUnavailableException | FaceApiBadResponseException $exception) {
                    return back()
                        ->withErrors(['face_recognition_snapshot' => $this->mapFaceRecognitionError(
                            null,
                            $exception->getMessage(),
                        )])
                        ->withInput();
                }
                $validated['face_recognition_scan_path'] = null;
                $validated['face_recognition_signature'] = null;
                $validated['face_recognition_registered_at'] = now();
            }
        }

        unset($validated['face_recognition_snapshot'], $validated['reset_face_recognition'], $validated['remove_face_recognition_scan']);

        $employee->update($validated);

        return redirect()->route('employees.index')->with('success', 'Data karyawan berhasil diperbarui.');
    }

    public function destroy(Employee $employee): RedirectResponse
    {
        $employee->delete();

        return redirect()->route('employees.index')->with('success', 'Data karyawan berhasil dihapus.');
    }


    private function faceTenantId(): string
    {
        $tenant = app(TenantManager::class)->current();

        if ($tenant === null) {
            throw new \RuntimeException('Tenant tidak terdeteksi untuk registrasi wajah.');
        }

        return (string) $tenant->id;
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
