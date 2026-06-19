<?php

namespace App\Services\Jnt;

use App\Models\Shipment;
use Illuminate\Support\Str;

class JntStatusMapper
{
    public const MANIFEST_STATUS_CODES = ['101'];
    public static function isManifest(?string $statusCode, ?string $statusText = null, mixed $detail = null): bool
    {
        return in_array((string)$statusCode, self::MANIFEST_STATUS_CODES, true) || Str::contains(Str::lower(trim(($statusText ?? '').' '.(is_scalar($detail) ? $detail : json_encode($detail)))), 'manifest');
    }
    public static function map(?string $statusCode, ?string $statusText): string
    {
        return match ((string)$statusCode) {'101'=>Shipment::STATUS_BILLING_CREATED,'100'=>Shipment::STATUS_IN_TRANSIT,'150','151','152'=>Shipment::STATUS_PROBLEM,'162','163'=>Shipment::STATUS_CANCELLED,'200'=>Shipment::STATUS_DELIVERED,'401','402'=>Shipment::STATUS_RETURNED,default=>Str::contains(Str::lower($statusText ?? ''),'deliver')?Shipment::STATUS_DELIVERED:Shipment::STATUS_IN_TRANSIT};
    }
}
