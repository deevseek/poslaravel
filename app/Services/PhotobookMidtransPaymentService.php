<?php

namespace App\Services;

use App\Models\PhotobookOrder;
use App\Models\PhotobookSetting;
use Illuminate\Support\Str;

class PhotobookMidtransPaymentService
{
    public function createPayment(PhotobookOrder $order): array
    {
        $serverKey = $this->setting('midtrans_server_key');
        $isProduction = $this->setting('midtrans_environment', 'sandbox') === 'production';

        if (! filled($serverKey)) {
            throw new \RuntimeException('Midtrans server key belum diatur di pengaturan PhotoBook.');
        }

        $midtransOrderId = $order->midtrans_order_id ?: $order->order_number;

        if (! Str::startsWith($midtransOrderId, 'PB-')) {
            $midtransOrderId = $order->order_number;
        }

        if ($order->midtrans_order_id !== $midtransOrderId) {
            $order->forceFill(['midtrans_order_id' => $midtransOrderId])->save();
        }

        $grossAmount = (int) round((float) $order->total_price);

        $itemDetails = [[
            'id' => 'photobook-'.$order->id,
            'name' => 'Produk PhotoBook',
            'price' => max(0, (int) round((float) ($order->base_price + $order->additional_page_total))),
            'quantity' => max(1, (int) ($order->quantity ?: 1)),
        ]];

        if ((float) $order->design_price > 0) {
            $itemDetails[] = ['id' => 'design-'.$order->id, 'name' => 'Biaya desain', 'price' => (int) round((float) $order->design_price), 'quantity' => 1];
        }
        if ((float) $order->shipping_cost > 0) {
            $itemDetails[] = ['id' => 'shipping-'.$order->id, 'name' => 'Ongkir', 'price' => (int) round((float) $order->shipping_cost), 'quantity' => 1];
        }

        $payload = [
            'transaction_details' => ['order_id' => $midtransOrderId, 'gross_amount' => $grossAmount],
            'customer_details' => [
                'first_name' => trim(Str::limit($order->customer_name ?: ($order->customer?->name ?: 'Customer Photobook'), 50, '')),
                'email' => $order->customer_email ?: $order->customer?->email,
                'phone' => $order->customer_phone ?: $order->customer?->phone,
            ],
            'item_details' => $itemDetails,
        ];

        $baseUrl = $isProduction ? 'https://app.midtrans.com' : 'https://app.sandbox.midtrans.com';
        $response = MidtransRequestFactory::make($baseUrl, $serverKey, 'create_photobook_transaction', $midtransOrderId)
            ->withHeader('Idempotency-Key', MidtransRequestFactory::idempotencyKey($midtransOrderId))
            ->post('/snap/v1/transactions', $payload);

        if (! $response->successful()) {
            $body = $response->json();
            $message = $body['error_messages'][0] ?? $body['status_message'] ?? $response->body();
            throw new \RuntimeException('Gagal membuat payment Midtrans: '.$message);
        }

        $json = $response->json();
        $order->update([
            'midtrans_order_id' => $midtransOrderId,
            'midtrans_snap_token' => $json['token'] ?? null,
            'midtrans_redirect_url' => $json['redirect_url'] ?? null,
            'midtrans_payment_type' => null,
            'payment_status' => 'pending',
            'payment_payload' => $json,
        ]);

        return [
            'order_number' => $order->order_number,
            'midtrans_order_id' => $midtransOrderId,
            'snap_token' => $json['token'] ?? null,
            'redirect_url' => $json['redirect_url'] ?? null,
            'payment_url' => $json['redirect_url'] ?? null,
            'total_amount' => $grossAmount,
            'midtrans_response' => $json,
        ];
    }

    private function setting(string $key, ?string $default = null): ?string
    {
        return PhotobookSetting::query()->where('key', $key)->value('value') ?? $default;
    }
}
