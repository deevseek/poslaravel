<?php

namespace Tests\Unit;

use App\Models\Warranty;
use PHPUnit\Framework\TestCase;

class WarrantyTest extends TestCase
{
    public function test_warranty_can_be_claimed_when_status_is_claimed_but_remaining_quota_exists(): void
    {
        $warranty = new Warranty([
            'status' => Warranty::STATUS_CLAIMED,
            'max_claims' => 3,
            'claims_used' => 1,
        ]);

        $this->assertTrue($warranty->canBeClaimed());
    }

    public function test_warranty_cannot_be_claimed_when_quota_is_exhausted(): void
    {
        $warranty = new Warranty([
            'status' => Warranty::STATUS_CLAIMED,
            'max_claims' => 2,
            'claims_used' => 2,
        ]);

        $this->assertFalse($warranty->canBeClaimed());
    }

    public function test_status_after_claim_usage_returns_claimed_when_quota_is_reached(): void
    {
        $warranty = new Warranty([
            'max_claims' => 2,
        ]);

        $this->assertSame(Warranty::STATUS_CLAIMED, $warranty->statusAfterClaimUsage(2));
    }

    public function test_status_after_claim_usage_returns_active_when_unlimited(): void
    {
        $warranty = new Warranty([
            'max_claims' => null,
        ]);

        $this->assertSame(Warranty::STATUS_ACTIVE, $warranty->statusAfterClaimUsage(99));
    }
}
