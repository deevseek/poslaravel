<?php

namespace App\Services\Jnt;

use App\Models\Setting;
use App\Models\Shipment;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class JntShipmentService
{
    public function __construct(private JntClient $client) {}

    public function buildRatePayload(Request|array $data): array
    {
        $input = $data instanceof Request ? $data->all() : $data;
        return [
            'weight' => (string) min(max((float) ($input['weight_kg'] ?? 1), 0.1), 100),
            'sendSiteCode' => $this->normalizeTariffCode((string) $this->client->setting(Setting::JNT_SEND_SITE_CODE, env('JNT_SEND_SITE_CODE', ''))),
            'destAreaCode' => $this->normalizeTariffCode((string) ($input['dest_area_code'] ?? '')),
            'cusName' => $this->jntCustomerName(),
            'productType' => $this->normalizeTariffCode((string) $this->client->setting(Setting::JNT_DEFAULT_PRODUCT_TYPE, env('JNT_DEFAULT_PRODUCT_TYPE', 'EZ'))),
        ];
    }
    public function getRates(array $data): array
    {
        $payload = $this->buildRatePayload($data);
        if (blank($payload['sendSiteCode'])) {
            throw new \RuntimeException('JNT_SEND_SITE_CODE belum diisi; origin/titik kirim toko wajib berasal dari config/env, bukan mapping tujuan.');
        }
        if (blank($payload['destAreaCode'])) {
            throw new \RuntimeException('destAreaCode cek ongkir J&T belum diisi; tujuan wajib berasal dari mapping area J&T.');
        }
        foreach (['cusName', 'productType'] as $field) {
            if (blank($payload[$field])) {
                throw new \RuntimeException("Parameter {$field} cek ongkir J&T belum diisi.");
            }
        }

        return $this->client->rate($payload);
    }

    public function prepareShipmentFromTransaction(Transaction $transaction, array $checkoutData, array $quote): Shipment
    {
        $service = collect($quote['services'] ?? [])->firstWhere('id', $checkoutData['shipping_service_id'] ?? null) ?? collect($quote['services'] ?? [])->first();
        return Shipment::create([
            'transaction_id' => $transaction->id, 'provider' => 'jnt', 'provider_order_id' => $this->orderId($transaction),
            'status' => $transaction->payment_method === 'debt' ? Shipment::STATUS_PENDING_PAYMENT : Shipment::STATUS_PENDING_BILLING,
            'internal_status' => $transaction->payment_method === 'debt' ? Shipment::STATUS_PENDING_PAYMENT : Shipment::STATUS_PENDING_BILLING,
            'service_code' => $service['code'] ?? $service['name'] ?? null, 'service_name' => $service['name'] ?? 'J&T',
            'product_type' => $service['productType'] ?? $this->client->setting(Setting::JNT_DEFAULT_PRODUCT_TYPE, 'EZ'),
            'service_type' => (int) $this->client->setting(Setting::JNT_DEFAULT_SERVICE_TYPE, 1), 'express_type' => (string) $this->client->setting(Setting::JNT_DEFAULT_EXPRESS_TYPE, '1'),
            'shipping_cost' => (float) ($service['cost'] ?? 0), 'weight_kg' => min(max((float) ($quote['weight_kg'] ?? 1), 0.1), 100),
            'qty' => max(1, $transaction->items()->sum('quantity')), 'goods_value' => $transaction->subtotal,
            'goods_desc' => $this->buildGoodsDescription($transaction->items), 'item_name' => $this->client->sanitizeText($this->buildGoodsDescription($transaction->items), 50),
            'shipper_name' => Setting::getValue(Setting::JNT_SHIPPER_NAME, Setting::getValue(Setting::STORE_NAME, '')), 'shipper_contact' => Setting::getValue(Setting::JNT_SHIPPER_CONTACT, ''),
            'shipper_phone' => $this->phone((string) Setting::getValue(Setting::JNT_SHIPPER_PHONE, Setting::getValue(Setting::STORE_PHONE, ''))), 'shipper_address' => Setting::getValue(Setting::JNT_SHIPPER_ADDRESS, Setting::getValue(Setting::STORE_ADDRESS, '')),
            'origin_code' => $checkoutData['origin_code'] ?? Setting::getValue(Setting::JNT_ORIGIN_CODE, ''), 'send_site_code' => $quote['send_site_code'] ?? $this->client->setting(Setting::JNT_SEND_SITE_CODE, ''),
            'receiver_name' => $checkoutData['receiver_name'] ?? $transaction->customer?->name, 'receiver_phone' => $this->phone((string) ($checkoutData['receiver_phone'] ?? $transaction->customer?->phone ?? '')),
            'receiver_address' => $this->client->sanitizeText((string) ($checkoutData['receiver_address'] ?? $transaction->customer?->address ?? ''), 200), 'receiver_zip' => $checkoutData['receiver_zip'] ?: '00000',
            'destination_code' => $quote['destination_code'] ?? null, 'receiver_area' => $quote['receiver_area'] ?? null, 'dest_area_code' => $quote['dest_area_code'] ?? null, 'etd' => $service['etd'] ?? null,
        ]);
    }

    public function createBilling(Shipment $shipment): Shipment
    {
        try {
            $payload = $this->orderPayload($shipment); $shipment->update(['request_payload' => $payload, 'billing_requested_at' => now(), 'error_message' => null]);
            $response = $this->client->createOrder($payload); $detail = $response['detail'][0] ?? [];
            $shipment->update(['response_payload' => $response, 'awb_no' => $detail['awb_no'] ?? $shipment->awb_no, 'provider_order_id' => $detail['orderid'] ?? $shipment->provider_order_id, 'etd' => $detail['etd'] ?? $shipment->etd, 'status' => Shipment::STATUS_BILLING_CREATED, 'internal_status' => Shipment::STATUS_BILLING_CREATED, 'billed_at' => now()]);
        } catch (\Throwable $e) { $shipment->update(['status' => Shipment::STATUS_BILLING_FAILED, 'internal_status' => Shipment::STATUS_BILLING_FAILED, 'error_message' => $e->getMessage()]); }
        return $shipment->refresh();
    }
    public function syncTracking(Shipment $shipment): Shipment { $r=$this->client->track((string)$shipment->awb_no); $status=$this->mapJntStatus((string)($r['status_code']??''), (string)($r['detail']??'')); $shipment->update(['tracking_payload'=>$r,'tracking_history'=>$r['history']??[],'jnt_status_code'=>$r['status_code']??null,'status'=>$status,'internal_status'=>$status,'last_tracked_at'=>now(),'delivered_at'=>$status===Shipment::STATUS_DELIVERED?now():$shipment->delivered_at]); return $shipment->refresh(); }
    public function cancelShipment(Shipment $shipment, string $remark): Shipment { $r=$this->client->cancel((string)$shipment->provider_order_id,$remark); $shipment->update(['response_payload'=>$r,'status'=>Shipment::STATUS_CANCELLED,'internal_status'=>Shipment::STATUS_CANCELLED,'cancelled_at'=>now()]); return $shipment; }
    public function mapJntStatus(?string $statusCode, ?string $statusText): string { return match ((string)$statusCode) {'101'=>Shipment::STATUS_BILLING_CREATED,'100'=>Shipment::STATUS_IN_TRANSIT,'150','151','152'=>Shipment::STATUS_PROBLEM,'162','163'=>Shipment::STATUS_CANCELLED,'200'=>Shipment::STATUS_DELIVERED,'401','402'=>Shipment::STATUS_RETURNED,default=>Str::contains(Str::lower($statusText ?? ''),'deliver')?Shipment::STATUS_DELIVERED:Shipment::STATUS_IN_TRANSIT}; }
    public function buildGoodsDescription(Collection|array $items): string { return $this->client->sanitizeText(collect($items)->map(fn($i)=>$i->product->name ?? 'Barang')->take(3)->implode(', '), 40) ?: 'Barang POS'; }
    private function orderId(Transaction $t): string { $id=str_replace('/','-',$t->invoice_number); return strlen($id)<=20 ? $id : 'POS-'.$t->created_at->format('ymd').'-'.$t->id; }
    private function jntCustomerName(): string { return trim((string) ($this->client->setting(Setting::JNT_CUS_NAME, env('JNT_CUS_NAME')) ?: $this->client->setting(Setting::JNT_USERNAME, env('JNT_USERNAME', '')))); }
    private function normalizeTariffCode(string $value): string { return mb_strtoupper(trim($value)); }
    private function phone(string $p): string { $n=preg_replace('/\D+/','',$p) ?: ''; return str_starts_with($n,'0')?'+62'.substr($n,1):(str_starts_with($n,'62')?'+'.$n:$p); }
    private function orderPayload(Shipment $s): array { return ['username'=>$this->client->setting(Setting::JNT_USERNAME,env('JNT_USERNAME','')),'api_key'=>$this->client->setting(Setting::JNT_API_KEY,env('JNT_API_KEY','')),'orderid'=>$s->provider_order_id,'shipper_name'=>$s->shipper_name,'shipper_contact'=>$s->shipper_contact,'shipper_phone'=>$s->shipper_phone,'shipper_addr'=>$s->shipper_address,'origin_code'=>$s->origin_code,'receiver_name'=>$s->receiver_name,'receiver_phone'=>$s->receiver_phone,'receiver_addr'=>$s->receiver_address,'receiver_zip'=>$s->receiver_zip ?: '00000','destination_code'=>$s->destination_code,'receiver_area'=>$s->receiver_area,'qty'=>(string)$s->qty,'weight'=>(string)$s->weight_kg,'goodsdesc'=>$s->goods_desc,'servicetype'=>(string)$s->service_type,'insurance'=>(string)$s->insurance,'orderdate'=>now()->format('Y-m-d H:i:s'),'item_name'=>$s->item_name,'cod'=>(string)$s->cod,'sendstarttime'=>now()->format('Y-m-d H:i:s'),'sendendtime'=>now()->addDay()->format('Y-m-d H:i:s'),'expresstype'=>(string)$s->express_type,'goodsvalue'=>(string)$s->goods_value]; }
}
