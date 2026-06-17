<?php

namespace Tests\Feature;

use App\Models\ContributorPricelist;
use App\Models\Role;
use App\Models\User;
use App\Services\NotificationCenterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationCenterPricelistGatewayTest extends TestCase
{
    use RefreshDatabase;

    public function test_summary_shows_recent_pricelist_gateway_price_changes(): void
    {
        $user = User::factory()->create();
        $adminRole = Role::create([
            'name' => 'Admin',
            'slug' => 'admin',
            'description' => 'Admin',
        ]);
        $user->roles()->attach($adminRole);

        ContributorPricelist::create([
            'importer_name' => 'Supplier A',
            'product_name' => 'Produk Naik',
            'unit' => 'UP',
            'price' => 125000,
        ]);
        ContributorPricelist::create([
            'importer_name' => 'Supplier B',
            'product_name' => 'Produk Turun',
            'unit' => 'DOWN',
            'price' => 95000,
        ]);

        $this->actingAs($user);

        $summary = app(NotificationCenterService::class)->summary();
        $item = collect($summary['items'])->first(fn (array $item) => str_starts_with($item['type'], 'pricelist_gateway_updates_'));

        $this->assertNotNull($item);
        $this->assertSame('Update Pricelist Gateway', $item['title']);
        $this->assertStringContainsString('1 harga naik', $item['message']);
        $this->assertStringContainsString('1 harga turun', $item['message']);
        $this->assertSame(2, $item['count']);
    }
}
