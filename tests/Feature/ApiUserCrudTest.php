<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ApiUserCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_users_store_creates_user_and_syncs_roles(): void
    {
        $this->withoutMiddleware();

        $adminRole = Role::create([
            'name' => 'Admin',
            'slug' => 'admin',
        ]);

        $cashierRole = Role::create([
            'name' => 'Kasir',
            'slug' => 'kasir',
        ]);

        $response = $this->postJson('/api/v1/users', [
            'name' => 'Api User',
            'email' => 'api-user@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'roles' => [$adminRole->id, $cashierRole->id],
        ]);

        $response->assertCreated();
        $response->assertJsonPath('data.name', 'Api User');
        $response->assertJsonCount(2, 'data.roles');

        $user = User::where('email', 'api-user@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('password123', $user->password));
        $this->assertEqualsCanonicalizing([$adminRole->id, $cashierRole->id], $user->roles()->pluck('roles.id')->all());
    }

    public function test_api_users_update_updates_profile_without_overwriting_password_when_empty(): void
    {
        $this->withoutMiddleware();

        $oldRole = Role::create([
            'name' => 'Staff',
            'slug' => 'staff',
        ]);

        $newRole = Role::create([
            'name' => 'Supervisor',
            'slug' => 'supervisor',
        ]);

        $user = User::create([
            'name' => 'Old Name',
            'email' => 'old@example.com',
            'password' => 'password123',
        ]);

        $user->roles()->sync([$oldRole->id]);
        $oldPasswordHash = $user->password;

        $response = $this->putJson('/api/v1/users/'.$user->id, [
            'name' => 'New Name',
            'email' => 'new@example.com',
            'password' => '',
            'password_confirmation' => '',
            'roles' => [$newRole->id],
        ]);

        $response->assertOk();
        $response->assertJsonPath('data.name', 'New Name');

        $user->refresh();
        $this->assertEquals('new@example.com', $user->email);
        $this->assertSame($oldPasswordHash, $user->password);
        $this->assertEquals([$newRole->id], $user->roles()->pluck('roles.id')->all());
    }

    public function test_api_users_destroy_deletes_user_and_detaches_roles(): void
    {
        $this->withoutMiddleware();

        $role = Role::create([
            'name' => 'Operator',
            'slug' => 'operator',
        ]);

        $user = User::create([
            'name' => 'Delete Me',
            'email' => 'delete@example.com',
            'password' => 'password123',
        ]);

        $user->roles()->sync([$role->id]);

        $response = $this->deleteJson('/api/v1/users/'.$user->id);

        $response->assertOk();
        $response->assertJson([
            'message' => 'User berhasil dihapus.',
        ]);

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('role_user', [
            'role_id' => $role->id,
            'user_id' => $user->id,
        ]);
    }
}
