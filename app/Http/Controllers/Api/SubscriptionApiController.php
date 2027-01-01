<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Tenancy\Services\MidtransPaymentService;
use App\Tenancy\Models\Subscription;
use App\Tenancy\Models\Tenant;
use App\Tenancy\Models\TenantSubscriptionPayment;
use App\Support\SubscriptionStatus;
use App\Tenancy\Models\SubscriptionPlan;
use App\Services\TenantSubscriptionMidtransWebhookService;
use App\Tenancy\Support\TenantManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SubscriptionApiController extends Controller
{
    public function __construct(
        private MidtransPaymentService $midtrans,
        private TenantSubscriptionMidtransWebhookService $webhookService,
    )
    {
    }

    public function index(): JsonResponse
    {
        $tenant = app(TenantManager::class)->current();
        if (! $tenant) {
            return response()->json(['message' => 'Tenant tidak ditemukan.'], 404);
        }

        $status = SubscriptionStatus::array($tenant);

        return response()->json([
            'data' => [
                'tenant_id' => $tenant->id,
                'tenant_name' => $tenant->name,
                'status' => $status['status'],
                'plan' => $status['plan'],
                'start_date' => $status['start_date'],
                'end_date' => $status['end_date'],
                'days_remaining' => $status['days_remaining'],
                'is_expired' => $status['is_expired'],
                'auto_renew' => $status['auto_renew'],
                'can_renew' => $status['can_renew'],
                'renewal_link_lifetime_hours' => TenantSubscriptionPayment::RENEWAL_LINK_LIFETIME_HOURS,
                'plans' => $this->plans(),
            ],
        ]);
    }

    private function plans(): array
    {
        return SubscriptionPlan::query()
            ->orderBy('price')
            ->get()
            ->map(fn (SubscriptionPlan $plan) => [
                'id' => $plan->id,
                'code' => $plan->code,
                'name' => $plan->name,
                'billing_cycle' => $plan->billing_cycle,
                'price' => (float) $plan->price,
                'discounted_price' => (float) $plan->discounted_price,
                'features' => $plan->features ?? [],
            ])
            ->values()
            ->all();
    }

    public function renewQris(Request $request): JsonResponse
    {
        $tenant = app(TenantManager::class)->current();
        if (! $tenant) {
            return response()->json(['message' => 'Tenant tidak ditemukan.'], 404);
        }

        if (! $this->midtrans->isEnabled()) {
            return response()->json([
                'message' => 'Pembayaran Midtrans belum tersedia.',
            ], 422);
        }

        $planId = $request->integer('plan_id');
        $plan = $planId > 0 ? SubscriptionPlan::find($planId) : $tenant->plan;
        if (! $plan) {
            return response()->json(['message' => 'Paket langganan tidak ditemukan.'], 422);
        }

        $idempotencyKey = $request->header('Idempotency-Key');
        if (filled($idempotencyKey)) {
            $existing = TenantSubscriptionPayment::query()
                ->where('tenant_id', $tenant->id)
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing) {
                return response()->json([
                    'data' => $this->paymentPayload($existing),
                    'message' => 'Transaksi perpanjangan QRIS sudah dibuat.',
                ]);
            }
        }

        $pending = TenantSubscriptionPayment::query()
            ->where('tenant_id', $tenant->id)
            ->where('payment_type', 'qris')
            ->where('status', 'pending')
            ->where(function ($query) {
                $query->whereNull('qr_expires_at')->orWhere('qr_expires_at', '>', now());
            })
            ->latest('id')
            ->first();

        if ($pending) {
            return response()->json([
                'data' => $this->paymentPayload($pending),
                'message' => 'Transaksi QRIS masih bersifat pending.',
            ]);
        }

        $amount = (int) round((float) $plan->discounted_price);
        $orderId = $this->generateOrderId($tenant->id, 'SUB-QRIS');

        $payment = TenantSubscriptionPayment::create([
            'tenant_id' => $tenant->id,
            'subscription_id' => $tenant->latestSubscription()->first()?->id,
            'plan_id' => $plan->id,
            'order_id' => $orderId,
            'amount' => $amount,
            'status' => 'pending',
            'payment_type' => 'qris',
            'idempotency_key' => filled($idempotencyKey) ? $idempotencyKey : null,
        ]);

        try {
            $transaction = $this->midtrans->createQrisRenewalTransaction(
                tenant: $tenant,
                plan: $plan,
                grossAmount: $amount,
                orderId: $orderId,
                customerEmail: auth()->user()?->email,
            );
        } catch (\Throwable $e) {
            $payment->update([
                'status' => 'failed',
                'transaction_status' => 'error',
                'checked_at' => now(),
                'payment_payload' => [
                    'error' => $e->getMessage(),
                    'exception' => $e::class,
                ],
            ]);

            return response()->json([
                'message' => 'Gagal membuat transaksi QRIS. '.$e->getMessage(),
                'gateway' => ['code' => 'QRIS_CREATE_FAILED', 'message' => $e->getMessage()],
            ], 502);
        }

        $payment->update([
            'qr_string' => $transaction['qr_string'],
            'qr_image_url' => $transaction['qr_image_url'] ?? null,
            'qr_expires_at' => $transaction['qr_expires_at'],
            'transaction_status' => $transaction['transaction_status'] ?? 'pending',
            'transaction_id' => $transaction['transaction_id'] ?? null,
            'payment_payload' => $transaction['payload'],
            'checked_at' => now(),
        ]);

        return response()->json([
            'data' => $this->paymentPayload($payment->fresh()),
            'message' => 'Transaksi QRIS berhasil dibuat.',
        ], 201);
    }

    public function renewSnap(Request $request): JsonResponse
    {
        $tenant = app(TenantManager::class)->current();
        if (! $tenant) {
            return response()->json(['message' => 'Tenant tidak ditemukan.'], 404);
        }

        if (! $this->midtrans->isEnabled()) {
            return response()->json([
                'message' => 'Pembayaran Midtrans belum tersedia.',
            ], 422);
        }

        $validated = $request->validate([
            'plan_id' => ['required', 'integer'],
        ]);

        $subscription = $tenant->latestSubscription()->first();
        $plan = SubscriptionPlan::query()->find($validated['plan_id']);
        if (! $plan) {
            return response()->json(['message' => 'Paket langganan tidak ditemukan.'], 422);
        }

        $idempotencyKey = $request->header('Idempotency-Key');
        if (filled($idempotencyKey)) {
            $existing = TenantSubscriptionPayment::query()
                ->where('tenant_id', $tenant->id)
                ->where('payment_type', 'snap')
                ->where('idempotency_key', $idempotencyKey)
                ->first();
            if ($existing) {
                return response()->json([
                    'data' => $this->paymentPayload($existing),
                    'message' => 'Transaksi perpanjangan Snap sudah dibuat.',
                ]);
            }
        }

        $pending = TenantSubscriptionPayment::query()
            ->where('tenant_id', $tenant->id)
            ->where('payment_type', 'snap')
            ->where('status', 'pending')
            ->whereHas('plan', fn ($query) => $query->whereKey($validated['plan_id']))
            ->where(function ($query) {
                $query->whereNull('qr_expires_at')->orWhere('qr_expires_at', '>', now());
            })
            ->latest('id')
            ->first();
        if ($pending && $pending->hasReusableRedirectUrl()) {
            return response()->json([
                'data' => $this->paymentPayload($pending),
                'message' => 'Transaksi perpanjangan Snap masih bersifat pending.',
            ]);
        }

        $amount = (int) round((float) $plan->discounted_price);
        $orderId = $this->generateOrderId($tenant->id, 'SUB-SNAP');

        $payment = TenantSubscriptionPayment::create([
            'tenant_id' => $tenant->id,
            'subscription_id' => $subscription?->id,
            'plan_id' => $plan->id,
            'order_id' => $orderId,
            'amount' => $amount,
            'status' => 'pending',
            'payment_type' => 'snap',
            'idempotency_key' => filled($idempotencyKey) ? $idempotencyKey : null,
        ]);

        try {
            $transaction = $this->midtrans->createSubscriptionRenewalTransaction(
                tenant: $tenant,
                plan: $plan,
                grossAmount: $amount,
                orderId: $orderId,
                customerEmail: auth()->user()?->email,
                customerPhone: null,
            );
        } catch (\Throwable $e) {
            $payment->update([
                'status' => 'failed',
                'transaction_status' => 'error',
                'checked_at' => now(),
                'payment_payload' => ['error' => $e->getMessage()],
            ]);

            return response()->json([
                'message' => 'Gagal membuat transaksi Snap. '.$e->getMessage(),
                'gateway' => ['code' => 'SNAP_CREATE_FAILED', 'message' => $e->getMessage()],
            ], 502);
        }

        $payment->update([
            'snap_token' => $transaction['token'] ?? null,
            'redirect_url' => $transaction['redirect_url'] ?? null,
            'payment_type' => 'snap',
            'transaction_status' => 'pending',
            'payment_payload' => $transaction['payload'] ?? null,
            'checked_at' => now(),
        ]);

        return response()->json([
            'data' => $this->paymentPayload($payment->fresh()),
            'message' => 'Transaksi Snap berhasil dibuat.',
        ], 201);
    }

    public function snapStatus(Request $request, string $orderId): JsonResponse
    {
        $tenant = app(TenantManager::class)->current();
        if (! $tenant) {
            return response()->json(['message' => 'Tenant tidak ditemukan.'], 404);
        }

        $payment = TenantSubscriptionPayment::query()
            ->where('tenant_id', $tenant->id)
            ->where('order_id', $orderId)
            ->where('payment_type', 'snap')
            ->first();

        if (! $payment) {
            return response()->json(['message' => 'Transaksi Snap tidak ditemukan.'], 404);
        }

        if ($payment->status === 'pending'
            && ($payment->checked_at === null || $payment->checked_at->lt(now()->subSeconds(20)))) {
            try {
                $status = $this->midtrans->fetchTransactionStatus($orderId);
                $this->webhookService->handle($status);
                $payment->refresh();
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return response()->json(['data' => $this->paymentPayload($payment)]);
    }

    public function qrisStatus(Request $request, string $orderId): JsonResponse
    {
        $tenant = app(TenantManager::class)->current();
        if (! $tenant) {
            return response()->json(['message' => 'Tenant tidak ditemukan.'], 404);
        }

        $payment = TenantSubscriptionPayment::query()
            ->where('tenant_id', $tenant->id)
            ->where('order_id', $orderId)
            ->where('payment_type', 'qris')
            ->first();

        if (! $payment) {
            return response()->json(['message' => 'Transaksi QRIS tidak ditemukan.'], 404);
        }

        if ($payment->status === 'pending'
            && ($payment->checked_at === null || $payment->checked_at->lt(now()->subSeconds(20)))) {
            try {
                $status = $this->midtrans->fetchTransactionStatus($orderId);
                $this->webhookService->handle($status);
                $payment->refresh();
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return response()->json(['data' => $this->paymentPayload($payment)]);
    }

    public function renew(Request $request): JsonResponse
    {
        $tenant = app(TenantManager::class)->current();
        if (! $tenant) {
            return response()->json(['message' => 'Tenant tidak ditemukan.'], 404);
        }

        if (! $this->midtrans->isEnabled()) {
            return response()->json([
                'message' => 'Pembayaran Midtrans belum tersedia.',
            ], 422);
        }

        $subscription = $tenant->latestSubscription()->first();
        $plan = $subscription?->plan ?? $tenant->plan;
        if (! $plan) {
            return response()->json(['message' => 'Paket langganan tidak ditemukan.'], 422);
        }

        $pending = TenantSubscriptionPayment::query()
            ->where('tenant_id', $tenant->id)
            ->where('status', 'pending')
            ->latest('id')
            ->first();

        if ($pending && $pending->hasReusableRedirectUrl()) {
            return response()->json([
                'data' => $this->paymentPayload($pending),
                'message' => 'Transaksi perpanjangan masih bersifat pending.',
            ]);
        }

        $amount = (int) round((float) $plan->discounted_price);
        $orderId = $this->generateOrderId($tenant->id);

        $payment = TenantSubscriptionPayment::create([
            'tenant_id' => $tenant->id,
            'subscription_id' => $subscription?->id,
            'plan_id' => $plan->id,
            'order_id' => $orderId,
            'amount' => $amount,
            'status' => 'pending',
        ]);

        try {
            $transaction = $this->midtrans->createSubscriptionRenewalTransaction(
                tenant: $tenant,
                plan: $plan,
                grossAmount: $amount,
                orderId: $orderId,
                customerEmail: auth()->user()?->email,
                customerPhone: null,
            );
        } catch (\Throwable $e) {
            $payment->update([
                'status' => 'failed',
                'transaction_status' => 'error',
                'checked_at' => now(),
                'payment_payload' => ['error' => $e->getMessage()],
            ]);

            return response()->json([
                'message' => 'Gagal membuat transaksi pembayaran. Silakan coba lagi.',
            ], 502);
        }

        $payment->update([
            'snap_token' => $transaction['token'] ?? null,
            'redirect_url' => $transaction['redirect_url'] ?? null,
            'payment_payload' => $transaction['payload'] ?? null,
            'transaction_status' => 'pending',
        ]);

        return response()->json([
            'data' => $this->paymentPayload($payment->fresh()),
            'message' => 'Transaksi perpanjangan berhasil dibuat.',
        ], 201);
    }

    public function payments(): JsonResponse
    {
        $tenant = app(TenantManager::class)->current();
        if (! $tenant) {
            return response()->json(['message' => 'Tenant tidak ditemukan.'], 404);
        }

        $payments = TenantSubscriptionPayment::query()
            ->with('plan')
            ->where('tenant_id', $tenant->id)
            ->latest('id')
            ->limit(20)
            ->get()
            ->map(fn (TenantSubscriptionPayment $payment) => $this->paymentPayload($payment));

        return response()->json(['data' => $payments]);
    }

    private function paymentPayload(TenantSubscriptionPayment $payment): array
    {
        return [
            'id' => $payment->id,
            'plan_id' => $payment->plan_id,
            'order_id' => $payment->order_id,
            'amount' => (float) $payment->amount,
            'status' => $payment->status,
            'transaction_status' => $payment->transaction_status,
            'payment_type' => $payment->payment_type,
            'snap_token' => $payment->snap_token,
            'redirect_url' => $payment->redirect_url,
            'qr_string' => $payment->qr_string,
            'qr_image_url' => $payment->qr_image_url,
            'qr_expires_at' => $payment->qr_expires_at?->toIso8601String(),
            'idempotency_key' => $payment->idempotency_key,
            'paid_at' => $payment->paid_at?->toIso8601String(),
            'created_at' => $payment->created_at?->toIso8601String(),
        ];
    }

    private function generateOrderId(int $tenantId, string $prefix = 'SUB-RENEW'): string
    {
        do {
            $orderId = $prefix.'-'.$tenantId.'-'.strtoupper(Str::random(12));
        } while (TenantSubscriptionPayment::where('order_id', $orderId)->exists());

        return $orderId;
    }
}