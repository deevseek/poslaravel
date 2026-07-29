<?php

namespace Tests\Unit;

use App\Models\Shipment;
use App\Models\ShippingWalletTransaction;
use App\Models\Transaction;
use App\Services\Jnt\JntClient;
use App\Services\Jnt\JntShipmentService;
use App\Services\Shipping\ShippingWalletService;
use App\Tenancy\Models\Tenant;
use App\Tenancy\Support\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class JntStatusMappingTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_code_200_maps_to_delivered(): void
    {
        $this->assertSame(Shipment::STATUS_DELIVERED, app(JntShipmentService::class)->mapJntStatus('200', null));
    }


    public function test_pickup_order_uses_service_type_one_and_waits_for_pickup_without_wallet_capture(): void
    {
        $transaction = Transaction::create([
            'invoice_number' => 'INV-TEST-002',
            'subtotal' => 100000,
            'discount' => 0,
            'total' => 100000,
            'payment_method' => 'cash',
            'paid_amount' => 100000,
            'change_amount' => 0,
        ]);
        $shipment = Shipment::create([
            'transaction_id' => $transaction->id,
            'provider' => 'jnt',
            'provider_order_id' => 'ORDER-002',
            'status' => Shipment::STATUS_PENDING_BILLING,
            'internal_status' => Shipment::STATUS_PENDING_BILLING,
            'shipping_cost' => 12000,
            'weight_kg' => 1,
            'qty' => 1,
            'goods_value' => 100000,
            'goods_desc' => 'Barang POS',
            'item_name' => 'Barang POS',
            'insurance' => 0,
            'cod' => 0,
            'shipper_name' => 'Toko',
            'shipper_contact' => 'Toko',
            'shipper_phone' => '+6281234567890',
            'shipper_address' => 'Alamat toko',
            'origin_code' => 'JKT',
            'send_site_code' => 'JKT',
            'receiver_name' => 'Pembeli',
            'receiver_phone' => '+6281234567891',
            'receiver_address' => 'Alamat pembeli',
            'receiver_zip' => '12345',
            'destination_code' => 'BDO',
            'receiver_area' => 'BDO001',
            'dest_area_code' => 'BDO001',
            'service_type' => 9,
            'send_start_time' => '2026-08-01 09:00:00',
            'send_end_time' => '2026-08-01 17:00:00',
            'wallet_status' => 'not_reserved',
        ]);

        $client = Mockery::mock(JntClient::class);
        $client->shouldReceive('platformSetting')->andReturn('dummy');
        $client->shouldReceive('sanitizeText')->andReturnUsing(fn (string $value, int $maxLength): string => mb_substr($value, 0, $maxLength));
        $client->shouldReceive('createOrder')->once()->with(Mockery::on(function (array $payload): bool {
            $this->assertSame('1', $payload['servicetype']);
            $this->assertSame('2026-08-01 09:00:00', $payload['sendstarttime']);
            $this->assertSame('2026-08-01 17:00:00', $payload['sendendtime']);

            return true;
        }))->andReturn([
            'detail' => [[
                'awb_no' => 'AWB002',
                'orderid' => 'ORDER-002',
            ]],
        ]);

        $wallets = Mockery::mock(ShippingWalletService::class);
        $wallets->shouldNotReceive('reserveForShipment');
        $wallets->shouldNotReceive('captureReservedShipment');

        $tenantManager = Mockery::mock(TenantManager::class);
        $tenantManager->shouldReceive('current')->never();

        $result = (new JntShipmentService($client, $wallets, $tenantManager))->createBilling($shipment);

        $this->assertSame(Shipment::STATUS_WAITING_PICKUP, $result->status);
        $this->assertSame(1, $result->service_type);
        $this->assertSame('awaiting_transit', $result->wallet_status);
        $this->assertNull($result->wallet_reserve_transaction_id);
        $this->assertNull($result->wallet_capture_transaction_id);
    }

    public function test_existing_awb_does_not_send_order_api_again(): void
    {
        $shipment = new Shipment([
            'awb_no' => 'AWB-EXISTING',
            'status' => Shipment::STATUS_WAITING_PICKUP,
        ]);

        $client = Mockery::mock(JntClient::class);
        $client->shouldNotReceive('createOrder');

        $result = (new JntShipmentService($client))->createBilling($shipment);

        $this->assertSame($shipment, $result);
        $this->assertSame('AWB-EXISTING', $result->awb_no);
    }

    public function test_in_transit_tracking_captures_shipping_wallet_deposit(): void
    {
        $transaction = Transaction::create([
            'invoice_number' => 'INV-TEST-001',
            'subtotal' => 100000,
            'discount' => 0,
            'total' => 100000,
            'payment_method' => 'cash',
            'paid_amount' => 100000,
            'change_amount' => 0,
        ]);
        $shipment = Shipment::create([
            'transaction_id' => $transaction->id,
            'provider' => 'jnt',
            'provider_order_id' => 'ORDER-001',
            'awb_no' => 'AWB001',
            'status' => Shipment::STATUS_BILLING_CREATED,
            'internal_status' => Shipment::STATUS_BILLING_CREATED,
            'shipping_cost' => 12000,
            'wallet_status' => 'awaiting_transit',
        ]);

        $client = Mockery::mock(JntClient::class);
        $client->shouldReceive('track')->once()->with('AWB001')->andReturn([
            'status_code' => '100',
            'detail' => 'Paket sedang in transit',
        ]);

        $tenant = new Tenant(['name' => 'Demo Tenant']);
        $tenant->id = 1;

        $wallets = Mockery::mock(ShippingWalletService::class);
        $wallets->shouldReceive('captureReservedShipment')
            ->once()
            ->with($tenant, Mockery::on(fn (Shipment $capturedShipment): bool => $capturedShipment->is($shipment)))
            ->andReturn(new ShippingWalletTransaction());

        $tenantManager = Mockery::mock(TenantManager::class);
        $tenantManager->shouldReceive('current')->once()->andReturn($tenant);

        $result = (new JntShipmentService($client, $wallets, $tenantManager))->syncTracking($shipment);

        $this->assertSame(Shipment::STATUS_IN_TRANSIT, $result->status);
    }

    public function test_tracking_response_arrays_are_normalized_before_status_mapping(): void
    {
        $service = app(JntShipmentService::class);
        $method = new \ReflectionMethod($service, 'trackingString');
        $method->setAccessible(true);

        $this->assertSame('200', $method->invoke($service, ['status_code' => ['code' => '200']]));
        $this->assertSame('Package delivered', $method->invoke($service, [['scanstatus' => 'Package delivered']]));
    }
}
