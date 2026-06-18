<?php

namespace Tests\Unit;

use App\Models\Setting;
use App\Services\Jnt\JntShipmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JntShipmentServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_tariff_payload_matches_jnt_documentation_fields(): void
    {
        Setting::setValue(Setting::JNT_SEND_SITE_CODE, ' jakarta ');
        Setting::setValue(Setting::JNT_CUS_NAME, 'CUSTOMER-NAME');
        Setting::setValue(Setting::JNT_DEFAULT_PRODUCT_TYPE, 'ez');

        $payload = app(JntShipmentService::class)->buildRatePayload([
            'weight_kg' => 1.25,
            'dest_area_code' => ' kalideres ',
        ]);

        $this->assertSame([
            'weight' => '1.25',
            'sendSiteCode' => 'JAKARTA',
            'destAreaCode' => 'KALIDERES',
            'cusName' => 'CUSTOMER-NAME',
            'productType' => 'EZ',
        ], $payload);
    }

    public function test_tariff_payload_uses_mapping_send_site_code_when_provided(): void
    {
        Setting::setValue(Setting::JNT_SEND_SITE_CODE, 'GLOBAL');
        Setting::setValue(Setting::JNT_CUS_NAME, 'CUSTOMER-NAME');

        $payload = app(JntShipmentService::class)->buildRatePayload([
            'weight_kg' => 1,
            'send_site_code' => ' mapped-origin ',
            'dest_area_code' => ' destination ',
        ]);

        $this->assertSame('MAPPED-ORIGIN', $payload['sendSiteCode']);
        $this->assertSame('DESTINATION', $payload['destAreaCode']);
    }
    public function test_tariff_customer_name_falls_back_to_jnt_username(): void
    {
        Setting::setValue(Setting::JNT_SEND_SITE_CODE, 'JAKARTA');
        Setting::setValue(Setting::JNT_CUS_NAME, '');
        Setting::setValue(Setting::JNT_USERNAME, 'PROFESIONALSERVIS');

        $payload = app(JntShipmentService::class)->buildRatePayload([
            'weight_kg' => 1,
            'dest_area_code' => 'KALIDERES',
        ]);

        $this->assertSame('PROFESIONALSERVIS', $payload['cusName']);
    }

}
