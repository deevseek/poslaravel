<?php

namespace App\Services\Shipping;

use App\Models\Shipment;
use App\Models\ShippingDepositOrder;
use App\Models\ShippingWallet;
use App\Models\ShippingWalletTransaction;
use App\Tenancy\Models\Tenant;
use Illuminate\Validation\ValidationException;

class ShippingWalletService
{
    public function __construct(private ShippingWalletLedgerService $ledger) {}

    public function getOrCreateWalletForTenant(Tenant $tenant): ShippingWallet
    {
        return ShippingWallet::firstOrCreate(['tenant_id' => $tenant->id], ['currency' => 'IDR', 'status' => 'active']);
    }
    public function getAvailableBalance(Tenant $tenant): float { return $this->getOrCreateWalletForTenant($tenant)->available_balance; }
    public function assertSufficientAvailableBalance(Tenant $tenant, float $amount): void
    {
        $available = $this->getAvailableBalance($tenant);
        if ($available + 0.00001 < $amount) {
            throw ValidationException::withMessages(['shipping_wallet' => 'Saldo pengiriman tidak cukup. Saldo tersedia Rp'.number_format($available, 0, ',', '.').', ongkir Rp'.number_format($amount, 0, ',', '.').'. Silakan deposit ongkir.']);
        }
    }
    public function creditDeposit(Tenant $tenant, ShippingDepositOrder $depositOrder): ShippingWalletTransaction
    {
        $wallet = $this->getOrCreateWalletForTenant($tenant);
        $status = $depositOrder->raw_payload['transaction_status'] ?? 'settlement';
        return $this->ledger->record($wallet, 'deposit', 'credit', (float)$depositOrder->amount, 'midtrans-deposit:'.$depositOrder->midtrans_order_id.':'.$status, [
            'reference_type' => ShippingDepositOrder::class, 'reference_id' => $depositOrder->id, 'external_reference' => $depositOrder->midtrans_transaction_id,
            'description' => 'Deposit saldo pengiriman '.$depositOrder->order_no, 'metadata' => ['order_no'=>$depositOrder->order_no, 'midtrans_order_id'=>$depositOrder->midtrans_order_id], 'created_by' => $depositOrder->created_by,
        ]);
    }
    public function reserveForShipment(Tenant $tenant, Shipment $shipment, float $amount): ShippingWalletTransaction
    {
        $this->assertSufficientAvailableBalance($tenant, $amount);
        $tx = $this->ledger->record($this->getOrCreateWalletForTenant($tenant), 'reserve', 'debit', $amount, "shipment-reserve:{$tenant->id}:{$shipment->id}", $this->shipmentLedgerAttributes($shipment, 'Reserve ongkir J&T'));
        $shipment->update(['wallet_status'=>'reserved','wallet_reserve_transaction_id'=>$tx->id,'wallet_reserved_at'=>now()]);
        return $tx;
    }
    public function captureReservedShipment(Tenant $tenant, Shipment $shipment): ShippingWalletTransaction
    {
        $tx = $this->ledger->record($this->getOrCreateWalletForTenant($tenant), 'capture', 'debit', (float)$shipment->shipping_cost, "shipment-capture:{$tenant->id}:{$shipment->id}:in-transit", $this->shipmentLedgerAttributes($shipment, 'Capture ongkir J&T saat in transit'));
        $shipment->update(['wallet_status'=>'captured','wallet_capture_transaction_id'=>$tx->id,'wallet_captured_at'=>now()]);
        return $tx;
    }
    public function releaseReservedShipment(Tenant $tenant, Shipment $shipment): ?ShippingWalletTransaction
    {
        if ($shipment->wallet_status === 'captured' || $shipment->wallet_capture_transaction_id) return null;
        $tx = $this->ledger->record($this->getOrCreateWalletForTenant($tenant), 'release', 'credit', (float)$shipment->shipping_cost, "shipment-release:{$tenant->id}:{$shipment->id}:cancel", $this->shipmentLedgerAttributes($shipment, 'Release reserve ongkir J&T'));
        $shipment->update(['wallet_status'=>'released','wallet_release_transaction_id'=>$tx->id,'wallet_released_at'=>now()]);
        return $tx;
    }
    private function shipmentLedgerAttributes(Shipment $shipment, string $description): array
    {
        return ['tenant_shipment_id'=>$shipment->id,'tenant_transaction_id'=>$shipment->transaction_id,'external_reference'=>$shipment->awb_no ?: $shipment->provider_order_id,'description'=>$description,'metadata'=>['awb_no'=>$shipment->awb_no,'provider_order_id'=>$shipment->provider_order_id,'shipment_id'=>$shipment->id,'transaction_invoice'=>$shipment->transaction?->invoice_number,'jnt_status_code'=>$shipment->jnt_status_code,'jnt_status_text'=>$shipment->tracking_payload['detail'] ?? $shipment->tracking_payload['message'] ?? null]];
    }
}
