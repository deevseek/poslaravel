<?php

namespace App\Services\Shipping;

use App\Models\ShippingDepositOrder;
use App\Models\Setting;
use App\Models\User;
use App\Services\MidtransRequestFactory;
use App\Tenancy\Models\Tenant;
use Illuminate\Support\Str;

class ShippingDepositService
{
    public function __construct(private ShippingWalletService $wallets) {}
    public function createDepositOrder(Tenant $tenant, User $user, float $amount): ShippingDepositOrder
    {
        if ($amount < 10000) throw new \InvalidArgumentException('Minimal deposit ongkir Rp10.000.');
        $order = ShippingDepositOrder::create(['tenant_id'=>$tenant->id,'order_no'=>'SDP-'.now()->format('YmdHis').'-'.Str::upper(Str::random(5)),'amount'=>$amount,'status'=>'pending','created_by'=>$user->id,'expired_at'=>now()->addDay()]);
        return $this->createMidtransSnap($order);
    }
    public function createMidtransSnap(ShippingDepositOrder $order): ShippingDepositOrder
    {
        $midtransOrderId = $this->stableMidtransOrderId($order);
        $payload = ['transaction_details'=>['order_id'=>$midtransOrderId,'gross_amount'=>(int)round((float)$order->amount)],'item_details'=>[['id'=>'shipping-deposit','price'=>(int)round((float)$order->amount),'quantity'=>1,'name'=>'Deposit Ongkir J&T']],'customer_details'=>['first_name'=>$order->tenant?->name ?: 'Tenant'],'expiry'=>['unit'=>'hour','duration'=>24]];
        $response = MidtransRequestFactory::make($this->snapBaseUrl(), $this->serverKey(), 'create_shipping_deposit', $midtransOrderId)
            ->withHeader('Idempotency-Key', MidtransRequestFactory::idempotencyKey($midtransOrderId))
            ->post('/snap/v1/transactions', $payload)->throw()->json();
        $order->update(['midtrans_order_id'=>$midtransOrderId,'snap_token'=>$response['token'] ?? null,'snap_redirect_url'=>$response['redirect_url'] ?? null]);
        return $order->refresh();
    }
    public function handleMidtransNotification(array $payload): ShippingDepositOrder
    {
        $this->verifySignature($payload);
        $midtransOrderId = (string) ($payload['order_id'] ?? '');
        $order = $this->findOrderByMidtransOrderId($midtransOrderId);

        if (blank($order->midtrans_order_id)) {
            $order->forceFill(['midtrans_order_id' => $midtransOrderId])->save();
        }

        return $this->markPaidIfValid($order, $payload);
    }

    public function syncMidtransStatus(ShippingDepositOrder $order): ShippingDepositOrder
    {
        if (blank($order->midtrans_order_id)) {
            return $order;
        }

        $payload = MidtransRequestFactory::make($this->apiBaseUrl(), $this->serverKey(), 'fetch_shipping_deposit_status', (string) $order->midtrans_order_id)
            ->get('/v2/'.rawurlencode((string) $order->midtrans_order_id).'/status')
            ->throw()
            ->json();

        return $this->markPaidIfValid($order, is_array($payload) ? $payload : []);
    }
    public function markPaidIfValid(ShippingDepositOrder $order, array $payload): ShippingDepositOrder
    {
        $status = (string)($payload['transaction_status'] ?? '');
        $fraud = (string)($payload['fraud_status'] ?? 'accept');
        $updates = ['raw_payload'=>$payload,'midtrans_transaction_id'=>$payload['transaction_id'] ?? $order->midtrans_transaction_id,'payment_type'=>$payload['payment_type'] ?? $order->payment_type];
        if (in_array($status, ['settlement','capture'], true) && $fraud !== 'deny') {
            $order->fill($updates + ['status'=>'paid','paid_at'=>$order->paid_at ?: now()])->save();
            $this->wallets->creditDeposit($order->tenant, $order);
        } elseif (in_array($status, ['expire'], true)) $order->update($updates + ['status'=>'expired']);
        elseif (in_array($status, ['cancel','deny','failure'], true)) $order->update($updates + ['status'=>'failed']);
        else $order->update($updates);
        return $order->refresh();
    }
    public function expirePendingOrder(ShippingDepositOrder $order): ShippingDepositOrder { if ($order->status === 'pending') $order->update(['status'=>'expired']); return $order; }
    private function findOrderByMidtransOrderId(string $midtransOrderId): ShippingDepositOrder
    {
        $order = ShippingDepositOrder::where('midtrans_order_id', $midtransOrderId)->first();
        if ($order) return $order;

        if (preg_match('/^SHIPDEP-(\d+)-/i', $midtransOrderId, $matches)) {
            $order = ShippingDepositOrder::find((int) $matches[1]);
            if ($order) return $order;
        }

        return ShippingDepositOrder::where('order_no', $midtransOrderId)->firstOrFail();
    }

    private function verifySignature(array $payload): void
    {
        if (! filter_var(config('services.midtrans.validate_signature', true), FILTER_VALIDATE_BOOLEAN)) return;
        $expected = hash('sha512', ($payload['order_id'] ?? '').($payload['status_code'] ?? '').($payload['gross_amount'] ?? '').$this->serverKey());
        if (! hash_equals($expected, (string)($payload['signature_key'] ?? ''))) throw new \RuntimeException('Signature Midtrans tidak valid.');
    }
    private function stableMidtransOrderId(ShippingDepositOrder $order): string
    {
        if (filled($order->midtrans_order_id)) return (string) $order->midtrans_order_id;
        $candidate = 'SHIPDEP-'.$order->id.'-'.Str::upper(Str::random(6));
        ShippingDepositOrder::query()->whereKey($order->getKey())->whereNull('midtrans_order_id')->update(['midtrans_order_id'=>$candidate]);
        return (string) $order->refresh()->midtrans_order_id;
    }
    private function serverKey(): string { return (string)(Setting::where('key', Setting::MIDTRANS_SERVER_KEY)->value('value') ?: config('services.midtrans.server_key')); }
    private function snapBaseUrl(): string { return filter_var(config('services.midtrans.is_production'), FILTER_VALIDATE_BOOLEAN) ? 'https://app.midtrans.com' : 'https://app.sandbox.midtrans.com'; }
    private function apiBaseUrl(): string { return filter_var(config('services.midtrans.is_production'), FILTER_VALIDATE_BOOLEAN) ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com'; }
}
