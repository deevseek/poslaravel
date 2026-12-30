<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AttendanceWitaCheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_checkout_uses_store_timezone_when_shift_ends_at_five_pm_wita(): void
    {
        $this->withoutMiddleware();
        $this->configureWitaAttendanceSettings();

        $user = User::factory()->create();
        $employee = Employee::create([
            'user_id' => $user->id,
            'name' => 'Karyawan WITA',
            'email' => 'wita@example.com',
            'is_active' => true,
        ]);

        Attendance::create([
            'employee_id' => $employee->id,
            'attendance_date' => '2026-06-19',
            'check_in_time' => '08:00',
            'check_out_time' => null,
            'method' => 'photo',
            'status' => 'Hadir',
            'late_minutes' => 0,
            'shift_number' => 1,
        ]);

        $this->travelTo(Carbon::parse('2026-06-19 09:00:30', 'UTC'));

        $this->actingAs($user)->post(route('attendances.store'), [
            'attendance_type' => 'checkout',
            'employee_id' => $employee->id,
            'shift_number' => 1,
            'location_latitude' => '-6.200000',
            'location_longitude' => '106.816666',
        ])->assertRedirect(route('attendances.index'))
            ->assertSessionHasNoErrors();

        $this->travelBack();

        $this->assertDatabaseHas('attendances', [
            'employee_id' => $employee->id,
            'attendance_date' => '2026-06-19',
            'check_out_time' => '17:00',
            'status' => 'Hadir',
        ]);
    }

    public function test_api_checkout_uses_store_timezone_when_shift_ends_at_five_pm_wita(): void
    {
        $this->configureWitaAttendanceSettings();

        $user = User::factory()->create();
        $employee = Employee::create([
            'user_id' => $user->id,
            'name' => 'Karyawan API WITA',
            'email' => 'api-wita@example.com',
            'is_active' => true,
        ]);

        Attendance::create([
            'employee_id' => $employee->id,
            'attendance_date' => '2026-06-19',
            'check_in_time' => '08:00',
            'check_out_time' => null,
            'method' => 'photo',
            'status' => 'Hadir',
            'late_minutes' => 0,
            'shift_number' => 1,
        ]);

        $this->travelTo(Carbon::parse('2026-06-19 09:00:30', 'UTC'));

        $this->actAsApi($user);

        $this->postJson(route('api.attendances.store'), [
            'attendance_type' => 'checkout',
            'employee_id' => $employee->id,
            'shift_number' => 1,
            'location_latitude' => '-6.200000',
            'location_longitude' => '106.816666',
        ])->assertOk()
            ->assertJsonPath('data.check_out_time', '17:00:00');

        $this->travelBack();
    }

    private function actAsApi(User $user): void
    {
        $token = Str::random(60);
        $user->forceFill(['api_token' => hash('sha256', $token)])->save();

        $this->withHeader('Authorization', 'Bearer '.$token);
    }

    private function configureWitaAttendanceSettings(): void
    {
        Setting::setValue(Setting::STORE_TIMEZONE, 'Asia/Makassar');
        Setting::setValue(Setting::HRD_FACE_RECOGNITION_ENABLED, '0');
        Setting::setValue(Setting::STORE_LATITUDE, '-6.200000');
        Setting::setValue(Setting::STORE_LONGITUDE, '106.816666');
        Setting::setValue(Setting::HRD_SHIFT_COUNT, '1');
        Setting::setValue(Setting::HRD_SHIFT_1_START, '08:00');
        Setting::setValue(Setting::HRD_SHIFT_1_END, '17:00');
    }
}
