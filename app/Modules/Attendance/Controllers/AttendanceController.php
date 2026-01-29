<?php

namespace App\Modules\Attendance\Controllers;

use App\Modules\Attendance\Models\Attendance;
use App\Modules\Attendance\Services\FaceVerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;
use Throwable;

class AttendanceController
{
    public function __construct(
        private readonly FaceVerificationService $faceVerificationService,
    ) {
    }

    public function checkIn(Request $request): JsonResponse
    {
        return $this->handleAttendance($request, 'checkin');
    }

    public function checkOut(Request $request): JsonResponse
    {
        return $this->handleAttendance($request, 'checkout');
    }

    private function handleAttendance(Request $request, string $type): JsonResponse
    {
        $imagePayload = $this->validateImagePayload($request);
        $user = $request->user();
        $employeeId = $user?->employee?->id ?? $user?->employee_id;

        if ($employeeId === null) {
            Log::warning('Attendance face verification skipped: employee not found.', [
                'type' => $type,
                'user_id' => $user?->id,
            ]);

            return response()->json([
                'matched' => false,
                'message' => 'Employee ID tidak ditemukan untuk pengguna ini.',
            ], 422);
        }

        $today = now()->toDateString();
        $dailyLogs = Attendance::query()
            ->where('user_id', $user->id)
            ->whereDate('captured_at', $today)
            ->orderByDesc('captured_at')
            ->get();

        if ($type === 'checkin') {
            if ($dailyLogs->isNotEmpty()) {
                return response()->json([
                    'matched' => false,
                    'message' => 'Check-in hanya bisa dilakukan sekali per hari.',
                ], 422);
            }
        } else {
            if ($dailyLogs->isEmpty()) {
                return response()->json([
                    'matched' => false,
                    'message' => 'Belum ada check-in hari ini. Silakan check-in terlebih dahulu.',
                ], 422);
            }

            if ($dailyLogs->contains(fn (Attendance $log) => $log->type === 'checkout')) {
                return response()->json([
                    'matched' => false,
                    'message' => 'Checkout sudah tercatat hari ini.',
                ], 422);
            }

            $latestLog = $dailyLogs->first();
            if ($latestLog?->type !== 'checkin') {
                return response()->json([
                    'matched' => false,
                    'message' => 'Urutan absensi tidak sesuai. Silakan check-in terlebih dahulu.',
                ], 422);
            }
        }

        try {
            Log::info('Calling face verification endpoint.', [
                'type' => $type,
                'employee_id' => (string) $employeeId,
                'user_id' => $user?->id,
            ]);
            $verification = $this->faceVerificationService->verify(
                $imagePayload,
                (string) $employeeId,
            );
        } catch (Throwable $exception) {
            Log::warning('Attendance face verification failed.', [
                'type' => $type,
                'employee_id' => (string) $employeeId,
                'user_id' => $user?->id,
                'message' => $exception->getMessage(),
            ]);
            return response()->json([
                'matched' => false,
                'message' => 'Face verification failed.',
            ], 502);
        }

        $threshold = (float) config('attendance.confidence_threshold');

        if ($verification->error) {
            return response()->json([
                'matched' => false,
                'confidence' => $verification->confidence,
                'faces_detected' => $verification->facesDetected,
                'error' => $verification->error,
                'message' => $verification->detail ?? 'Face verification failed.',
            ], 422);
        }

        if (! $verification->matched || $verification->confidence < $threshold) {
            return response()->json([
                'matched' => false,
                'confidence' => $verification->confidence,
                'faces_detected' => $verification->facesDetected,
                'message' => 'Face not recognized.',
            ], 422);
        }

        $attendance = Attendance::create([
            'user_id' => $request->user()->id,
            'type' => $type,
            'confidence' => $verification->confidence,
            'captured_at' => now(),
            'ip_address' => $request->ip(),
            'device_info' => (string) $request->userAgent(),
            'created_at' => now(),
        ]);

        return response()->json([
            'matched' => true,
            'confidence' => $attendance->confidence,
            'attendance_id' => $attendance->id,
            'type' => $attendance->type,
            'captured_at' => $attendance->captured_at?->toIso8601String(),
        ], 201);
    }

    private function validateImagePayload(Request $request): mixed
    {
        if ($request->hasFile('image')) {
            $validated = $request->validate([
                'image' => ['required', 'image', 'max:5120'],
            ]);

            $file = $validated['image'];
            $contents = base64_encode(file_get_contents($file->getRealPath()));
            $mimeType = $file->getMimeType() ?: 'image/jpeg';

            return sprintf('data:%s;base64,%s', $mimeType, $contents);
        }

        $validated = $request->validate([
            'image' => ['required', 'string'],
        ]);

        $image = $validated['image'];
        $hasDataPrefix = preg_match('/^data:image\/(png|jpeg|jpg|webp);base64,/', $image) === 1;
        $encodedImage = $hasDataPrefix ? substr($image, strpos($image, ',') + 1) : $image;

        $decodedImage = base64_decode($encodedImage, true);

        if ($decodedImage === false) {
            throw ValidationException::withMessages([
                'image' => ['Format gambar tidak valid.'],
            ]);
        }

        $maxSize = 5 * 1024 * 1024;
        if (strlen($decodedImage) > $maxSize) {
            throw ValidationException::withMessages([
                'image' => ['Ukuran gambar melebihi 5MB.'],
            ]);
        }

        if ($hasDataPrefix) {
            return $image;
        }

        return 'data:image/jpeg;base64,' . $encodedImage;
    }
}
