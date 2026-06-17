<?php

namespace Tests\Unit;

use App\Models\Setting;
use App\Services\Jnt\JntClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JntClientTest extends TestCase
{
    use RefreshDatabase;

    public function test_signature_uses_base64_encoded_md5_hex(): void
    {
        Setting::setValue(Setting::JNT_SIGNATURE_KEY, 'secret');
        $json = '{"weight":"1"}';

        $this->assertSame(base64_encode(md5($json.'secret')), app(JntClient::class)->sign($json));
    }
}
