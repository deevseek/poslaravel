<?php

namespace App\Services;

use App\Tenancy\Models\TenantRegistration;
use App\Tenancy\Models\TenantSubscriptionPayment;
use App\Tenancy\Services\TenantRegistrationActivationService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class TenantSubscriptionMidtransWebhookService
{
    public function __construct(private TenantRegistrationActivationService $activationService, private TenantReferralCommissionService $referralCommissionService)
    {
    }

    public function handle(array $payload): JsonResponse
    {
        $orderId = (string) ($payload['order_id'] ?? '');
        $transactionStatus = Str::lower((string) ($payload['transaction_status'] ?? ''));
        $fraudStatus = Str::lower((string) ($payload['fraud_status'] ?? ''));
        $isPaid = in_array($transactionStatus, ['settlement', 'capture'], true)
            && (($transactionStatus !== 'capture') || $fraudStatus === 'accept');

        $registration = TenantRegistration::query()->where('midtrans_order_id', $orderId)->first();
        if ($registration) {
            $paymentStatus = match ($transactionStatus) {
                'settlement' => 'paid',
                'capture' => $fraudStatus === 'accept' ? 'paid' : 'challenge',
                'pending' => 'pending',
                'expire', 'expired' => 'expired',
                'cancel' => 'cancelled',
                'deny', 'failure' => 'failed',
                default => 'unknown',
            };

            $newStatus = match ($paymentStatus) {
                'paid' => $registration->status === 'active' ? 'active' : 'paid',
                'pending', 'challenge', 'unknown' => 'pending_payment',
                'expired' => 'expired',
                'cancelled' => 'cancelled',
                'failed' => 'failed',
                default => 'pending_payment',
            };
            $shouldActivate = $isPaid && $registration->status !== 'active';

            $registration->update([
                'payment_status' => $paymentStatus,
                'midtrans_transaction_status' => $payload['transaction_status'] ?? null,
                'midtrans_payment_type' => $payload['payment_type'] ?? null,
                'midtrans_transaction_id' => $payload['transaction_id'] ?? null,
                'payment_payload' => $payload,
                'payment_checked_at' => now(),
                'midtrans_paid_at' => $isPaid ? ($registration->midtrans_paid_at ?: now()) : $registration->midtrans_paid_at,
                'status' => $newStatus,
            ]);

            if ($shouldActivate) {
                $activated = $this->activationService->activate($registration->fresh());

                if (! $activated) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Tenant payment paid, but automatic activation failed.',
                    ], 422);
                }
            }

            return response()->json([
                'success' => true,
                'message' => $paymentStatus === 'paid' ? 'Tenant payment paid and tenant activated' : 'Tenant payment pending processed',
            ]);
        }

        $payment = TenantSubscriptionPayment::query()->with(['tenant', 'plan', 'subscription'])->where('order_id', $orderId)->first();
        if (! $payment) {
            return response()->json(['success' => false, 'message' => 'Tenant registration order not found']);
        }

        $isClosed = in_array($transactionStatus, ['expire', 'expired', 'cancel', 'deny', 'failure'], true);
        $alreadyPaid = $payment->status === 'paid' && $payment->paid_at !== null;

        if ($alreadyPaid) {
            return response()->json([
                'success' => true,
                'message' => 'Pembayaran sudah diterapkan; masa aktif tidak diubah.',
            ]);
        }

        $payment->update([
            'transaction_status' => $payload['transaction_status'] ?? null,
            'payment_type' => $payload['payment_type'] ?? null,
            'transaction_id' => $payload['transaction_id'] ?? null,
            'payment_payload' => $payload,
            'checked_at' => now(),
            'paid_at' => $isPaid ? ($payment->paid_at ?: now()) : $payment->paid_at,
            'status' => $isPaid ? 'paid' : ($transactionStatus === 'pending' ? 'pending' : ($isClosed ? 'expired' : $payment->status)),
        ]);

        if (! $isPaid) {
            if ($isClosed) {
                $this->referralCommissionService->cancelCommissionForPayment($payment);
            }
            return response()->json(['success' => true, 'message' => 'Tenant subscription pending/failed status updated.']);
        }

        $tenant = $payment->tenant;
        $plan = $payment->plan ?: $tenant?->plan;
        if (! $tenant || ! $plan) {
            return response()->json(['success' => true, 'message' => 'Paid, but tenant/plan is missing.']);
        }

        $subscription = $payment->subscription ?: $tenant->latestSubscription()->first();
        $startDate = now();
        if ($subscription?->end_date && $subscription->end_date->isFuture()) {
            $startDate = $subscription->end_date->copy();
        }

        $endDate = $this->addBillingCycle($startDate->copy(), (string) $plan->billing_cycle);
        if ($subscription) {
            $subscription->update(['plan_id' => $plan->id, 'status' => 'active', 'end_date' => $endDate, 'auto_renew' => false]);
            $payment->update(['subscription_id' => $subscription->id]);
        } else {
            $newSubscription = $tenant->subscriptions()->create([
                'plan_id' => $plan->id,
                'start_date' => now(),
                'end_date' => $endDate,
                'status' => 'active',
                'auto_renew' => false,
            ]);
            $payment->update(['subscription_id' => $newSubscription->id]);
        }

        $tenant->update(['status' => 'active', 'plan_id' => $plan->id]);
        $this->referralCommissionService->createCommissionForSubscriptionPayment($tenant, $payment->fresh());

        return response()->json(['success' => true, 'message' => 'Tenant subscription paid processed.']);
    }

    protected function addBillingCycle(Carbon $date, string $billingCycle): Carbon
    {
        $cycle = strtolower(trim($billingCycle));

        return match (true) {
            str_contains($cycle, 'tahun'), str_contains($cycle, 'year') => $date->addYear(),
            str_contains($cycle, 'minggu'), str_contains($cycle, 'week') => $date->addWeek(),
            default => $date->addMonth(),
        };
    }
}
