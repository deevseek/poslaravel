<?php

namespace App\Tenancy\Services;

use App\Tenancy\Models\Tenant;
use App\Tenancy\Models\TenantFaceService;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;

class TenantFaceRecognitionManager
{
    public function createForTenant(Tenant $tenant): TenantFaceService
    {
        $centralConnection = Config::get('tenancy.central_connection', 'mysql');

        return DB::connection($centralConnection)->transaction(function () use ($tenant) {
            $existing = TenantFaceService::where('tenant_id', $tenant->id)->first();

            if ($existing) {
                return $existing;
            }

            $port = $this->nextAvailablePort();
            $apiKey = Str::random(64);
            $tenantDir = $this->tenantDirectory($tenant->id);

            $this->provisionTemplate($tenantDir);
            $envPath = $this->writeEnvFile($tenantDir, $tenant->id, $port, $apiKey);
            $serviceName = $this->serviceName($tenant->id);
            $serviceFilePath = $this->systemdServicePath($serviceName);

            $this->writeSystemdService($serviceFilePath, [
                'TENANT_ID' => (string) $tenant->id,
                'RUN_AS_USER' => $this->systemUser(),
                'RUN_AS_GROUP' => $this->systemGroup(),
                'WORKDIR' => $tenantDir,
                'ENV_FILE' => $envPath,
                'PYTHON_BIN' => $this->pythonBinary(),
                'PORT' => (string) $port,
            ]);
            $this->reloadSystemd();

            return TenantFaceService::create([
                'tenant_id' => $tenant->id,
                'api_key' => $apiKey,
                'port' => $port,
                'base_path' => $tenantDir,
                'service_name' => $serviceName,
                'status' => 'stopped',
            ]);
        });
    }

    public function start(TenantFaceService $service): void
    {
        $this->runSystemctl(['start', $service->service_name]);
        $service->forceFill(['status' => 'running'])->save();
    }

    public function stop(TenantFaceService $service): void
    {
        $this->runSystemctl(['stop', $service->service_name]);
        $service->forceFill(['status' => 'stopped'])->save();
    }

    public function restart(TenantFaceService $service): void
    {
        $this->runSystemctl(['restart', $service->service_name]);
        $service->forceFill(['status' => 'running'])->save();
    }

    public function delete(TenantFaceService $service): void
    {
        $this->runSystemctl(['stop', $service->service_name], allowFailure: true);
        $this->runSystemctl(['disable', $service->service_name], allowFailure: true);

        $serviceFilePath = $this->systemdServicePath($service->service_name);
        if (File::exists($serviceFilePath)) {
            File::delete($serviceFilePath);
        }

        $this->reloadSystemd();

        if (File::exists($service->base_path)) {
            File::deleteDirectory($service->base_path);
        }

        $service->delete();
    }

    protected function provisionTemplate(string $tenantDir): void
    {
        $templateDir = base_path('fastapi/tenant-template');

        if (! File::exists($templateDir)) {
            throw new RuntimeException('FastAPI template directory not found.');
        }

        File::ensureDirectoryExists($tenantDir);
        File::copyDirectory($templateDir, $tenantDir);
        File::ensureDirectoryExists($tenantDir . '/storage');
    }

    protected function writeEnvFile(string $tenantDir, int $tenantId, int $port, string $apiKey): string
    {
        $envPath = $tenantDir . '/.env';
        $env = implode("\n", [
            "TENANT_ID={$tenantId}",
            "API_KEY={$apiKey}",
            "PORT={$port}",
        ]);

        File::put($envPath, $env . "\n");

        return $envPath;
    }

    protected function writeSystemdService(string $serviceFilePath, array $replacements): void
    {
        $templatePath = base_path('deploy/systemd/face-tenant-template.service');

        if (! File::exists($templatePath)) {
            throw new RuntimeException('Systemd template not found.');
        }

        $contents = File::get($templatePath);

        foreach ($replacements as $key => $value) {
            $contents = str_replace('{{' . $key . '}}', $value, $contents);
        }

        File::put($serviceFilePath, $contents);
        $this->runSystemctl(['enable', basename($serviceFilePath)]);
    }

    protected function reloadSystemd(): void
    {
        $this->runSystemctl(['daemon-reload']);
    }

    protected function runSystemctl(array $arguments, bool $allowFailure = false): void
    {
        $process = new Process(array_merge(['systemctl'], $arguments));
        $process->run();

        if (! $allowFailure && ! $process->isSuccessful()) {
            throw new RuntimeException($process->getErrorOutput() ?: 'Failed to run systemctl.');
        }
    }

    protected function nextAvailablePort(): int
    {
        $basePort = (int) config('face_recognition_tenant.base_port', 8100);
        $currentMax = (int) TenantFaceService::max('port');

        if ($currentMax < $basePort) {
            return $basePort + 1;
        }

        return $currentMax + 1;
    }

    protected function tenantDirectory(int $tenantId): string
    {
        $basePath = (string) config('face_recognition_tenant.base_path', storage_path('face-recognition/tenants'));

        return rtrim($basePath, '/') . '/tenant-' . $tenantId;
    }

    protected function serviceName(int $tenantId): string
    {
        return 'face-tenant-' . $tenantId . '.service';
    }

    protected function systemdServicePath(string $serviceName): string
    {
        $systemdPath = (string) config('face_recognition_tenant.systemd_path', '/etc/systemd/system');

        return rtrim($systemdPath, '/') . '/' . $serviceName;
    }

    protected function systemUser(): string
    {
        return (string) config('face_recognition_tenant.run_as_user', 'www-data');
    }

    protected function systemGroup(): string
    {
        return (string) config('face_recognition_tenant.run_as_group', 'www-data');
    }

    protected function pythonBinary(): string
    {
        return (string) config('face_recognition_tenant.python_bin', '/usr/bin/python3');
    }
}
