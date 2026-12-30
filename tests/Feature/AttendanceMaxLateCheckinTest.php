<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceMaxLateCheckinTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkin_is_rejected_when_late_beyond_configured_limit(): void
    {
        $this->withoutMiddleware();

        $user = User::factory()->create();
        $employee = Employee::create([
            'user_id' => $user->id,
            'name' => 'Karyawan Telat',
            'email' => 'telat@example.com',
            'is_active' => true,
        ]);

        Setting::setValue(Setting::HRD_FACE_RECOGNITION_ENABLED, '0');
        Setting::setValue(Setting::STORE_LATITUDE, '-6.200000');
        Setting::setValue(Setting::STORE_LONGITUDE, '106.816666');
        Setting::setValue(Setting::HRD_SHIFT_COUNT, '1');
        Setting::setValue(Setting::HRD_SHIFT_1_START, '08:00');
        Setting::setValue(Setting::HRD_SHIFT_1_END, '17:00');
        Setting::setValue(Setting::HRD_MAX_LATE_CHECKIN_HOURS, '2');

        $this->travelTo(now()->setTime(10, 1, 0));

        $response = $this->actingAs($user)->post(route('attendances.store'), [
            'attendance_type' => 'checkin',
            'employee_id' => $employee->id,
            'attendance_date' => now()->toDateString(),
            'shift_number' => 1,
            'check_in_time' => '10:01',
            'note' => 'Datang terlambat',
            'location_latitude' => '-6.200000',
            'location_longitude' => '106.816666',
        ]);

        $response->assertSessionHasErrors([
            'check_in_time' => 'Batas keterlambatan check-in adalah 2 jam setelah jam mulai shift.',
        ]);

        $this->assertDatabaseCount('attendances', 0);
        $this->travelBack();
    }

    public function test_checkin_is_allowed_up_to_configured_late_limit(): void
    {
        $this->withoutMiddleware();

        $user = User::factory()->create();
        $employee = Employee::create([
            'user_id' => $user->id,
            'name' => 'Karyawan Batas',
            'email' => 'batas@example.com',
            'is_active' => true,
        ]);

        Setting::setValue(Setting::HRD_FACE_RECOGNITION_ENABLED, '0');
        Setting::setValue(Setting::STORE_LATITUDE, '-6.200000');
        Setting::setValue(Setting::STORE_LONGITUDE, '106.816666');
        Setting::setValue(Setting::HRD_SHIFT_COUNT, '1');
        Setting::setValue(Setting::HRD_SHIFT_1_START, '08:00');
        Setting::setValue(Setting::HRD_SHIFT_1_END, '17:00');
        Setting::setValue(Setting::HRD_MAX_LATE_CHECKIN_HOURS, '2');

        $this->travelTo(now()->setTime(10, 0, 0));

        $response = $this->actingAs($user)->post(route('attendances.store'), [
            'attendance_type' => 'checkin',
            'employee_id' => $employee->id,
            'attendance_date' => now()->toDateString(),
            'shift_number' => 1,
            'check_in_time' => '10:00',
            'note' => 'Tepat di batas',
            'location_latitude' => '-6.200000',
            'location_longitude' => '106.816666',
        ]);

        $response->assertRedirect(route('attendances.index'));

        $this->assertDatabaseHas('attendances', [
            'employee_id' => $employee->id,
            'check_in_time' => '10:00',
            'status' => 'Terlambat',
            'late_minutes' => 120,
        ]);
        $this->travelBack();
    }
}
