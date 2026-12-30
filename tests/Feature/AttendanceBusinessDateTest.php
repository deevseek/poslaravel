<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AttendanceBusinessDateTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_checkin_with_previous_business_date_is_rejected(): void
    {
        $this->configureJakarta();
        [$user, $employee] = $this->makeEmployee();
        $this->actAsApi($user);
        $this->travelTo(Carbon::parse('2026-12-30 09:00:00', 'Asia/Jakarta'));

        $this->postJson(route('api.attendances.store'), [
            'attendance_type' => 'checkin',
            'employee_id' => $employee->id,
            'attendance_date' => '2026-12-29',
            'shift_number' => 1,
            'check_in_time' => '12:03',
            'location_latitude' => '-6.200000',
            'location_longitude' => '106.816666',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('attendance_date');

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_api_checkin_with_today_uses_server_time_and_business_date(): void
    {
        $this->configureJakarta();
        [$user, $employee] = $this->makeEmployee();
        $this->actAsApi($user);
        $this->travelTo(Carbon::parse('2026-12-30 08:00:00', 'Asia/Jakarta'));

        $response = $this->postJson(route('api.attendances.store'), [
            'attendance_type' => 'checkin',
            'employee_id' => $employee->id,
            'attendance_date' => '2026-12-30',
            'shift_number' => 1,
            'check_in_time' => '07:00',
            'location_latitude' => '-6.200000',
            'location_longitude' => '106.816666',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.attendance_date', '2026-12-30')
            ->assertJsonPath('data.status', 'Hadir');

        $this->assertStringStartsWith('08:00', $response->json('data.check_in_time'));

        $this->assertDatabaseHas('attendances', [
            'employee_id' => $employee->id,
            'attendance_date' => '2026-12-30',
            'check_in_time' => '08:00',
            'status' => 'Hadir',
        ]);
    }

    public function test_jakarta_checkout_boundary_at_shift_end(): void
    {
        $this->configureJakarta();
        [$user, $employee] = $this->makeEmployee();
        $this->actAsApi($user);

        $this->travelTo(Carbon::parse('2026-12-30 08:00:00', 'Asia/Jakarta'));
        $this->postJson(route('api.attendances.store'), [
            'attendance_type' => 'checkin',
            'employee_id' => $employee->id,
            'attendance_date' => '2026-12-30',
            'shift_number' => 1,
            'check_in_time' => '08:00',
            'location_latitude' => '-6.200000',
            'location_longitude' => '106.816666',
        ])->assertCreated();

        $this->travelTo(Carbon::parse('2026-12-30 16:59:00', 'Asia/Jakarta'));
        $this->postJson(route('api.attendances.store'), [
            'attendance_type' => 'checkout',
            'employee_id' => $employee->id,
            'shift_number' => 1,
            'location_latitude' => '-6.200000',
            'location_longitude' => '106.816666',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('check_out_time');

        $this->travelTo(Carbon::parse('2026-12-30 17:00:00', 'Asia/Jakarta'));
        $this->postJson(route('api.attendances.store'), [
            'attendance_type' => 'checkout',
            'employee_id' => $employee->id,
            'shift_number' => 1,
            'location_latitude' => '-6.200000',
            'location_longitude' => '106.816666',
        ])
            ->assertOk()
            ->assertJsonPath('data.check_out_time', '17:00:00');

        $this->assertDatabaseHas('attendances', [
            'employee_id' => $employee->id,
            'attendance_date' => '2026-12-30',
            'check_in_time' => '08:00',
            'check_out_time' => '17:00',
        ]);
    }

    public function test_business_date_changes_at_midnight_jakarta(): void
    {
        $this->configureJakarta();
        Setting::setValue(Setting::HRD_SHIFT_1_START, '00:00');
        [$user, $employee] = $this->makeEmployee();
        $this->actAsApi($user);

        $this->travelTo(Carbon::parse('2026-12-30 00:30:00', 'Asia/Jakarta'));
        $this->postJson(route('api.attendances.store'), [
            'attendance_type' => 'checkin',
            'employee_id' => $employee->id,
            'attendance_date' => '2026-12-29',
            'shift_number' => 1,
            'check_in_time' => '00:30',
            'location_latitude' => '-6.200000',
            'location_longitude' => '106.816666',
        ])->assertStatus(422)
            ->assertJsonValidationErrors('attendance_date');

        $this->postJson(route('api.attendances.store'), [
            'attendance_type' => 'checkin',
            'employee_id' => $employee->id,
            'attendance_date' => '2026-12-30',
            'shift_number' => 1,
            'check_in_time' => '00:30',
            'location_latitude' => '-6.200000',
            'location_longitude' => '106.816666',
        ])->assertCreated();

        $this->travelTo(Carbon::parse('2026-12-31 00:00:30', 'Asia/Jakarta'));
        $this->postJson(route('api.attendances.store'), [
            'attendance_type' => 'checkin',
            'employee_id' => $employee->id,
            'attendance_date' => '2026-12-30',
            'shift_number' => 1,
            'check_in_time' => '00:00',
            'location_latitude' => '-6.200000',
            'location_longitude' => '106.816666',
        ])->assertStatus(422)
            ->assertJsonValidationErrors('attendance_date');
    }

    public function test_production_record_30_dec_1203_2019_shift_1(): void
    {
        $this->configureJakarta();
        [$user, $employee] = $this->makeEmployee();
        $this->actAsApi($user);

        $this->travelTo(Carbon::parse('2026-12-30 12:03:00', 'Asia/Jakarta'));
        $this->postJson(route('api.attendances.store'), [
            'attendance_type' => 'checkin',
            'employee_id' => $employee->id,
            'attendance_date' => '2026-12-30',
            'shift_number' => 1,
            'check_in_time' => '12:03',
            'location_latitude' => '-6.200000',
            'location_longitude' => '106.816666',
        ])->assertCreated();

        $this->travelTo(Carbon::parse('2026-12-30 20:19:00', 'Asia/Jakarta'));
        $response = $this->postJson(route('api.attendances.store'), [
            'attendance_type' => 'checkout',
            'employee_id' => $employee->id,
            'shift_number' => 1,
            'location_latitude' => '-6.200000',
            'location_longitude' => '106.816666',
        ])->assertOk()
            ->assertJsonPath('data.attendance_date', '2026-12-30');

        $this->assertStringStartsWith('12:03', $response->json('data.check_in_time'));
        $this->assertStringStartsWith('20:19', $response->json('data.check_out_time'));

        $this->assertDatabaseHas('attendances', [
            'employee_id' => $employee->id,
            'attendance_date' => '2026-12-30',
            'check_in_time' => '12:03',
            'check_out_time' => '20:19',
            'shift_number' => 1,
        ]);
    }

    public function test_web_checkin_with_previous_business_date_is_rejected(): void
    {
        $this->configureJakarta();
        [$user, $employee] = $this->makeEmployee();
        $this->withoutMiddleware();
        $this->travelTo(Carbon::parse('2026-12-30 09:00:00', 'Asia/Jakarta'));

        $this->actingAs($user)->post(route('attendances.store'), [
            'attendance_type' => 'checkin',
            'employee_id' => $employee->id,
            'attendance_date' => '2026-12-29',
            'shift_number' => 1,
            'check_in_time' => '12:03',
            'location_latitude' => '-6.200000',
            'location_longitude' => '106.816666',
        ])
            ->assertSessionHasErrors('attendance_date');

        $this->assertDatabaseCount('attendances', 0);
        $this->travelBack();
    }

    private function configureJakarta(): void
    {
        Setting::setValue(Setting::STORE_TIMEZONE, 'Asia/Jakarta');
        Setting::setValue(Setting::HRD_FACE_RECOGNITION_ENABLED, '0');
        Setting::setValue(Setting::STORE_LATITUDE, '-6.200000');
        Setting::setValue(Setting::STORE_LONGITUDE, '106.816666');
        Setting::setValue(Setting::HRD_SHIFT_COUNT, '1');
        Setting::setValue(Setting::HRD_SHIFT_1_START, '08:00');
        Setting::setValue(Setting::HRD_SHIFT_1_END, '17:00');
        Setting::setValue(Setting::HRD_MAX_LATE_CHECKIN_HOURS, '8');
    }

    /** @return array{0: User, 1: Employee} */
    private function makeEmployee(): array
    {
        $user = User::factory()->create();
        $employee = Employee::create([
            'user_id' => $user->id,
            'name' => 'Aditya Pratama',
            'email' => 'aditya@example.com',
            'is_active' => true,
        ]);

        return [$user, $employee];
    }

    private function actAsApi(User $user): void
    {
        $token = Str::random(60);
        $user->forceFill(['api_token' => hash('sha256', $token)])->save();

        $this->withHeader('Authorization', 'Bearer '.$token);
    }
}