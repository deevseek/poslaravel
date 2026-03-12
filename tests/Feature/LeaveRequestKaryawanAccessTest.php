<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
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

    public function test_user_with_leave_approve_and_leave_request_permissions_can_open_create_page(): void
    {
        $hrdRole = Role::create([
            'name' => 'HRD',
            'slug' => 'hrd',
        ]);

        $approvePermission = Permission::create([
            'name' => 'Setujui Ijin',
            'slug' => 'leave.approve',
        ]);

        $requestPermission = Permission::create([
            'name' => 'Ajukan Ijin',
            'slug' => 'leave.request',
        ]);

        $hrdRole->permissions()->attach([$approvePermission->id, $requestPermission->id]);

        $user = User::factory()->create();
        $user->roles()->attach($hrdRole);

        Employee::create([
            'user_id' => $user->id,
            'name' => 'HRD Test',
        ]);

        $this->actingAs($user)
            ->get(route('leave-requests.create'))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('leave-requests.index'))
            ->assertOk()
            ->assertSee('Create Ijin');
    }

    public function test_teknisi_default_role_can_submit_leave_request_after_seeding_permissions(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $teknisiRole = Role::where('slug', 'teknisi')->firstOrFail();

        $user = User::factory()->create();
        $user->roles()->attach($teknisiRole);

        $employee = Employee::create([
            'user_id' => $user->id,
            'name' => 'Teknisi Test',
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
