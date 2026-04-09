<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceLateRemark;
use App\Models\Employee;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class AttendanceLateRemarkDecisionTest extends TestCase
{
    use RefreshDatabase;

    public function test_deducted_decision_sets_attendance_status_to_hadir(): void
    {
        $this->withoutMiddleware();

        $reviewer = User::factory()->create();
        Permission::findOrCreate('leave.approve');
        $reviewer->givePermissionTo('leave.approve');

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
        $response->assertSee('Rp 12.500', false);
    }
}
