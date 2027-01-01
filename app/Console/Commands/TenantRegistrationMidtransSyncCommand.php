<?php

namespace App\Console\Commands;

use App\Tenancy\Models\TenantRegistration;
use App\Tenancy\Services\MidtransPaymentService;
use App\Tenancy\Services\TenantRegistrationActivationService;
use Illuminate\Console\Command;

class TenantRegistrationMidtransSyncCommand extends Command
{
    protected $signature = 'tenant-registrations:sync-midtrans {--limit=50}';

    protected $description = 'Sinkronisasi status pembayaran Midtrans dan aktivasi tenant otomatis.';

    public function handle(MidtransPaymentService $midtrans, TenantRegistrationActivationService $activationService): int
    {
        if (! $midtrans->isEnabled()) {
            $this->warn('Midtrans belum diaktifkan.');

            return self::SUCCESS;
        }

        $limit = max(1, (int) $this->option('limit'));

        $registrations = TenantRegistration::query()
            ->whereIn('status', ['pending', 'pending_payment'])
            ->whereNotNull('midtrans_order_id')
            ->where(function ($query) {
                $query->whereNotNull('midtrans_snap_token')
                    ->orWhereNotNull('midtrans_redirect_url');
            })
            ->orderBy('created_at')
            ->limit($limit)
            ->get();

        foreach ($registrations as $registration) {
            try {
                $status = $midtrans->fetchTransactionStatus($registration->midtrans_order_id);
            } catch (\Throwable $e) {
                report($e);
                $this->error("Gagal cek order {$registration->midtrans_order_id}");
                continue;
            }

            $isPaid = $midtrans->isPaidStatus($status['transaction_status'] ?? null, $status['fraud_status'] ?? null);

            $registration->update([
                'midtrans_transaction_status' => $status['transaction_status'] ?? null,
                'midtrans_payment_type' => $status['payment_type'] ?? null,
                'midtrans_transaction_id' => $status['transaction_id'] ?? null,
                'payment_payload' => $status,
                'payment_checked_at' => now(),
                'midtrans_paid_at' => $isPaid ? now() : $registration->midtrans_paid_at,
            ]);

            if ($isPaid) {
                $activated = $activationService->activate($registration->fresh());
                $message = $activated ? 'aktif' : 'sudah diproses';
                $this->info("Registrasi #{$registration->id} {$message}.");
            }
        }

        $this->info('Sinkronisasi Midtrans selesai.');

        return self::SUCCESS;
    }
}
