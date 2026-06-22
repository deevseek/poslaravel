<?php

namespace App\Tenancy\Services;

use App\Models\Setting;
use App\Models\Role;
use App\Models\User;
use App\Tenancy\Models\Subscription;
use App\Tenancy\Models\SubscriptionPlan;
use App\Tenancy\Models\Tenant;
use App\Tenancy\Support\TenantMigrationSynchronizer;
use App\Tenancy\Support\TenantManager;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class TenantProvisioningService
{
    public function __construct(private TenantManager $tenantManager)
    {
    }

    public function provision(array $payload): Tenant
    {
        $centralConnection = Config::get('tenancy.central_connection', 'mysql');
        $settings = Setting::on($centralConnection)
            ->whereIn('key', [
                Setting::TENANT_DEFAULT_PLAN_ID,
                Setting::TENANT_DEFAULT_STATUS,
                Setting::TENANT_DEFAULT_FEATURES,
            ])->pluck('value', 'key');
        $planId = $payload['plan_id'] ?? $this->resolveDefaultPlan($settings);
        $featureOverrides = $this->resolveFeatureOverrides($payload, $settings, $planId);
        $status = $this->resolveDefaultStatus($settings);
        $subdomain = Str::slug($payload['subdomain']);
        $databaseName = $this->makeDatabaseName($subdomain, $centralConnection);

        $this->createTenantDatabase($databaseName, $centralConnection);
        $this->runMigrations($databaseName);
        $this->seedTenant($databaseName, $payload, $centralConnection);

        $tenant = DB::connection($centralConnection)->transaction(function () use ($payload, $databaseName, $subdomain, $planId, $status, $featureOverrides) {
            $tenant = Tenant::create([
                'name' => $payload['name'],
                'subdomain' => $subdomain,
                'database_name' => $databaseName,
                'status' => $payload['status'] ?? $status,
                'plan_id' => $planId,
                'feature_overrides' => $featureOverrides,
                'official_partner_name' => $payload['official_partner_name'] ?? null,
                'official_partner_logo_path' => $payload['official_partner_logo_path'] ?? null,
            ]);

            $this->attachSubscription($tenant, $planId);

            return $tenant;
        });

        return $tenant;
    }

    protected function createTenantDatabase(string $databaseName, string $centralConnection): void
    {
        DB::connection($centralConnection)->statement(
            "CREATE DATABASE IF NOT EXISTS `{$databaseName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
        );
    }

    protected function runMigrations(string $databaseName): void
    {
        Config::set('database.connections.tenant.database', $databaseName);
        DB::purge('tenant');
        DB::reconnect('tenant');

        $synchronizer = new TenantMigrationSynchronizer();
        $synchronizer->syncExistingTables('tenant', Config::get('tenancy.tenant_migrations_paths', []));

        $this->callArtisanOrFail('migrate', [
            '--database' => 'tenant',
            '--path' => Config::get('tenancy.tenant_migrations_paths'),
            '--realpath' => true,
            '--force' => true,
        ]);
    }

    protected function seedTenant(string $databaseName, array $payload, string $centralConnection): void
    {
        $manager = $this->tenantManager;
        $manager->switchToTenantConnection(new Tenant(['database_name' => $databaseName]));
        $tenantConnection = Config::get('tenancy.tenant_connection', 'tenant');

        foreach (Config::get('tenancy.seeders', []) as $seeder) {
            $this->callArtisanOrFail('db:seed', [
                '--class' => $seeder,
                '--database' => 'tenant',
                '--force' => true,
            ]);
        }

        $ownerRoleId = Role::on($tenantConnection)->where('slug', 'owner')->value('id');

        $password = $payload['password'] ?? $payload['password_hash'] ?? Str::password(32);

        $user = User::on($tenantConnection)->create([
            'name' => $payload['admin_name'] ?? $payload['name'],
            'email' => $payload['email'],
            'password' => $password,
        ]);

        if (! empty($payload['password_hash'])) {
            $user->forceFill(['password' => $payload['password_hash']])->save();
        }

        $user->forceFill(['email_verified_at' => now()])->save();

        if ($ownerRoleId) {
            $user->roles()->sync([$ownerRoleId]);
        }

        Config::set('database.default', $centralConnection);
        DB::purge($centralConnection);
        DB::reconnect($centralConnection);
    }

    protected function attachSubscription(Tenant $tenant, ?int $planId): void
    {
        if (! $planId) {
            return;
        }

        $plan = SubscriptionPlan::find($planId);

        if (! $plan) {
            return;
        }

        Subscription::create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'start_date' => now(),
            'end_date' => $this->calculateSubscriptionEndDate(now(), (string) $plan->billing_cycle),
            'status' => 'active',
        ]);
    }

    protected function calculateSubscriptionEndDate(Carbon $startDate, string $billingCycle): Carbon
    {
        $cycle = strtolower(trim($billingCycle));

        return match (true) {
            str_contains($cycle, 'tahun'), str_contains($cycle, 'year'), str_contains($cycle, 'annual') => $startDate->copy()->addYear(),
            str_contains($cycle, 'minggu'), str_contains($cycle, 'week') => $startDate->copy()->addWeek(),
            default => $startDate->copy()->addMonth(),
        };
    }

    protected function makeDatabaseName(string $subdomain, string $centralConnection): string
    {
        $prefix = Config::get('tenancy.tenant_database_prefix', 'tenant_');
        $centralDatabase = Config::get("database.connections.{$centralConnection}.database");
        $centralPrefix = null;

        if (is_string($centralDatabase) && str_contains($centralDatabase, '_')) {
            $centralPrefix = Str::before($centralDatabase, '_') . '_';
        }

        if ($centralPrefix && ! Str::startsWith($prefix, $centralPrefix)) {
            $prefix = $centralPrefix . $prefix;
        }

        return $prefix . $subdomain;
    }

    protected function callArtisanOrFail(string $command, array $arguments = []): void
    {
        $exitCode = Artisan::call($command, $arguments);

        if ($exitCode !== 0) {
            $output = trim(Artisan::output());
            $message = $output !== '' ? $output : "Command {$command} failed.";

            throw new RuntimeException($message);
        }
    }


    protected function resolveFeatureOverrides(array $payload, $settings, ?int $planId): ?array
    {
        if (array_key_exists('feature_overrides', $payload)) {
            return is_array($payload['feature_overrides']) ? $payload['feature_overrides'] : null;
        }

        if ($planId) {
            $planFeatures = SubscriptionPlan::query()->whereKey($planId)->value('features');

            if (is_array($planFeatures)) {
                return $planFeatures;
            }
        }

        return $this->resolveDefaultFeatures($settings);
    }

    protected function resolveDefaultStatus($settings): string
    {
        $status = $settings[Setting::TENANT_DEFAULT_STATUS] ?? 'active';

        if (! in_array($status, ['active', 'suspended'], true)) {
            return 'active';
        }

        return $status;
    }

    protected function resolveDefaultPlan($settings): ?int
    {
        $planId = $settings[Setting::TENANT_DEFAULT_PLAN_ID] ?? null;

        if ($planId === null || $planId === '') {
            return null;
        }

        return (int) $planId;
    }

    protected function resolveDefaultFeatures($settings): ?array
    {
        $rawFeatures = $settings[Setting::TENANT_DEFAULT_FEATURES] ?? null;

        if ($rawFeatures === null || $rawFeatures === '') {
            return null;
        }

        $decoded = json_decode($rawFeatures, true);

        return is_array($decoded) ? $decoded : null;
    }
}
