<?php

namespace Tests\Feature;

use App\Models\Finance;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Tenancy\Middleware\InitializeTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ApiFinanceExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([InitializeTenant::class]);

        $user = User::factory()->create();
        $role = Role::create(['name' => 'Test Finance', 'slug' => 'test-finance']);

        foreach ([
            'finance.view',
            'finance.report',
            'finance.create_income',
            'finance.create_expense',
        ] as $slug) {
            $role->permissions()->attach(Permission::create([
                'name' => $slug,
                'slug' => $slug,
            ]));
        }

        $user->roles()->attach($role);

        $token = Str::random(60);
        $user->forceFill(['api_token' => hash('sha256', $token)])->save();
        $this->withHeader('Authorization', 'Bearer '.$token);

        Finance::create([
            'type' => 'income',
            'category' => 'Penjualan',
            'nominal' => 150000,
            'note' => 'Penjualan harian',
            'recorded_at' => '2026-12-10 10:00:00',
            'impact_cash' => true,
        ]);

        Finance::create([
            'type' => 'expense',
            'category' => 'Operasional',
            'nominal' => 40000,
            'note' => 'Listrik',
            'recorded_at' => '2026-12-11 09:00:00',
            'impact_cash' => true,
        ]);
    }

    public function test_api_finance_index_filters_by_year_and_category(): void
    {
        $response = $this->getJson('/api/v1/finances?year=2026&income_category=Penjualan');

        $response->assertOk();
        $response->assertJsonPath('period.year', '2026');
        $response->assertJsonPath('data.0.id', Finance::where('category', 'Penjualan')->firstOrFail()->id);
        $response->assertJsonPath('data.0.category', 'Penjualan');
        $response->assertJsonPath('income_categories.0', 'Penjualan');
        $response->assertJsonPath('expense_categories.0', 'Operasional');
    }

    public function test_api_finance_export_csv_uses_filter_and_filename(): void
    {
        $response = $this->get('/api/v1/finances/export/csv?year=2026&income_category=Penjualan');

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=utf-8');
        $response->assertHeader('content-disposition', 'attachment; filename=laporan-keuangan-2026.csv');
        $content = $response->streamedContent();
        $this->assertStringContainsString('Penjualan', $content);
        $this->assertStringNotContainsString('Operasional', $content);
    }

    public function test_api_finance_export_xlsx_and_pdf_have_content_type_and_filename(): void
    {
        $xlsx = $this->get('/api/v1/finances/export/xlsx?year=2026');
        $xlsx->assertOk();
        $xlsx->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringStartsWith(
            'attachment; filename=laporan-keuangan-2026-',
            (string) $xlsx->headers->get('content-disposition'),
        );
        $this->assertStringEndsWith('.xlsx', (string) $xlsx->headers->get('content-disposition'));

        $pdf = $this->get('/api/v1/finances/export/pdf?year=2026');
        $pdf->assertOk();
        $pdf->assertHeader('content-type', 'application/pdf');
        $pdf->assertHeader('content-disposition', 'attachment; filename=laporan-keuangan-2026.pdf');
    }

    public function test_api_finance_export_requires_report_permission(): void
    {
        $user = User::factory()->create();
        $token = Str::random(60);
        $user->forceFill(['api_token' => hash('sha256', $token)])->save();
        $this->withHeader('Authorization', 'Bearer '.$token);

        $this->get('/api/v1/finances/export/csv?year=2026')->assertForbidden();
    }
}