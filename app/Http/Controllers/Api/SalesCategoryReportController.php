<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SalesCategoryReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use Barryvdh\DomPDF\Facade\Pdf;

class SalesCategoryReportController extends Controller
{
    public function __construct(private SalesCategoryReportService $service)
    {
    }

    public function index(Request $request)
    {
        Gate::authorize('sales_report.view', \App\Services\SalesCategoryReportService::class);

        $period = $this->validatePeriod($request);

        return response()->json([
            'data' => $this->service->report($period['start'], $period['end']),
        ]);
    }

    public function export(Request $request, string $format)
    {
        Gate::authorize('sales_report.view', \App\Services\SalesCategoryReportService::class);

        $period = $this->validatePeriod($request);
        $report = $this->service->report($period['start'], $period['end']);
        $slug = 'penjualan-per-kategori-'.$period['start']->toDateString().'-'.$period['end']->toDateString();

        return match ($format) {
            'csv' => response($this->csv($report), 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="'.$slug.'.csv"',
                'Cache-Control' => 'no-store',
            ]),
            'xlsx' => response($this->xlsx($report), 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="'.$slug.'.xlsx"',
                'Cache-Control' => 'no-store',
            ]),
            'pdf' => Pdf::loadView('reports.sales_category_pdf', ['report' => $report])
                ->setPaper('a4', 'landscape')
                ->download($slug.'.pdf'),
            default => abort(404),
        };
    }

    private function validatePeriod(Request $request): array
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $start = Carbon::parse($validated['from'] ?? $request->query('from') ?? now()->startOfMonth()->toDateString())->startOfDay();
        $end = Carbon::parse($validated['to'] ?? $request->query('to') ?? now()->endOfMonth()->toDateString())->endOfDay();

        abort_if($end->lt($start), 422, 'Tanggal akhir tidak boleh sebelum tanggal awal.');

        return ['start' => $start, 'end' => $end];
    }

    private function csv(array $report): string
    {
        $lines = [];
        $lines[] = 'PENJUALAN PER KATEGORI';
        $lines[] = 'Periode: '.$report['period']['from'].' - '.$report['period']['to'];
        $lines[] = '';
        $lines[] = ['Kategori', 'Qty', 'Subtotal Kotor', 'Diskon Item', 'Diskon Transaksi', 'Net'];
        foreach ($report['categories'] as $category) {
            $lines[] = [
                $category['name'],
                $category['quantity'],
                number_format($category['gross'], 2, ',', '.'),
                number_format($category['item_discount'], 2, ',', '.'),
                number_format($category['transaction_discount'], 2, ',', '.'),
                number_format($category['net'], 2, ',', '.'),
            ];
            foreach ($category['products'] as $product) {
                $lines[] = [
                    '  '.$product['name'],
                    $product['quantity'],
                    number_format($product['gross'], 2, ',', '.'),
                    number_format($product['discount'], 2, ',', '.'),
                    '',
                    number_format($product['subtotal'], 2, ',', '.'),
                ];
            }
        }
        $lines[] = [
            'Jasa/Lainnya',
            $report['other']['quantity'],
            number_format($report['other']['gross'], 2, ',', '.'),
            number_format($report['other']['item_discount'], 2, ',', '.'),
            number_format($report['other']['transaction_discount'], 2, ',', '.'),
            number_format($report['other']['net'], 2, ',', '.'),
        ];
        $lines[] = [];
        $lines[] = ['TOTAL', $report['grand_total']['quantity'], number_format($report['grand_total']['gross'], 2, ',', '.'), number_format($report['grand_total']['item_discount'], 2, ',', '.'), number_format($report['grand_total']['transaction_discount'], 2, ',', '.'), number_format($report['grand_total']['net'], 2, ',', '.')];
        $lines[] = [];
        $lines[] = ['Reconciliation', '', '', '', '', ''];
        $lines[] = ['Transaksi net', '', '', '', '', number_format($report['reconciliation']['transactions_net'], 2, ',', '.')];
        $lines[] = ['Finance Penjualan penerimaan', '', '', '', '', number_format($report['reconciliation']['finance_penjualan_paid'], 2, ',', '.')];
        $lines[] = ['Selisih', '', '', '', '', number_format($report['reconciliation']['difference'], 2, ',', '.')];

        $output = '';
        foreach ($lines as $line) {
            if (! is_array($line)) {
                $line = [$line];
            }
            $output .= implode(';', array_map(
                fn ($value) => '"'.str_replace('"', '""', (string) $value).'"',
                $line,
            ))."\r\n";
        }

        return $output;
    }

    private function xlsx(array $report): string
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Penjualan Kategori');

        $headers = ['Kategori', 'Qty', 'Subtotal Kotor', 'Diskon Item', 'Diskon Transaksi', 'Net'];
        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:F1')->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'start_color' => ['rgb' => 'D9E1F2']],
            'borders' => ['borderStyle' => Border::BORDER_THIN],
        ]);

        $row = 2;
        foreach ($report['categories'] as $category) {
            $sheet->fromArray([
                $category['name'],
                $category['quantity'],
                $category['gross'],
                $category['item_discount'],
                $category['transaction_discount'],
                $category['net'],
            ], null, 'A'.$row);
            foreach ([3, 4, 5, 6] as $column) {
                $style = $sheet->getStyle(Coordinate::stringFromColumnIndex($column).$row);
                $style->getNumberFormat()
                    ->setFormatCode('0.00');
            }
            $row++;
            foreach ($category['products'] as $product) {
                $sheet->fromArray([
                    '  '.$product['name'],
                    $product['quantity'],
                    $product['gross'],
                    $product['discount'],
                    '',
                    $product['subtotal'],
                ], null, 'A'.$row);
                $row++;
            }
        }

        $sheet->fromArray([
            'Jasa/Lainnya',
            $report['other']['quantity'],
            $report['other']['gross'],
            $report['other']['item_discount'],
            $report['other']['transaction_discount'],
            $report['other']['net'],
        ], null, 'A'.$row);
        $row++;

        $sheet->fromArray([
            'TOTAL',
            $report['grand_total']['quantity'],
            $report['grand_total']['gross'],
            $report['grand_total']['item_discount'],
            $report['grand_total']['transaction_discount'],
            $report['grand_total']['net'],
        ], null, 'A'.$row);
        $sheet->getStyle('A'.$row.':F'.$row)->applyFromArray(['font' => ['bold' => true]]);

        $sheet->getColumnDimension('A')->setWidth(40);
        foreach (['B', 'C', 'D', 'E', 'F'] as $column) {
            $sheet->getColumnDimension($column)->setWidth(18);
        }
        $sheet->freezePane('A2');

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $content = '';
        $stream = fopen('php://temp', 'r+');
        $writer->save($stream);
        rewind($stream);
        $content = stream_get_contents($stream);
        fclose($stream);

        return $content;
    }
}