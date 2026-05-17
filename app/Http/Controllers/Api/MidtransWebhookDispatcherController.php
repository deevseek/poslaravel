<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MidtransWebhookLog;
use App\Services\PhotobookMidtransWebhookService;
use App\Services\TenantSubscriptionMidtransWebhookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MidtransWebhookDispatcherController extends Controller
{
    public function handle(Request $request, TenantSubscriptionMidtransWebhookService $tenantService, PhotobookMidtransWebhookService $photobookService): JsonResponse
    {
        $payload = $request->all();
        $orderId = $request->input('order_id');
        $transactionStatus = $request->input('transaction_status');

        $log = MidtransWebhookLog::create([
            'order_id' => $orderId,
            'provider' => 'midtrans',
            'module' => null,
            'transaction_status' => $transactionStatus,
            'payload' => $payload,
            'status' => 'received',
            'message' => 'Webhook received',
        ]);

        Log::info('Midtrans webhook received', $payload);

        if (! $orderId) {
            $log->update(['module' => 'unknown', 'status' => 'failed', 'message' => 'order_id is required']);

            return response()->json(['success' => false, 'message' => 'order_id is required'], 422);
        }

        $signatureValid = $this->validateSignature($payload);
        $log->update(['signature_valid' => $signatureValid]);

        if (! $signatureValid) {
            $log->update(['module' => 'unknown', 'status' => 'failed', 'message' => 'Invalid Midtrans signature']);
            Log::warning('Midtrans signature validation failed', ['order_id' => $orderId]);

            return response()->json(['success' => false, 'message' => 'Invalid Midtrans signature'], 403);
        }

        try {
            if (Str::startsWith((string) $orderId, 'PB-')) {
                $response = $photobookService->handle($payload);
                $log->update(['module' => 'photobook', 'status' => $response->isSuccessful() ? 'processed' : 'failed', 'message' => $response->getData(true)['message'] ?? null, 'processed_at' => now()]);

                return $response;
            }

            if (Str::startsWith((string) $orderId, 'SUB-') || Str::startsWith((string) $orderId, 'TENANT-')) {
                $response = $tenantService->handle($payload);
                $log->update(['module' => 'tenant_subscription', 'status' => $response->isSuccessful() ? 'processed' : 'failed', 'message' => $response->getData(true)['message'] ?? null, 'processed_at' => now()]);

                return $response;
            }
        } catch (\Throwable $e) {
            Log::error('Tenant Midtrans webhook failed', [
                'order_id' => $orderId,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            $log->update(['module' => 'tenant_subscription', 'status' => 'failed', 'message' => $e->getMessage(), 'processed_at' => now()]);

            return response()->json([
                'success' => false,
                'message' => 'Tenant webhook processing failed',
            ]);
        }

        $log->update(['module' => 'unknown', 'status' => 'failed', 'message' => 'Unknown Midtrans order type']);

        return response()->json(['success' => false, 'message' => 'Unknown Midtrans order type'], 400);
    }

    public function health(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Midtrans webhook dispatcher is available',
            'data' => [
                'payment_notification_url' => 'https://profesionalservis.my.id/api/midtrans/webhook',
                'supported_modules' => ['tenant_subscription', 'photobook'],
            ],
        ]);
    }

    protected function validateSignature(array $payload): bool
    {
        $shouldValidate = filter_var(config('services.midtrans.validate_signature', true), FILTER_VALIDATE_BOOL);
        if (! $shouldValidate) {
            return true;
        }

        $serverKey = (string) config('services.midtrans.server_key');
        if ($serverKey === '') {
            return false;
        }

        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key'] as $required) {
            if (! isset($payload[$required])) {
                return false;
            }
        }

        $expected = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].$serverKey);

        return hash_equals($expected, (string) $payload['signature_key']);
    }
}
