<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Tenancy\Models\SubscriptionPlan;
use App\Tenancy\Models\TenantRegistration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TenantRegistrationRejectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_reject_registration_deletes_record_and_payment_proof_file(): void
    {
        Storage::fake('public');

        $user = $this->createTenantManagerUser();
        $plan = $this->createPlan();

        $proofPath = 'tenant-registrations/proof-test.png';
        Storage::disk('public')->put($proofPath, 'dummy-proof-content');

        $registration = TenantRegistration::create([
            'name' => 'Tenant Ditolak',
            'subdomain' => 'tenant-ditolak',
            'admin_name' => 'Admin Ditolak',
            'email' => 'ditolak@example.com',
            'phone' => '08123456789',
            'address' => 'Alamat Tenant',
            'plan_id' => $plan->id,
            'status' => 'pending_payment',
            'payment_method' => 'midtrans',
            'payment_amount' => 120000,
            'payment_proof_path' => $proofPath,
            'password_encrypted' => 'encrypted-password',
        ]);

        $response = $this->actingAs($user)
            ->post(route('tenant-registrations.reject', $registration), [
                'admin_note' => 'Data tidak valid',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Pendaftaran ditolak dan dihapus permanen.');

        $this->assertDatabaseMissing('tenant_registrations', [
            'id' => $registration->id,
        ]);
        Storage::disk('public')->assertMissing($proofPath);
    }

    public function test_index_hides_rejected_registration_rows(): void
    {
        $user = $this->createTenantManagerUser();
        $plan = $this->createPlan();

        TenantRegistration::create([
            'name' => 'Tenant Aktif',
            'subdomain' => 'tenant-aktif',
            'admin_name' => 'Admin Aktif',
            'email' => 'aktif@example.com',
            'phone' => '0811111111',
            'address' => 'Alamat Aktif',
            'plan_id' => $plan->id,
            'status' => 'pending_payment',
            'payment_method' => 'midtrans',
            'payment_amount' => 120000,
            'password_encrypted' => 'encrypted-password',
        ]);

        TenantRegistration::create([
            'name' => 'Tenant Rejected Lama',
            'subdomain' => 'tenant-rejected-lama',
            'admin_name' => 'Admin Rejected',
            'email' => 'rejected@example.com',
            'phone' => '0822222222',
            'address' => 'Alamat Rejected',
            'plan_id' => $plan->id,
            'status' => 'rejected',
            'payment_method' => 'midtrans',
            'payment_amount' => 120000,
            'password_encrypted' => 'encrypted-password',
        ]);

        $this->actingAs($user)
            ->get(route('tenant-registrations.index'))
            ->assertOk()
            ->assertSee('Tenant Aktif')
            ->assertDontSee('Tenant Rejected Lama');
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

    private function createPlan(): SubscriptionPlan
    {
        return SubscriptionPlan::create([
            'name' => 'Paket Basic',
            'code' => 'basic-test',
            'price' => 120000,
            'billing_cycle' => 'monthly',
            'features' => ['pos'],
        ]);
    }
}
