<?php

namespace Tests\Unit;

use App\Models\Setting;
use App\Tenancy\Models\SubscriptionPlan;
use App\Tenancy\Models\Tenant;
use App\Tenancy\Models\TenantRegistration;
use App\Tenancy\Models\TenantSubscriptionPayment;
use App\Tenancy\Services\MidtransPaymentService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MidtransPaymentServiceTest extends TestCase
{
    public function test_snap_retries_connections_while_preserving_operation_identity(): void
    {
        $service = $this->sandboxService();
        Http::fake([
            '*' => Http::sequence()
                ->pushFailedConnection('first connection failed')
                ->pushFailedConnection('second connection failed')
                ->push(['token' => 'recovered-token'], 200),
        ]);
        $registration = $this->registration();

        $transaction = $service->createTransaction($registration);

        $this->assertSame('recovered-token', $transaction['token']);
        $this->assertCount(3, Http::recorded());
        $orderIds = [];
        $idempotencyKeys = [];
        foreach (Http::recorded() as [$request]) {
            $orderIds[] = data_get($request->data(), 'transaction_details.order_id');
            $idempotencyKeys[] = $request->header('Idempotency-Key')[0] ?? null;
        }
        $this->assertCount(1, array_unique($orderIds));
        $this->assertCount(1, array_unique($idempotencyKeys));
        $this->assertLessThanOrEqual(46, strlen($idempotencyKeys[0]));

        Http::fake(['*' => Http::response(['token' => 'same-operation'], 200)]);
        $secondCall = $service->createTransaction($registration);
        $this->assertSame($transaction['order_id'], $secondCall['order_id']);
    }

    public function test_snap_throws_after_five_connection_attempts(): void
    {
        $service = $this->sandboxService();
        $sequence = Http::sequence();
        foreach (range(1, 5) as $attempt) {
            $sequence->pushFailedConnection("connection {$attempt} failed");
        }
        Http::fake(['*' => $sequence]);

        try {
            $service->createTransaction($this->registration());
            $this->fail('A ConnectionException should be thrown.');
        } catch (ConnectionException) {
            $this->assertCount(5, Http::recorded());
        }
    }

    /** @dataProvider nonRetryableResponseStatuses */
    public function test_snap_does_not_retry_http_responses(int $status): void
    {
        Http::fake(['*' => Http::response(['error' => 'rejected'], $status)]);

        try {
            $this->sandboxService()->createTransaction($this->registration());
            $this->fail('A RequestException should be thrown.');
        } catch (RequestException) {
            $this->assertCount(1, Http::recorded());
        }
    }

    public static function nonRetryableResponseStatuses(): array
    {
        return [[401], [400], [422]];
    }

    public function test_get_status_has_no_idempotency_header(): void
    {
        Http::fake(['*' => Http::response(['transaction_status' => 'pending'])]);
        $this->sandboxService()->fetchTransactionStatus('ORDER-123');

        Http::assertSent(fn (Request $request) => ! $request->hasHeader('Idempotency-Key'));
    }

    public function test_create_transaction_uses_snap_app_base_url_on_production(): void
    {
        $service = new class extends MidtransPaymentService
        {
            protected function setting(string $key, mixed $default = null): mixed
            {
                return match ($key) {
                    Setting::MIDTRANS_IS_PRODUCTION => true,
                    Setting::MIDTRANS_SERVER_KEY => 'server-key',
                    default => $default,
                };
            }
        };

        Http::fake([
            'https://app.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token',
                'redirect_url' => 'https://app.midtrans.com/snap/v2/vtweb/redirect/123',
            ], 200),
        ]);

        $registration = new TenantRegistration([
            'id' => 1,
            'name' => 'Tenant Demo',
            'admin_name' => 'Admin Demo',
            'email' => 'demo@example.com',
            'phone' => '08123456789',
            'plan_id' => 1,
            'payment_amount' => 150000,
        ]);

        $service->createTransaction($registration);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://app.midtrans.com/snap/v1/transactions'
                && data_get($request->data(), 'callbacks.finish') === route('tenant-registrations.payment-finish');
        });
    }

    public function test_create_transaction_uses_configured_finish_redirect_url(): void
    {
        $service = new class extends MidtransPaymentService
        {
            protected function setting(string $key, mixed $default = null): mixed
            {
                return match ($key) {
                    Setting::MIDTRANS_IS_PRODUCTION => false,
                    Setting::MIDTRANS_SERVER_KEY => 'server-key',
                    Setting::MIDTRANS_FINISH_REDIRECT_URL => 'https://example.test/custom-finish',
                    default => $default,
                };
            }
        };

        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/redirect/123',
            ], 200),
        ]);

        $registration = new TenantRegistration([
            'id' => 1,
            'name' => 'Tenant Demo',
            'admin_name' => 'Admin Demo',
            'email' => 'demo@example.com',
            'phone' => '08123456789',
            'plan_id' => 1,
            'payment_amount' => 150000,
        ]);

        $service->createTransaction($registration);

        Http::assertSent(fn ($request) => data_get($request->data(), 'callbacks.finish') === 'https://example.test/custom-finish');
    }

    public function test_fetch_transaction_status_uses_api_base_url_on_production(): void
    {
        $service = new class extends MidtransPaymentService
        {
            protected function setting(string $key, mixed $default = null): mixed
            {
                return match ($key) {
                    Setting::MIDTRANS_IS_PRODUCTION => true,
                    Setting::MIDTRANS_SERVER_KEY => 'server-key',
                    default => $default,
                };
            }
        };

        Http::fake([
            'https://api.midtrans.com/v2/ORDER-123/status' => Http::response([
                'transaction_status' => 'pending',
            ], 200),
        ]);

        $service->fetchTransactionStatus('ORDER-123');

        Http::assertSent(fn ($request) => $request->url() === 'https://api.midtrans.com/v2/ORDER-123/status');
    }

    public function test_create_transaction_limits_midtrans_fields_to_avoid_validation_error(): void
    {
        $service = new class extends MidtransPaymentService
        {
            protected function setting(string $key, mixed $default = null): mixed
            {
                return match ($key) {
                    Setting::MIDTRANS_IS_PRODUCTION => false,
                    Setting::MIDTRANS_SERVER_KEY => 'server-key',
                    default => $default,
                };
            }
        };

        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/redirect/123',
            ], 200),
        ]);

        $registration = new TenantRegistration([
            'id' => 1,
            'name' => str_repeat('Nama Tenant Sangat Panjang ', 4),
            'admin_name' => str_repeat('Nama Admin Sangat Panjang ', 4),
            'email' => 'demo@example.com',
            'phone' => '08123456789',
            'plan_id' => 1,
            'payment_amount' => 150000,
        ]);

        $service->createTransaction($registration);

        Http::assertSent(function ($request) {
            $itemName = data_get($request->data(), 'item_details.0.name');
            $firstName = data_get($request->data(), 'customer_details.first_name');

            return is_string($itemName)
                && is_string($firstName)
                && strlen($itemName) <= 50
                && strlen($firstName) <= 50;
        });
    }

    public function test_create_transaction_builds_redirect_url_when_missing_from_response(): void
    {
        $service = new class extends MidtransPaymentService
        {
            protected function setting(string $key, mixed $default = null): mixed
            {
                return match ($key) {
                    Setting::MIDTRANS_IS_PRODUCTION => false,
                    Setting::MIDTRANS_SERVER_KEY => 'server-key',
                    default => $default,
                };
            }
        };

        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'token-abc-123',
            ], 200),
        ]);

        $registration = new TenantRegistration([
            'id' => 1,
            'name' => 'Tenant Demo',
            'admin_name' => 'Admin Demo',
            'email' => 'demo@example.com',
            'phone' => '08123456789',
            'plan_id' => 1,
            'payment_amount' => 150000,
        ]);

        $transaction = $service->createTransaction($registration);

        $this->assertSame('https://app.sandbox.midtrans.com/snap/v2/vtweb/token-abc-123', $transaction['redirect_url']);
    }

    public function test_create_subscription_renewal_transaction_sets_local_snap_expiry(): void
    {
        $service = new class extends MidtransPaymentService
        {
            protected function setting(string $key, mixed $default = null): mixed
            {
                return match ($key) {
                    Setting::MIDTRANS_IS_PRODUCTION => false,
                    Setting::MIDTRANS_SERVER_KEY => 'server-key',
                    default => $default,
                };
            }
        };

        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'renewal-token',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/renewal-token',
            ], 200),
        ]);

        $tenant = new Tenant(['name' => 'Tenant Demo']);
        $plan = (new SubscriptionPlan(['name' => 'Bulanan']))->forceFill(['id' => 7]);

        $service->createSubscriptionRenewalTransaction(
            tenant: $tenant,
            plan: $plan,
            grossAmount: 150000,
            orderId: 'TENANT-RENEW-1-ABC12345',
            customerEmail: 'demo@example.com',
            customerPhone: '08123456789',
        );

        Http::assertSent(function ($request) {
            return $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
                && data_get($request->data(), 'expiry.unit') === 'hour'
                && data_get($request->data(), 'expiry.duration') === TenantSubscriptionPayment::RENEWAL_LINK_LIFETIME_HOURS
                && filled(data_get($request->data(), 'expiry.start_time'));
        });
    }

    private function sandboxService(): MidtransPaymentService
    {
        return new class extends MidtransPaymentService
        {
            protected function setting(string $key, mixed $default = null): mixed
            {
                return match ($key) {
                    Setting::MIDTRANS_IS_PRODUCTION => false,
                    Setting::MIDTRANS_SERVER_KEY => 'test-secret-server-key',
                    default => $default,
                };
            }
        };
    }

    private function registration(): TenantRegistration
    {
        return new TenantRegistration([
            'id' => 123,
            'name' => 'Tenant Demo',
            'email' => 'demo@example.test',
            'phone' => '0800000000',
            'plan_id' => 1,
            'payment_amount' => 150000,
        ]);
    }
}
