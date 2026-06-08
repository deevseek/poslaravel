<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use App\Models\StockOpnameLog;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Conditional;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Protection;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class StockMovementController extends Controller
{
    public function index(): View
    {
        $movements = StockMovement::with('product.category')->latest()->paginate(15);
        $products = Product::orderBy('name')->get();

        return view('stock-movements.index', compact('movements', 'products'));
    }

    public function opname(): View
    {
        $products = Product::with('category')->orderBy('name')->get();
        $stockOpnames = StockOpname::with('user')
            ->withCount('items')
            ->latest()
            ->paginate(10);

        return view('stock-movements.opname', compact('products', 'stockOpnames'));
    }

    public function exportOpnameAuditXlsx()
    {
        $products = Product::with('category')->orderBy('name')->get();
        $printedAt = now();
        $store = $this->buildStoreProfile();
        $filename = 'posisi-stok-opname-' . $printedAt->format('Ymd-His') . '.xlsx';

        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setCreator($store['name'] ?? config('app.name'))
            ->setTitle('Posisi Stok Opname')
            ->setSubject('Template audit stock opname')
            ->setDescription('Template XLSX audit stock opname dengan format laporan siap pakai.');

        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Audit Opname');

        $this->buildOpnameAuditSheet($sheet, $products, $store, $printedAt);

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'type' => ['required', 'in:in,out'],
            'quantity' => ['required', 'integer', 'min:1'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        StockMovement::create($validated);

        return redirect()->route('stock-movements.index')->with('success', 'Pergerakan stok berhasil dicatat.');
    }

    public function storeOpnameDraft(Request $request): RedirectResponse
    {
        $products = Product::orderBy('name')->get();

        $validated = $request->validate([
            'physical_stock' => ['required', 'array'],
            'physical_stock.*' => ['required', 'integer', 'min:0'],
        ]);

        $missingProducts = $products->pluck('id')->diff(array_keys($validated['physical_stock']));
        if ($missingProducts->isNotEmpty()) {
            return redirect()
                ->back()
                ->withErrors(['physical_stock' => 'Semua produk wajib diisi stok fisik.'])
                ->withInput();
        }

        $stockOpname = DB::transaction(function () use ($products, $validated) {
            $opname = StockOpname::create([
                'status' => StockOpname::STATUS_DRAFT,
                'counted_at' => Carbon::now()->toDateString(),
                'user_id' => auth()->id(),
            ]);

            $items = $products->map(function (Product $product) use ($validated, $opname) {
                $physical = (int) $validated['physical_stock'][$product->id];
                $system = (int) $product->stock;
                $difference = $physical - $system;
                $status = $difference === 0
                    ? StockOpnameItem::STATUS_MATCH
                    : ($difference > 0 ? StockOpnameItem::STATUS_OVER : StockOpnameItem::STATUS_LESS);

                return [
                    'stock_opname_id' => $opname->id,
                    'product_id' => $product->id,
                    'system_stock' => $system,
                    'physical_stock' => $physical,
                    'difference' => $difference,
                    'status' => $status,
                    'cost_price' => (float) $product->cost_price,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            })->all();

            StockOpnameItem::insert($items);

            StockOpnameLog::create([
                'stock_opname_id' => $opname->id,
                'user_id' => auth()->id(),
                'action' => 'draft_created',
                'description' => 'Draft stock opname dibuat.',
                'metadata' => [
                    'total_products' => count($items),
                ],
            ]);

            return $opname;
        });

        return redirect()
            ->route('stock-movements.opname')
            ->with('success', "Draft stock opname #{$stockOpname->id} berhasil disimpan.");
    }

    public function finalizeOpname(StockOpname $stockOpname): RedirectResponse
    {
        if ($stockOpname->status === StockOpname::STATUS_FINAL) {
            return redirect()
                ->back()
                ->withErrors(['stock_opname' => 'Stock opname sudah difinalisasi.']);
        }

        DB::transaction(function () use ($stockOpname) {
            $stockOpname->load('items.product');
            $totalIn = 0;
            $totalOut = 0;
            $totalValue = 0;

            foreach ($stockOpname->items as $item) {
                $difference = (int) $item->difference;
                if ($difference === 0) {
                    continue;
                }

                $type = $difference > 0 ? StockMovement::TYPE_IN : StockMovement::TYPE_OUT;
                $quantity = abs($difference);
                $noteDate = $stockOpname->counted_at->format('d M Y');

                StockMovement::create([
                    'product_id' => $item->product_id,
                    'type' => $type,
                    'source' => 'STOCK_OPNAME',
                    'reference' => $stockOpname->id,
                    'quantity' => $quantity,
                    'note' => "Penyesuaian stock opname tanggal {$noteDate}",
                ]);

                if ($difference > 0) {
                    $totalIn += $quantity;
                } else {
                    $totalOut += $quantity;
                }

                $totalValue += $quantity * (float) $item->cost_price;
            }

            $stockOpname->update([
                'status' => StockOpname::STATUS_FINAL,
                'document_number' => StockOpname::generateDocumentNumber($stockOpname->counted_at->copy()),
                'finalized_at' => now(),
                'total_products' => $stockOpname->items->count(),
                'total_in' => $totalIn,
                'total_out' => $totalOut,
                'total_value' => $totalValue,
            ]);

            StockOpnameLog::create([
                'stock_opname_id' => $stockOpname->id,
                'user_id' => auth()->id(),
                'action' => 'finalized',
                'description' => 'Stock opname difinalisasi dan menghasilkan penyesuaian stok.',
                'metadata' => [
                    'total_in' => $totalIn,
                    'total_out' => $totalOut,
                    'total_value' => $totalValue,
                ],
            ]);
        });

        return redirect()
            ->route('stock-movements.opname')
            ->with('success', 'Stock opname berhasil difinalisasi dan pergerakan stok tercatat.');
    }

    public function showOpnameReport(StockOpname $stockOpname): View
    {
        $stockOpname->load(['items.product', 'user', 'logs.user']);

        StockOpnameLog::create([
            'stock_opname_id' => $stockOpname->id,
            'user_id' => auth()->id(),
            'action' => 'report_viewed',
            'description' => 'Laporan stock opname dilihat.',
        ]);

        return view('stock-movements.opname-report', [
            'stockOpname' => $stockOpname,
        ]);
    }

    public function printOpnameReport(StockOpname $stockOpname)
    {
        if ($stockOpname->status !== StockOpname::STATUS_FINAL) {
            return redirect()
                ->back()
                ->withErrors(['stock_opname' => 'Laporan hanya bisa dicetak untuk stock opname final.']);
        }

        $stockOpname->load(['items.product', 'user']);

        $store = $this->buildStoreProfile();
        $store['logo_path'] = $this->resolveLogoPath($store['logo'] ?? null);

        $pdf = Pdf::loadView('stock-movements.opname-report-pdf', [
            'stockOpname' => $stockOpname,
            'store' => $store,
            'printedAt' => now(),
        ])->setPaper('a4', 'portrait');

        $filename = $stockOpname->document_number
            ? 'laporan-stock-opname-' . $stockOpname->document_number . '.pdf'
            : 'laporan-stock-opname.pdf';

        return $pdf->stream($filename);
    }


    private function buildOpnameAuditSheet(Worksheet $sheet, $products, array $store, Carbon $printedAt): void
    {
        $headers = [
            'ID Produk',
            'SKU',
            'Nama Produk',
            'Kategori',
            'Stok Sistem',
            'Stok Fisik',
            'Selisih',
            'Status',
            'Catatan Audit',
        ];
        $lastColumn = Coordinate::stringFromColumnIndex(count($headers));
        $headerRow = 8;
        $firstDataRow = $headerRow + 1;
        $lastDataRow = max($firstDataRow, $headerRow + $products->count());

        $sheet->getDefaultRowDimension()->setRowHeight(22);
        $sheet->getParent()?->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);
        $sheet->getTabColor()->setRGB('1F7A4D');

        $sheet->mergeCells('A1:' . $lastColumn . '1');
        $sheet->setCellValue('A1', 'POSISI STOK OPNAME');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle('A1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF1F7A4D');
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells('A2:F2');
        $sheet->setCellValue('A2', 'Nama Toko: ' . ($store['name'] ?: config('app.name')));
        $sheet->mergeCells('A3:F3');
        $sheet->setCellValue('A3', 'Tanggal Download: ' . $printedAt->translatedFormat('d F Y H:i'));
        $sheet->mergeCells('A4:F4');
        $sheet->setCellValue('A4', 'Petunjuk: isi Stok Fisik dan Catatan Audit; Selisih dan Status otomatis.');
        $sheet->getStyle('A2:A4')->getFont()->getColor()->setARGB('FF374151');
        $sheet->getStyle('A4')->getFont()->setItalic(true);

        $summary = [
            ['Total Produk', $products->count()],
            ['Belum Dicek', $products->count()],
            ['Sudah Dicek', 0],
        ];
        $summaryStartColumn = 'G';
        $summaryStartRow = 2;
        foreach ($summary as $index => [$label, $value]) {
            $row = $summaryStartRow + $index;
            $sheet->setCellValue($summaryStartColumn . $row, $label);
            $sheet->setCellValue('H' . $row, $value);
        }
        $sheet->getStyle('G2:H4')->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFD1D5DB']]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFF3F4F6']],
        ]);
        $sheet->getStyle('G2:G4')->getFont()->setBold(true);
        $sheet->getStyle('H2:H4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->fromArray($headers, null, 'A' . $headerRow);
        $sheet->getStyle('A' . $headerRow . ':' . $lastColumn . $headerRow)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF2563EB']],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF1E40AF']]],
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(28);

        foreach ($products as $index => $product) {
            $row = $firstDataRow + $index;
            $sheet->setCellValue('A' . $row, $product->id);
            $sheet->setCellValue('B' . $row, $product->sku);
            $sheet->setCellValue('C' . $row, $product->name);
            $sheet->setCellValue('D' . $row, $product->category?->name ?? '-');
            $sheet->setCellValue('E' . $row, (int) $product->stock);
            $sheet->setCellValue('F' . $row, null);
            $sheet->setCellValue('G' . $row, '=IF(F' . $row . '="","",F' . $row . '-E' . $row . ')');
            $sheet->setCellValue('H' . $row, '=IF(F' . $row . '="","Belum Dicek",IF(G' . $row . '=0,"Sesuai",IF(G' . $row . '>0,"Lebih","Kurang")))');
            $sheet->setCellValue('I' . $row, null);
        }

        if ($products->isEmpty()) {
            $sheet->mergeCells('A' . $firstDataRow . ':' . $lastColumn . $firstDataRow);
            $sheet->setCellValue('A' . $firstDataRow, 'Belum ada produk untuk diaudit.');
            $sheet->getStyle('A' . $firstDataRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('A' . $firstDataRow)->getFont()->setItalic(true)->getColor()->setARGB('FF6B7280');
        } else {
            $sheet->setCellValue('H3', '=COUNTIF(H' . $firstDataRow . ':H' . $lastDataRow . ',"Belum Dicek")');
            $sheet->setCellValue('H4', '=COUNTA(F' . $firstDataRow . ':F' . $lastDataRow . ')');
        }

        $tableRange = 'A' . $headerRow . ':' . $lastColumn . $lastDataRow;
        $sheet->getStyle($tableRange)->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFD1D5DB']]],
        ]);
        $sheet->getStyle('A' . $firstDataRow . ':' . $lastColumn . $lastDataRow)->getAlignment()->setVertical(Alignment::VERTICAL_TOP);
        $sheet->getStyle('A' . $firstDataRow . ':A' . $lastDataRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('E' . $firstDataRow . ':H' . $lastDataRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('C' . $firstDataRow . ':D' . $lastDataRow)->getAlignment()->setWrapText(true);
        $sheet->getStyle('I' . $firstDataRow . ':I' . $lastDataRow)->getAlignment()->setWrapText(true);
        $sheet->getStyle('F' . $firstDataRow . ':F' . $lastDataRow)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFFFF7ED');
        $sheet->getStyle('I' . $firstDataRow . ':I' . $lastDataRow)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFFFF7ED');

        $this->applyOpnameConditionalFormatting($sheet, $firstDataRow, $lastDataRow);
        $this->applyOpnameValidation($sheet, $firstDataRow, $lastDataRow);

        foreach ([
            'A' => 12,
            'B' => 18,
            'C' => 34,
            'D' => 20,
            'E' => 14,
            'F' => 16,
            'G' => 12,
            'H' => 16,
            'I' => 32,
        ] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }

        $sheet->freezePane('A' . $firstDataRow);
        $sheet->setAutoFilter('A' . $headerRow . ':' . $lastColumn . $headerRow);
        $sheet->getProtection()->setSheet(true);
        $sheet->getStyle('F' . $firstDataRow . ':F' . $lastDataRow)->getProtection()->setLocked(Protection::PROTECTION_UNPROTECTED);
        $sheet->getStyle('I' . $firstDataRow . ':I' . $lastDataRow)->getProtection()->setLocked(Protection::PROTECTION_UNPROTECTED);
        $sheet->getPageSetup()->setFitToWidth(1)->setFitToHeight(0);
        $sheet->getPageMargins()->setTop(0.5)->setRight(0.25)->setLeft(0.25)->setBottom(0.5);
    }

    private function applyOpnameConditionalFormatting(Worksheet $sheet, int $firstDataRow, int $lastDataRow): void
    {
        $sheet->getStyle('H' . $firstDataRow . ':H' . $lastDataRow)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FF374151']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFF3F4F6']],
        ]);

        $rules = [
            'Sesuai' => ['fill' => 'FFDCFCE7', 'font' => 'FF166534'],
            'Lebih' => ['fill' => 'FFDBEAFE', 'font' => 'FF1D4ED8'],
            'Kurang' => ['fill' => 'FFFEE2E2', 'font' => 'FFB91C1C'],
        ];
        $conditionalStyles = [];

        foreach ($rules as $label => $style) {
            $conditional = new Conditional();
            $conditional->setConditionType(Conditional::CONDITION_EXPRESSION);
            $conditional->addCondition('$H' . $firstDataRow . '="' . $label . '"');
            $conditional->getStyle()->getFont()->setBold(true)->getColor()->setARGB($style['font']);
            $conditional->getStyle()->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setARGB($style['fill']);
            $conditionalStyles[] = $conditional;
        }

        $sheet->getStyle('H' . $firstDataRow . ':H' . $lastDataRow)->setConditionalStyles($conditionalStyles);
    }

    private function applyOpnameValidation(Worksheet $sheet, int $firstDataRow, int $lastDataRow): void
    {
        for ($row = $firstDataRow; $row <= $lastDataRow; $row++) {
            $validation = $sheet->getCell('F' . $row)->getDataValidation();
            $validation->setType(DataValidation::TYPE_WHOLE);
            $validation->setErrorStyle(DataValidation::STYLE_STOP);
            $validation->setAllowBlank(true);
            $validation->setShowInputMessage(true);
            $validation->setShowErrorMessage(true);
            $validation->setErrorTitle('Input stok tidak valid');
            $validation->setError('Stok fisik harus berupa angka bulat minimal 0.');
            $validation->setPromptTitle('Isi stok fisik');
            $validation->setPrompt('Masukkan hasil hitung fisik produk.');
            $validation->setFormula1('0');
            $validation->setOperator(DataValidation::OPERATOR_GREATERTHANOREQUAL);
        }
    }

    private function buildStoreProfile(): array
    {
        return [
            'name' => Setting::getValue(Setting::STORE_NAME, config('app.name')),
            'address' => Setting::getValue(Setting::STORE_ADDRESS),
            'phone' => Setting::getValue(Setting::STORE_PHONE),
            'email' => Setting::getValue(Setting::STORE_EMAIL),
            'logo' => Setting::getValue(Setting::STORE_LOGO_PATH),
        ];
    }

    private function resolveLogoPath(?string $logoPath): ?string
    {
        if (! $logoPath) {
            return null;
        }

        if (is_file($logoPath)) {
            return $logoPath;
        }

        $normalized = ltrim($logoPath, '/');
        $candidate = public_path($normalized);

        return is_file($candidate) ? $candidate : null;
    }
}
