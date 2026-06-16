<?php

namespace App\Console\Commands;

use App\Services\TenantReferralCommissionService;
use Illuminate\Console\Command;

class ReleaseTenantReferralCommissionsCommand extends Command
{
    protected $signature = 'tenant-referrals:release-commissions';
    protected $description = 'Release pending tenant referral commissions after hold period.';
    public function handle(TenantReferralCommissionService $service): int
    {
        $count = $service->releaseAvailableCommissions();
        $this->info("{$count} komisi referral tenant dirilis menjadi available.");
        return self::SUCCESS;
    }
}
