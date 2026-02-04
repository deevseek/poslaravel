<?php

namespace App\Http\Controllers;

use App\Models\CashSession;
use App\Models\CashAccount;
use App\Models\Finance;
use App\Models\Product;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Barryvdh\DomPDF\Facade\Pdf;

class FinanceController extends Controller
{
    public function index(Request $request): View
    {
        $month = $request->input('month', now()->format('Y-m'));
        $date = $request->input('date');
        $filterDate = null;

        if ($date) {
            try {
                $selectedDate = Carbon::createFromFormat('Y-m-d', $date);
                $start = $selectedDate->copy()->startOfDay();
                $end = $selectedDate->copy()->endOfDay();
                $filterDate = $selectedDate->toDateString();
                $month = $selectedDate->format('Y-m');
            } catch (\Exception $e) {
                $date = null;
            }
        }

        if (!$date) {
            try {
                $start = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
            } catch (\Exception $e) {
                $start = now()->startOfMonth();
                $month = $start->format('Y-m');
            }

            $end = (clone $start)->endOfMonth();
        }

        $periodTitle = $filterDate ? 'Laporan Harian' : 'Laporan Bulanan';
        $periodSubtitle = $filterDate
            ? Carbon::createFromFormat('Y-m-d', $filterDate)->translatedFormat('d F Y')
            : Carbon::createFromFormat('Y-m', $month)->translatedFormat('F Y');

        $finances = Finance::with('cashSession')
            ->whereBetween('recorded_at', [$start, $end])
            ->where(function ($query) {
                $query->whereNotIn('type', ['inventory', 'Persediaan'])
                    ->where(function ($builder) {
                        $builder->whereNull('category')
                            ->orWhere('category', 'not like', '%Persediaan%');
                    });
            })
            ->orderByDesc('recorded_at')
            ->latest()
            ->paginate(15);

        $incomeTotal = Finance::withoutProductAssets()
            ->whereBetween('recorded_at', [$start, $end])
            ->where('type', 'income')
            ->where('impact_cash', true)
            ->sum('nominal');

        $cashExpenseTotal = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'expense')
            ->where('impact_cash', true)
            ->sum('nominal');

