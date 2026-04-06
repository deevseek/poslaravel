<?php

namespace App\Http\Controllers;

use App\Mail\TenantPaymentSuccess;
use App\Tenancy\Models\TenantRegistration;
use App\Tenancy\Models\TenantSubscriptionPayment;
use App\Tenancy\Services\MidtransPaymentService;
use App\Tenancy\Services\TenantRegistrationActivationService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class MidtransWebhookController extends Controller
{
    public function __invoke(
        Request $request,
        MidtransPaymentService $midtrans,
        TenantRegistrationActivationService $activationService,
    ): JsonResponse {
        if (! $midtrans->isEnabled()) {
            return response()->json(['message' => 'Midtrans is disabled.'], 503);
        }

        $payload = $request->all();

        if (! $midtrans->verifyNotificationSignature($payload)) {
            return response()->json(['message' => 'Invalid signature.'], 401);
        }

        $orderId = $payload['order_id'] ?? null;

        $registration = TenantRegistration::query()
            ->where('midtrans_order_id', $orderId)
            ->first();

        if ($registration) {
            return $this->handleRegistrationPayment($registration, $payload, $midtrans, $activationService);
        }

        $renewalPayment = TenantSubscriptionPayment::query()
            ->with(['tenant', 'plan', 'subscription'])
            ->where('order_id', $orderId)
            ->first();

        if ($renewalPayment) {
            return $this->handleRenewalPayment($renewalPayment, $payload, $midtrans);
        }

        return response()->json(['message' => 'Order not found.'], 404);
    }

    protected function handleRegistrationPayment(
        TenantRegistration $registration,
        array $payload,
        MidtransPaymentService $midtrans,
        TenantRegistrationActivationService $activationService,
    ): JsonResponse {
        $wasPaid = in_array($registration->status, ['paid', 'active'], true);
        $isPaid = $midtrans->isPaidStatus($payload['transaction_status'] ?? null, $payload['fraud_status'] ?? null);

        $registration->update([
            'midtrans_transaction_status' => $payload['transaction_status'] ?? null,
            'midtrans_payment_type' => $payload['payment_type'] ?? null,
            'midtrans_transaction_id' => $payload['transaction_id'] ?? null,
            'payment_payload' => $payload,
            'payment_checked_at' => now(),
            'midtrans_paid_at' => $isPaid ? now() : $registration->midtrans_paid_at,
            'status' => $isPaid
                ? ($registration->status === 'active' ? 'active' : 'paid')
                : $registration->status,
        ]);

        if ($isPaid && ! $wasPaid) {
            Mail::to($registration->email)->send(new TenantPaymentSuccess($registration->fresh()));
        }

        if ($registration->status === 'paid' && $isPaid) {
            $activationService->activate($registration->fresh());
        }

        return response()->json(['message' => 'Registration notification processed.']);
    }

    protected function handleRenewalPayment(
        TenantSubscriptionPayment $payment,
        array $payload,
        MidtransPaymentService $midtrans,
    ): JsonResponse {
        $isPaid = $midtrans->isPaidStatus($payload['transaction_status'] ?? null, $payload['fraud_status'] ?? null);
        $transactionStatus = Str::lower((string) ($payload['transaction_status'] ?? null));
        $isClosed = in_array($transactionStatus, ['expire', 'expired', 'cancel', 'deny', 'failure'], true);

        $payment->update([
            'transaction_status' => $payload['transaction_status'] ?? null,
            'payment_type' => $payload['payment_type'] ?? null,
            'transaction_id' => $payload['transaction_id'] ?? null,
            'payment_payload' => $payload,
            'checked_at' => now(),
            'paid_at' => $isPaid ? now() : $payment->paid_at,
            'status' => $isPaid ? 'paid' : ($isClosed ? 'expired' : $payment->status),
        ]);

        if (! $isPaid) {
            return response()->json(['message' => 'Renewal notification processed.']);
        }

        $tenant = $payment->tenant;
        $plan = $payment->plan ?: $tenant?->plan;

        if (! $tenant || ! $plan) {
            return response()->json(['message' => 'Renewal processed, tenant/plan missing.']);
        }

        $subscription = $tenant->latestSubscription()->first();
        $startDate = now();

        if ($subscription?->end_date && $subscription->end_date->isFuture()) {
            $startDate = $subscription->end_date->copy();
        }

        $endDate = $this->addBillingCycle($startDate->copy(), (string) $plan->billing_cycle);

        if ($subscription) {
            $subscription->update([
                'plan_id' => $plan->id,
                'status' => 'active',
                'end_date' => $endDate,
                'auto_renew' => false,
            ]);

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

        return response()->json(['message' => 'Renewal payment processed.']);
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
