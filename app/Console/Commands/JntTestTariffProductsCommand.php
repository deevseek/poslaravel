<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Services\Jnt\JntClient;
use App\Services\Jnt\JntShipmentService;
use Illuminate\Console\Command;

class JntTestTariffProductsCommand extends Command
{
    protected $signature = 'jnt:test-tariff-products {--send= : J&T sendSiteCode/origin tariff code} {--dest= : J&T destAreaCode} {--weight=1 : Package weight in kg}';
    protected $description = 'Test J&T tariff for every enabled product type.';

    public function handle(JntClient $client, JntShipmentService $service): int
    {
        $sendSiteCode = $this->normalize((string) $this->option('send'));
        $destAreaCode = $this->normalize((string) $this->option('dest'));

        if ($sendSiteCode === '' || $destAreaCode === '') {
            $this->error('Options --send and --dest wajib diisi.');

            return self::FAILURE;
        }

        $cusName = trim((string) ($client->platformSetting(Setting::JNT_CUS_NAME, env('JNT_CUS_NAME')) ?: $client->platformSetting(Setting::JNT_USERNAME, env('JNT_USERNAME', ''))));
        if ($cusName === '') {
            $this->error('JNT_CUS_NAME atau JNT_USERNAME wajib diisi.');

            return self::FAILURE;
        }

        $productTypes = collect($service->enabledProductTypes())
            ->merge(['ECO', 'JSD'])
            ->map(fn ($type) => $this->normalize((string) $type))
            ->filter()
            ->unique()
            ->values();

        foreach ($productTypes as $productType) {
            $response = $client->rate([
                'weight' => (string) min(max((float) $this->option('weight'), 0.1), 100),
                'sendSiteCode' => $sendSiteCode,
                'destAreaCode' => $destAreaCode,
                'cusName' => $cusName,
                'productType' => $productType,
            ]);

            $services = collect($response['services'] ?? []);
            if ($services->isEmpty()) {
                $this->line($productType.' -> skipped (kosong)');
                continue;
            }

            foreach ($services as $row) {
                $this->line(($row['productType'] ?? $productType).' -> cost '.($row['cost'] ?? '0'));
            }
        }

        return self::SUCCESS;
    }

    private function normalize(string $value): string
    {
        return mb_strtoupper(trim($value));
    }
}
