<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use App\Services\NotificationCenterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationCenterAttendanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_summary_shows_today_attendance_employee_and_punctuality_status(): void
    {
        $user = User::factory()->create();
        $adminRole = Role::create([
            'name' => 'Admin',
            'slug' => 'admin',
            'description' => 'Admin',
        ]);
        $user->roles()->attach($adminRole);

        $onTimeEmployee = Employee::create([
            'name' => 'Budi Tepat',
            'email' => 'budi@example.test',
            'is_active' => true,
        ]);
        $lateEmployee = Employee::create([
            'name' => 'Siti Telat',
            'email' => 'siti@example.test',
            'is_active' => true,
        ]);

        Attendance::create([
            'employee_id' => $onTimeEmployee->id,
            'attendance_date' => now()->toDateString(),
            'check_in_time' => '08:00:00',
            'status' => 'Hadir',
            'late_minutes' => 0,
            'method' => 'face_recognition',
        ]);
        Attendance::create([
            'employee_id' => $lateEmployee->id,
            'attendance_date' => now()->toDateString(),
            'check_in_time' => '08:17:00',
            'status' => 'Terlambat',
            'late_minutes' => 17,
            'method' => 'face_recognition',
        ]);

        $this->actingAs($user);

        $summary = app(NotificationCenterService::class)->summary();
        $items = collect($summary['items']);

        $this->assertNotNull($items->first(fn (array $item) => $item['title'] === 'Budi Tepat sudah absen' && $item['status'] === 'Tepat waktu'));
        $this->assertNotNull($items->first(fn (array $item) => $item['title'] === 'Siti Telat sudah absen' && $item['status'] === 'Terlambat' && str_contains($item['message'], '17 menit')));
    }
}