        $omsetPos = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'income')
            ->where('category', 'Penjualan')
            ->where('source', 'pos')
            ->sum('nominal');

        $omsetService = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'income')
            ->where('category', 'Penjualan')
            ->where('source', 'service')
            ->sum('nominal');

        $totalIncome = $omsetPos + $omsetService;

        $hppPos = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'expense')
            ->where('category', 'HPP')
            ->where('source', 'pos')
            ->sum('nominal');

        $hppService = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'expense')
            ->where('category', 'HPP')
            ->where('source', 'service')
            ->sum('nominal');

        $totalHpp = $hppPos + $hppService;

        $purchaseExpense = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'expense')
            ->where('source', 'purchase')
            ->sum('nominal');

        $operationalExpense = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'expense')
            ->where('category', '!=', 'HPP')
            ->where(function ($query) {
                $query->whereNull('source')
                    ->orWhere('source', '!=', 'purchase');
            })
            ->sum('nominal');

        $businessExpense = $totalHpp + $operationalExpense;
        $stockFormationExpense = $purchaseExpense;

        $grossProfit = ($omsetPos + $omsetService) - ($hppPos + $hppService);
        $netProfit = $grossProfit - $operationalExpense;

        $today = now()->toDateString();
        $todayIncome = Finance::withoutProductAssets()
            ->whereDate('recorded_at', $today)
            ->where('type', 'income')
            ->where('impact_cash', true)
            ->sum('nominal');
        $todayExpense = Finance::whereDate('recorded_at', $today)
            ->where('type', 'expense')
            ->where('impact_cash', true)
            ->sum('nominal');

        $activeSession = CashSession::active()->latest('opened_at')->first();
        $recentSessions = CashSession::orderByDesc('opened_at')->take(5)->get();
        $cashAccount = CashAccount::query()->first();
        $cashAccountBalance = $cashAccount?->balance ?? 0;
        
        // Hitung nilai persediaan dari inventori produk
        $productInventoryValue = (float) Product::where('stock', '>', 0)
            ->where('cost_price', '>', 0)
            ->sum(DB::raw('stock * cost_price'));

        $inventoryAssetValue = $productInventoryValue;

        return view('finances.index', [
            'finances' => $finances,
            'incomeTotal' => $incomeTotal,
            'cashExpenseTotal' => $cashExpenseTotal,
            'posIncome' => $omsetPos,
            'serviceIncome' => $omsetService,
            'omset_pos' => $omsetPos,
            'omset_service' => $omsetService,
            'total_income' => $totalIncome,
            'posHpp' => $hppPos,
            'serviceHpp' => $hppService,
            'hpp_pos' => $hppPos,
            'hpp_service' => $hppService,
            'total_hpp' => $totalHpp,
            'total_expense' => $operationalExpense,
            'purchaseExpense' => $purchaseExpense,
            'businessExpense' => $businessExpense,
            'stockFormationExpense' => $stockFormationExpense,
            'gross_profit' => $grossProfit,
            'net_profit' => $netProfit,
            'todayIncome' => $todayIncome,
            'todayExpense' => $todayExpense,
            'inventoryAssetValue' => $inventoryAssetValue,
            'month' => $month,
            'filterDate' => $filterDate,
            'periodTitle' => $periodTitle,
            'periodSubtitle' => $periodSubtitle,
            'activeSession' => $activeSession,
            'recentSessions' => $recentSessions,
            'cashAccountBalance' => $cashAccountBalance,
        ]);
    }

    public function storeIncome(Request $request): RedirectResponse
    {
        return $this->storeTransaction($request, 'income');
    }

    public function storeExpense(Request $request): RedirectResponse
    {
        return $this->storeTransaction($request, 'expense');
    }

    protected function storeTransaction(Request $request, string $type): RedirectResponse
    {
        $validated = $request->validate([
            'category' => [
                'required',
                'string',
                'max:100',
                function (string $attribute, string $value, callable $fail): void {
                    if (stripos($value, 'persediaan') !== false) {
                        $fail('Kategori tidak boleh berisi Persediaan.');
                    }
                },
            ],
            'nominal' => ['required', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:500'],
            'recorded_at' => ['required', 'date'],
        ]);

        $session = CashSession::active()->latest('opened_at')->first();
        $impactCash = $type === 'income' || strcasecmp($validated['category'], 'HPP') !== 0;

        DB::transaction(function () use ($session, $type, $validated, $impactCash): void {
            Finance::create([
                'cash_session_id' => $session?->id,
                'type' => $type,
                'category' => $validated['category'],
                'nominal' => $validated['nominal'],
                'note' => $validated['note'] ?? null,
                'recorded_at' => $validated['recorded_at'],
                'impact_cash' => $impactCash,
            ]);

            if ($impactCash) {
                $cashAccount = CashAccount::query()->firstOrCreate(
                    ['name' => 'Kas Toko'],
                    ['balance' => 0]
                );

                $amount = $validated['nominal'];

                if ($type === 'income') {
                    $cashAccount->increment('balance', $amount);
                } else {
                    $cashAccount->decrement('balance', $amount);
                }
            }
        });

        return redirect()->route('finances.index')->with('success', 'Transaksi keuangan berhasil dicatat.');
    }

    public function openCash(Request $request): RedirectResponse
    {
        $cashAccount = CashAccount::query()->firstOrCreate(
            ['name' => 'Kas Toko'],
            ['balance' => 0]
        );
        $openingBalance = $request->filled('opening_balance')
            ? $request->input('opening_balance')
            : $cashAccount->balance;
        $request->merge([
            'opening_balance' => $openingBalance,
        ]);
        $request->validate([
            'opening_balance' => ['required', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        if (CashSession::active()->exists()) {
            return redirect()->route('finances.index')->with('error', 'Masih ada kas yang belum ditutup.');
        }

        CashSession::create([
            'opening_balance' => $request->input('opening_balance'),
            'note' => $request->input('note'),
            'opened_at' => now(),
        ]);

        return redirect()->route('finances.index')->with('success', 'Kas harian berhasil dibuka.');
    }

    public function closeCash(Request $request): RedirectResponse
    {
        $request->validate([
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $session = CashSession::active()->latest('opened_at')->first();

        if (!$session) {
            return redirect()->route('finances.index')->with('error', 'Tidak ada kas yang sedang dibuka.');
        }

        $income = $session->finances()
            ->withoutProductAssets()
            ->where('type', 'income')
            ->sum('nominal');
        $expense = $session->finances()
            ->where('type', 'expense')
            ->where('impact_cash', true)
            ->sum('nominal');
        $closing = $session->opening_balance + $income - $expense;

        $session->update([
            'closing_balance' => $closing,
            'note' => $request->input('note'),
            'closed_at' => now(),
        ]);

        return redirect()->route('finances.index')->with('success', 'Kas harian berhasil ditutup.');
    }

    public function export(Request $request)
    {
        $month = $request->input('month', now()->format('Y-m'));

        try {
            $start = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        } catch (\Exception $e) {
            $start = now()->startOfMonth();
        }

        $end = (clone $start)->endOfMonth();

        $finances = Finance::whereBetween('recorded_at', [$start, $end])
            ->orderBy('recorded_at')
            ->get();

        $filename = 'laporan-keuangan-' . $start->format('Y-m') . '.csv';

        return Response::streamDownload(function () use ($finances) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Tanggal', 'Jenis', 'Kategori', 'Nominal', 'Catatan']);

            foreach ($finances as $finance) {
                fputcsv($handle, [
                    $finance->recorded_at->format('Y-m-d'),
                    $finance->type,
                    $finance->category,
                    $finance->nominal,
                    $finance->note,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function exportXlsx(Request $request)
    {
        $month = $request->input('month', now()->format('Y-m'));

        try {
            $start = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        } catch (\Exception $e) {
            $start = now()->startOfMonth();
        }

        $end = (clone $start)->endOfMonth();

        // Get financial data
        $finances = Finance::whereBetween('recorded_at', [$start, $end])
            ->orderBy('recorded_at')
            ->get();

        // Calculate summary
        $incomeTotal = Finance::withoutProductAssets()
            ->whereBetween('recorded_at', [$start, $end])
            ->where('type', 'income')
            ->where('impact_cash', true)
            ->sum('nominal');
        $cashExpenseTotal = $finances->where('type', 'expense')->where('impact_cash', true)->sum('nominal');
        $omsetPos = $finances->where('type', 'income')->where('category', 'Penjualan')->where('source', 'pos')->sum('nominal');
        $omsetService = $finances->where('type', 'income')->where('category', 'Penjualan')->where('source', 'service')->sum('nominal');
        $hppPos = $finances->where('type', 'expense')->where('category', 'HPP')->where('source', 'pos')->sum('nominal');
        $hppService = $finances->where('type', 'expense')->where('category', 'HPP')->where('source', 'service')->sum('nominal');
        $purchaseExpense = $finances->where('type', 'expense')->where('source', 'purchase')->sum('nominal');
        $operationalExpense = $finances->where('type', 'expense')
            ->whereNotIn('category', ['HPP'])
            ->where('source', '!=', 'purchase')
            ->sum('nominal');
        $businessExpense = ($hppPos + $hppService) + $operationalExpense;
        $grossProfit = ($omsetPos + $omsetService) - ($hppPos + $hppService);
        $netProfit = $grossProfit - $operationalExpense;

        $storeName = Setting::getValue(Setting::STORE_NAME, 'POS KOMPUTER');
        $filename = 'laporan-keuangan-' . $start->format('Y-m-d_His');

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $headerStyle = [
            'font' => ['bold' => true],
        ];
        $bordered = [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['argb' => '000000'],
                ],
            ],
        ];
        $currencyFormat = '"Rp "#,##0';

        $sheet->mergeCells('A1:E1');
        $sheet->setCellValue('A1', 'LAPORAN KEUANGAN');
        $sheet->getStyle('A1')->applyFromArray($headerStyle);
        $sheet->getStyle('A1')->getFont()->setSize(14);

        $sheet->mergeCells('A2:E2');
        $sheet->setCellValue('A2', 'PERIODE: ' . $start->translatedFormat('d F Y') . ' s/d ' . $end->translatedFormat('d F Y'));

        $sheet->mergeCells('A3:E3');
        $sheet->setCellValue('A3', 'Organisasi: ' . $storeName);
        $sheet->getStyle('A1:A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

        $sheet->getColumnDimension('A')->setWidth(35);
        $sheet->getColumnDimension('B')->setWidth(20);
        $sheet->getColumnDimension('C')->setWidth(20);
        $sheet->getColumnDimension('D')->setWidth(20);
        $sheet->getColumnDimension('E')->setWidth(40);

        $row = 5;
        $sheet->mergeCells('A' . $row . ':E' . $row);
        $sheet->setCellValue('A' . $row, 'RINGKASAN KEUANGAN');
        $sheet->getStyle('A' . $row)->applyFromArray($headerStyle);
        $row++;

        $sheet->setCellValue('A' . $row, 'KETERANGAN');
        $sheet->setCellValue('B' . $row, 'NOMINAL');
        $sheet->getStyle('A' . $row . ':B' . $row)->applyFromArray($headerStyle);
        $sheet->getStyle('A' . $row . ':B' . $row)->applyFromArray($bordered);
        $sheet->getStyle('A' . $row . ':B' . $row)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('D0E0E3');
        $sheet->getStyle('A' . $row . ':B' . $row)->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);
        $row++;

        $summaryRows = [
            ['Omset POS', $omsetPos],
            ['Omset Service', $omsetService],
            ['Total Pemasukan', $incomeTotal],
            ['', null],
            ['HPP POS', $hppPos],
            ['HPP Service', $hppService],
            ['Belanja Purchasing', $purchaseExpense],
            ['Biaya Operasional', $operationalExpense],
            ['Total Pengeluaran Kas', $cashExpenseTotal],
            ['Total Beban Usaha', $businessExpense],
            ['', null],
            ['Laba Kotor', $grossProfit],
            ['Laba Bersih', $netProfit],
        ];

        foreach ($summaryRows as [$label, $value]) {
            $sheet->setCellValue('A' . $row, $label);
            if ($value !== null) {
                $sheet->setCellValue('B' . $row, $value);
                $sheet->getStyle('B' . $row)->getNumberFormat()->setFormatCode($currencyFormat);
                $sheet->getStyle('B' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            }
            if ($label !== '') {
                $sheet->getStyle('A' . $row . ':B' . $row)->applyFromArray($bordered);
            }
            $row++;
        }

        $row++;
        $sheet->mergeCells('A' . $row . ':E' . $row);
        $sheet->setCellValue('A' . $row, 'DETAIL TRANSAKSI');
        $sheet->getStyle('A' . $row)->applyFromArray($headerStyle);
        $row++;

        $sheet->setCellValue('A' . $row, 'Tanggal');
        $sheet->setCellValue('B' . $row, 'Jenis');
        $sheet->setCellValue('C' . $row, 'Kategori');
        $sheet->setCellValue('D' . $row, 'Nominal');
        $sheet->setCellValue('E' . $row, 'Catatan');
        $sheet->getStyle('A' . $row . ':E' . $row)->applyFromArray($headerStyle);
        $sheet->getStyle('A' . $row . ':E' . $row)->applyFromArray($bordered);
        $sheet->getStyle('A' . $row . ':E' . $row)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('D0E0E3');
        $sheet->getStyle('A' . $row . ':E' . $row)->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);
        $row++;

        foreach ($finances as $finance) {
            $sheet->setCellValue('A' . $row, $finance->recorded_at->format('d-m-Y'));
            $sheet->setCellValue('B' . $row, ucfirst($finance->type));
            $sheet->setCellValue('C' . $row, $finance->category);
            $sheet->setCellValue('D' . $row, $finance->nominal);
            $sheet->setCellValue('E' . $row, $finance->note ?? '-');
            $sheet->getStyle('A' . $row . ':E' . $row)->applyFromArray($bordered);
            $sheet->getStyle('D' . $row)->getNumberFormat()->setFormatCode($currencyFormat);
            $sheet->getStyle('D' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $row++;
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function exportPdf(Request $request)
    {
        $month = $request->input('month', now()->format('Y-m'));

        try {
            $start = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        } catch (\Exception $e) {
            $start = now()->startOfMonth();
        }

        $end = (clone $start)->endOfMonth();

        // Get financial data
        $finances = Finance::whereBetween('recorded_at', [$start, $end])
            ->orderBy('recorded_at')
            ->get();

        // Calculate summary
        $incomeTotal = Finance::withoutProductAssets()
            ->whereBetween('recorded_at', [$start, $end])
            ->where('type', 'income')
            ->where('impact_cash', true)
            ->sum('nominal');
        $cashExpenseTotal = $finances->where('type', 'expense')->where('impact_cash', true)->sum('nominal');
        $omsetPos = $finances->where('type', 'income')->where('category', 'Penjualan')->where('source', 'pos')->sum('nominal');
        $omsetService = $finances->where('type', 'income')->where('category', 'Penjualan')->where('source', 'service')->sum('nominal');
        $hppPos = $finances->where('type', 'expense')->where('category', 'HPP')->where('source', 'pos')->sum('nominal');
        $hppService = $finances->where('type', 'expense')->where('category', 'HPP')->where('source', 'service')->sum('nominal');
        $purchaseExpense = $finances->where('type', 'expense')->where('source', 'purchase')->sum('nominal');
        $operationalExpense = $finances->where('type', 'expense')
            ->whereNotIn('category', ['HPP'])
            ->where('source', '!=', 'purchase')
            ->sum('nominal');
        $businessExpense = ($hppPos + $hppService) + $operationalExpense;
        $grossProfit = ($omsetPos + $omsetService) - ($hppPos + $hppService);
        $netProfit = $grossProfit - $operationalExpense;

        $data = [
            'start' => $start,
            'end' => $end,
            'finances' => $finances,
            'incomeTotal' => $incomeTotal,
            'cashExpenseTotal' => $cashExpenseTotal,
            'omsetPos' => $omsetPos,
            'omsetService' => $omsetService,
            'hppPos' => $hppPos,
            'hppService' => $hppService,
            'operationalExpense' => $operationalExpense,
            'purchaseExpense' => $purchaseExpense,
            'businessExpense' => $businessExpense,
            'grossProfit' => $grossProfit,
            'netProfit' => $netProfit,
            // Setting data
            'storeName' => Setting::getValue(Setting::STORE_NAME, 'POS KOMPUTER'),
            'storeDescription' => 'Sistem Informasi Penjualan & Layanan',
            'storePhone' => Setting::getValue(Setting::STORE_PHONE, '(0274) 123-456'),
            'storeEmail' => Setting::getValue(Setting::STORE_EMAIL, 'info@poskomputer.com'),
        ];

        $pdf = Pdf::loadView('finances.report-pdf', $data);
        return $pdf->download('laporan-keuangan-' . $start->format('Y-m') . '.pdf');
    }
}
