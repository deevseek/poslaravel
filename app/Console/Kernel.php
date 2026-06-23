<?php

namespace App\Console;

use App\Console\Commands\TenantCreateCommand;
use App\Console\Commands\TenantDeactivateCommand;
use App\Console\Commands\TenantMigrateCommand;
use App\Console\Commands\TenantRegistrationMidtransSyncCommand;
use App\Console\Commands\TenantSeedCommand;
use App\Console\Commands\FaceApiCheckCommand;
use App\Console\Commands\InstallJntTestingCredentials;
use App\Console\Commands\JntTestCancelCommand;
use App\Console\Commands\JntTestOrderCommand;
use App\Console\Commands\JntTestTariffCommand;
use App\Console\Commands\JntTestTariffProductsCommand;
use App\Console\Commands\JntTestTrackCommand;
use App\Console\Commands\CorrectEmployeePartLoanFinanceCommand;
use App\Console\Commands\CreatePhotobookTestOrderCommand;
use App\Console\Commands\DebugPhotobookPackageCommand;
use App\Console\Commands\DebugPhotobookCleanBackgroundCommand;
use App\Console\Commands\CreatePhotobookTestPaymentCommand;
use App\Console\Commands\GeneratePhotobookDesignSchemaCommand;
use App\Console\Commands\DebugPhotobookIdmlTextsCommand;
use App\Console\Commands\GeneratePhotobookPagePreviewsCommand;
use App\Console\Commands\ReverbStartFallbackCommand;
use App\Console\Commands\ReleaseTenantReferralCommissionsCommand;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected $commands = [
        CorrectEmployeePartLoanFinanceCommand::class,
        CreatePhotobookTestOrderCommand::class,
        CreatePhotobookTestPaymentCommand::class,
        GeneratePhotobookDesignSchemaCommand::class,
        DebugPhotobookIdmlTextsCommand::class,
        GeneratePhotobookPagePreviewsCommand::class,
        DebugPhotobookPackageCommand::class,
        DebugPhotobookCleanBackgroundCommand::class,
        FaceApiCheckCommand::class,
        InstallJntTestingCredentials::class,
        JntTestCancelCommand::class,
        JntTestOrderCommand::class,
        JntTestTariffCommand::class,
        JntTestTariffProductsCommand::class,
        JntTestTrackCommand::class,
        ReverbStartFallbackCommand::class,
        TenantCreateCommand::class,
        TenantDeactivateCommand::class,
        TenantMigrateCommand::class,
        TenantRegistrationMidtransSyncCommand::class,
        TenantSeedCommand::class,
        ReleaseTenantReferralCommissionsCommand::class,
    ];

    protected function schedule(Schedule $schedule): void
    {
        $schedule->command('tenant-registrations:sync-midtrans')
            ->everyFiveMinutes()
            ->withoutOverlapping();

        $schedule->command('tenant-referrals:release-commissions')
            ->hourly()
            ->withoutOverlapping();
    }
}
