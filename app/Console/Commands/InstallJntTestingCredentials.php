<?php

namespace App\Console\Commands;

use App\Models\Setting;
use Illuminate\Console\Command;

class InstallJntTestingCredentials extends Command
{
    protected $signature = 'jnt:install-testing-credentials';
    protected $description = 'Install J&T testing credentials from environment variables into tenant settings.';

    public function handle(): int
    {
        $keys = [
            Setting::JNT_ENABLED => 'JNT_ENABLED',
            Setting::JNT_ENV => 'JNT_ENV',
            Setting::JNT_ORDER_ENDPOINT => 'JNT_ORDER_ENDPOINT',
            Setting::JNT_TARIFF_ENDPOINT => 'JNT_TARIFF_ENDPOINT',
            Setting::JNT_TRACK_ENDPOINT => 'JNT_TRACK_ENDPOINT',
            Setting::JNT_CANCEL_ENDPOINT => 'JNT_CANCEL_ENDPOINT',
            Setting::JNT_USERNAME => 'JNT_USERNAME',
            Setting::JNT_API_KEY => 'JNT_API_KEY',
            Setting::JNT_ORDER_KEY => 'JNT_ORDER_KEY',
            Setting::JNT_TARIFF_KEY => 'JNT_TARIFF_KEY',
            Setting::JNT_CANCEL_KEY => 'JNT_CANCEL_KEY',
            Setting::JNT_CUS_NAME => 'JNT_CUS_NAME',
            Setting::JNT_ECCOMPANY_ID => 'JNT_ECCOMPANY_ID',
            Setting::JNT_TRACK_BASIC_USERNAME => 'JNT_TRACK_BASIC_USERNAME',
            Setting::JNT_TRACK_BASIC_PASSWORD => 'JNT_TRACK_BASIC_PASSWORD',
            Setting::JNT_SHIPPER_NAME => 'JNT_SHIPPER_NAME',
            Setting::JNT_SHIPPER_CONTACT => 'JNT_SHIPPER_CONTACT',
            Setting::JNT_SHIPPER_PHONE => 'JNT_SHIPPER_PHONE',
            Setting::JNT_SHIPPER_ADDRESS => 'JNT_SHIPPER_ADDRESS',
            Setting::JNT_ORIGIN_CODE => 'JNT_ORIGIN_CODE',
            Setting::JNT_SEND_SITE_CODE => 'JNT_SEND_SITE_CODE',
            Setting::JNT_DEFAULT_SERVICE_TYPE => 'JNT_DEFAULT_SERVICE_TYPE',
            Setting::JNT_DEFAULT_EXPRESS_TYPE => 'JNT_DEFAULT_EXPRESS_TYPE',
            Setting::JNT_DEFAULT_PRODUCT_TYPE => 'JNT_DEFAULT_PRODUCT_TYPE',
        ];

        foreach ($keys as $settingKey => $envKey) {
            $value = env($envKey);
            if ($value !== null) {
                Setting::setValue($settingKey, (string) $value);
            }
        }

        $enabled = filter_var(env('JNT_ENABLED', false), FILTER_VALIDATE_BOOLEAN);
        $endpointsConfigured = filled(env('JNT_ORDER_ENDPOINT')) && filled(env('JNT_TARIFF_ENDPOINT')) && filled(env('JNT_TRACK_ENDPOINT')) && filled(env('JNT_CANCEL_ENDPOINT'));
        $keysConfigured = filled(env('JNT_API_KEY')) && filled(env('JNT_ORDER_KEY')) && filled(env('JNT_TARIFF_KEY')) && filled(env('JNT_CANCEL_KEY')) && filled(env('JNT_TRACK_BASIC_PASSWORD'));

        $this->line('J&T enabled: '.($enabled ? 'yes' : 'no'));
        $this->line('env: '.(env('JNT_ENV', 'sandbox') ?: 'sandbox'));
        $this->line('endpoints configured: '.($endpointsConfigured ? 'yes' : 'no'));
        $this->line('username: '.$this->mask((string) env('JNT_USERNAME', '')));
        $this->line('keys configured: '.($keysConfigured ? 'yes' : 'no'));

        return self::SUCCESS;
    }

    private function mask(string $value): string
    {
        if ($value === '') {
            return '(empty)';
        }

        if (mb_strlen($value) <= 6) {
            return str_repeat('*', mb_strlen($value));
        }

        return mb_substr($value, 0, 3).'******'.mb_substr($value, -6);
    }
}
