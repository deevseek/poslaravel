<?php

namespace Tests\Unit;

use App\Models\Setting;
use App\Tenancy\Models\SubscriptionPlan;
use App\Tenancy\Models\Tenant;
use App\Tenancy\Models\TenantRegistration;
use App\Tenancy\Models\TenantSubscriptionPayment;
use App\Tenancy\Services\MidtransPaymentService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MidtransPaymentServiceTest extends TestCase
{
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
}
