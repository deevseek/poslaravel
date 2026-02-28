<?php

namespace App\Tenancy\Services;

use App\Tenancy\Models\Tenant;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Symfony\Component\Process\Process;
use ZipArchive;

class DatabaseBackupService
{
    public function createFullBackup(): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi ZipArchive belum tersedia di server.');
        }

        $timestamp = Carbon::now()->format('Ymd_His');
        $backupRoot = storage_path('app/backups');
        $tempDir = $backupRoot.'/tmp/full_'.$timestamp;
        $zipPath = $backupRoot.'/full_backup_'.$timestamp.'.zip';

        File::ensureDirectoryExists($tempDir);
        File::ensureDirectoryExists($backupRoot);

        $tenants = Tenant::query()->orderBy('id')->get(['id', 'name', 'subdomain', 'database_name', 'status']);

        $centralConnection = config('tenancy.central_connection', 'mysql');
        $centralConfig = config("database.connections.{$centralConnection}");

        if (! is_array($centralConfig)) {
            throw new RuntimeException("Konfigurasi koneksi database central [{$centralConnection}] tidak ditemukan.");
        }

        $centralDatabase = (string) ($centralConfig['database'] ?? '');

        if ($centralDatabase === '') {
            throw new RuntimeException('Nama database central belum diatur.');
        }

        $this->dumpDatabase($centralConfig, $centralDatabase, $tempDir.'/central.sql');

        $tenantDumpDir = $tempDir.'/tenants';
        File::ensureDirectoryExists($tenantDumpDir);

        $tenantBaseConfig = config('database.connections.'.config('tenancy.tenant_connection', 'tenant'));

        if (! is_array($tenantBaseConfig)) {
            throw new RuntimeException('Konfigurasi koneksi database tenant tidak ditemukan.');
        }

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

    private function dumpDatabase(array $connection, string $databaseName, string $outputFile): void
    {
        $host = (string) ($connection['host'] ?? '127.0.0.1');
        $port = (string) ($connection['port'] ?? '3306');
        $username = (string) ($connection['username'] ?? 'root');
        $password = (string) ($connection['password'] ?? '');

        $command = [
            'mysqldump',
            '--single-transaction',
            '--skip-lock-tables',
            '--routines',
            '--triggers',
            '--host='.$host,
            '--port='.$port,
            '--user='.$username,
            '--password='.$password,
            $databaseName,
        ];

        if (! empty($connection['unix_socket'])) {
            $command[] = '--socket='.(string) $connection['unix_socket'];
        }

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

    private function addDirectoryToZip(ZipArchive $zip, string $directory, string $prefix): void
    {
        $items = File::allFiles($directory);

        foreach ($items as $file) {
            $relativePath = ltrim($prefix.'/'.str_replace($directory, '', $file->getPathname()), '/');
            $zip->addFile($file->getPathname(), str_replace('\\', '/', $relativePath));
        }
    }
}
