<?php

namespace App\Tenancy\Services;

use App\Models\Setting;
use App\Services\MidtransRequestFactory;
use App\Tenancy\Models\SubscriptionPlan;
use App\Tenancy\Models\Tenant;
use App\Tenancy\Models\TenantRegistration;
use App\Tenancy\Models\TenantSubscriptionPayment;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Str;

class MidtransPaymentService
{
    public function isEnabled(): bool
    {
        return filter_var($this->setting(Setting::MIDTRANS_ENABLED, config('services.midtrans.enabled')), FILTER_VALIDATE_BOOL)
            && filled($this->setting(Setting::MIDTRANS_SERVER_KEY, config('services.midtrans.server_key')))
            && filled($this->setting(Setting::MIDTRANS_MERCHANT_ID, config('services.midtrans.merchant_id')));
    }

    public function createTransaction(TenantRegistration $registration): array
    {
        $orderId = $this->stableRegistrationOrderId($registration);
        $displayName = $this->resolveDisplayName($registration);

        $payload = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => (int) round((float) $registration->payment_amount),
            ],
            'customer_details' => [
                'first_name' => $displayName,
                'email' => $registration->email,
                'phone' => $registration->phone,
            ],
            'item_details' => [[
                'id' => (string) $registration->plan_id,
                'name' => $this->resolveItemName($registration),
                'price' => (int) round((float) $registration->payment_amount),
                'quantity' => 1,
            ]],
        ];

        if ($finishRedirectUrl = $this->finishRedirectUrl()) {
            $payload['callbacks'] = [
                'finish' => $finishRedirectUrl,
            ];
        }

        $response = $this->snapRequest('create_registration_transaction', $orderId)
            ->withHeader('Idempotency-Key', MidtransRequestFactory::idempotencyKey($orderId))
            ->post('/snap/v1/transactions', $payload)
            ->throw()
            ->json();

        $token = $response['token'] ?? null;
        $redirectUrl = $response['redirect_url'] ?? null;

        if (! filled($redirectUrl) && filled($token)) {
            $redirectUrl = $this->buildRedirectUrlFromToken($token);
        }

        return [
            'order_id' => $orderId,
            'token' => $token,
            'redirect_url' => $redirectUrl,
            'payload' => $response,
        ];
    }

    public function createSubscriptionRenewalTransaction(
        Tenant $tenant,
        SubscriptionPlan $plan,
        int $grossAmount,
        string $orderId,
        ?string $customerEmail = null,
        ?string $customerPhone = null,
    ): array {
        $payload = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $grossAmount,
            ],
            'customer_details' => [
                'first_name' => trim(Str::limit($tenant->name ?: 'Tenant', 50, '')),
                'email' => $customerEmail,
                'phone' => $customerPhone,
            ],
            'item_details' => [[
                'id' => 'plan-'.$plan->id,
                'name' => trim(Str::limit('Perpanjangan - '.$plan->name, 50, '')),
                'price' => $grossAmount,
                'quantity' => 1,
            ]],
            'expiry' => [
                'start_time' => now(config('app.timezone', 'UTC'))->format('Y-m-d H:i:s O'),
                'unit' => 'hour',
                'duration' => TenantSubscriptionPayment::RENEWAL_LINK_LIFETIME_HOURS,
            ],
        ];

        if ($finishRedirectUrl = $this->finishRedirectUrl()) {
            $payload['callbacks'] = [
                'finish' => $finishRedirectUrl,
            ];
        }

        $response = $this->snapRequest('create_subscription_renewal', $orderId)
            ->withHeader('Idempotency-Key', MidtransRequestFactory::idempotencyKey($orderId))
            ->post('/snap/v1/transactions', $payload)
            ->throw()
            ->json();

        $token = $response['token'] ?? null;
        $redirectUrl = $response['redirect_url'] ?? null;

        if (! filled($redirectUrl) && filled($token)) {
            $redirectUrl = $this->buildRedirectUrlFromToken($token);
        }

        return [
            'order_id' => $orderId,
            'token' => $token,
            'redirect_url' => $redirectUrl,
            'payload' => $response,
        ];
    }

    public function createQrisRenewalTransaction(
        Tenant $tenant,
        SubscriptionPlan $plan,
        int $grossAmount,
        string $orderId,
        ?string $customerEmail = null,
        ?string $customerPhone = null,
    ): array {
        $payload = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $grossAmount,
            ],
            'payment_type' => 'qris',
            'qris' => [
                'acquirer' => 'gopay',
            ],
            'customer_details' => [
                'first_name' => trim(Str::limit($tenant->name ?: 'Tenant', 50, '')),
                'email' => $customerEmail,
                'phone' => $customerPhone,
            ],
        ];

        $response = $this->apiRequest('create_qris_renewal', $orderId)
            ->withHeaders([
                'Idempotency-Key' => MidtransRequestFactory::idempotencyKey($orderId),
                'Content-Type' => 'application/json',
            ])
            ->post('/v2/charge');

        $httpStatus = $response->status();
        $body = $response->json() ?? [];
        $statusCode = (string) ($body['status_code'] ?? '');
        $gatewayMessage = $body['status_message']
            ?? $body['message']
            ?? null;

        if ($httpStatus >= 400) {
            throw new \RuntimeException(sprintf(
                'HTTP %d: %s',
                $httpStatus,
                $gatewayMessage ?? 'Gateway menolak transaksi QRIS.',
            ));
        }

        if ($statusCode !== '' && $statusCode !== '201') {
            throw new \RuntimeException(sprintf(
                'QRIS tidak diterbitkan: status_code %s. %s',
                $statusCode,
                $gatewayMessage ?? 'Pastikan kanal QRIS Core API aktif pada akun merchant.',
            ));
        }

        if ($statusCode === '' && ! in_array($httpStatus, [200, 201], true)) {
            throw new \RuntimeException(sprintf(
                'QRIS tidak diterbitkan: HTTP %d. %s',
                $httpStatus,
                $gatewayMessage ?? 'Respons QRIS tidak valid.',
            ));
        }

        $qrString = trim((string) ($body['qr_string'] ?? ''));
        $qrImageUrl = $this->extractQrImageUrl($body);
        $expiresAt = $response['expired_at']
            ?? $response['qr_expires_at']
            ?? now()->addHours(24);

        $hasTransaction = ! blank($response['transaction_id'] ?? null)
            || ! blank($response['id'] ?? null)
            || ! blank($response['transaction_status'] ?? null)
            || ! blank($response['status_code'] ?? null);

        if ($qrString === '' && $qrImageUrl === '') {
            throw new \RuntimeException(
                'Gateway mengembalikan transaksi tanpa qr_string atau qr_image_url.',
            );
        }

        return [
            'order_id' => $orderId,
            'qr_string' => $qrString,
            'qr_image_url' => $qrImageUrl,
            'qr_expires_at' => $expiresAt,
            'qr_status' => $response['qr_status'] ?? null,
            'payment_type' => $response['payment_type'] ?? 'qris',
            'transaction_status' => $response['transaction_status'] ?? 'pending',
            'transaction_id' => $response['transaction_id'] ?? null,
            'payload' => $response,
        ];
    }

    protected function extractQrImageUrl(array $response): string
    {
        $direct = trim((string) (
            $response['qr_image_url']
            ?? $response['qr_url']
            ?? $response['image_url']
            ?? ''
        ));
        if ($direct !== '') return $direct;

        $actions = $response['actions'] ?? [];
        if (! is_array($actions)) return '';

        $fallback = '';
        foreach ($actions as $action) {
            if (! is_array($action)) continue;
            $url = trim((string) ($action['url'] ?? ''));
            if ($url === '') continue;
            $name = strtolower((string) ($action['name'] ?? ''));
            if (str_contains($name, 'generate-qr-code-v2')) {
                return $url;
            }
            $fallback ??= $url;
        }

        return $fallback;
    }

    public function fetchTransactionStatus(string $orderId): array
    {
        return $this->apiRequest('fetch_transaction_status', $orderId)
            ->get("/v2/{$orderId}/status")
            ->throw()
            ->json();
    }

    public function verifyNotificationSignature(array $payload): bool
    {
        $signature = $payload['signature_key'] ?? null;
        $orderId = $payload['order_id'] ?? null;
        $statusCode = $payload['status_code'] ?? null;
        $grossAmount = $payload['gross_amount'] ?? null;

        if (! $signature || ! $orderId || ! $statusCode || ! $grossAmount) {
            return false;
        }

        $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$this->setting(Setting::MIDTRANS_SERVER_KEY, config('services.midtrans.server_key')));

        return hash_equals($expected, $signature);
    }

    public function isPaidStatus(?string $transactionStatus, ?string $fraudStatus = null): bool
    {
        $status = Str::lower((string) $transactionStatus);
        $fraud = Str::lower((string) $fraudStatus);

        if ($status === 'settlement') {
            return true;
        }

        return $status === 'capture' && in_array($fraud, ['', 'accept'], true);
    }

    protected function generateOrderId(TenantRegistration $registration): string
    {
        return 'TENANT-'.$registration->id.'-'.strtoupper(Str::random(8));
    }

    protected function stableRegistrationOrderId(TenantRegistration $registration): string
    {
        if (filled($registration->midtrans_order_id)) {
            return (string) $registration->midtrans_order_id;
        }

        $candidate = $this->generateOrderId($registration);
        if (! $registration->exists) {
            $registration->midtrans_order_id = $candidate;

            return $candidate;
        }

        $registration->newQuery()
            ->whereKey($registration->getKey())
            ->whereNull('midtrans_order_id')
            ->update(['midtrans_order_id' => $candidate]);
        $registration->refresh();

        return (string) $registration->midtrans_order_id;
    }

    protected function snapRequest(string $operation, ?string $orderId = null): PendingRequest
    {
        $baseUrl = filter_var($this->setting(Setting::MIDTRANS_IS_PRODUCTION, config('services.midtrans.is_production')), FILTER_VALIDATE_BOOL)
            ? 'https://app.midtrans.com'
            : 'https://app.sandbox.midtrans.com';

        return $this->requestWithBaseUrl($baseUrl, $operation, $orderId);
    }

    protected function apiRequest(string $operation, ?string $orderId = null): PendingRequest
    {
        $baseUrl = filter_var($this->setting(Setting::MIDTRANS_IS_PRODUCTION, config('services.midtrans.is_production')), FILTER_VALIDATE_BOOL)
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';

        return $this->requestWithBaseUrl($baseUrl, $operation, $orderId);
    }

    protected function requestWithBaseUrl(string $baseUrl, string $operation, ?string $orderId = null): PendingRequest
    {
        return MidtransRequestFactory::make(
            $baseUrl,
            (string) $this->setting(Setting::MIDTRANS_SERVER_KEY, config('services.midtrans.server_key')),
            $operation,
            $orderId,
        );
    }

    protected function setting(string $key, mixed $default = null): mixed
    {
        return Setting::getValue($key, $default);
    }

    protected function finishRedirectUrl(): ?string
    {
        $configuredUrl = $this->setting(Setting::MIDTRANS_FINISH_REDIRECT_URL, config('services.midtrans.finish_redirect_url'));

        if (filled($configuredUrl)) {
            return (string) $configuredUrl;
        }

        return route('tenant-registrations.payment-finish');
    }

    protected function resolveDisplayName(TenantRegistration $registration): string
    {
        $name = $registration->admin_name ?: $registration->name;

        if (! filled($name)) {
            return 'Tenant';
        }

        return trim(Str::limit($name, 50, ''));
    }

    protected function resolveItemName(TenantRegistration $registration): string
    {
        $planName = trim((string) ($registration->plan?->name ?: 'Paket Tenant'));

        return trim(Str::limit('Langganan - '.$planName, 50, ''));
    }

    protected function buildRedirectUrlFromToken(string $token): string
    {
        $baseUrl = filter_var($this->setting(Setting::MIDTRANS_IS_PRODUCTION, config('services.midtrans.is_production')), FILTER_VALIDATE_BOOL)
            ? 'https://app.midtrans.com'
            : 'https://app.sandbox.midtrans.com';

        return rtrim($baseUrl, '/').'/snap/v2/vtweb/'.$token;
    }
}
