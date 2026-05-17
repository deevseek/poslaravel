<?php

namespace App\Services;

use App\Models\PhotobookContributorEarning;
use App\Models\PhotobookFinance;
use App\Models\PhotobookOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class PhotobookMidtransWebhookService
{
    public function handle(array $payload): JsonResponse
    {
        $orderId = (string) ($payload['order_id'] ?? '');
        $transactionStatus = Str::lower((string) ($payload['transaction_status'] ?? ''));

        $order = PhotobookOrder::query()->where('midtrans_order_id', $orderId)->orWhere('order_number', $orderId)->first();

        if (! $order) {
            return response()->json(['success' => false, 'message' => 'Photobook order not found.'], 404);
        }

        if (in_array($transactionStatus, ['settlement', 'capture'], true)) {
            $order->update([
                'payment_status' => 'paid',
                'order_status' => $order->print_file_ready ? 'paid_waiting_acceptance' : 'paid_file_pending',
                'production_status' => $order->print_file_ready ? 'waiting_acceptance' : 'waiting_file',
                'midtrans_order_id' => $order->midtrans_order_id ?: $orderId,
                'midtrans_transaction_id' => $payload['transaction_id'] ?? $order->midtrans_transaction_id,
                'midtrans_payment_type' => $payload['payment_type'] ?? $order->midtrans_payment_type,
                'payment_payload' => $payload,
            ]);

            PhotobookFinance::firstOrCreate(
                ['photobook_order_id' => $order->id, 'type' => 'income'],
                [
                    'transaction_date' => now()->toDateString(),
                    'category' => 'Pembayaran PhotoBook',
                    'amount' => $order->total_price,
                    'reference_number' => $order->order_number,
                ]
            );

            if ($order->contributor_id && $order->contributor_design_id && $order->design_price) {
                PhotobookContributorEarning::firstOrCreate(
                    ['photobook_order_id' => $order->id],
                    [
                        'contributor_id' => $order->contributor_id,
                        'design_id' => $order->contributor_design_id,
                        'order_number' => $order->order_number,
                        'amount' => $order->design_price,
                        'status' => 'pending',
                    ]
                );
            }

            return response()->json(['success' => true, 'message' => 'Photobook paid processed.']);
        }

        $statusMap = match (true) {
            $transactionStatus === 'pending' => ['payment_status' => 'pending', 'order_status' => 'pending_payment'],
            in_array($transactionStatus, ['expire', 'expired'], true) => ['payment_status' => 'expired', 'order_status' => 'payment_expired'],
            in_array($transactionStatus, ['cancel'], true) => ['payment_status' => 'cancelled', 'order_status' => $order->order_status],
            in_array($transactionStatus, ['deny', 'failure'], true) => ['payment_status' => 'failed', 'order_status' => $order->order_status],
            default => ['payment_status' => $order->payment_status, 'order_status' => $order->order_status],
        };

        $order->update(array_merge($statusMap, ['midtrans_order_id' => $order->midtrans_order_id ?: $orderId, 'payment_payload' => $payload]));

        return response()->json(['success' => true, 'message' => 'Photobook webhook processed.']);
    }
}
