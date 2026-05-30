<?php

namespace Tests\Feature\Printing;

use App\Models\Permission;
use App\Models\PrintOrder;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class PrintOrderShowAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_with_additional_customer_support_role_can_see_mark_as_picked_up_action(): void
    {
        $adminRole = Role::create([
            'name' => 'Admin',
            'slug' => 'admin',
        ]);

        $customerSupportRole = Role::create([
            'name' => 'Customer Support',
            'slug' => 'customer-support',
        ]);

        $customerSupportRole->permissions()->attach(Permission::create([
            'name' => 'Lihat Pesanan Percetakan',
            'slug' => 'print.order.view',
        ]));

        $user = User::factory()->create();
        $user->roles()->attach([$adminRole->id, $customerSupportRole->id]);

        $order = new PrintOrder([
            'id' => 24,
            'code' => 'PRT-20260530-0005',
            'order_number' => 'PRT-20260530-0005',
            'production_status' => 'selesai',
            'delivery_status' => 'menunggu_pengambilan',
            'payment_status' => 'lunas',
            'subtotal' => 70000,
            'discount' => 0,
            'shipping_cost' => 0,
            'total' => 70000,
            'paid_amount' => 70000,
            'remaining_amount' => 0,
        ]);
        $order->exists = true;
        $order->setRelation('items', new Collection());
        $order->setRelation('payments', new Collection());
        $order->setRelation('customer', null);

        $this->actingAs($user);

        $html = view('printing.show', [
            'order' => $order,
            'statusLabels' => ['selesai' => 'Selesai'],
            'paymentStatusLabels' => ['lunas' => 'Lunas'],
            'deliveryStatusLabels' => ['menunggu_pengambilan' => 'Menunggu Pengambilan'],
            'whatsappNotifications' => [
                'phone' => null,
                'items' => [],
            ],
        ])->render();

        $this->assertStringContainsString('Update Alur Order', $html);
        $this->assertStringContainsString('Tandai Sudah Diambil', $html);
    }
}
