<?php

namespace App\Tenancy\Support;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class TenantMigrationSynchronizer
{
    public function syncExistingTables(string $connection, array $paths): void
    {
        if (! Schema::connection($connection)->hasTable('migrations')) {
            Artisan::call('migrate:install', ['--database' => $connection]);
        }

        $existingMigrations = DB::connection($connection)->table('migrations')->pluck('migration')->all();
        $existingLookup = array_flip($existingMigrations);
        $batch = (int) DB::connection($connection)->table('migrations')->max('batch');
        $batch = $batch > 0 ? $batch + 1 : 1;

        $pending = [];

        foreach (array_filter($paths) as $path) {
            $resolvedPath = realpath($path);

            if (! $resolvedPath) {
                continue;
            }

            foreach (glob($resolvedPath . '/*.php') as $file) {
                $migration = pathinfo($file, PATHINFO_FILENAME);

                if (isset($existingLookup[$migration])) {
                    continue;
                }

                $contents = File::get($file);
                preg_match_all("/Schema::create\\(['\"]([^'\"]+)['\"]/", $contents, $matches);

                if (empty($matches[1])) {
                    continue;
                }

                $tables = array_unique($matches[1]);
                $allExist = true;

                foreach ($tables as $table) {
                    if (! Schema::connection($connection)->hasTable($table)) {
                        $allExist = false;
                        break;
                    }
                }

                if ($allExist) {
                    $pending[] = $migration;
                }
            }
        }

        if ($pending === []) {
            return;
        }

        $records = [];

        foreach ($pending as $migration) {
            $records[] = [
                'migration' => $migration,
                'batch' => $batch,
            ];
        }

        DB::connection($connection)->table('migrations')->insert($records);
    }
}
