<?php

namespace App\Tenancy\Services;

use App\Tenancy\Models\Tenant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Symfony\Component\Process\Process;
use ZipArchive;

class DatabaseBackupService
{
    public function createFullBackup(): array
    {
        $this->ensureZipArchiveAvailable();

        $timestamp = Carbon::now()->format('Ymd_His');
        $backupRoot = storage_path('app/backups');
        $tempDir = $backupRoot.'/tmp/full_'.$timestamp;
        $zipPath = $backupRoot.'/full_backup_'.$timestamp.'.zip';

        File::ensureDirectoryExists($tempDir);
        File::ensureDirectoryExists($backupRoot);

        $tenants = Tenant::query()->orderBy('id')->get(['id', 'name', 'subdomain', 'database_name', 'status']);

        $centralConnection = config('tenancy.central_connection', 'mysql');
        $centralConfig = $this->resolveConnectionConfig($centralConnection, 'central');
        $centralDatabase = $this->resolveDatabaseName($centralConfig, 'central');

        $this->dumpDatabase($centralConfig, $centralDatabase, $tempDir.'/central.sql');

        $tenantDumpDir = $tempDir.'/tenants';
        File::ensureDirectoryExists($tenantDumpDir);

        $tenantConnectionName = config('tenancy.tenant_connection', 'tenant');
        $tenantBaseConfig = $this->resolveConnectionConfig($tenantConnectionName, 'tenant');

        $tenantManifest = [];

        foreach ($tenants as $tenant) {
            if (! $tenant->database_name) {
                continue;
            }

            $safeName = preg_replace('/[^A-Za-z0-9_-]/', '_', $tenant->subdomain ?: 'tenant_'.$tenant->id);
            $dumpFile = $tenantDumpDir.'/'.$safeName.'.sql';

            $this->dumpDatabase($tenantBaseConfig, (string) $tenant->database_name, $dumpFile);

            $tenantManifest[] = [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'subdomain' => $tenant->subdomain,
                'database_name' => $tenant->database_name,
                'status' => $tenant->status,
                'dump_file' => 'tenants/'.$safeName.'.sql',
            ];
        }

        File::put($tempDir.'/manifest.json', json_encode([
            'generated_at' => Carbon::now()->toIso8601String(),
            'central_database' => $centralDatabase,
            'central_dump_file' => 'central.sql',
            'tenant_count' => count($tenantManifest),
            'tenants' => $tenantManifest,
            'restore_notes' => [
                '1. Import file central.sql ke database central.',
                '2. Import setiap file pada folder tenants/ ke database tenant masing-masing sesuai manifest.json.',
                '3. Setelah import selesai, seluruh data tenant dan status tenant mengikuti data di database central.',
            ],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Gagal membuat arsip backup.');
        }

        $this->addDirectoryToZip($zip, $tempDir, '');
        $zip->close();

        File::deleteDirectory($tempDir);

        return [
            'path' => $zipPath,
            'filename' => basename($zipPath),
            'tenant_count' => count($tenantManifest),
            'central_database' => $centralDatabase,
        ];
    }

    public function importFullBackup(UploadedFile $backupFile): array
    {
        $this->ensureZipArchiveAvailable();

        $backupRoot = storage_path('app/backups');
        $tempDir = $backupRoot.'/tmp/restore_'.Carbon::now()->format('Ymd_His').'_'.bin2hex(random_bytes(5));
        File::ensureDirectoryExists($tempDir);

        try {
            $zip = new ZipArchive();
            if ($zip->open($backupFile->getRealPath()) !== true) {
                throw new RuntimeException('File backup tidak dapat dibuka. Pastikan file ZIP valid.');
            }

            if (! $zip->extractTo($tempDir)) {
                $zip->close();
                throw new RuntimeException('Gagal mengekstrak file backup.');
            }
            $zip->close();

            $manifestPath = $tempDir.'/manifest.json';
            if (! File::exists($manifestPath)) {
                throw new RuntimeException('manifest.json tidak ditemukan di dalam backup.');
            }

            $manifest = json_decode((string) File::get($manifestPath), true);
            if (! is_array($manifest)) {
                throw new RuntimeException('Format manifest.json tidak valid.');
            }

            $centralDumpFile = (string) ($manifest['central_dump_file'] ?? '');
            if ($centralDumpFile === '') {
                throw new RuntimeException('Informasi central_dump_file pada manifest.json tidak valid.');
            }

            $centralSqlPath = $tempDir.'/'.$centralDumpFile;
            if (! File::exists($centralSqlPath)) {
                throw new RuntimeException('File dump central tidak ditemukan: '.$centralDumpFile);
            }

            $centralConnection = config('tenancy.central_connection', 'mysql');
            $centralConfig = $this->resolveConnectionConfig($centralConnection, 'central');
            $centralDatabase = $this->resolveDatabaseName($centralConfig, 'central');

            $this->createDatabaseIfMissing($centralConfig, $centralDatabase);
            $this->importDatabase($centralConfig, $centralDatabase, $centralSqlPath);

            $tenantConnectionName = config('tenancy.tenant_connection', 'tenant');
            $tenantConfig = $this->resolveConnectionConfig($tenantConnectionName, 'tenant');

            $tenantCount = 0;
            foreach ((array) ($manifest['tenants'] ?? []) as $tenant) {
                if (! is_array($tenant)) {
                    continue;
                }

                $tenantDatabase = isset($tenant['database_name']) ? (string) $tenant['database_name'] : '';
                $dumpFile = isset($tenant['dump_file']) ? (string) $tenant['dump_file'] : '';

                if ($tenantDatabase === '' || $dumpFile === '') {
                    continue;
                }

                $tenantSqlPath = $tempDir.'/'.$dumpFile;
                if (! File::exists($tenantSqlPath)) {
                    throw new RuntimeException('File dump tenant tidak ditemukan: '.$dumpFile);
                }

                $this->createDatabaseIfMissing($tenantConfig, $tenantDatabase);
                $this->importDatabase($tenantConfig, $tenantDatabase, $tenantSqlPath);
                $tenantCount++;
            }

            return [
                'central_database' => $centralDatabase,
                'tenant_count' => $tenantCount,
            ];
        } finally {
            File::deleteDirectory($tempDir);
        }
    }

    private function dumpDatabase(array $connection, string $databaseName, string $outputFile): void
    {
        $command = array_merge(
            ['mysqldump', '--single-transaction', '--skip-lock-tables', '--routines', '--triggers'],
            $this->buildConnectionArguments($connection),
            [$databaseName]
        );

        $process = new Process($command);
        $process->setTimeout(300);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException(sprintf(
                'Backup database [%s] gagal: %s',
                $databaseName,
                trim($process->getErrorOutput()) ?: trim($process->getOutput()) ?: 'Perintah mysqldump gagal dijalankan.'
            ));
        }

        File::put($outputFile, $process->getOutput());
    }

    private function createDatabaseIfMissing(array $connection, string $databaseName): void
    {
        $command = implode(' ', array_merge(
            ['mysql'],
            $this->buildConnectionArguments($connection),
            ['-e', escapeshellarg(sprintf('CREATE DATABASE IF NOT EXISTS `%s`', str_replace('`', '``', $databaseName)))]
        ));

        $process = Process::fromShellCommandline($command);
        $process->setTimeout(120);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException(sprintf(
                'Gagal menyiapkan database [%s]: %s',
                $databaseName,
                trim($process->getErrorOutput()) ?: trim($process->getOutput()) ?: 'Perintah mysql gagal dijalankan.'
            ));
        }
    }

