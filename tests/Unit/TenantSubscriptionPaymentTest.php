<?php

namespace Tests\Unit;

use App\Tenancy\Models\TenantSubscriptionPayment;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TenantSubscriptionPaymentTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_pending_redirect_is_reusable_before_local_expiry(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-03 12:00:00'));

        $payment = new TenantSubscriptionPayment([
            'status' => 'pending',
            'redirect_url' => 'https://app.midtrans.com/snap/v2/vtweb/token',
            'transaction_status' => 'pending',
        ]);
        $payment->created_at = now()->subHours(TenantSubscriptionPayment::RENEWAL_LINK_LIFETIME_HOURS)->addMinute();

        $this->assertTrue($payment->hasReusableRedirectUrl());
    }

    public function test_pending_redirect_is_not_reusable_after_local_expiry(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-03 12:00:00'));

        $payment = new TenantSubscriptionPayment([
            'status' => 'pending',
            'redirect_url' => 'https://app.midtrans.com/snap/v2/vtweb/token',
            'transaction_status' => 'pending',
        ]);
        $payment->created_at = now()->subHours(TenantSubscriptionPayment::RENEWAL_LINK_LIFETIME_HOURS);

        $this->assertTrue($payment->isRedirectExpired());
        $this->assertFalse($payment->hasReusableRedirectUrl());
    }

    public function test_closed_midtrans_status_is_not_reusable(): void
    {
        $payment = new TenantSubscriptionPayment([
            'status' => 'pending',
            'redirect_url' => 'https://app.midtrans.com/snap/v2/vtweb/token',
            'transaction_status' => 'expire',
        ]);
        $payment->created_at = now();

        $this->assertTrue($payment->hasClosedTransactionStatus());
        $this->assertFalse($payment->hasReusableRedirectUrl());
    }
}
