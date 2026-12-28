<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AttendanceNewEndpointsTest extends TestCase
{
    use RefreshDatabase;

    private function actAsApi(User $user): void
    {
        $token = Str::random(60);
        $user->forceFill(['api_token' => hash('sha256', $token)])->save();

        $this->withHeader('Authorization', 'Bearer '.$token);
    }

    private function makeEmployee(User $user, string $name, ?int $userId = null): Employee
    {
        return Employee::create([
            'user_id' => $userId ?? $user->id,
            'name' => $name,
            'email' => strtolower(str_replace(' ', '.', $name)).'@example.com',
            'is_active' => true,
        ]);
    }

    private function makeStandaloneEmployee(string $name): Employee
    {
        return Employee::create([
            'user_id' => null,
            'name' => $name,
            'email' => strtolower(str_replace(' ', '.', $name)).'@example.com',
            'is_active' => true,
        ]);
    }

    public function test_employee_me_returns_employee_for_logged_in_user(): void
    {
        $user = User::factory()->create();
        $employee = $this->makeEmployee($user, 'Budi Santoso');

        $this->actAsApi($user);

        $this->getJson('/api/v1/employee/me')
            ->assertOk()
            ->assertJsonPath('data.id', $employee->id)
            ->assertJsonPath('data.user_id', $user->id)
            ->assertJsonPath('data.name', 'Budi Santoso')
            ->assertJsonPath('data.email', $employee->email);
    }

    public function test_employee_me_returns_404_when_user_has_no_employee(): void
    {
        $user = User::factory()->create();

        $this->actAsApi($user);

        $this->getJson('/api/v1/employee/me')
            ->assertNotFound()
            ->assertJsonPath('message', 'Akun login belum terhubung dengan data karyawan.');
    }

    public function test_employee_show_returns_employee(): void
    {
        $user = User::factory()->create();
        $employee = $this->makeEmployee($user, 'Budi Santoso');

        $this->actAsApi($user);

        $this->getJson('/api/v1/employees/'.$employee->id)
            ->assertOk()
            ->assertJsonPath('data.id', $employee->id)
            ->assertJsonPath('data.name', 'Budi Santoso');
    }

    public function test_employee_update_updates_name(): void
    {
        $user = User::factory()->create();
        $employee = $this->makeEmployee($user, 'Budi Santoso');

        $this->actAsApi($user);

        $this->putJson('/api/v1/employees/'.$employee->id, [
            'name' => 'Budi Santoso Baru',
            'is_active' => true,
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Budi Santoso Baru');

        $this->assertDatabaseHas('employees', [
            'id' => $employee->id,
            'name' => 'Budi Santoso Baru',
        ]);
    }

    public function test_employee_delete_removes_employee(): void
    {
        $user = User::factory()->create();
        $employee = $this->makeEmployee($user, 'Budi Santoso');

        $this->actAsApi($user);

        $this->deleteJson('/api/v1/employees/'.$employee->id)
            ->assertOk()
            ->assertJsonPath('message', 'Data karyawan berhasil dihapus.');

        $this->assertDatabaseMissing('employees', ['id' => $employee->id]);
    }

    public function test_rekap_daily_groups_rows_and_summary(): void
    {
        $user = User::factory()->create();
        $budis = $this->makeStandaloneEmployee('Budi Santoso');
        $anita = $this->makeStandaloneEmployee('Anita Putri');
        $citra = $this->makeStandaloneEmployee('Citra Dewi');

        Attendance::create([
            'employee_id' => $budis->id,
            'attendance_date' => '2026-12-15',
            'check_in_time' => '09:30',
            'check_out_time' => '18:00',
            'method' => 'face_recognition',
            'status' => 'Terlambat',
            'late_minutes' => 90,
            'shift_number' => 1,
        ]);
        Attendance::create([
            'employee_id' => $anita->id,
            'attendance_date' => '2026-12-15',
            'check_in_time' => '08:00',
            'check_out_time' => null,
            'method' => 'face_recognition',
            'status' => 'Hadir',
            'late_minutes' => 0,
            'shift_number' => 1,
        ]);
        Attendance::create([
            'employee_id' => $citra->id,
            'attendance_date' => '2026-12-15',
            'check_in_time' => '08:00',
            'check_out_time' => '16:00',
            'method' => 'face_recognition',
            'status' => 'Hadir',
            'late_minutes' => 0,
            'shift_number' => 1,
        ]);

        $this->actAsApi($user);

        $response = $this->getJson('/api/v1/attendances/rekap?period_type=harian&date=2026-12-15');

        $response->assertOk()
            ->assertJsonPath('data.period_type', 'harian')
            ->assertJsonPath('data.start_date', '2026-12-15')
            ->assertJsonPath('data.end_date', '2026-12-15')
            ->assertJsonPath('data.summary.total_records', 3)
            ->assertJsonPath('data.summary.total_employees', 3)
            ->assertJsonPath('data.summary.check_ins', 3)
            ->assertJsonPath('data.summary.check_outs', 2)
            ->assertJsonPath('data.summary.late_records', 1)
            ->assertJsonPath('data.summary.total_late_minutes', 90)
            ->assertJsonCount(3, 'data.rows')
            ->assertJsonCount(1, 'data.daily');

        $rows = collect($response->json('data.rows'));
        $budisRow = $rows->firstWhere('employee_id', $budis->id);
        $anitaRow = $rows->firstWhere('employee_id', $anita->id);

        $this->assertSame(90, $budisRow['late_minutes']);
        $this->assertSame('Terlambat', $budisRow['status']);
        $this->assertSame('Belum Pulang', $anitaRow['status']);
        $this->assertSame(3, $response->json('data.daily.0.records'));
        $this->assertSame(1, $response->json('data.daily.0.late'));
        $this->assertSame(2, $response->json('data.daily.0.check_outs'));
    }

    public function test_rekap_monthly_filters_period_and_employee(): void
    {
        $user = User::factory()->create();
        $budis = $this->makeStandaloneEmployee('Budi Santoso');
        $anita = $this->makeStandaloneEmployee('Anita Putri');

        Attendance::create([
            'employee_id' => $budis->id,
            'attendance_date' => '2026-12-01',
            'check_in_time' => '08:00',
            'check_out_time' => '17:00',
            'method' => 'face_recognition',
            'status' => 'Hadir',
            'late_minutes' => 0,
            'shift_number' => 1,
        ]);
        Attendance::create([
            'employee_id' => $budis->id,
            'attendance_date' => '2026-12-31',
            'check_in_time' => '08:30',
            'check_out_time' => '17:30',
            'method' => 'face_recognition',
            'status' => 'Hadir',
            'late_minutes' => 30,
            'shift_number' => 1,
        ]);
        Attendance::create([
            'employee_id' => $budis->id,
            'attendance_date' => '2027-01-05',
            'check_in_time' => '08:00',
            'check_out_time' => '17:00',
            'method' => 'face_recognition',
            'status' => 'Hadir',
            'late_minutes' => 0,
            'shift_number' => 1,
        ]);
        Attendance::create([
            'employee_id' => $anita->id,
            'attendance_date' => '2026-12-15',
            'check_in_time' => '08:00',
            'check_out_time' => '17:00',
            'method' => 'face_recognition',
            'status' => 'Hadir',
            'late_minutes' => 0,
            'shift_number' => 1,
        ]);

        $this->actAsApi($user);

        $response = $this->getJson('/api/v1/attendances/rekap?period_type=bulanan&month=2026-12');

        $response->assertOk()
            ->assertJsonPath('data.period_type', 'bulanan')
            ->assertJsonPath('data.start_date', '2026-12-01')
            ->assertJsonPath('data.end_date', '2026-12-31')
            ->assertJsonPath('data.summary.total_records', 3)
            ->assertJsonPath('data.summary.total_employees', 2)
            ->assertJsonPath('data.summary.late_records', 1)
            ->assertJsonPath('data.summary.total_late_minutes', 30)
            ->assertJsonCount(2, 'data.rows')
            ->assertJsonCount(3, 'data.daily');

        $filtered = $this->getJson('/api/v1/attendances/rekap?period_type=bulanan&month=2026-12&employee_id='.$budis->id);
        $filtered->assertOk()
            ->assertJsonPath('data.summary.total_records', 2)
            ->assertJsonPath('data.summary.total_employees', 1)
            ->assertJsonCount(1, 'data.rows');
    }

    public function test_rekap_monthly_falls_back_for_invalid_month(): void
    {
        $user = User::factory()->create();
        $this->makeStandaloneEmployee('Budi Santoso');

        $this->actAsApi($user);

        $this->getJson('/api/v1/attendances/rekap?period_type=bulanan&month=bukan-bulan')
            ->assertOk()
            ->assertJsonPath('data.period_type', 'bulanan')
            ->assertJsonPath('data.summary.total_records', 0);
    }

    public function test_rekap_without_records_returns_empty_summary(): void
    {
        $user = User::factory()->create();
        $this->makeEmployee($user, 'Budi Santoso');

        $this->actAsApi($user);

        $this->getJson('/api/v1/attendances/rekap?period_type=harian&date=2026-12-15')
            ->assertOk()
            ->assertJsonPath('data.summary.total_records', 0)
            ->assertJsonPath('data.summary.total_employees', 0)
            ->assertJsonCount(0, 'data.rows')
            ->assertJsonCount(0, 'data.daily');
    }
}