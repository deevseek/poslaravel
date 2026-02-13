<?php

namespace Tests\Feature\Auth;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginRedirectTest extends TestCase
{
    use RefreshDatabase;

    public function test_teknisi_redirected_to_service_after_login(): void
    {
        $role = Role::create([
            'name' => 'Teknisi',
            'slug' => 'teknisi',
        ]);

        $user = User::create([
            'name' => 'Teknisi User',
            'email' => 'teknisi@example.com',
            'password' => 'password',
        ]);

        $user->roles()->attach($role);

        $response = $this->post('/login', [
            'email' => 'teknisi@example.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('services.index'));
    }


    public function test_karyawan_and_teknisi_redirected_to_service_after_login(): void
    {
        $teknisiRole = Role::create([
            'name' => 'Teknisi',
            'slug' => 'teknisi',
        ]);

        $karyawanRole = Role::create([
            'name' => 'Karyawan',
            'slug' => 'karyawan',
        ]);

        $user = User::create([
            'name' => 'Teknisi Karyawan User',
            'email' => 'teknisi-karyawan@example.com',
            'password' => 'password',
        ]);

        $user->roles()->attach([$teknisiRole->id, $karyawanRole->id]);

        $response = $this->post('/login', [
            'email' => 'teknisi-karyawan@example.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('services.index'));
    }

    public function test_karyawan_redirected_to_attendances_after_login(): void
    {
        $role = Role::create([
            'name' => 'Karyawan',
            'slug' => 'karyawan',
        ]);

        $user = User::create([
            'name' => 'Karyawan User',
            'email' => 'karyawan@example.com',
            'password' => 'password',
        ]);

        $user->roles()->attach($role);

        $response = $this->post('/login', [
            'email' => 'karyawan@example.com',
            'password' => 'password',
        ]);

        $response->assertRedirect('/attendances');
    }

    public function test_non_teknisi_still_redirected_to_dashboard(): void
    {
        User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        $response = $this->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
    }
}
