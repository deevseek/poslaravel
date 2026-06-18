<?php

namespace App\Console\Commands;

use App\Models\JntAreaMapping;
use App\Models\Setting;
use App\Services\Jnt\JntClient;
use App\Tenancy\Support\TenantManager;
use Illuminate\Support\Str;

class JntTestOrderCommand extends BaseJntTestCommand
{
    protected $signature = 'jnt:test-order {--tenant= : Tenant subdomain} {--mapping-id= : Central J&T mapping id}';
    protected $description = 'Test J&T order creation for a tenant using tenant pickup and central mapping.';

    public function handle(TenantManager $tenantManager, JntClient $client): int
    {
        $this->switchTenant($tenantManager);

        $mapping = JntAreaMapping::where('is_active', true)->findOrFail($this->option('mapping-id'));
        $originCode = $client->tenantSetting(Setting::JNT_ORIGIN_CODE);
        if (blank($originCode) || blank($client->tenantSetting(Setting::JNT_SEND_SITE_CODE))) {
            $this->error('Origin J&T toko belum diisi. Lengkapi Origin Code dan Send Site Code J&T pada pengaturan toko.');
            return self::FAILURE;
        }

        $payload = [
            'username' => $client->platformSetting(Setting::JNT_USERNAME, env('JNT_USERNAME', '')),
            'api_key' => $client->platformSetting(Setting::JNT_API_KEY, env('JNT_API_KEY', '')),
            'orderid' => 'TST'.now()->format('ymdHis'),
            'shipper_name' => $client->tenantSetting(Setting::JNT_SHIPPER_NAME, $client->tenantSetting(Setting::STORE_NAME, 'Test Store')),
            'shipper_contact' => $client->tenantSetting(Setting::JNT_SHIPPER_CONTACT, $client->tenantSetting(Setting::STORE_PHONE, '+6281234567890')),
            'shipper_phone' => $this->phone((string) $client->tenantSetting(Setting::JNT_SHIPPER_PHONE, $client->tenantSetting(Setting::STORE_PHONE, '+6281234567890'))),
            'shipper_addr' => Str::limit((string) $client->tenantSetting(Setting::JNT_SHIPPER_ADDRESS, $client->tenantSetting(Setting::STORE_ADDRESS, 'Alamat toko')), 200, ''),
            'origin_code' => mb_strtoupper((string) $originCode),
            'receiver_name' => 'Test Receiver',
            'receiver_phone' => '+6281234567890',
            'receiver_addr' => 'Alamat penerima test',
            'receiver_zip' => $mapping->postal_code ?: '00000',
            'destination_code' => mb_strtoupper((string) $mapping->destination_code),
            'receiver_area' => mb_strtoupper((string) $mapping->receiver_area),
            'qty' => '1',
            'weight' => '1',
            'goodsdesc' => 'Barang Test',
            'servicetype' => (string) $client->platformSetting(Setting::JNT_DEFAULT_SERVICE_TYPE, 1),
            'insurance' => '0',
            'orderdate' => now()->format('Y-m-d H:i:s'),
            'item_name' => 'Barang Test',
            'cod' => '0',
            'sendstarttime' => now()->format('Y-m-d H:i:s'),
            'sendendtime' => now()->addDay()->format('Y-m-d H:i:s'),
            'expresstype' => (string) $client->platformSetting(Setting::JNT_DEFAULT_EXPRESS_TYPE, '1'),
            'goodsvalue' => '1000',
        ];

        $this->line(json_encode($this->safe($client->createOrder($payload)), JSON_PRETTY_PRINT));

        return self::SUCCESS;
    }

    private function phone(string $phone): string
    {
        $number = preg_replace('/\D+/', '', $phone) ?: '';

        return str_starts_with($number, '0') ? '+62'.substr($number, 1) : (str_starts_with($number, '62') ? '+'.$number : $phone);
    }
}