    private function importDatabase(array $connection, string $databaseName, string $sqlFilePath): void
    {
        $command = implode(' ', array_merge(
            ['mysql'],
            $this->buildConnectionArguments($connection),
            [escapeshellarg($databaseName), '<', escapeshellarg($sqlFilePath)]
        ));

        $process = Process::fromShellCommandline($command);
        $process->setTimeout(600);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException(sprintf(
                'Import database [%s] gagal: %s',
                $databaseName,
                trim($process->getErrorOutput()) ?: trim($process->getOutput()) ?: 'Perintah mysql import gagal dijalankan.'
            ));
        }
    }

    private function resolveConnectionConfig(string $connectionName, string $label): array
    {
        $config = config("database.connections.{$connectionName}");

        if (! is_array($config)) {
            throw new RuntimeException("Konfigurasi koneksi database {$label} [{$connectionName}] tidak ditemukan.");
        }

        return $config;
    }

    private function resolveDatabaseName(array $connection, string $label): string
    {
        $databaseName = (string) ($connection['database'] ?? '');

        if ($databaseName === '') {
            throw new RuntimeException("Nama database {$label} belum diatur.");
        }

        return $databaseName;
    }

    private function buildConnectionArguments(array $connection): array
    {
        $arguments = [
            '--host='.(string) ($connection['host'] ?? '127.0.0.1'),
            '--port='.(string) ($connection['port'] ?? '3306'),
            '--user='.(string) ($connection['username'] ?? 'root'),
            '--password='.(string) ($connection['password'] ?? ''),
        ];

        if (! empty($connection['unix_socket'])) {
            $arguments[] = '--socket='.(string) $connection['unix_socket'];
        }

        return $arguments;
    }

    private function addDirectoryToZip(ZipArchive $zip, string $directory, string $prefix): void
    {
        $items = File::allFiles($directory);

        foreach ($items as $file) {
            $relativePath = ltrim($prefix.'/'.str_replace($directory, '', $file->getPathname()), '/');
            $zip->addFile($file->getPathname(), str_replace('\\', '/', $relativePath));
        }
    }

    private function ensureZipArchiveAvailable(): void
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi ZipArchive belum tersedia di server.');
        }
    }
}
