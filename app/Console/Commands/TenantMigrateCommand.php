<?php

namespace App\Console\Commands;

use App\Tenancy\Models\Tenant;
use App\Tenancy\Support\TenantMigrationSynchronizer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

class TenantMigrateCommand extends Command
{
    protected $signature = 'tenant:migrate {--tenant=* : Run for specific tenant IDs} {--fresh}';

    protected $description = 'Run migrations for all tenants';

    public function handle(): int
    {
        $tenantIds = $this->option('tenant');
        $tenants = Tenant::query()
            ->when($tenantIds, fn ($query) => $query->whereIn('id', $tenantIds))
            ->get();

        foreach ($tenants as $tenant) {
            $this->line("Migrating tenant {$tenant->subdomain} ({$tenant->database_name})");

            Config::set('database.connections.tenant.database', $tenant->database_name);
            DB::purge('tenant');

            $synchronizer = new TenantMigrationSynchronizer();
            $synchronizer->syncExistingTables('tenant', Config::get('tenancy.tenant_migrations_paths', []));

            Artisan::call('migrate' . ($this->option('fresh') ? ':fresh' : ''), [
                '--database' => 'tenant',
                '--path' => Config::get('tenancy.tenant_migrations_paths'),
                '--realpath' => true,
                '--force' => true,
            ]);

            $this->line(Artisan::output());
        }

        return self::SUCCESS;
    }
}
