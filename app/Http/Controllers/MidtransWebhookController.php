<?php

namespace App\Http\Controllers;

use App\Tenancy\Models\TenantRegistration;
use App\Tenancy\Services\MidtransPaymentService;
use App\Tenancy\Services\TenantRegistrationActivationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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

        $registration = TenantRegistration::query()
            ->where('midtrans_order_id', $payload['order_id'] ?? null)
            ->first();

        if (! $registration) {
            return response()->json(['message' => 'Registration not found.'], 404);
        }

        $registration->update([
            'midtrans_transaction_status' => $payload['transaction_status'] ?? null,
            'midtrans_payment_type' => $payload['payment_type'] ?? null,
            'midtrans_transaction_id' => $payload['transaction_id'] ?? null,
            'payment_payload' => $payload,
            'payment_checked_at' => now(),
            'midtrans_paid_at' => $midtrans->isPaidStatus($payload['transaction_status'] ?? null, $payload['fraud_status'] ?? null)
                ? now()
                : $registration->midtrans_paid_at,
        ]);

        if ($registration->status === 'pending' && $midtrans->isPaidStatus($payload['transaction_status'] ?? null, $payload['fraud_status'] ?? null)) {
            $activationService->activate($registration->fresh());
        }

        return response()->json(['message' => 'Notification processed.']);
    }
}
