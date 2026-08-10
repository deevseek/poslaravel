<?php

namespace Tests\Unit;

use App\Models\ShippingDepositOrder;
use App\Services\Shipping\ShippingDepositService;
use App\Services\Shipping\ShippingWalletService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class ShippingDepositMidtransReliabilityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Config::set('tenancy.central_connection', 'sqlite');
        Config::set('services.midtrans.server_key', 'shipping-test-secret');
        Config::set('services.midtrans.is_production', false);

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
        });
        Schema::create('shipping_deposit_orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->string('order_no')->unique();
            $table->decimal('amount', 15, 2);
            $table->string('status')->default('pending');
            $table->string('midtrans_order_id')->nullable()->unique();
            $table->string('snap_token')->nullable();
            $table->text('snap_redirect_url')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('shipping_deposit_orders');
        Schema::dropIfExists('settings');
        parent::tearDown();
    }

    public function test_create_can_be_retried_with_the_same_identity_after_connection_failure(): void
    {
        $order = ShippingDepositOrder::create([
            'order_no' => 'SDP-RETRY-1',
            'amount' => 10000,
            'status' => 'pending',
        ]);
        $service = new ShippingDepositService(Mockery::mock(ShippingWalletService::class));
        $failures = Http::sequence();
        foreach (range(1, 5) as $attempt) {
            $failures->pushFailedConnection("failure {$attempt}");
        }
        Http::fake(['*' => $failures]);

        try {
            $service->createMidtransSnap($order);
            $this->fail('Expected the connection attempts to be exhausted.');
        } catch (ConnectionException) {
            $order->refresh();
            $allocatedOrderId = $order->midtrans_order_id;
            $firstKey = Http::recorded()[0][0]->header('Idempotency-Key')[0];
            $this->assertNotEmpty($allocatedOrderId);
            $this->assertBlank($order->snap_token);
            $this->assertBlank($order->snap_redirect_url);
            $this->assertFalse($order->hasSnapTransaction());
        }

        Http::fake(['*' => Http::response(['token' => 'shipping-token', 'redirect_url' => 'https://example.test/pay'])]);
        $retried = $service->createMidtransSnap($order->fresh());
        $recorded = Http::recorded();
        $request = $recorded[array_key_last($recorded)][0];

        $this->assertSame($allocatedOrderId, $retried->midtrans_order_id);
        $this->assertSame($allocatedOrderId, data_get($request->data(), 'transaction_details.order_id'));
        $this->assertSame($firstKey, $request->header('Idempotency-Key')[0]);
        $this->assertTrue($retried->hasSnapTransaction());
    }

    public function test_existing_snap_token_or_redirect_marks_transaction_as_created(): void
    {
        $this->assertTrue((new ShippingDepositOrder(['snap_token' => 'token']))->hasSnapTransaction());
        $this->assertTrue((new ShippingDepositOrder(['snap_redirect_url' => 'https://example.test/pay']))->hasSnapTransaction());
        $this->assertFalse((new ShippingDepositOrder(['midtrans_order_id' => 'SHIPDEP-1-ABC']))->hasSnapTransaction());
    }
}
