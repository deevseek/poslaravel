<?php

namespace App\Http\Controllers;

use App\Mail\TenantPaymentSuccess;
use App\Tenancy\Models\TenantRegistration;
use App\Tenancy\Services\MidtransPaymentService;
use App\Tenancy\Services\TenantRegistrationActivationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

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

        $wasPaid = in_array($registration->status, ['paid', 'active'], true);

        $registration->update([
            'midtrans_transaction_status' => $payload['transaction_status'] ?? null,
            'midtrans_payment_type' => $payload['payment_type'] ?? null,
            'midtrans_transaction_id' => $payload['transaction_id'] ?? null,
            'payment_payload' => $payload,
            'payment_checked_at' => now(),
            'midtrans_paid_at' => $midtrans->isPaidStatus($payload['transaction_status'] ?? null, $payload['fraud_status'] ?? null)
                ? now()
                : $registration->midtrans_paid_at,
            'status' => $midtrans->isPaidStatus($payload['transaction_status'] ?? null, $payload['fraud_status'] ?? null)
                ? ($registration->status === 'active' ? 'active' : 'paid')
                : $registration->status,
        ]);

        $isPaid = $midtrans->isPaidStatus($payload['transaction_status'] ?? null, $payload['fraud_status'] ?? null);

        if ($isPaid && ! $wasPaid) {
            Mail::to($registration->email)->send(new TenantPaymentSuccess($registration->fresh()));
        }

        if ($registration->status === 'paid' && $isPaid) {
            $activationService->activate($registration->fresh());
        }

        return response()->json(['message' => 'Notification processed.']);
    }
}
