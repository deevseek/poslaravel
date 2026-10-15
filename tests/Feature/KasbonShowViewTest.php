<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\EmployeeCashAdvance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KasbonShowViewTest extends TestCase
{
    use RefreshDatabase;

    public function test_kasbon_detail_view_renders_without_blade_syntax_error(): void
    {
        $this->withoutMiddleware();

        $employee = Employee::create([
            'name' => 'Teknisi Kasbon',
            'position' => 'Teknisi',
            'join_date' => now()->toDateString(),
            'base_salary' => 3000000,
            'is_active' => true,
        ]);

        $kasbon = EmployeeCashAdvance::create([
            'employee_id' => $employee->id,
            'kasbon_number' => 'KSB-TEST-001',
            'request_date' => now()->toDateString(),
            'amount' => 500000,
            'remaining_amount' => 500000,
            'status' => EmployeeCashAdvance::STATUS_PENDING,
            'reason' => 'Keperluan pengujian',
        ]);

        $this->get(route('kasbon.show', $kasbon))
            ->assertOk()
            ->assertSee('Detail Kasbon')
            ->assertSee('KSB-TEST-001')
            ->assertSee('Teknisi Kasbon');
    }
}
