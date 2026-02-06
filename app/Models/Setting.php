<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    public const STORE_NAME = 'store_name';
    public const STORE_ADDRESS = 'store_address';
    public const STORE_PHONE = 'store_phone';
    public const STORE_EMAIL = 'store_email';
    public const STORE_HOURS = 'store_hours';
    public const TRANSACTION_PREFIX = 'transaction_prefix';
    public const TRANSACTION_PADDING = 'transaction_padding';
    public const SERVICE_TRANSACTION_PREFIX = 'service_transaction_prefix';
    public const SERVICE_TRANSACTION_PADDING = 'service_transaction_padding';
    public const STORE_LOGO_PATH = 'store_logo_path';
    public const STORE_LATITUDE = 'store_latitude';
    public const STORE_LONGITUDE = 'store_longitude';
    public const HRD_WORK_START = 'hrd_work_start';
    public const HRD_WORK_END = 'hrd_work_end';
    public const TENANT_DEFAULT_PLAN_ID = 'tenant_default_plan_id';
    public const TENANT_DEFAULT_STATUS = 'tenant_default_status';
    public const TENANT_DEFAULT_FEATURES = 'tenant_default_features';
    public const TENANT_PAYMENT_BANK_NAME = 'tenant_payment_bank_name';
    public const TENANT_PAYMENT_ACCOUNT_NAME = 'tenant_payment_account_name';
    public const TENANT_PAYMENT_ACCOUNT_NUMBER = 'tenant_payment_account_number';

    protected $fillable = [
        'key',
        'value',
    ];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        return static::query()->where('key', $key)->value('value') ?? $default;
    }

    public static function setValue(string $key, mixed $value): self
    {
        return static::updateOrCreate(['key' => $key], ['value' => (string) $value]);
    }

    public static function getNumericValue(string $key): ?float
    {
        $value = static::getValue($key);

        if ($value === null) {
            return null;
        }

        if (is_string($value)) {
            $normalized = str_replace(',', '.', trim($value));

            return is_numeric($normalized) ? (float) $normalized : null;
        }

        return is_numeric($value) ? (float) $value : null;
    }
}
