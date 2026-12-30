<?php

namespace Tests\Feature;

use App\Http\Controllers\EmployeeController;
use App\Models\Employee;
use App\Models\Setting;
use App\Tenancy\Models\Tenant;
use App\Tenancy\Support\TenantManager;
use App\Services\FaceRecognitionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

class EmployeeFaceRegistrationTenantTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_create_registers_face_with_tenant(): void
    {
        $this->withoutMiddleware();
        $tenant = $this->tenant('tenant-api-create');
        Setting::setValue(Setting::HRD_FACE_RECOGNITION_ENABLED, '1');
        $this->mockRegisterFace($tenant);

        $response = $this->postJson(route('api.employees.store'), [
            'name' => 'Baru API',
            'email' => 'baru-api@example.com',
            'face_recognition_snapshot' => $this->snapshot(),
        ]);

        $response->assertCreated();

        $employee = Employee::where('email', 'baru-api@example.com')->firstOrFail();
        $this->assertNotNull($employee->fresh()->face_recognition_registered_at);
    }

    public function test_api_update_with_reset_and_snapshot_registers_with_tenant(): void
    {
        $this->withoutMiddleware();
        $tenant = $this->tenant('tenant-api-update');
        Setting::setValue(Setting::HRD_FACE_RECOGNITION_ENABLED, '1');
        $employee = $this->employee('lama-api-update@example.com');
        $this->mockRegisterFace($tenant, $employee->id);

        $response = $this->putJson(route('api.employees.update', $employee->id), [
            'name' => 'Baru API Update',
            'email' => $employee->email,
            'reset_face_recognition' => true,
            'face_recognition_snapshot' => $this->snapshot(),
        ]);

        $response->assertOk();
        $this->assertNotNull($employee->fresh()->face_recognition_registered_at);
    }

    public function test_api_reset_only_clears_registration_without_register_face(): void
    {
        $this->withoutMiddleware();
        $tenant = $this->tenant('tenant-api-reset');
        $employee = $this->employee('lama-api-reset@example.com', [
            'face_recognition_registered_at' => now(),
            'face_recognition_signature' => 'signature-lama',
        ]);

        $this->mock(FaceRecognitionService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('registerFace')->never();
        });

        $response = $this->putJson(route('api.employees.update', $employee->id), [
            'name' => 'Lama API',
            'email' => $employee->email,
            'reset_face_recognition' => true,
        ]);

        $response->assertOk();
        $this->assertNull($employee->fresh()->face_recognition_registered_at);
        $this->assertNull($employee->fresh()->face_recognition_signature);
    }

    public function test_web_create_registers_face_with_tenant(): void
    {
        $tenant = $this->tenant('tenant-web-create');
        Setting::setValue(Setting::HRD_FACE_RECOGNITION_ENABLED, '1');
        $this->mockRegisterFace($tenant);

        $response = $this->webController()->store(Request::create('/employees', 'POST', [
            'name' => 'Baru Web',
            'email' => 'baru-web@example.com',
            'face_recognition_snapshot' => $this->snapshot(),
        ]));

        $this->assertTrue($response->isRedirect());
        $this->assertFalse($response->getSession()->has('errors'));

        $employee = Employee::where('email', 'baru-web@example.com')->firstOrFail();
        $this->assertNotNull($employee->fresh()->face_recognition_registered_at);
    }

    public function test_web_update_with_reset_and_snapshot_registers_with_tenant(): void
    {
        $tenant = $this->tenant('tenant-web-update');
        Setting::setValue(Setting::HRD_FACE_RECOGNITION_ENABLED, '1');
        $employee = $this->employee('lama-web-update@example.com');
        $this->mockRegisterFace($tenant, $employee->id);

        $response = $this->webController()->update(Request::create('/employees/'.$employee->id, 'PUT', [
            'name' => 'Baru Web Update',
            'email' => 'baru-web-update@example.com',
            'reset_face_recognition' => true,
            'face_recognition_snapshot' => $this->snapshot(),
        ]), $employee);

        $this->assertTrue($response->isRedirect());
        $this->assertFalse($response->getSession()->has('errors'));
        $this->assertNotNull($employee->fresh()->face_recognition_registered_at);
    }

    public function test_web_reset_only_clears_registration_without_register_face(): void
    {
        $tenant = $this->tenant('tenant-web-reset');
        $employee = $this->employee('lama-web-reset@example.com', [
            'face_recognition_registered_at' => now(),
            'face_recognition_signature' => 'signature-lama',
        ]);

        $this->mock(FaceRecognitionService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('registerFace')->never();
        });

        $response = $this->webController()->update(Request::create('/employees/'.$employee->id, 'PUT', [
            'name' => 'Lama Web',
            'email' => 'baru-web-reset@example.com',
            'reset_face_recognition' => true,
        ]), $employee);

        $this->assertTrue($response->isRedirect());
        $this->assertFalse($response->getSession()->has('errors'));
        $this->assertNull($employee->fresh()->face_recognition_registered_at);
        $this->assertNull($employee->fresh()->face_recognition_signature);
    }

    private function webController(): EmployeeController
    {
        return app(EmployeeController::class);
    }

    private function tenant(string $subdomain): Tenant
    {
        $tenant = Tenant::create([
            'name' => 'Tenant '.$subdomain,
            'subdomain' => $subdomain,
            'database_name' => 'db_'.$subdomain,
            'status' => 'active',
        ]);

        app(TenantManager::class)->setTenant($tenant);

        return $tenant;
    }

    private function employee(string $email, array $extra = []): Employee
    {
        return Employee::create(array_merge([
            'name' => 'Karyawan '.str_replace('@', '_', $email),
            'email' => $email,
            'is_active' => true,
        ], $extra));
    }

    private function snapshot(): string
    {
        return 'data:image/jpeg;base64,AAAA';
    }

    private function mockRegisterFace(Tenant $tenant, ?int $expectedEmployeeId = null, bool $never = false): void
    {
        $this->mock(FaceRecognitionService::class, function (MockInterface $mock) use ($tenant, $expectedEmployeeId, $never): void {
            if ($never) {
                $mock->shouldReceive('registerFace')->never();

                return;
            }

            $mock->shouldReceive('registerFace')
                ->once()
                ->with(
                    Mockery::pattern('/^data:image\//'),
                    $expectedEmployeeId ?? Mockery::on(fn ($id) => is_int($id) && $id > 0),
                    (string) $tenant->id
                )
                ->andReturn(['registered' => true, 'faces_detected' => 1]);
        });
    }
}