<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Tenancy\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class TenantSyncRolesTest extends TestCase
{
    use RefreshDatabase;

    public function test_sync_roles_requires_tenant_selection(): void
    {
        $user = $this->createTenantManagerUser();

        Artisan::shouldReceive('call')->never();

        $response = $this->actingAs($user)
            ->post(route('tenants.sync-roles'), []);

        $response->assertSessionHasErrors('tenant_id');
    }

    public function test_sync_roles_runs_only_for_selected_tenant(): void
    {
        $user = $this->createTenantManagerUser();
        $tenant = Tenant::create([
            'name' => 'Tenant A',
            'subdomain' => 'tenant-a',
            'database_name' => 'tenant_a_db',
            'status' => 'active',
        ]);

        Artisan::shouldReceive('call')
            ->once()
            ->with('tenant:seed', ['--tenant' => [$tenant->id]])
            ->andReturn(0);

        $response = $this->actingAs($user)
            ->post(route('tenants.sync-roles'), [
                'tenant_id' => $tenant->id,
            ]);

        $response->assertRedirect(route('tenants.index'));
        $response->assertSessionHas('success', 'Sinkronisasi role tenant berhasil dijalankan untuk tenant yang dipilih.');
    }

    private function createTenantManagerUser(): User
    {
        $role = Role::create([
            'name' => 'Manager Tenant',
            'slug' => 'manager-tenant',
        ]);

        $permission = Permission::create([
            'name' => 'Kelola Tenant',
            'slug' => 'tenant.manage',
        ]);

        $role->permissions()->attach($permission);

        $user = User::factory()->create();
        $user->roles()->attach($role);

        return $user;
    }
}
