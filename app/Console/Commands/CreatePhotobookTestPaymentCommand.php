<?php

namespace App\Console\Commands;

use App\Models\PhotobookOrder;
use App\Services\PhotobookMidtransPaymentService;
use Illuminate\Console\Command;

class CreatePhotobookTestPaymentCommand extends Command
{
    protected $signature = 'photobook:create-test-payment {--order=}';
    protected $description = 'Create Midtrans payment transaction for PhotoBook test order';

    public function handle(PhotobookMidtransPaymentService $service): int
    {
        $orderNumber = (string) $this->option('order');
        $order = PhotobookOrder::query()->where('order_number', $orderNumber)->first();

        if (! $order) {
            $this->error('Order PhotoBook tidak ditemukan: '.$orderNumber);
            return self::FAILURE;
        }

        try {
            $payment = $service->createPayment($order);
            $this->info('Payment Midtrans PhotoBook berhasil dibuat');
            $this->line('Order Number: '.$payment['order_number']);
            $this->line('Midtrans Order ID: '.$payment['midtrans_order_id']);
            $this->line('Total: '.$payment['total_amount']);
            $this->line('Snap Token: '.($payment['snap_token'] ?? '-'));
            $this->line('Redirect URL: '.($payment['redirect_url'] ?? '-'));
            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Gagal membuat payment Midtrans PhotoBook: '.$e->getMessage());
            return self::FAILURE;
        }
    }
}
