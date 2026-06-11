<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceIndexFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_service_index_can_filter_by_status(): void
    {
        $this->withoutMiddleware();

        $customer = Customer::create([
            'name' => 'Customer A',
            'phone' => '08123456789',
        ]);

        $waitingService = Service::create([
            'customer_id' => $customer->id,
            'device' => 'Laptop Acer',
            'complaint' => 'Tidak menyala',
            'status' => Service::STATUS_MENUNGGU,
            'service_fee' => 0,
        ]);

        $doneService = Service::create([
            'customer_id' => $customer->id,
            'device' => 'Laptop Asus',
            'complaint' => 'Ganti keyboard',
            'status' => Service::STATUS_SELESAI,
            'service_fee' => 0,
        ]);

        $response = $this->get(route('services.index', ['status' => Service::STATUS_SELESAI]));

        $response->assertOk();
        $response->assertSee($doneService->device);
        $response->assertDontSee($waitingService->device);
    }

    public function test_service_index_ignores_unknown_status_filter(): void
    {
        $this->withoutMiddleware();

        $customer = Customer::create([
            'name' => 'Customer B',
            'phone' => '08120000000',
        ]);

        $serviceA = Service::create([
            'customer_id' => $customer->id,
            'device' => 'Printer Canon',
            'complaint' => 'Paper jam',
            'status' => Service::STATUS_DIKERJAKAN,
            'service_fee' => 0,
        ]);

        $serviceB = Service::create([
            'customer_id' => $customer->id,
            'device' => 'Printer Epson',
            'complaint' => 'Lampu blink',
            'status' => Service::STATUS_BATAL,
            'service_fee' => 0,
        ]);

        $response = $this->get(route('services.index', ['status' => 'unknown']));

        $response->assertOk();
        $response->assertSee($serviceA->device);
        $response->assertSee($serviceB->device);
    }

    public function test_sparepart_report_tab_is_hidden_without_sparepart_report_permission(): void
    {
        $this->withoutMiddleware();

        $role = Role::create([
            'name' => 'Teknisi',
            'slug' => 'teknisi',
        ]);
        $role->permissions()->attach(Permission::create([
            'name' => 'Akses Service',
            'slug' => 'service.access',
        ])->id);

        $user = User::factory()->create();
        $user->roles()->attach($role);

        $response = $this->actingAs($user)->get(route('services.index'));

        $response->assertOk();
        $response->assertDontSee('Laporan Sparepart Digunakan');
    }

    public function test_sparepart_report_tab_requires_sparepart_report_permission(): void
    {
        $this->withoutMiddleware();

        $role = Role::create([
            'name' => 'Teknisi',
            'slug' => 'teknisi',
        ]);
        $role->permissions()->attach(Permission::create([
            'name' => 'Akses Service',
            'slug' => 'service.access',
        ])->id);

        $user = User::factory()->create();
        $user->roles()->attach($role);

        $response = $this->actingAs($user)->get(route('services.index', ['tab' => 'spareparts']));

        $response->assertForbidden();
    }

    public function test_sparepart_report_tab_is_visible_with_sparepart_report_permission(): void
    {
        $this->withoutMiddleware();

        $role = Role::create([
            'name' => 'Pengelola Laporan Sparepart',
            'slug' => 'pengelola-laporan-sparepart',
        ]);
        $role->permissions()->attach([
            Permission::create([
                'name' => 'Akses Service',
                'slug' => 'service.access',
            ])->id,
            Permission::create([
                'name' => 'Lihat Laporan Sparepart Service',
                'slug' => 'service.spareparts_report',
            ])->id,
        ]);

        $user = User::factory()->create();
        $user->roles()->attach($role);

        $response = $this->actingAs($user)->get(route('services.index'));

        $response->assertOk();
        $response->assertSee('Laporan Sparepart Digunakan');
    }

}
