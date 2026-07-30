<?php

namespace App\Services\Jnt;

use App\Models\Setting;
use App\Models\Shipment;
use App\Models\Transaction;
use App\Services\Shipping\ShippingWalletService;
use App\Tenancy\Support\TenantManager;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class JntShipmentService
{
    public function __construct(private JntClient $client, private ?ShippingWalletService $wallets = null, private ?TenantManager $tenantManager = null) {}

    public function buildRatePayload(Request|array $data): array
    {
        $input = $data instanceof Request ? $data->all() : $data;
        return [
            'weight' => (string) min(max((float) ($input['weight_kg'] ?? 1), 0.1), 100),
            'sendSiteCode' => $this->normalizeTariffCode((string) $this->client->tenantSetting(Setting::JNT_SEND_SITE_CODE, '')),
            'destAreaCode' => $this->normalizeTariffCode((string) ($input['dest_area_code'] ?? '')),
            'cusName' => $this->jntCustomerName(),
            'productType' => $this->defaultProductType(),
        ];
    }
    public function getRates(array $data): array
    {
        $payload = $this->buildRatePayload($data);
        if (blank($payload['sendSiteCode'])) {
            throw new \RuntimeException('Origin J&T toko belum diisi. Lengkapi Origin Code dan Send Site Code J&T pada pengaturan toko.');
        }
        if (blank($payload['destAreaCode'])) {
            throw new \RuntimeException('destAreaCode cek ongkir J&T belum diisi; tujuan wajib berasal dari mapping area J&T.');
        }
        foreach (['cusName', 'productType'] as $field) {
            if (blank($payload[$field])) {
                throw new \RuntimeException("Parameter {$field} cek ongkir J&T belum diisi.");
            }
        }

        $services = [];
        $rawResponses = [];

        try {
            foreach ($this->enabledProductTypes() as $productType) {
                $productPayload = array_merge($payload, ['productType' => $productType]);
                $rate = $this->client->rate($productPayload);
                $productServices = collect($rate['services'] ?? [])->map(fn ($service) => $this->normalizeRateService($service, $productType))->values()->all();

                Log::info('J&T tariff product type checked', [
                    'product_type' => $productType,
                    'send_site_code' => $productPayload['sendSiteCode'],
                    'dest_area_code' => $productPayload['destAreaCode'],
                    'found_services' => count($productServices),
                ]);

                if ($productServices === []) {
                    $rawResponses[$productType] = $rate['raw'] ?? null;
                    continue;
                }

                array_push($services, ...$productServices);
                $rawResponses[$productType] = $rate['raw'] ?? null;
            }

            return ['services' => $services, 'raw' => $rawResponses, 'request' => $payload + ['productTypes' => $this->enabledProductTypes()]];
        } catch (\Throwable $e) {
            if ($this->shouldFallbackRate($e) && filter_var($this->client->tenantSetting(Setting::JNT_FALLBACK_ENABLED, false), FILTER_VALIDATE_BOOLEAN)) {
                return ['services' => [[
                    'id' => (string) Str::uuid(),
                    'code' => 'MANUAL',
                    'name' => $this->client->tenantSetting(Setting::JNT_FALLBACK_SERVICE_NAME, 'J&T Manual') ?: 'J&T Manual',
                    'product_type' => $this->defaultProductType(),
                    'cost' => (float) $this->client->tenantSetting(Setting::JNT_FALLBACK_COST, 0),
                    'etd' => $this->client->tenantSetting(Setting::JNT_FALLBACK_ETD, null),
                    'is_fallback' => true,
                    'warning' => 'Tarif J&T API belum aktif, menggunakan ongkir manual sementara.',
                ]], 'raw' => ['fallback' => true, 'error' => $e->getMessage()], 'request' => $payload, 'is_fallback' => true, 'warning' => 'Tarif J&T API belum aktif, menggunakan ongkir manual sementara.'];
            }
            throw $e;
        }
    }

    public function prepareShipmentFromTransaction(Transaction $transaction, array $checkoutData, array $quote): Shipment
    {
        $service = collect($quote['services'] ?? [])->firstWhere('id', $checkoutData['shipping_service_id'] ?? null) ?? collect($quote['services'] ?? [])->first();
        if (blank($this->client->tenantSetting(Setting::JNT_ORIGIN_CODE, '')) || blank($this->client->tenantSetting(Setting::JNT_SEND_SITE_CODE, ''))) {
            throw new \RuntimeException('Origin J&T toko belum diisi. Lengkapi Origin Code dan Send Site Code J&T pada pengaturan toko.');
        }
        return Shipment::create([
            'transaction_id' => $transaction->id, 'provider' => 'jnt', 'provider_order_id' => $this->orderId($transaction),
            'status' => $transaction->payment_method === 'debt' ? Shipment::STATUS_PENDING_PAYMENT : Shipment::STATUS_PENDING_BILLING,
            'internal_status' => $transaction->payment_method === 'debt' ? Shipment::STATUS_PENDING_PAYMENT : Shipment::STATUS_PENDING_BILLING,
            'service_code' => $service['code'] ?? $service['name'] ?? null, 'service_name' => $service['name'] ?? 'J&T',
            'product_type' => $service['product_type'] ?? $service['productType'] ?? $this->defaultProductType(),
            'service_type' => 1, 'express_type' => (string) ($service['product_type'] ?? $service['productType'] ?? $this->client->platformSetting(Setting::JNT_DEFAULT_EXPRESS_TYPE, '1')),
            'shipping_cost' => (float) ($service['cost'] ?? 0), 'weight_kg' => min(max((float) ($quote['weight_kg'] ?? 1), 0.1), 100),
            'qty' => max(1, $transaction->items()->sum('quantity')), 'goods_value' => $transaction->subtotal,
            'goods_desc' => $this->buildGoodsDescription($transaction->items), 'item_name' => $this->client->sanitizeText($this->buildGoodsDescription($transaction->items), 50),
            'shipper_name' => $this->tenantPickup(Setting::JNT_SHIPPER_NAME, Setting::STORE_NAME), 'shipper_contact' => $this->tenantPickup(Setting::JNT_SHIPPER_CONTACT, Setting::STORE_PHONE),
            'shipper_phone' => $this->phone((string) $this->tenantPickup(Setting::JNT_SHIPPER_PHONE, Setting::STORE_PHONE)), 'shipper_address' => $this->client->sanitizeText((string) $this->tenantPickup(Setting::JNT_SHIPPER_ADDRESS, Setting::STORE_ADDRESS), 200),
            'origin_code' => $this->normalizeTariffCode((string) $this->client->tenantSetting(Setting::JNT_ORIGIN_CODE, '')), 'send_site_code' => $this->normalizeTariffCode((string) ($quote['send_site_code'] ?? $this->client->tenantSetting(Setting::JNT_SEND_SITE_CODE, ''))),
            'receiver_name' => $checkoutData['receiver_name'] ?? $transaction->customer?->name, 'receiver_phone' => $this->phone((string) ($checkoutData['receiver_phone'] ?? $transaction->customer?->phone ?? '')),
            'receiver_address' => $this->client->sanitizeText((string) ($checkoutData['receiver_address'] ?? $transaction->customer?->address ?? ''), 200), 'receiver_zip' => $checkoutData['receiver_zip'] ?: '00000',
            'destination_code' => $this->normalizeTariffCode((string) ($quote['destination_code'] ?? '')), 'receiver_area' => $this->normalizeTariffCode((string) ($quote['receiver_area'] ?? '')), 'dest_area_code' => $this->normalizeTariffCode((string) ($quote['dest_area_code'] ?? '')), 'etd' => $service['etd'] ?? null, 'wallet_status' => 'not_reserved', 'request_payload' => ['is_fallback' => (bool) ($service['is_fallback'] ?? false), 'quote_id' => $quote['id'] ?? null],
        ]);
    }

    public function createBilling(Shipment $shipment, ?int $serviceType = null): Shipment
    {
        if (filled($shipment->awb_no)) {
            return $shipment;
        }

        $serviceType ??= (int) $shipment->service_type;
        if (! in_array($serviceType, [1, 6], true)) {
            throw new \InvalidArgumentException('Service type J&T harus 1 (pickup) atau 6 (kirim ke gerai).');
        }

        try {
            $shipment->service_type = $serviceType;
            $payload = $this->orderPayload($shipment);
            $shipment->update(['service_type' => $serviceType, 'request_payload' => $payload, 'billing_requested_at' => now(), 'error_message' => null]);

            $response = $this->client->createOrder($payload);
            $detail = $response['detail'][0] ?? [];
            $awbNo = $detail['awb_no'] ?? null;
            if (blank($awbNo)) {
                throw new \RuntimeException('Order API J&T sukses tetapi awb_no tidak ditemukan di response.');
            }

            $status = $serviceType === 1 ? Shipment::STATUS_WAITING_PICKUP : Shipment::STATUS_AWAITING_DROPOFF;
            $shipment->update(['response_payload' => $response, 'awb_no' => $awbNo, 'provider_order_id' => $detail['orderid'] ?? $shipment->provider_order_id, 'etd' => $detail['etd'] ?? $shipment->etd, 'status' => $status, 'internal_status' => $status, 'wallet_status' => 'awaiting_transit', 'billed_at' => now()]);
            $shipment->transaction?->update(['shipping_status' => $status, 'shipping_awb_no' => $awbNo, 'shipping_provider' => 'jnt']);
        } catch (\Throwable $e) {
            $shipment->update(['status' => Shipment::STATUS_BILLING_FAILED, 'internal_status' => Shipment::STATUS_BILLING_FAILED, 'wallet_status' => 'failed', 'error_message' => $e->getMessage()]);
            $shipment->transaction?->update(['shipping_status'=>Shipment::STATUS_BILLING_FAILED, 'shipping_provider'=>'jnt']);
            throw $e;
        }
        return $shipment->refresh();
    }
    public function syncTracking(Shipment $shipment): Shipment
    {
        try {
            $response = $this->client->track((string) $shipment->awb_no);
        } catch (\Throwable $e) {
            $shipment->update(['error_message' => $e->getMessage(), 'last_tracked_at' => now()]);

            return $shipment->refresh();
        }

        [$statusCode, $statusText] = $this->latestTrackingStatus($response);
        $status = JntStatusMapper::map($statusCode, $statusText);

        $shipment->update([
            'tracking_payload' => $response,
            'tracking_history' => $this->trackingHistory($response),
            'jnt_status_code' => $statusCode ?: null,
            'status' => $status,
            'internal_status' => $status,
            'last_tracked_at' => now(),
            'delivered_at' => $status === Shipment::STATUS_DELIVERED ? now() : $shipment->delivered_at,
        ]);
        $shipment->transaction?->update(['shipping_status' => $status, 'shipping_awb_no' => $shipment->awb_no, 'shipping_provider' => 'jnt']);
        if (in_array($status, [Shipment::STATUS_IN_TRANSIT, Shipment::STATUS_DELIVERED], true) && ! $shipment->wallet_capture_transaction_id && ($tenant = $this->tenantManager?->current())) {
            ($this->wallets ?? app(ShippingWalletService::class))->captureReservedShipment($tenant, $shipment->refresh()->load('transaction'));
        }

        return $shipment->refresh();
    }
    public function cancelShipment(Shipment $shipment, string $remark): Shipment { try { $r=$this->client->cancel((string)$shipment->provider_order_id,$remark); } catch (\Throwable $e) { $shipment->update(['error_message'=>$e->getMessage()]); return $shipment->refresh(); } if (($tenant = $this->tenantManager?->current()) && ! $shipment->wallet_capture_transaction_id) { ($this->wallets ?? app(ShippingWalletService::class))->releaseReservedShipment($tenant, $shipment->load('transaction')); } $shipment->update(['response_payload'=>$r,'status'=>Shipment::STATUS_CANCELLED,'internal_status'=>Shipment::STATUS_CANCELLED,'cancelled_at'=>now()]); $shipment->transaction?->update(['shipping_status'=>Shipment::STATUS_CANCELLED,'shipping_provider'=>'jnt']); return $shipment; }
    public function mapJntStatus(?string $statusCode, ?string $statusText): string { return JntStatusMapper::map($statusCode, $statusText); }
    public function buildGoodsDescription(Collection|array $items): string { return $this->client->sanitizeText(collect($items)->map(fn($i)=>$i->product->name ?? 'Barang')->take(3)->implode(', '), 40) ?: 'Barang POS'; }
    private function orderId(Transaction $t): string { $id=str_replace('/','-',$t->invoice_number); return strlen($id)<=20 ? $id : 'POS-'.$t->created_at->format('ymd').'-'.$t->id; }
    private function enabledProductTypes(): array
    {
        $configured = (string) $this->client->platformSetting(Setting::JNT_ENABLED_PRODUCT_TYPES, env('JNT_ENABLED_PRODUCT_TYPES', ''));
        $types = $this->parseProductTypes($configured);

        if ($types !== []) {
            return $types;
        }

        if ($this->isProfesionalServisAccount()) {
            return ['EZ', 'JND'];
        }

        return [$this->defaultProductType()];
    }

    private function defaultProductType(): string { return $this->normalizeTariffCode((string) $this->client->platformSetting(Setting::JNT_DEFAULT_PRODUCT_TYPE, env('JNT_DEFAULT_PRODUCT_TYPE', 'EZ'))) ?: 'EZ'; }
    private function parseProductTypes(string $value): array { return collect(explode(',', $value))->map(fn ($type) => $this->normalizeTariffCode($type))->filter()->unique()->values()->all(); }
    private function isProfesionalServisAccount(): bool { return $this->normalizeTariffCode($this->jntCustomerName()) === 'PROFESIONALSERVIS'; }
    private function normalizeRateService(mixed $service, string $productType): array { $row = is_array($service) ? $service : []; $code = $this->normalizeTariffCode((string) ($row['code'] ?? $row['productType'] ?? $row['product_type'] ?? $row['name'] ?? $productType)); return ['id' => (string) Str::uuid(), 'code' => $code ?: $productType, 'name' => (string) ($row['name'] ?? $row['serviceName'] ?? $row['productType'] ?? $productType), 'product_type' => $productType, 'cost' => (float) ($row['cost'] ?? $row['price'] ?? $row['tariff'] ?? $row['freight'] ?? 0), 'etd' => $row['etd'] ?? $row['deliveryTime'] ?? null, 'is_fallback' => false]; }
    private function jntCustomerName(): string { return trim((string) ($this->client->platformSetting(Setting::JNT_CUS_NAME, env('JNT_CUS_NAME')) ?: $this->client->platformSetting(Setting::JNT_USERNAME, env('JNT_USERNAME', '')))); }
    private function normalizeTariffCode(string $value): string { return mb_strtoupper(trim($value)); }
    private function phone(string $p): string { $n=preg_replace('/\D+/','',$p) ?: ''; return str_starts_with($n,'0')?'+62'.substr($n,1):(str_starts_with($n,'62')?'+'.$n:$p); }
    private function tenantPickup(string $key, string $fallbackKey): mixed { return $this->client->tenantSetting($key) ?: $this->client->tenantSetting($fallbackKey, ''); }
    private function shouldFallbackRate(\Throwable $e): bool { $m = strtolower($e->getMessage()); return str_contains($m, 'authorization') || str_contains($m, 'timeout') || str_contains($m, 'connection') || str_contains($m, 'invalid'); }

    private function trackingString(mixed $value): string
    {
        if (is_scalar($value) || $value === null) {
            return trim((string) $value);
        }

        if (is_array($value)) {
            foreach (['status_code', 'status', 'detail', 'message', 'desc', 'scanstatus', 'scan_status'] as $key) {
                if (array_key_exists($key, $value)) {
                    $normalized = $this->trackingString($value[$key]);
                    if ($normalized !== '') {
                        return $normalized;
                    }
                }
            }

            foreach ($value as $item) {
                $normalized = $this->trackingString($item);
                if ($normalized !== '') {
                    return $normalized;
                }
            }
        }

        return '';
    }

    /**
     * Resolve the current tracking status, preferring event collections over the
     * response envelope used by older versions of the J&T API.
     *
     * @return array{0: string, 1: string}
     */
    private function latestTrackingStatus(array $response): array
    {
        foreach (['history', 'details'] as $source) {
            $entries = $response[$source] ?? null;
            if (! is_array($entries) || $entries === []) {
                continue;
            }

            // Some responses return a single detail object rather than a list.
            if (! array_is_list($entries)) {
                $entries = [$entries];
            }

            $entry = collect($entries)
                ->filter(fn ($item) => is_array($item))
                ->sortByDesc(function (array $item): int {
                    $timestamp = strtotime((string) ($item['date_time'] ?? ''));

                    return $timestamp === false ? PHP_INT_MIN : $timestamp;
                })
                ->first();

            if (is_array($entry)) {
                return $this->trackingStatusFrom($entry);
            }
        }

        return $this->trackingStatusFrom($response);
    }

    /** @return array{0: string, 1: string} */
    private function trackingStatusFrom(array $data): array
    {
        $code = $data['status_code'] ?? $data['scan_status_code'] ?? $data['code'] ?? null;
        $text = $data['status'] ?? $data['scan_status'] ?? $data['scanstatus'] ?? $data['detail'] ?? $data['note'] ?? null;

        return [$this->trackingString($code), $this->trackingString($text)];
    }

    private function trackingHistory(array $response): array
    {
        $history = $response['history'] ?? $response['details'] ?? $response['detail'] ?? [];

        return is_array($history) ? $history : [];
    }

    private function orderPayload(Shipment $s): array
    {
        $this->validateShipment($s);
        $sendStartTime = $s->send_start_time ?: now();
        $sendEndTime = $s->send_end_time ?: $sendStartTime->copy()->addDay();

        return ['username'=>$this->client->platformSetting(Setting::JNT_USERNAME,env('JNT_USERNAME','')),'api_key'=>$this->client->platformSetting(Setting::JNT_API_KEY,env('JNT_API_KEY','')),'orderid'=>$s->provider_order_id,'shipper_name'=>$s->shipper_name,'shipper_contact'=>$s->shipper_contact,'shipper_phone'=>$s->shipper_phone,'shipper_addr'=>$s->shipper_address,'origin_code'=>$s->origin_code,'receiver_name'=>$s->receiver_name,'receiver_phone'=>$s->receiver_phone,'receiver_addr'=>$s->receiver_address,'receiver_zip'=>$s->receiver_zip ?: '00000','destination_code'=>$s->destination_code,'receiver_area'=>$s->receiver_area,'qty'=>(string)$s->qty,'weight'=>(string)$s->weight_kg,'goodsdesc'=>$s->goods_desc,'servicetype'=>(string)$s->service_type,'insurance'=>(string)$s->insurance,'orderdate'=>now()->format('Y-m-d H:i:s'),'item_name'=>$s->item_name,'cod'=>(string)$s->cod,'sendstarttime'=>$sendStartTime->format('Y-m-d H:i:s'),'sendendtime'=>$sendEndTime->format('Y-m-d H:i:s'),'expresstype'=>(string)$s->express_type,'goodsvalue'=>(string)$s->goods_value];
    }
    private function validateShipment(Shipment $s): void {
        foreach (['origin_code','destination_code','receiver_area','send_site_code','dest_area_code'] as $field) { if (blank($s->{$field})) throw new \RuntimeException('Data mapping J&T belum lengkap: '.$field); $s->{$field} = $this->normalizeTariffCode((string) $s->{$field}); }
        foreach (['shipper_phone','receiver_phone'] as $field) { if (! preg_match('/^\+62\d{8,12}$/', (string) $s->{$field})) throw new \RuntimeException('Format '.$field.' harus +62 dan maksimal 15 karakter.'); }
        if ($s->weight_kg < 0.1 || $s->weight_kg > 100) throw new \RuntimeException('Berat J&T harus 0.1 sampai 100 kg.');
        $s->goods_desc = $this->client->sanitizeText((string) $s->goods_desc, 40); $s->item_name = $this->client->sanitizeText((string) $s->item_name, 50);
    }
}
