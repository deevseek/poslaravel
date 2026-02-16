<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeaveRequestKaryawanAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_karyawan_can_open_leave_request_pages_with_leave_request_permission(): void
    {
        $karyawanRole = Role::create([
            'name' => 'Karyawan',
            'slug' => 'karyawan',
        ]);

        $leaveRequestPermission = Permission::create([
            'name' => 'Ajukan Ijin',
            'slug' => 'leave.request',
        ]);

        $karyawanRole->permissions()->attach($leaveRequestPermission);

        $user = User::factory()->create();
        $user->roles()->attach($karyawanRole);

        Employee::create([
            'user_id' => $user->id,
            'name' => 'Karyawan Test',
        ]);

        $this->actingAs($user)
            ->get(route('leave-requests.index'))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('leave-requests.create'))
            ->assertOk();
    }

    public function test_karyawan_can_submit_leave_request_with_leave_request_permission(): void
    {
        $karyawanRole = Role::create([
            'name' => 'Karyawan',
            'slug' => 'karyawan',
        ]);

        $leaveRequestPermission = Permission::create([
            'name' => 'Ajukan Ijin',
            'slug' => 'leave.request',
        ]);

        $karyawanRole->permissions()->attach($leaveRequestPermission);

        $user = User::factory()->create();
        $user->roles()->attach($karyawanRole);

        $employee = Employee::create([
            'user_id' => $user->id,
            'name' => 'Karyawan Test',
        ]);

        $response = $this->actingAs($user)
            ->post(route('leave-requests.store'), [
                'leave_date' => now()->addDay()->toDateString(),
                'reason' => 'Izin keperluan keluarga.',
            ]);

        $response->assertRedirect(route('leave-requests.index'));

        $this->assertDatabaseHas('leave_requests', [
            'employee_id' => $employee->id,
            'status' => 'pending',
        ]);
    }
}
