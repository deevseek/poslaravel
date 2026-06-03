<?php

namespace Tests\Feature;

use App\Models\Finance;
use App\Services\FinancialReportService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinancePdfReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_financial_report_data_includes_printing_totals(): void
    {
        Finance::create([
            'type' => 'income',
            'category' => 'Penjualan Percetakan',
            'source' => 'printing',
            'nominal' => 125000,
            'recorded_at' => '2026-06-02',
            'impact_cash' => true,
        ]);

        Finance::create([
            'type' => 'expense',
            'category' => 'HPP',
            'source' => 'printing',
            'nominal' => 45000,
            'recorded_at' => '2026-06-02',
            'impact_cash' => false,
        ]);

        $report = app(FinancialReportService::class)->buildPdfData(
            Carbon::parse('2026-06-01')->startOfDay(),
            Carbon::parse('2026-06-30')->endOfDay()
        );

        $this->assertSame(125000.0, (float) $report['omsetPrinting']);
        $this->assertSame(45000.0, (float) $report['hppPrinting']);
        $this->assertSame(125000.0, (float) $report['totalIncome']);
        $this->assertSame(45000.0, (float) $report['totalHpp']);
    }

    public function test_finance_pdf_view_defaults_missing_printing_totals_to_zero(): void
    {
        $html = view('reports.finance_pdf', [
            'start' => Carbon::parse('2026-06-01'),
            'end' => Carbon::parse('2026-06-30'),
            'storeName' => 'POS KOMPUTER',
            'appName' => 'Sistem Keuangan',
        ])->render();

        $this->assertStringContainsString('Omset Percetakan', $html);
        $this->assertStringContainsString('HPP Percetakan', $html);
        $this->assertStringContainsString('Rp 0', $html);
    }
}
