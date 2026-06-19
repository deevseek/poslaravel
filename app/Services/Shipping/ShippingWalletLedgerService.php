<?php

namespace App\Services\Shipping;

use App\Models\ShippingWallet;
use App\Models\ShippingWalletTransaction;
use Illuminate\Support\Facades\DB;

class ShippingWalletLedgerService
{
    public function record(ShippingWallet $wallet, string $type, string $direction, float $amount, string $idempotencyKey, array $attributes = []): ShippingWalletTransaction
    {
        $connection = $wallet->getConnectionName();
        return DB::connection($connection)->transaction(function () use ($wallet, $type, $direction, $amount, $idempotencyKey, $attributes) {
            $existing = ShippingWalletTransaction::where('idempotency_key', $idempotencyKey)->first();
            if ($existing) return $existing;

            $locked = ShippingWallet::query()->whereKey($wallet->id)->lockForUpdate()->firstOrFail();
            $balanceBefore = (float) $locked->balance;
            $reservedBefore = (float) $locked->reserved_balance;
            $balanceAfter = $balanceBefore;
            $reservedAfter = $reservedBefore;

            match ($type) {
                'deposit' => $balanceAfter = $balanceBefore + $amount,
                'reserve' => $reservedAfter = $reservedBefore + $amount,
                'capture' => [$balanceAfter, $reservedAfter] = [$balanceBefore - $amount, max(0, $reservedBefore - $amount)],
                'release' => $reservedAfter = max(0, $reservedBefore - $amount),
                'refund', 'adjustment' => $balanceAfter = $direction === 'credit' ? $balanceBefore + $amount : $balanceBefore - $amount,
                default => throw new \InvalidArgumentException('Unsupported wallet ledger type: '.$type),
            };

            if ($balanceAfter < -0.00001 || $reservedAfter < -0.00001 || $reservedAfter - $balanceAfter > 0.00001) {
                throw new \RuntimeException('Saldo pengiriman tidak cukup. Silakan deposit saldo ongkir terlebih dahulu.');
            }

            $locked->update(['balance' => $balanceAfter, 'reserved_balance' => $reservedAfter]);
            return ShippingWalletTransaction::create(array_merge($attributes, [
                'tenant_id' => $locked->tenant_id, 'shipping_wallet_id' => $locked->id, 'type' => $type, 'direction' => $direction,
                'amount' => $amount, 'balance_before' => $balanceBefore, 'balance_after' => $balanceAfter,
                'reserved_before' => $reservedBefore, 'reserved_after' => $reservedAfter, 'idempotency_key' => $idempotencyKey,
            ]));
        });
    }
}
