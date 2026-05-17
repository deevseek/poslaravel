<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhotobookApiRouteAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_catalog_endpoints_are_accessible_without_customer_token(): void
    {
        $this->getJson('/api/v1/photobook/products')->assertStatus(200);
        $this->getJson('/api/v1/photobook/designs')->assertStatus(200);
    }

    public function test_customer_protected_endpoints_require_customer_token(): void
    {
        $this->getJson('/api/v1/photobook/orders')->assertStatus(401);
        $this->postJson('/api/v1/photobook/payment/create', [
            'order_number' => 'PB-20260517-0001',
        ])->assertStatus(401);
    }

    public function test_midtrans_and_jnt_webhooks_are_exposed_publicly(): void
    {
        $this->postJson('/api/v1/photobook/webhook/midtrans/photobook', [])->assertStatus(422);
        $this->postJson('/api/v1/photobook/webhook/jnt', [])->assertStatus(422);
    }
}
