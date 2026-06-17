<?php

namespace Tests\Unit;

use App\Services\TenantReferralCommissionService;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class TenantReferralCommissionServiceTest extends TestCase
{
    public function test_referral_url_uses_central_domain_instead_of_current_tenant_subdomain(): void
    {
        Config::set('app.url', 'https://antcom.profesionalservis.my.id');
        Config::set('app.domain', 'profesionalservis.my.id');

        $url = app(TenantReferralCommissionService::class)->referralUrl('SCIENCEC6360');

        $this->assertSame('https://profesionalservis.my.id/?ref=SCIENCEC6360', $url);
    }
}
