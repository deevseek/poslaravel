<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Tenancy\Models\Tenant;
use App\Tenancy\Support\TenantManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class InstallJntTestingCredentials extends Command
{
    protected $signature = 'jnt:install-testing-credentials {--tenant= : Optional tenant subdomain for pickup/origin settings only}';
    protected $description = 'Show/install J&T platform env values and optional tenant pickup settings without hardcoded demo credentials.';

    public function handle(TenantManager $tenantManager): int
    {
        $this->warn('Credential testing/production harus berasal dari dashboard J&T dan harus authorized oleh tim J&T. Command ini tidak menganggap credential demo sebagai kebenaran final.');

        $platformKeys = ['JNT_MODE','JNT_ENABLED','JNT_ENV','JNT_ORDER_ENDPOINT','JNT_TARIFF_ENDPOINT','JNT_TRACK_ENDPOINT','JNT_CANCEL_ENDPOINT','JNT_USERNAME','JNT_API_KEY','JNT_ORDER_KEY','JNT_TARIFF_KEY','JNT_CANCEL_KEY','JNT_CUS_NAME','JNT_ECCOMPANY_ID','JNT_TRACK_BASIC_USERNAME','JNT_TRACK_BASIC_PASSWORD','JNT_DEFAULT_SERVICE_TYPE','JNT_DEFAULT_EXPRESS_TYPE','JNT_DEFAULT_PRODUCT_TYPE','JNT_ENABLED_PRODUCT_TYPES'];
        foreach ($platformKeys as $envKey) {
            $value = env($envKey);
            if ($value !== null) {
                DB::connection(config('tenancy.central_connection', config('database.default')))->table('settings')->updateOrInsert(['key' => strtolower($envKey)], ['value' => (string) $value, 'updated_at' => now(), 'created_at' => now()]);
            }
            $this->line($envKey.': '.$this->mask((string) $value));
        }

        if ($slug = $this->option('tenant')) {
            $tenant = Tenant::where('subdomain', $slug)->firstOrFail();
            $tenantManager->switchToTenantConnection($tenant);
            foreach ([Setting::JNT_SHIPPER_NAME=>'JNT_SHIPPER_NAME',Setting::JNT_SHIPPER_CONTACT=>'JNT_SHIPPER_CONTACT',Setting::JNT_SHIPPER_PHONE=>'JNT_SHIPPER_PHONE',Setting::JNT_SHIPPER_ADDRESS=>'JNT_SHIPPER_ADDRESS',Setting::JNT_ORIGIN_CODE=>'JNT_ORIGIN_CODE',Setting::JNT_SEND_SITE_CODE=>'JNT_SEND_SITE_CODE'] as $key => $envKey) {
                if (($value = env($envKey)) !== null) Setting::setValue($key, (string) $value);
                $this->line('tenant '.$key.': '.$this->mask((string) env($envKey)));
            }
        } else {
            $this->line('Pickup/origin tenant tidak ditulis. Gunakan --tenant=slug untuk mengisi tenant DB tertentu.');
        }

        return self::SUCCESS;
    }

    private function mask(string $value): string { return $value === '' ? '(empty)' : (mb_strlen($value) <= 6 ? str_repeat('*', mb_strlen($value)) : mb_substr($value,0,3).'******'.mb_substr($value,-3)); }
}
