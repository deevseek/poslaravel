<?php

namespace App\Services\Jnt;

use App\Models\Shipment;
use Illuminate\Support\Str;

class JntStatusMapper
{
    public const MANIFEST_STATUS_CODES = ['101'];
    public static function isManifest(?string $statusCode, ?string $statusText = null, mixed $detail = null): bool
    {
        return in_array((string) $statusCode, self::MANIFEST_STATUS_CODES, true)
            || Str::contains(Str::lower(trim(($statusText ?? '').' '.(is_scalar($detail) ? $detail : json_encode($detail)))), ['manifes', 'manifest']);
    }
    public static function map(?string $statusCode, ?string $statusText): string
    {
        $code = (string) $statusCode;
        $text = Str::lower(trim($statusText ?? ''));

        return match (true) {
            $code === '101' || Str::contains($text, ['manifes', 'manifest']) => Shipment::STATUS_WAITING_PICKUP,
            in_array($code, ['162', '163'], true) || Str::contains($text, ['cancelled', 'canceled', 'dibatalkan']) => Shipment::STATUS_CANCELLED,
            in_array($code, ['401', '402'], true) || Str::contains($text, ['returned', 'return to sender', 'dikembalikan']) => Shipment::STATUS_RETURNED,
            in_array($code, ['150', '151', '152'], true) || Str::contains($text, ['problem', 'bermasalah', 'failed delivery']) => Shipment::STATUS_PROBLEM,
            $code === '200' || Str::contains($text, ['delivered', 'terkirim']) => Shipment::STATUS_DELIVERED,
            Str::contains($text, ['parcel picked up', 'picked up', 'pickup']) => Shipment::STATUS_PICKED_UP,
            default => Shipment::STATUS_IN_TRANSIT,
        };
    }
}
