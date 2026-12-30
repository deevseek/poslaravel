<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Setting;
use App\Models\User;
use App\Services\FaceRecognitionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use Tests\TestCase;

class AttendanceLivenessDetectionTest extends TestCase
{
    use RefreshDatabase;

    private const LIVENESS_ERROR_MESSAGE = 'Verifikasi gagal: kamera mendeteksi foto/layar, bukan wajah manusia langsung. Hadapkan wajah asli ke kamera lalu coba lagi.';

    public function test_web_attendance_is_rejected_when_face_api_marks_snapshot_as_not_live(): void
    {
        $this->withoutMiddleware();

        [$user, $employee] = $this->prepareEmployeeWithFaceRecognition();

        $this->mock(FaceRecognitionService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('health')->once()->andReturn(true);
            $mock->shouldReceive('verifyFace')->once()->andReturn([
                'matched' => false,
                'user_id' => null,
                'faces_detected' => 1,
                'error' => 'spoof_detected',
            ]);
        });

        $response = $this->actingAs($user)->post(route('attendances.store'), $this->attendancePayload($employee->id));

        $response->assertSessionHasErrors([
            'face_recognition_snapshot' => self::LIVENESS_ERROR_MESSAGE,
        ]);

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_api_attendance_is_rejected_when_face_api_marks_snapshot_as_not_live(): void
    {
        $this->withoutMiddleware();

        [$user, $employee] = $this->prepareEmployeeWithFaceRecognition();

        $this->mock(FaceRecognitionService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('health')->once()->andReturn(true);
            $mock->shouldReceive('verifyFace')->once()->andReturn([
                'matched' => false,
                'user_id' => null,
                'faces_detected' => 1,
                'error' => 'screen_detected',
            ]);
        });

        $response = $this->actingAs($user)->postJson(route('api.attendances.store'), $this->attendancePayload($employee->id));

        $response->assertStatus(422)
            ->assertJsonPath('errors.face_recognition_snapshot.0', self::LIVENESS_ERROR_MESSAGE);

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_web_attendance_accepts_owner_with_confidence_above_new_threshold(): void
    {
        $this->withoutMiddleware();

        [$user, $employee] = $this->prepareEmployeeWithFaceRecognition();

        $this->mock(FaceRecognitionService::class, function (MockInterface $mock) use ($employee): void {
            $mock->shouldReceive('health')->once()->andReturn(true);
            $mock->shouldReceive('verifyFace')->once()->andReturn([
                'matched' => true,
                'user_id' => $employee->id,
                'faces_detected' => 1,
                'confidence' => 0.60,
                'threshold' => 0.45,
            ]);
        });

        $this->travelTo(now()->setTime(8, 0, 0));

        $response = $this->actingAs($user)->post(route('attendances.store'), $this->attendancePayload($employee->id));

        $response->assertRedirect(route('attendances.index'));
        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_web_attendance_rejects_owner_with_confidence_below_threshold(): void
    {
        $this->withoutMiddleware();

        [$user, $employee] = $this->prepareEmployeeWithFaceRecognition();

        $this->mock(FaceRecognitionService::class, function (MockInterface $mock) use ($employee): void {
            $mock->shouldReceive('health')->once()->andReturn(true);
            $mock->shouldReceive('verifyFace')->once()->andReturn([
                'matched' => true,
                'user_id' => $employee->id,
                'faces_detected' => 1,
                'confidence' => 0.40,
                'threshold' => 0.45,
            ]);
        });

        $response = $this->actingAs($user)->post(route('attendances.store'), $this->attendancePayload($employee->id));

        $response->assertSessionHasErrors([
            'face_recognition_snapshot' => 'Wajah terdeteksi tetapi tidak cocok dengan data terdaftar.',
        ]);

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_api_attendance_accepts_owner_with_confidence_above_new_threshold(): void
    {
        $this->withoutMiddleware();

        [$user, $employee] = $this->prepareEmployeeWithFaceRecognition();

        $this->mock(FaceRecognitionService::class, function (MockInterface $mock) use ($employee): void {
            $mock->shouldReceive('health')->once()->andReturn(true);
            $mock->shouldReceive('verifyFace')->once()->andReturn([
                'matched' => true,
                'user_id' => $employee->id,
                'faces_detected' => 1,
                'confidence' => 0.60,
                'threshold' => 0.45,
            ]);
        });

        $this->travelTo(now()->setTime(8, 0, 0));

        $response = $this->actingAs($user)->postJson(route('api.attendances.store'), $this->attendancePayload($employee->id));

        $response->assertStatus(201);
        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_api_attendance_rejects_other_employee_face(): void
    {
        $this->withoutMiddleware();

        [$user, $employee] = $this->prepareEmployeeWithFaceRecognition();

        $this->mock(FaceRecognitionService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('health')->once()->andReturn(true);
            $mock->shouldReceive('verifyFace')->once()->andReturn([
                'matched' => false,
                'user_id' => null,
                'faces_detected' => 1,
                'confidence' => 0.03,
                'threshold' => 0.45,
                'error' => 'not_matched',
            ]);
        });

        $response = $this->actingAs($user)->postJson(route('api.attendances.store'), $this->attendancePayload($employee->id));

        $response->assertStatus(422)
            ->assertJsonPath('errors.face_recognition_snapshot.0', 'Wajah terdeteksi tetapi tidak cocok dengan data terdaftar.');

        $this->assertDatabaseCount('attendances', 0);
    }

    /**
     * @return array{0: User, 1: Employee}
     */
    private function prepareEmployeeWithFaceRecognition(): array
    {
        $user = User::factory()->create();
        $employee = Employee::create([
            'user_id' => $user->id,
            'name' => 'Karyawan Test Liveness',
            'email' => 'liveness@example.com',
            'is_active' => true,
            'face_recognition_registered_at' => now(),
        ]);

        Setting::setValue(Setting::HRD_FACE_RECOGNITION_ENABLED, '1');
        Setting::setValue(Setting::STORE_LATITUDE, '-6.200000');
        Setting::setValue(Setting::STORE_LONGITUDE, '106.816666');
        Setting::setValue(Setting::HRD_SHIFT_COUNT, '1');
        Setting::setValue(Setting::HRD_SHIFT_1_START, '08:00');
        Setting::setValue(Setting::HRD_SHIFT_1_END, '17:00');

        return [$user, $employee];
    }

    private function attendancePayload(int $employeeId): array
    {
        return [
            'attendance_type' => 'checkin',
            'employee_id' => $employeeId,
            'attendance_date' => now()->toDateString(),
            'shift_number' => 1,
            'check_in_time' => '08:00',
            'note' => 'Tes anti spoofing',
            'face_recognition_snapshot' => 'data:image/jpeg;base64,'.base64_encode('fake-image'),
            'location_latitude' => '-6.200000',
            'location_longitude' => '106.816666',
        ];
    }
}