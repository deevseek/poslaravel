<?php

namespace App\Http\Controllers;

use App\Models\CashSession;
use App\Models\Finance;
use App\Models\Product;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Illuminate\View\View;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use OpenSpout\Common\Entity\Row;
use Barryvdh\DomPDF\Facade\Pdf;

class FinanceController extends Controller
{
    public function index(Request $request): View
    {
        $month = $request->input('month', now()->format('Y-m'));

        try {
            $start = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        } catch (\Exception $e) {
            $start = now()->startOfMonth();
            $month = $start->format('Y-m');
        }

        $end = (clone $start)->endOfMonth();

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
            ->sum('nominal');

        $expenseTotal = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'expense')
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

        $operationalExpense = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'expense')
            ->where('category', '!=', 'HPP')
            ->sum('nominal');

        $grossProfit = ($omsetPos + $omsetService) - ($hppPos + $hppService);
        $netProfit = $grossProfit - $operationalExpense;

        $today = now()->toDateString();
        $todayIncome = Finance::withoutProductAssets()
            ->whereDate('recorded_at', $today)
            ->where('type', 'income')
            ->sum('nominal');
        $todayExpense = Finance::whereDate('recorded_at', $today)->where('type', 'expense')->sum('nominal');

        $activeSession = CashSession::active()->latest('opened_at')->first();
        $recentSessions = CashSession::orderByDesc('opened_at')->take(5)->get();
        
        // Hitung nilai persediaan dari inventori produk
        $productInventoryValue = (float) Product::where('stock', '>', 0)
            ->where('cost_price', '>', 0)
            ->sum(DB::raw('stock * cost_price'));

        $inventoryAssetValue = $productInventoryValue;

        return view('finances.index', [
            'finances' => $finances,
            'incomeTotal' => $incomeTotal,
            'expenseTotal' => $expenseTotal,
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
            'gross_profit' => $grossProfit,
            'net_profit' => $netProfit,
            'todayIncome' => $todayIncome,
            'todayExpense' => $todayExpense,
            'inventoryAssetValue' => $inventoryAssetValue,
            'month' => $month,
            'activeSession' => $activeSession,
            'recentSessions' => $recentSessions,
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

        Finance::create([
            'cash_session_id' => $session?->id,
            'type' => $type,
            'category' => $validated['category'],
            'nominal' => $validated['nominal'],
            'note' => $validated['note'] ?? null,
            'recorded_at' => $validated['recorded_at'],
        ]);

        return redirect()->route('finances.index')->with('success', 'Transaksi keuangan berhasil dicatat.');
    }

    public function openCash(Request $request): RedirectResponse
    {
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
        $expense = $session->finances()->where('type', 'expense')->sum('nominal');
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
            ->sum('nominal');
        $expenseTotal = $finances->where('type', 'expense')->sum('nominal');
        $omsetPos = $finances->where('type', 'income')->where('category', 'Penjualan')->where('source', 'pos')->sum('nominal');
        $omsetService = $finances->where('type', 'income')->where('category', 'Penjualan')->where('source', 'service')->sum('nominal');
        $hppPos = $finances->where('type', 'expense')->where('category', 'HPP')->where('source', 'pos')->sum('nominal');
        $hppService = $finances->where('type', 'expense')->where('category', 'HPP')->where('source', 'service')->sum('nominal');
        $operationalExpense = $finances->where('type', 'expense')->whereNotIn('category', ['HPP'])->sum('nominal');
        $grossProfit = ($omsetPos + $omsetService) - ($hppPos + $hppService);
        $netProfit = $grossProfit - $operationalExpense;

        // Create writer
        $writer = new XlsxWriter();
        $filename = 'laporan-keuangan-' . $start->format('Y-m-d_His') . '.xlsx';
        $filePath = storage_path('app/temp/' . $filename);

        // Ensure directory exists
        if (!is_dir(dirname($filePath))) {
            mkdir(dirname($filePath), 0755, true);
        }

        $writer->openToFile($filePath);

        // Helper function to create row with simple values
        $createRow = function($data) {
            return Row::fromValues($data);
        };

        // Header section
        $writer->addRow($createRow(['LAPORAN KEUANGAN', '', '', '', '']));
        $writer->addRow($createRow(['Periode: ' . $start->translatedFormat('F Y'), '', '', '', '']));
        $writer->addRow($createRow(['', '', '', '', ''])); // Empty row

        // Summary section
        $writer->addRow($createRow(['RINGKASAN KEUANGAN', '', '', '', '']));
        $writer->addRow($createRow(['Keterangan', 'Nominal', '', '', '']));

        $writer->addRow($createRow(['Omset POS', number_format($omsetPos, 2, '.', '')]));
        $writer->addRow($createRow(['Omset Service', number_format($omsetService, 2, '.', '')]));
        $writer->addRow($createRow(['Total Pemasukan', number_format($incomeTotal, 2, '.', '')]));
        $writer->addRow($createRow(['', '']));

        $writer->addRow($createRow(['HPP POS', number_format($hppPos, 2, '.', '')]));
        $writer->addRow($createRow(['HPP Service', number_format($hppService, 2, '.', '')]));
        $writer->addRow($createRow(['Biaya Operasional', number_format($operationalExpense, 2, '.', '')]));
        $writer->addRow($createRow(['Total Pengeluaran', number_format($expenseTotal, 2, '.', '')]));
        $writer->addRow($createRow(['', '']));

        $writer->addRow($createRow(['Laba Kotor', number_format($grossProfit, 2, '.', '')]));
        $writer->addRow($createRow(['Laba Bersih', number_format($netProfit, 2, '.', '')]));

        $writer->addRow($createRow(['', ''])); // Empty row
        $writer->addRow($createRow(['', ''])); // Empty row

        // Detail transactions section
        $writer->addRow($createRow(['DETAIL TRANSAKSI', '', '', '', '']));
        $writer->addRow($createRow(['Tanggal', 'Jenis', 'Kategori', 'Nominal', 'Catatan']));

        foreach ($finances as $finance) {
            $writer->addRow($createRow([
                $finance->recorded_at->format('d-m-Y'),
                ucfirst($finance->type),
                $finance->category,
                number_format($finance->nominal, 2, '.', ''),
                $finance->note ?? '-'
            ]));
        }

        $writer->close();

        return response()->download($filePath)->deleteFileAfterSend(true);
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
            ->sum('nominal');
        $expenseTotal = $finances->where('type', 'expense')->sum('nominal');
        $omsetPos = $finances->where('type', 'income')->where('category', 'Penjualan')->where('source', 'pos')->sum('nominal');
        $omsetService = $finances->where('type', 'income')->where('category', 'Penjualan')->where('source', 'service')->sum('nominal');
        $hppPos = $finances->where('type', 'expense')->where('category', 'HPP')->where('source', 'pos')->sum('nominal');
        $hppService = $finances->where('type', 'expense')->where('category', 'HPP')->where('source', 'service')->sum('nominal');
        $operationalExpense = $finances->where('type', 'expense')->whereNotIn('category', ['HPP'])->sum('nominal');
        $grossProfit = ($omsetPos + $omsetService) - ($hppPos + $hppService);
        $netProfit = $grossProfit - $operationalExpense;

        $data = [
            'start' => $start,
            'end' => $end,
            'finances' => $finances,
            'incomeTotal' => $incomeTotal,
            'expenseTotal' => $expenseTotal,
            'omsetPos' => $omsetPos,
            'omsetService' => $omsetService,
            'hppPos' => $hppPos,
            'hppService' => $hppService,
            'operationalExpense' => $operationalExpense,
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
