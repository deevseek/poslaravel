<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceLateRemark;
use App\Models\Employee;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceLateRemarkDecisionTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsReviewer(): User
    {
        $reviewer = User::factory()->create();

        $permission = Permission::firstOrCreate(
            ['slug' => 'leave.approve'],
            ['name' => 'leave.approve'],
        );
        $role = Role::firstOrCreate(
            ['slug' => 'hrd-reviewer'],
            ['name' => 'HRD Reviewer'],
        );
        $role->permissions()->syncWithoutDetaching([$permission->id]);
        $reviewer->roles()->syncWithoutDetaching([$role->id]);

        return $reviewer;
    }

    public function test_deducted_decision_sets_attendance_status_to_hadir(): void
    {
        $this->withoutMiddleware();

        $reviewer = $this->actingAsReviewer();

        $employeeUser = User::factory()->create();
        $employee = Employee::create([
            'user_id' => $employeeUser->id,
            'name' => 'Karyawan Potong',
            'email' => 'potong@example.com',
            'base_salary' => 5400000,
            'is_active' => true,
        ]);

        $attendance = Attendance::create([
            'employee_id' => $employee->id,
            'attendance_date' => now()->toDateString(),
            'check_in_time' => '08:30',
            'check_out_time' => '17:00',
            'method' => 'face_recognition',
            'status' => 'Terlambat',
            'late_minutes' => 30,
            'shift_number' => 1,
        ]);

        AttendanceLateRemark::create([
            'attendance_id' => $attendance->id,
            'remark' => 'Macet total di jalan utama.',
            'decision_status' => 'pending',
        ]);

        $response = $this->actingAs($reviewer)->patch(route('attendances.late-remark.decision', $attendance), [
            'decision_status' => 'deducted',
            'decision_note' => 'Tetap hadir, namun potong sesuai aturan telat.',
        ]);

        $response->assertSessionHas('success');

        $this->assertDatabaseHas('attendance_late_remarks', [
            'attendance_id' => $attendance->id,
            'decision_status' => 'deducted',
        ]);

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'status' => 'Hadir',
        ]);
    }

    public function test_deduction_amount_is_displayed_on_attendance_detail_for_deducted_remark(): void
    {
        $this->withoutMiddleware();

        Setting::setValue(Setting::HRD_SHIFT_1_START, '08:00');
        Setting::setValue(Setting::HRD_SHIFT_1_END, '17:00');

        $user = User::factory()->create();
        $employee = Employee::create([
            'user_id' => $user->id,
            'name' => 'Karyawan Potongan',
            'email' => 'potongan@example.com',
            'base_salary' => 5400000,
            'is_active' => true,
        ]);

        $attendance = Attendance::create([
            'employee_id' => $employee->id,
            'attendance_date' => '2026-04-08',
            'check_in_time' => '08:30',
            'check_out_time' => '17:00',
            'method' => 'face_recognition',
            'status' => 'Hadir',
            'late_minutes' => 30,
            'shift_number' => 1,
        ]);

        AttendanceLateRemark::create([
            'attendance_id' => $attendance->id,
            'remark' => 'Ada kendala perjalanan.',
            'decision_status' => 'deducted',
        ]);

        $response = $this->actingAs($user)->get(route('attendances.show', $attendance));

        $response->assertOk();
        $response->assertSee('Potongan keterlambatan');
        $response->assertSee('Rp 11.538', false);
    }

    public function test_checkout_does_not_revert_status_after_deducted_decision(): void
    {
        $this->withoutMiddleware();

        Setting::setValue(Setting::HRD_FACE_RECOGNITION_ENABLED, '0');
        Setting::setValue(Setting::STORE_LATITUDE, '-6.200000');
        Setting::setValue(Setting::STORE_LONGITUDE, '106.816666');
        Setting::setValue(Setting::HRD_SHIFT_1_START, '08:00');
        Setting::setValue(Setting::HRD_SHIFT_1_END, '17:00');

        $reviewer = $this->actingAsReviewer();

        $employeeUser = User::factory()->create();
        $employee = Employee::create([
            'user_id' => $employeeUser->id,
            'name' => 'Karyawan Checkout',
            'email' => 'checkout@example.com',
            'base_salary' => 5400000,
            'is_active' => true,
        ]);

        $attendance = Attendance::create([
            'employee_id' => $employee->id,
            'attendance_date' => now()->toDateString(),
            'check_in_time' => '08:26',
            'check_out_time' => null,
            'method' => 'photo',
            'status' => 'Terlambat',
            'late_minutes' => 26,
            'shift_number' => 1,
        ]);

        AttendanceLateRemark::create([
            'attendance_id' => $attendance->id,
            'remark' => 'Ada kendala di rumah.',
            'decision_status' => 'pending',
        ]);

        $this->actingAs($reviewer)->patch(route('attendances.late-remark.decision', $attendance), [
            'decision_status' => 'deducted',
            'decision_note' => 'Tetap hadir dengan potongan.',
        ])->assertSessionHas('success');

        $this->travelTo(now()->setTime(17, 10));

        $this->actingAs($employeeUser)->post(route('attendances.store'), [
            'attendance_type' => 'checkout',
            'employee_id' => $employee->id,
            'shift_number' => 1,
            'location_latitude' => '-6.200000',
            'location_longitude' => '106.816666',
        ])->assertRedirect(route('attendances.index'));

        $this->travelBack();

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'status' => 'Hadir',
        ]);
    }

    public function test_payroll_late_deduction_is_zero_when_late_remark_is_approved(): void
    {
        $this->withoutMiddleware();

        Setting::setValue(Setting::HRD_SHIFT_1_START, '08:00');
        Setting::setValue(Setting::HRD_SHIFT_1_END, '17:00');

        $user = User::factory()->create();
        $employee = Employee::create([
            'user_id' => $user->id,
            'name' => 'Karyawan Approved',
            'email' => 'approved@example.com',
            'base_salary' => 5400000,
            'is_active' => true,
        ]);

        $attendance = Attendance::create([
            'employee_id' => $employee->id,
            'attendance_date' => '2026-04-08',
            'check_in_time' => '08:30',
            'check_out_time' => '17:00',
            'method' => 'photo',
            'status' => 'Hadir',
            'late_minutes' => 30,
            'shift_number' => 1,
        ]);

        AttendanceLateRemark::create([
            'attendance_id' => $attendance->id,
            'remark' => 'Ada kendala di perjalanan.',
            'decision_status' => 'approved',
        ]);

        $response = $this->actingAs($user)->getJson(route('payrolls.attendance-summary', [
            'employee_id' => $employee->id,
            'period_start' => '2026-04-01',
            'period_end' => '2026-04-30',
        ]));

        $response->assertOk();
        $response->assertJsonPath('late_deduction', 0);
    }
}
