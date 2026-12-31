<?php

namespace App\Http\Controllers;

use App\Models\CashSession;
use App\Models\CashAccount;
use App\Models\EmployeeCashAdvance;
use App\Models\EmployeePartLoan;
use App\Models\Finance;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PrintOrder;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\Setting;
use App\Services\FinancialReportService;
use App\Support\SubscriptionFeatureService;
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
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Barryvdh\DomPDF\Facade\Pdf;

class FinanceController extends Controller
{
    private const HPP_CATEGORIES = ['HPP', 'HPP Garansi', 'HPP Bon Sparepart Karyawan'];
    private const NON_OPERATIONAL_EXPENSE_CATEGORIES = ['PPN Keluaran', 'Bon Sparepart Karyawan'];

    public function debtReport(Request $request): View
    {
        return $this->renderDebtReport($request, false);
    }

    public function settledDebtReport(Request $request): View
    {
        return $this->renderDebtReport($request, true);
    }

    private function renderDebtReport(Request $request, bool $settledOnly): View
    {
        [$start, $end, $filters] = $this->resolveDebtReportPeriod($request);
        $month = $filters['month'];

        $selectedModule = (string) $request->input('module', 'all');
        $moduleMap = $this->debtReportModuleMap();

        if (! array_key_exists($selectedModule, $moduleMap) && $selectedModule !== 'all') {
            $selectedModule = 'all';
        }

        $entriesQuery = Finance::query()
            ->where('category', 'Hutang')
            ->whereBetween('recorded_at', [$start, $end]);
        $openDebtBalances = collect();
        $openDebtRows = collect();

        if ($settledOnly) {
            $entriesQuery->where(function ($builder) {
                $builder->whereRaw('LOWER(COALESCE(note, "")) like ?', ['%pelunasan%'])
                    ->orWhere('nominal', '<', 0);
            });
        } else {
            $openDebtRows = Finance::query()
                ->where('category', 'Hutang')
                // Saldo harus dihitung sepanjang umur transaksi. Pelunasan dapat
                // terjadi di periode berbeda dari tanggal piutang dibuat.
                ->groupBy('reference_type', 'reference_id', 'debt_direction')
                ->havingRaw('SUM(nominal) > 0')
                ->selectRaw("CONCAT(COALESCE(reference_type, ''), '#', COALESCE(reference_id, ''), '#', COALESCE(debt_direction, '')) as debt_key, debt_direction, SUM(nominal) as balance");

            $this->excludeSettledServiceDebts($openDebtRows);
            $openDebtRows = $openDebtRows->get();
            $openDebtBalances = $openDebtRows->pluck('balance', 'debt_key');
            $openDebtKeys = $openDebtBalances->keys()->all();

            if (count($openDebtKeys) === 0) {
                $entriesQuery->whereRaw('1 = 0');
            } else {
                $entriesQuery
                    ->where('nominal', '>', 0)
                    ->whereIn(DB::raw("CONCAT(COALESCE(reference_type, ''), '#', COALESCE(reference_id, ''), '#', COALESCE(debt_direction, ''))"), $openDebtKeys);
            }
        }

        $entries = (clone $entriesQuery)
            ->orderByDesc('recorded_at')
            ->paginate(20)
            ->withQueryString();

        $entries->getCollection()->transform(function (Finance $entry) use ($settledOnly, $openDebtBalances) {
            $referenceType = strtolower(trim((string) $entry->reference_type));
            $name = '-';
            $phone = null;
            $module = 'Hutang Piutang';
            $debtSubject = 'transaksi';
            $referenceNumber = '-';
            $actualRecordedAt = $entry->recorded_at;

            if (in_array($referenceType, ['service', 'app\\models\\service'], true)) {
                $service = Service::with('customer')->find($entry->reference_id);
                $name = $service?->customer?->name ?? '-';
                $phone = $service?->customer?->phone;
                $module = 'Hutang Piutang Service';
                $debtSubject = 'servis';
                $referenceNumber = $service?->service_number ?? $service?->invoice_number ?? '-';
                $actualRecordedAt = $service?->created_at ?? $actualRecordedAt;
            } elseif (in_array($referenceType, ['pos', 'transaction', 'app\\models\\transaction'], true)) {
                $transaction = Transaction::with('customer')->find($entry->reference_id);
                $name = $transaction?->customer?->name ?? '-';
                $phone = $transaction?->customer?->phone;
                $module = 'Hutang Piutang POS';
                $debtSubject = 'belanja POS';
                $referenceNumber = $transaction?->invoice_number ?? '-';
                $actualRecordedAt = $transaction?->created_at ?? $actualRecordedAt;
            } elseif (in_array($referenceType, ['purchase', 'app\\models\\purchase'], true)) {
                $purchase = Purchase::with('supplier')->find($entry->reference_id);
                $name = $purchase?->supplier?->name ?? '-';
                $phone = $purchase?->supplier?->phone;
                $module = 'Hutang Piutang Pembelian';
                $debtSubject = 'pembelian';
                $referenceNumber = $purchase?->invoice_number ?? '-';
            } elseif (in_array($referenceType, ['print_order', 'printorder', 'app\\models\\printorder'], true)) {
                $order = PrintOrder::with('customer')->find($entry->reference_id);
                $name = $order?->customer?->name ?? '-';
                $phone = $order?->customer?->phone;
                $module = 'Hutang Piutang Percetakan';
                $debtSubject = 'order percetakan';
                $referenceNumber = $order?->code ?? '-';
                $actualRecordedAt = $order?->created_at ?? $actualRecordedAt;
            }

            if ($module === 'Hutang Piutang') {
                $source = strtolower((string) $entry->source);
                if ($source === 'service') {
                    $module = 'Hutang Piutang Service';
                } elseif ($source === 'pos') {
                    $module = 'Hutang Piutang POS';
                } elseif ($source === 'printing') {
                    $module = 'Hutang Piutang Percetakan';
                }
            }

            if ($module === 'Hutang Piutang') {
                $note = strtolower((string) $entry->note);
                if (str_contains($note, 'service')) {
                    $module = 'Hutang Piutang Service';
                } elseif (str_contains($note, 'pos')) {
                    $module = 'Hutang Piutang POS';
                } elseif (str_contains($note, 'pembelian') || str_contains($note, 'supplier')) {
                    $module = 'Hutang Piutang Pembelian';
                } elseif (str_contains($note, 'percetakan') || str_contains($note, 'printing')) {
                    $module = 'Hutang Piutang Percetakan';
                }
            }

            $entry->module_label = $module;
            $entry->party_name = $name;
            $entry->party_phone = $phone;
            $entry->debt_subject = $debtSubject;
            $entry->reference_number = $referenceNumber;
            if (! $settledOnly) {
                $debtKey = ($entry->reference_type ?? '').'#'.($entry->reference_id ?? '').'#'.($entry->debt_direction ?? '');
                $entry->nominal = (float) ($openDebtBalances[$debtKey] ?? $entry->nominal);
            }
            $entry->display_recorded_at = $entry->recorded_at
                && $entry->recorded_at->format('H:i:s') === '00:00:00'
                ? $actualRecordedAt
                : $entry->recorded_at;

            return $entry;
        });

        $allowedModules = array_values($moduleMap);
        $entries->setCollection($entries->getCollection()
            ->whereIn('module_label', $allowedModules)
            ->when($selectedModule !== 'all', function ($collection) use ($moduleMap, $selectedModule) {
                return $collection->where('module_label', $moduleMap[$selectedModule]);
            })
            ->values());

        $customerDebt = $settledOnly
            ? (float) (clone $entriesQuery)->where('debt_direction', 'in')->sum('nominal')
            : (float) $openDebtRows->where('debt_direction', 'in')->sum('balance');

        $supplierDebt = $settledOnly
            ? (float) (clone $entriesQuery)->where('debt_direction', 'out')->sum('nominal')
            : (float) $openDebtRows->where('debt_direction', 'out')->sum('balance');

        return view('finances.debt-report', compact('entries', 'month', 'customerDebt', 'supplierDebt', 'selectedModule', 'moduleMap', 'filters', 'settledOnly'));
    }

    public function exportDebtReportCsv(Request $request)
    {
        [$entries, $month, $selectedModule, $moduleMap] = $this->buildDebtReportEntries($request);
        $filename = 'laporan-hutang-piutang-'.str_replace('-', '', $month).'-'.$selectedModule.'.csv';

        $callback = function () use ($entries) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Tanggal', 'Unit', 'Jenis', 'Nama', 'No. Referensi', 'Nominal', 'Lama Berhutang']);
            foreach ($entries as $entry) {
                fputcsv($handle, [
                    optional($entry->recorded_at)->format('d/m/Y H:i'),
                    $entry->module_label,
                    $entry->debt_direction === 'in' ? 'Piutang Pelanggan' : 'Utang Pemasok',
                    $entry->party_name ?: '-',
                    $entry->reference_number ?: '-',
                    (float) $entry->nominal,
                    $entry->recorded_at ? $this->formatDebtAgeInDays($entry->recorded_at) : '-',
                ]);
            }
            fclose($handle);
        };

        return response()->streamDownload($callback, $filename, ['Content-Type' => 'text/csv']);
    }

    public function exportDebtReportXlsx(Request $request)
    {
        [$entries, $month, $selectedModule] = $this->buildDebtReportEntries($request);
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray(['Tanggal', 'Unit', 'Jenis', 'Nama', 'No. Referensi', 'Nominal', 'Lama Berhutang'], null, 'A1');
        $row = 2;
        foreach ($entries as $entry) {
            $sheet->fromArray([
                optional($entry->recorded_at)->format('d/m/Y H:i'),
                $entry->module_label,
                $entry->debt_direction === 'in' ? 'Piutang Pelanggan' : 'Utang Pemasok',
                $entry->party_name ?: '-',
                $entry->reference_number ?: '-',
                (float) $entry->nominal,
                $entry->recorded_at ? $this->formatDebtAgeInDays($entry->recorded_at) : '-',
            ], null, 'A'.$row++);
        }
        $writer = new Xlsx($spreadsheet);
        $filename = 'laporan-hutang-piutang-'.str_replace('-', '', $month).'-'.$selectedModule.'.xlsx';
        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    private function formatDebtAgeInDays(\Carbon\CarbonInterface $recordedAt): string
    {
        return $recordedAt->copy()->startOfDay()->diffInDays(now()->startOfDay()).' hari';
    }


    private function buildDebtReportEntries(Request $request): array
    {
        [$start, $end, $filters] = $this->resolveDebtReportPeriod($request);
        $month = $filters['month'];
        $selectedModule = (string) $request->input('module', 'all');
        $moduleMap = $this->debtReportModuleMap();

        $entries = Finance::query()->where('category', 'Hutang')->whereBetween('recorded_at', [$start, $end])->orderByDesc('recorded_at')->get();
        $entries->transform(function (Finance $entry) {
            $referenceType = strtolower(trim((string) $entry->reference_type));
            $name = '-'; $phone = null; $module = 'Hutang Piutang'; $debtSubject = 'transaksi'; $referenceNumber = '-';
            if (in_array($referenceType, ['service', 'app\\models\\service'], true)) { $service = Service::with('customer')->find($entry->reference_id); $name = $service?->customer?->name ?? '-'; $phone = $service?->customer?->phone; $module = 'Hutang Piutang Service'; $debtSubject = 'servis'; $referenceNumber = $service?->service_number ?? $service?->invoice_number ?? '-'; }
            elseif (in_array($referenceType, ['pos', 'transaction', 'app\\models\\transaction'], true)) { $transaction = Transaction::with('customer')->find($entry->reference_id); $name = $transaction?->customer?->name ?? '-'; $phone = $transaction?->customer?->phone; $module = 'Hutang Piutang POS'; $debtSubject = 'belanja POS'; $referenceNumber = $transaction?->invoice_number ?? '-'; }
            elseif (in_array($referenceType, ['purchase', 'app\\models\\purchase'], true)) { $purchase = Purchase::with('supplier')->find($entry->reference_id); $name = $purchase?->supplier?->name ?? '-'; $phone = $purchase?->supplier?->phone; $module = 'Hutang Piutang Pembelian'; $debtSubject = 'pembelian'; $referenceNumber = $purchase?->invoice_number ?? '-'; }
            elseif (in_array($referenceType, ['print_order', 'printorder', 'app\\models\\printorder'], true)) { $order = PrintOrder::with('customer')->find($entry->reference_id); $name = $order?->customer?->name ?? '-'; $phone = $order?->customer?->phone; $module = 'Hutang Piutang Percetakan'; $debtSubject = 'order percetakan'; $referenceNumber = $order?->code ?? '-'; }
            $entry->module_label = $module; $entry->party_name = $name; $entry->party_phone = $phone; $entry->debt_subject = $debtSubject; $entry->reference_number = $referenceNumber;
            return $entry;
        });
        $entries = $entries->whereIn('module_label', array_values($moduleMap))->values();

        if (array_key_exists($selectedModule, $moduleMap)) {
            $entries = $entries->where('module_label', $moduleMap[$selectedModule])->values();
        }
        return [$entries, $month, $selectedModule, $moduleMap];
    }


    private function debtReportModuleMap(): array
    {
        /** @var SubscriptionFeatureService $featureService */
        $featureService = app(SubscriptionFeatureService::class);

        $moduleMap = [
            'purchase' => 'Hutang Piutang Pembelian',
            'pos' => 'Hutang Piutang POS',
        ];

        if ($featureService->hasFeature('service')) {
            $moduleMap = ['service' => 'Hutang Piutang Service'] + $moduleMap;
        }

        if ($featureService->hasFeature('printing')) {
            $moduleMap['printing'] = 'Hutang Piutang Percetakan';
        }

        return $moduleMap;
    }

    private function excludeSettledServiceDebts($query): void
    {
        $query->whereNotExists(function ($settledService) {
            $settledService->selectRaw('1')
                ->from('services')
                ->join('transactions', 'transactions.id', '=', 'services.transaction_id')
                ->whereColumn('services.id', 'finances.reference_id')
                ->whereIn(DB::raw("LOWER(COALESCE(finances.reference_type, ''))"), ['service', 'app\\models\\service'])
                ->whereRaw('(transactions.total - transactions.paid_amount) < 0.01');
        });
    }

    private function outstandingDebtBalance(string $direction): float
    {
        $balances = Finance::query()
            ->where('category', 'Hutang')
            ->where('debt_direction', $direction)
            ->groupBy('reference_type', 'reference_id', 'debt_direction')
            ->selectRaw('SUM(nominal) as balance');

        $this->excludeSettledServiceDebts($balances);

        return (float) DB::query()
            ->fromSub($balances, 'debt_balances')
            ->where('balance', '>', 0)
            ->sum('balance');
    }

    private function resolveDebtReportPeriod(Request $request): array
    {
        $period = (string) $request->input('period', 'month');
        $day = (string) $request->input('day', now()->toDateString());
        $week = (string) $request->input('week', now()->format('Y-\WW'));
        $month = (string) $request->input('month', now()->format('Y-m'));
        $year = (string) $request->input('year', now()->format('Y'));

        if (! in_array($period, ['day', 'week', 'month', 'year'], true)) {
            $period = 'month';
        }

        try {
            if ($period === 'day') {
                $start = Carbon::createFromFormat('Y-m-d', $day)->startOfDay();
                $end = (clone $start)->endOfDay();
            } elseif ($period === 'week') {
                $start = Carbon::createFromFormat('Y-\WW', $week)->startOfWeek(Carbon::MONDAY)->startOfDay();
                $end = (clone $start)->endOfWeek(Carbon::SUNDAY)->endOfDay();
            } elseif ($period === 'year') {
                $start = Carbon::createFromFormat('Y', $year)->startOfYear()->startOfDay();
                $end = (clone $start)->endOfYear()->endOfDay();
            } else {
                $start = Carbon::createFromFormat('Y-m', $month)->startOfMonth()->startOfDay();
                $end = (clone $start)->endOfMonth()->endOfDay();
            }
        } catch (\Exception $e) {
            $period = 'month';
            $start = now()->startOfMonth()->startOfDay();
            $end = (clone $start)->endOfMonth()->endOfDay();
        }

        return [$start, $end, [
            'period' => $period,
            'day' => $day,
            'week' => $week,
            'month' => $month,
            'year' => $year,
        ]];
    }

    public function index(Request $request): View
    {
        $month = $request->input('month', now()->format('Y-m'));
        $year = $request->input('year');
        $date = $request->input('date');
        $incomeCategory = $request->input('income_category');
        $expenseCategory = $request->input('expense_category');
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

        if (!$date && $year) {
            try {
                $start = Carbon::createFromFormat('!Y', $year)->startOfYear();
                $end = (clone $start)->endOfYear();
                $month = $start->format('Y-m');
                $year = $start->format('Y');
            } catch (\Exception $e) {
                $year = null;
            }
        }

        if (!$date && !$year) {
            try {
                $start = Carbon::createFromFormat('!Y-m', $month)->startOfMonth();
            } catch (\Exception $e) {
                $start = now()->startOfMonth();
                $month = $start->format('Y-m');
            }

            $end = (clone $start)->endOfMonth();
        }

        $periodTitle = $filterDate ? 'Laporan Harian' : ($year ? 'Laporan Tahunan' : 'Laporan Bulanan');
        $periodSubtitle = $filterDate
            ? Carbon::createFromFormat('Y-m-d', $filterDate)->translatedFormat('d F Y')
            : ($year ? Carbon::createFromFormat('!Y', $year)->translatedFormat('Y') : Carbon::createFromFormat('!Y-m', $month)->translatedFormat('F Y'));

        /** @var SubscriptionFeatureService $featureService */
        $featureService = app(SubscriptionFeatureService::class);
        $currentFeatures = $featureService->currentFeatures();
        $hasServiceFeature = $currentFeatures === null || in_array('service', $currentFeatures, true);
        $hasPrintingFeature = $currentFeatures === null || in_array('printing', $currentFeatures, true);
        $showServiceFinanceCards = $currentFeatures === null || ($hasServiceFeature && ! $hasPrintingFeature);
        $showPrintingFinanceCards = $currentFeatures === null || ($hasPrintingFeature && ! $hasServiceFeature);

        $financesQuery = Finance::with('cashSession')
            ->whereBetween('recorded_at', [$start, $end])
            ->where(function ($query) {
                $query->whereNotIn('type', ['inventory', 'Persediaan'])
                    ->where(function ($builder) {
                        $builder->whereNull('category')
                            ->orWhere('category', 'not like', '%Persediaan%');
                    });
            });

        if ($incomeCategory) {
            $financesQuery->where(function ($query) use ($incomeCategory) {
                $query->where('type', '!=', 'income')
                    ->orWhere('category', $incomeCategory);
            });
        }

        if ($expenseCategory) {
            $financesQuery->where(function ($query) use ($expenseCategory) {
                $query->where('type', '!=', 'expense')
                    ->orWhere('category', $expenseCategory);
            });
        }

        $finances = $financesQuery
            ->orderByDesc('recorded_at')
            ->latest()
            ->paginate(15);

        $incomeCategories = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'income')
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        $expenseCategories = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'expense')
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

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
            ->whereIn('category', ['Penjualan', 'DP Service'])
            ->where('source', 'service')
            ->sum('nominal');

        $omsetPrinting = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'income')
            ->whereIn('category', ['Penjualan', 'Penjualan Percetakan'])
            ->where('source', 'printing')
            ->sum('nominal');

        $manualIncome = Finance::withoutProductAssets()
            ->whereBetween('recorded_at', [$start, $end])
            ->where('type', 'income')
            ->where('impact_cash', true)
            ->where(function ($query) {
                $query->whereNull('source')
                    ->orWhereNotIn('source', ['pos', 'service', 'printing', 'kasbon', 'kasbon_payment', 'employee_part_loan', 'employee_part_loan_revenue', 'employee_part_loan_return_revenue', 'employee_part_loan_payment', 'payroll_payment', 'employee_part_loan_receivable']);
            })
            ->whereNotIn('category', ['Penjualan', 'Penjualan Percetakan', 'Pembayaran Piutang Bon Sparepart Karyawan', 'Pembayaran Bon Sparepart Karyawan', 'Piutang Bon Sparepart Karyawan'])
            ->sum('nominal');

        $employeePartLoanAccrual = app(FinancialReportService::class)->employeePartLoanAccrualTotals($start, $end);
        $employeePartLoanIncome = $employeePartLoanAccrual['income'];

        $employeePartLoanPayment = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'income')
            ->where('category', 'Pembayaran Piutang Bon Sparepart Karyawan')
            ->where('source', 'employee_part_loan_payment')
            ->sum('nominal');

        $totalIncome = $omsetPos + $omsetService + $omsetPrinting + $manualIncome + $employeePartLoanIncome;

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

        $hppPrinting = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'expense')
            ->where('category', 'HPP')
            ->where('source', 'printing')
            ->sum('nominal');

        $hppWarranty = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'expense')
            ->where('category', 'HPP Garansi')
            ->where('source', 'service')
            ->sum('nominal');

        $employeePartLoanHpp = $employeePartLoanAccrual['hpp'];

        $totalHpp = $hppPos + $hppService + $hppPrinting + $hppWarranty + $employeePartLoanHpp;

        $taxExpense = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'expense')
            ->where('category', 'PPN Keluaran')
            ->sum('nominal');

        $purchaseExpense = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'expense')
            ->where('source', 'purchase')
            ->sum('nominal');

        $cashAdvanceDisbursement = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'expense')
            ->where('source', 'kasbon')
            ->where('impact_cash', true)
            ->sum('nominal');

        $cashAdvanceRepayment = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'income')
            ->where('source', 'kasbon_payment')
            ->where('impact_cash', true)
            ->sum('nominal');

        $cashAdvanceReceivable = (float) EmployeeCashAdvance::query()
            ->whereIn('status', [EmployeeCashAdvance::STATUS_DISBURSED, EmployeeCashAdvance::STATUS_PARTIALLY_PAID])
            ->sum('remaining_amount');

        $employeePartLoanReceivable = (float) EmployeePartLoan::query()
            ->whereIn('status', [EmployeePartLoan::STATUS_ISSUED, EmployeePartLoan::STATUS_PARTIALLY_PAID])
            ->sum('remaining_amount');

        $employeePartLoanGrossProfit = $employeePartLoanIncome - $employeePartLoanHpp;

        $operationalExpense = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'expense')
            ->whereNotIn('category', array_merge(self::HPP_CATEGORIES, self::NON_OPERATIONAL_EXPENSE_CATEGORIES))
            ->where(function ($query) {
                $query->whereNull('source')
                    ->orWhereNotIn('source', ['purchase', 'kasbon', 'kasbon_payment', 'employee_part_loan', 'employee_part_loan_revenue', 'employee_part_loan_return_revenue', 'employee_part_loan_hpp', 'employee_part_loan_return_hpp', 'employee_part_loan_receivable', 'employee_part_loan_return_receivable', 'employee_part_loan_payment', 'payroll_payment']);
            })
            ->sum('nominal');

        $businessExpense = $totalHpp + $operationalExpense;
        $stockFormationExpense = $purchaseExpense;

        $grossProfit = $totalIncome - $totalHpp;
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

        $outstandingDebtCustomer = $this->outstandingDebtBalance('in');
        $outstandingDebtSupplier = $this->outstandingDebtBalance('out');
        $outstandingTaxPayable = (float) Finance::where('category', 'PPN Keluaran')
            ->sum('nominal');

        return view('finances.index', [
            'finances' => $finances,
            'incomeTotal' => $incomeTotal,
            'cashExpenseTotal' => $cashExpenseTotal,
            'posIncome' => $omsetPos,
            'serviceIncome' => $omsetService,
            'printingIncome' => $omsetPrinting,
            'omset_pos' => $omsetPos,
            'omset_service' => $omsetService,
            'manual_income' => $manualIncome,
            'total_income' => $totalIncome,
            'posHpp' => $hppPos,
            'serviceHpp' => $hppService,
            'printingHpp' => $hppPrinting,
            'warrantyHpp' => $hppWarranty,
            'employeePartLoanIncome' => $employeePartLoanIncome,
            'employeePartLoanHpp' => $employeePartLoanHpp,
            'employeePartLoanReceivable' => $employeePartLoanReceivable,
            'employeePartLoanPayment' => $employeePartLoanPayment,
            'employeePartLoanGrossProfit' => $employeePartLoanGrossProfit,
            'hpp_pos' => $hppPos,
            'hpp_service' => $hppService,
            'hpp_warranty' => $hppWarranty,
            'total_hpp' => $totalHpp,
            'total_expense' => $operationalExpense,
            'taxExpense' => $taxExpense,
            'purchaseExpense' => $purchaseExpense,
            'businessExpense' => $businessExpense,
            'stockFormationExpense' => $stockFormationExpense,
            'gross_profit' => $grossProfit,
            'net_profit' => $netProfit,
            'todayIncome' => $todayIncome,
            'todayExpense' => $todayExpense,
            'inventoryAssetValue' => $inventoryAssetValue,
            'outstandingDebtCustomer' => $outstandingDebtCustomer,
            'outstandingDebtSupplier' => $outstandingDebtSupplier,
            'outstandingTaxPayable' => $outstandingTaxPayable,
            'cashAdvanceReceivable' => $cashAdvanceReceivable,
            'cashAdvanceDisbursement' => $cashAdvanceDisbursement,
            'cashAdvanceRepayment' => $cashAdvanceRepayment,
            'month' => $month,
            'year' => $year,
            'filterDate' => $filterDate,
            'incomeCategory' => $incomeCategory,
            'expenseCategory' => $expenseCategory,
            'incomeCategories' => $incomeCategories,
            'expenseCategories' => $expenseCategories,
            'periodTitle' => $periodTitle,
            'periodSubtitle' => $periodSubtitle,
            'activeSession' => $activeSession,
            'recentSessions' => $recentSessions,
            'cashAccountBalance' => $cashAccountBalance,
            'showServiceFinanceCards' => $showServiceFinanceCards,
            'showPrintingFinanceCards' => $showPrintingFinanceCards,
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
        $validated = $this->validateManualTransaction($request);

        $session = CashSession::active()->latest('opened_at')->first();
        $isDebtCategory = strcasecmp($validated['category'], 'Hutang') === 0;
        $impactCash = ($type === 'income' || ! in_array($validated['category'], self::HPP_CATEGORIES, true)) && ! $isDebtCategory;

        DB::transaction(function () use ($session, $type, $validated, $impactCash, $isDebtCategory): void {
            Finance::create([
                'cash_session_id' => $session?->id,
                'type' => $type,
                'category' => $validated['category'],
                'nominal' => $validated['nominal'],
                'note' => $validated['note'] ?? null,
                'recorded_at' => $validated['recorded_at'],
                'impact_cash' => $impactCash,
                'source' => null,
                'debt_direction' => $isDebtCategory ? ($validated['debt_direction'] ?? 'in') : null,
                'created_by' => auth()->id(),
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


    public function updateManual(Request $request, Finance $finance): RedirectResponse
    {
        if (! $this->isManualFinance($finance)) {
            return redirect()->route('finances.index')->with('error', 'Hanya pemasukan/pengeluaran manual dari modul keuangan yang bisa diedit.');
        }

        $validated = $this->validateManualTransaction($request);
        $oldCashImpact = $finance->impact_cash ? $this->signedCashAmount($finance->type, (float) $finance->nominal) : 0;
        $isDebtCategory = strcasecmp($validated['category'], 'Hutang') === 0;
        $impactCash = ($finance->type === 'income' || ! in_array($validated['category'], self::HPP_CATEGORIES, true)) && ! $isDebtCategory;
        $newCashImpact = $impactCash ? $this->signedCashAmount($finance->type, (float) $validated['nominal']) : 0;

        DB::transaction(function () use ($finance, $validated, $impactCash, $isDebtCategory, $oldCashImpact, $newCashImpact): void {
            $finance->update([
                'category' => $validated['category'],
                'nominal' => $validated['nominal'],
                'note' => $validated['note'] ?? null,
                'recorded_at' => $validated['recorded_at'],
                'impact_cash' => $impactCash,
                'debt_direction' => $isDebtCategory ? ($validated['debt_direction'] ?? 'in') : null,
            ]);

            $cashDelta = $newCashImpact - $oldCashImpact;
            if ($cashDelta !== 0.0) {
                $cashAccount = CashAccount::query()->firstOrCreate(
                    ['name' => 'Kas Toko'],
                    ['balance' => 0]
                );

                $cashDelta > 0
                    ? $cashAccount->increment('balance', $cashDelta)
                    : $cashAccount->decrement('balance', abs($cashDelta));
            }
        });

        return redirect()->route('finances.index')->with('success', 'Transaksi keuangan manual berhasil diperbarui.');
    }

    private function validateManualTransaction(Request $request): array
    {
        return $request->validate([
            'category' => [
                'required',
                'string',
                'max:100',
                function (string $attribute, string $value, callable $fail): void {
                    if (stripos($value, 'persediaan') !== false) {
                        $fail('Kategori tidak boleh berisi Persediaan.');
                    }

                    if (strcasecmp(trim($value), 'Hutang') === 0) {
                        $fail('Kategori Hutang/Piutang dicatat otomatis dari transaksi POS, service, dan pembelian.');
                    }
                },
            ],
            'nominal' => ['required', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:500'],
            'recorded_at' => ['required', 'date'],
            'debt_direction' => ['nullable', 'in:in,out'],
        ]);
    }

    private function isManualFinance(Finance $finance): bool
    {
        return in_array($finance->type, ['income', 'expense'], true)
            && $finance->source === null
            && $finance->reference_id === null
            && $finance->reference_type === null;
    }

    private function signedCashAmount(string $type, float $nominal): float
    {
        return $type === 'income' ? $nominal : -$nominal;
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

    private function resolveFinanceExportPeriod(Request $request): array
    {
        $date = $request->input('date');
        $year = $request->input('year');
        $month = $request->input('month', now()->format('Y-m'));

        if ($date) {
            try {
                $start = Carbon::createFromFormat('Y-m-d', $date)->startOfDay();

                return [$start, (clone $start)->endOfDay(), $start->format('Y-m-d')];
            } catch (\Exception $e) {
                $date = null;
            }
        }

        if (! $date && $year) {
            try {
                $start = Carbon::createFromFormat('!Y', $year)->startOfYear();

                return [$start, (clone $start)->endOfYear(), $start->format('Y')];
            } catch (\Exception $e) {
                $year = null;
            }
        }

        try {
            $start = Carbon::createFromFormat('!Y-m', $month)->startOfMonth();
        } catch (\Exception $e) {
            $start = now()->startOfMonth();
        }

        return [$start, (clone $start)->endOfMonth(), $start->format('Y-m')];
    }

    private function financeExportQuery(Carbon $start, Carbon $end, ?string $incomeCategory = null, ?string $expenseCategory = null)
    {
        $query = Finance::whereBetween('recorded_at', [$start, $end])
            ->where(function ($query) {
                $query->whereNotIn('type', ['inventory', 'Persediaan'])
                    ->where(function ($builder) {
                        $builder->whereNull('category')
                            ->orWhere('category', 'not like', '%Persediaan%');
                    });
            });

        if ($incomeCategory || $expenseCategory) {
            $query->where(function ($query) use ($incomeCategory, $expenseCategory) {
                if ($incomeCategory) {
                    $query->where(function ($inner) use ($incomeCategory): void {
                        $inner->where('type', 'income')
                            ->where('category', $incomeCategory);
                    });
                }

                if ($expenseCategory) {
                    $query->orWhere(function ($inner) use ($expenseCategory): void {
                        $inner->where('type', 'expense')
                            ->where('category', $expenseCategory);
                    });
                }
            });
        }

        return $query;
    }

    public function export(Request $request)
    {
        [$start, $end, $periodSlug] = $this->resolveFinanceExportPeriod($request);
        $incomeCategory = $request->input('income_category');
        $expenseCategory = $request->input('expense_category');

        $finances = $this->financeExportQuery($start, $end, $incomeCategory, $expenseCategory)
            ->orderBy('recorded_at')
            ->get();

        $filename = 'laporan-keuangan-' . $periodSlug . '.csv';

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
        [$start, $end, $periodSlug] = $this->resolveFinanceExportPeriod($request);
        $incomeCategory = $request->input('income_category');
        $expenseCategory = $request->input('expense_category');

        $finances = $this->financeExportQuery($start, $end, $incomeCategory, $expenseCategory)
            ->orderBy('recorded_at')
            ->get();

        $omsetPos = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'income')
            ->where('category', 'Penjualan')
            ->where('source', 'pos')
            ->sum('nominal');
        $omsetService = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'income')
            ->whereIn('category', ['Penjualan', 'DP Service'])
            ->where('source', 'service')
            ->sum('nominal');
        $omsetPrinting = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'income')
            ->whereIn('category', ['Penjualan', 'Penjualan Percetakan'])
            ->where('source', 'printing')
            ->sum('nominal');
        $manualIncome = Finance::withoutProductAssets()
            ->whereBetween('recorded_at', [$start, $end])
            ->where('type', 'income')
            ->where('impact_cash', true)
            ->where(function ($query) {
                $query->whereNull('source')
                    ->orWhereNotIn('source', ['pos', 'service', 'printing', 'kasbon', 'kasbon_payment', 'employee_part_loan', 'employee_part_loan_revenue', 'employee_part_loan_return_revenue', 'employee_part_loan_payment', 'payroll_payment', 'employee_part_loan_receivable']);
            })
            ->whereNotIn('category', ['Penjualan', 'Penjualan Percetakan', 'Pembayaran Piutang Bon Sparepart Karyawan', 'Pembayaran Bon Sparepart Karyawan', 'Piutang Bon Sparepart Karyawan'])
            ->sum('nominal');
        $employeePartLoanAccrual = app(FinancialReportService::class)->employeePartLoanAccrualTotals($start, $end);
        $employeePartLoanIncome = $employeePartLoanAccrual['income'];

        $employeePartLoanPayment = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'income')
            ->where('category', 'Pembayaran Piutang Bon Sparepart Karyawan')
            ->where('source', 'employee_part_loan_payment')
            ->sum('nominal');

        $totalIncome = $omsetPos + $omsetService + $omsetPrinting + $manualIncome + $employeePartLoanIncome;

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
        $hppPrinting = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'expense')
            ->where('category', 'HPP')
            ->where('source', 'printing')
            ->sum('nominal');

        $hppWarranty = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'expense')
            ->where('category', 'HPP Garansi')
            ->where('source', 'service')
            ->sum('nominal');
        $employeePartLoanHpp = $employeePartLoanAccrual['hpp'];

        $totalHpp = $hppPos + $hppService + $hppPrinting + $hppWarranty + $employeePartLoanHpp;

        $operationalExpense = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'expense')
            ->whereNotIn('category', array_merge(self::HPP_CATEGORIES, self::NON_OPERATIONAL_EXPENSE_CATEGORIES))
            ->where(function ($query) {
                $query->whereNull('source')
                    ->orWhereNotIn('source', ['purchase', 'kasbon', 'kasbon_payment', 'employee_part_loan', 'employee_part_loan_revenue', 'employee_part_loan_return_revenue', 'employee_part_loan_hpp', 'employee_part_loan_return_hpp', 'employee_part_loan_receivable', 'employee_part_loan_return_receivable', 'employee_part_loan_payment', 'payroll_payment']);
            })
            ->sum('nominal');

        $grossProfit = $totalIncome - $totalHpp;
        $netProfit = $grossProfit - $operationalExpense;

        $cashIn = Finance::withoutProductAssets()
            ->whereBetween('recorded_at', [$start, $end])
            ->where('type', 'income')
            ->where('impact_cash', true)
            ->sum('nominal');
        $cashAdvanceRepayment = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'income')
            ->where('source', 'kasbon_payment')
            ->where('impact_cash', true)
            ->sum('nominal');
        $cashAdvanceDisbursement = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'expense')
            ->where('source', 'kasbon')
            ->where('impact_cash', true)
            ->sum('nominal');
        $purchasingCash = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'expense')
            ->where('impact_cash', true)
            ->where(function ($query) {
                $query->where('source', 'purchase')
                    ->orWhere('category', 'Pembelian');
            })
            ->sum('nominal');
        $operationalCash = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'expense')
            ->where('impact_cash', true)
            ->whereNotIn('category', array_merge(self::HPP_CATEGORIES, self::NON_OPERATIONAL_EXPENSE_CATEGORIES))
            ->where(function ($query) {
                $query->whereNull('source')
                    ->orWhereNotIn('source', ['purchase', 'kasbon', 'kasbon_payment', 'employee_part_loan', 'employee_part_loan_revenue', 'employee_part_loan_return_revenue', 'employee_part_loan_hpp', 'employee_part_loan_return_hpp', 'employee_part_loan_receivable', 'employee_part_loan_return_receivable', 'employee_part_loan_payment']);
            })
            ->sum('nominal');
        $netCashIncrease = $cashIn - ($purchasingCash + $operationalCash + $cashAdvanceDisbursement);

        $cashAccountBalance = CashAccount::where('name', 'Kas Toko')->value('balance') ?? 0;
        $openingBalance = CashSession::whereBetween('opened_at', [$start, $end])
            ->orderBy('opened_at')
            ->value('opening_balance');

        $inventoryValue = (float) Product::where('stock', '>', 0)
            ->where('cost_price', '>', 0)
            ->sum(DB::raw('stock * cost_price'));
        $cashAdvanceReceivable = (float) EmployeeCashAdvance::query()
            ->whereIn('status', [EmployeeCashAdvance::STATUS_DISBURSED, EmployeeCashAdvance::STATUS_PARTIALLY_PAID])
            ->sum('remaining_amount');

        $employeePartLoanReceivable = (float) EmployeePartLoan::query()
            ->whereIn('status', [EmployeePartLoan::STATUS_ISSUED, EmployeePartLoan::STATUS_PARTIALLY_PAID])
            ->sum('remaining_amount');

        $employeePartLoanGrossProfit = $employeePartLoanIncome - $employeePartLoanHpp;
        $totalAssets = $cashAccountBalance + $inventoryValue + $cashAdvanceReceivable + $employeePartLoanReceivable;
        $customerDebt = (float) Finance::where('category', 'Hutang')->where('debt_direction', 'in')->sum('nominal');
        $supplierDebt = (float) Finance::where('category', 'Hutang')->where('debt_direction', 'out')->sum('nominal');
        $totalLiabilities = $supplierDebt;
        $equity = $totalAssets + $customerDebt - $totalLiabilities;

        $storeName = Setting::getValue(Setting::STORE_NAME, 'POS KOMPUTER');
        $filename = 'laporan-keuangan-' . $periodSlug . '-' . now()->format('His');

        $spreadsheet = new Spreadsheet();

        $incomeSheet = $spreadsheet->getActiveSheet();
        $incomeSheet->setTitle('Laba Rugi');
        $this->buildSheetHeading($incomeSheet, 'LAPORAN LABA RUGI', $start, $end, $storeName, 'B');

        $row = 5;
        $headerRow = $row;
        $incomeSheet->setCellValue('A' . $row, 'Keterangan');
        $incomeSheet->setCellValue('B' . $row, 'Nominal');
        $this->applyHeaderStyle($incomeSheet, 'A' . $row . ':B' . $row);
        $row++;

        $tableStart = $headerRow;
        $sectionRows = [];

        $sectionRows[] = $row;
        $incomeSheet->setCellValue('A' . $row, 'Pendapatan');
        $row++;
        $incomeSheet->setCellValue('A' . $row, 'Omset POS');
        $incomeSheet->setCellValue('B' . $row, $omsetPos);
        $row++;
        $incomeSheet->setCellValue('A' . $row, 'Omset Service');
        $incomeSheet->setCellValue('B' . $row, $omsetService);
        $row++;
        $incomeSheet->setCellValue('A' . $row, 'Pendapatan Bon Sparepart Karyawan');
        $incomeSheet->setCellValue('B' . $row, $employeePartLoanIncome);
        $row++;
        $incomeSheet->setCellValue('A' . $row, 'Total Pendapatan');
        $incomeSheet->setCellValue('B' . $row, $totalIncome);
        $sectionRows[] = $row;
        $row++;

        $sectionRows[] = $row;
        $incomeSheet->setCellValue('A' . $row, 'HPP');
        $row++;
        $incomeSheet->setCellValue('A' . $row, 'HPP POS');
        $incomeSheet->setCellValue('B' . $row, $hppPos);
        $row++;
        $incomeSheet->setCellValue('A' . $row, 'HPP Service');
        $incomeSheet->setCellValue('B' . $row, $hppService);
        $row++;
        $incomeSheet->setCellValue('A' . $row, 'HPP Garansi Service');
        $incomeSheet->setCellValue('B' . $row, $hppWarranty);
        $row++;
        $incomeSheet->setCellValue('A' . $row, 'HPP Bon Sparepart Karyawan');
        $incomeSheet->setCellValue('B' . $row, $employeePartLoanHpp);
        $row++;
        $incomeSheet->setCellValue('A' . $row, 'Total HPP');
        $incomeSheet->setCellValue('B' . $row, $totalHpp);
        $sectionRows[] = $row;
        $row++;

        $incomeSheet->setCellValue('A' . $row, 'Laba Kotor');
        $incomeSheet->setCellValue('B' . $row, $grossProfit);
        $sectionRows[] = $row;
        $row++;

        $incomeSheet->setCellValue('A' . $row, 'Biaya Operasional (Beban Usaha)');
        $incomeSheet->setCellValue('B' . $row, $operationalExpense);
        $sectionRows[] = $row;
        $row++;

        $incomeSheet->setCellValue('A' . $row, 'Laba Bersih');
        $incomeSheet->setCellValue('B' . $row, $netProfit);
        $sectionRows[] = $row;
        $row++;

        $tableEnd = $row - 1;
        $this->applyTableBorders($incomeSheet, 'A' . $tableStart . ':B' . $tableEnd);
        $this->applyMoneyFormat($incomeSheet, 'B' . ($headerRow + 1) . ':B' . $tableEnd);
        $incomeSheet->getStyle('A' . ($headerRow + 1) . ':A' . $tableEnd)
            ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        foreach ($sectionRows as $sectionRow) {
            $incomeSheet->getStyle('A' . $sectionRow . ':B' . $sectionRow)->getFont()->setBold(true);
        }
        $incomeSheet->freezePane('A' . ($headerRow + 1));
        $this->setAutoWidth($incomeSheet, ['A', 'B']);

        $row += 1;
        $incomeSheet->mergeCells('A' . $row . ':B' . $row);
        $incomeSheet->setCellValue('A' . $row, 'Pembelian stok tidak mengurangi laba, hanya mengubah kas menjadi persediaan.');
        $incomeSheet->getStyle('A' . $row)->getFont()->setItalic(true);

        $cashFlowSheet = new Worksheet($spreadsheet, 'Arus Kas');
        $spreadsheet->addSheet($cashFlowSheet);
        $this->buildSheetHeading($cashFlowSheet, 'LAPORAN ARUS KAS', $start, $end, $storeName, 'B');

        $row = 5;
        $headerRow = $row;
        $cashFlowSheet->setCellValue('A' . $row, 'Keterangan');
        $cashFlowSheet->setCellValue('B' . $row, 'Nominal');
        $this->applyHeaderStyle($cashFlowSheet, 'A' . $row . ':B' . $row);
        $row++;

        $tableStart = $headerRow;
        $sectionRows = [];

        $cashFlowSheet->setCellValue('A' . $row, 'Kas Masuk');
        $cashFlowSheet->setCellValue('B' . $row, $cashIn);
        $sectionRows[] = $row;
        $row++;
        $cashFlowSheet->setCellValue('A' . $row, 'Pembayaran Kasbon');
        $cashFlowSheet->setCellValue('B' . $row, $cashAdvanceRepayment);
        $sectionRows[] = $row;
        $row++;
        $cashFlowSheet->setCellValue('A' . $row, 'Pembayaran Piutang Bon Sparepart Karyawan');
        $cashFlowSheet->setCellValue('B' . $row, $employeePartLoanPayment);
        $row++;

        $sectionRows[] = $row;
        $cashFlowSheet->setCellValue('A' . $row, 'Kas Keluar');
        $row++;
        $cashFlowSheet->setCellValue('A' . $row, 'Belanja Stok/Purchasing');
        $cashFlowSheet->setCellValue('B' . $row, $purchasingCash);
        $row++;
        $cashFlowSheet->setCellValue('A' . $row, 'Biaya Operasional Kas');
        $cashFlowSheet->setCellValue('B' . $row, $operationalCash);
        $row++;
        $cashFlowSheet->setCellValue('A' . $row, 'Pencairan Kasbon');
        $cashFlowSheet->setCellValue('B' . $row, $cashAdvanceDisbursement);
        $row++;
        $cashFlowSheet->setCellValue('A' . $row, 'Total Kas Keluar');
        $cashFlowSheet->setCellValue('B' . $row, $purchasingCash + $operationalCash + $cashAdvanceDisbursement);
        $sectionRows[] = $row;
        $row++;

        $cashFlowSheet->setCellValue('A' . $row, 'Kenaikan Kas Bersih');
        $cashFlowSheet->setCellValue('B' . $row, $netCashIncrease);
        $sectionRows[] = $row;
        $row++;

        if ($openingBalance !== null) {
            $cashFlowSheet->setCellValue('A' . $row, 'Saldo Awal Periode');
            $cashFlowSheet->setCellValue('B' . $row, $openingBalance);
            $row++;
        }

        $cashFlowSheet->setCellValue('A' . $row, 'Saldo Kas Global Saat Ini');
        $cashFlowSheet->setCellValue('B' . $row, $cashAccountBalance);
        $sectionRows[] = $row;
        $row++;

        $tableEnd = $row - 1;
        $this->applyTableBorders($cashFlowSheet, 'A' . $tableStart . ':B' . $tableEnd);
        $this->applyMoneyFormat($cashFlowSheet, 'B' . ($headerRow + 1) . ':B' . $tableEnd);
        $cashFlowSheet->getStyle('A' . ($headerRow + 1) . ':A' . $tableEnd)
            ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        foreach ($sectionRows as $sectionRow) {
            $cashFlowSheet->getStyle('A' . $sectionRow . ':B' . $sectionRow)->getFont()->setBold(true);
        }
        $cashFlowSheet->freezePane('A' . ($headerRow + 1));
        $this->setAutoWidth($cashFlowSheet, ['A', 'B']);

        $balanceSheet = new Worksheet($spreadsheet, 'Neraca');
        $spreadsheet->addSheet($balanceSheet);
        $this->buildSheetHeading($balanceSheet, 'NERACA', $start, $end, $storeName, 'B');

        $row = 5;
        $headerRow = $row;
        $balanceSheet->setCellValue('A' . $row, 'Pos');
        $balanceSheet->setCellValue('B' . $row, 'Nominal');
        $this->applyHeaderStyle($balanceSheet, 'A' . $row . ':B' . $row);
        $row++;

        $tableStart = $headerRow;
        $sectionRows = [];

        $sectionRows[] = $row;
        $balanceSheet->setCellValue('A' . $row, 'ASET');
        $row++;
        $balanceSheet->setCellValue('A' . $row, 'Kas');
        $balanceSheet->setCellValue('B' . $row, $cashAccountBalance);
        $row++;
        $balanceSheet->setCellValue('A' . $row, 'Persediaan');
        $balanceSheet->setCellValue('B' . $row, $inventoryValue);
        $row++;
        $balanceSheet->setCellValue('A' . $row, 'Piutang (Hutang Customer)');
        $balanceSheet->setCellValue('B' . $row, $customerDebt);
        $row++;
        $balanceSheet->setCellValue('A' . $row, 'Piutang Kasbon Karyawan');
        $balanceSheet->setCellValue('B' . $row, $cashAdvanceReceivable);
        $row++;
        $balanceSheet->setCellValue('A' . $row, 'Piutang Bon Sparepart Karyawan');
        $balanceSheet->setCellValue('B' . $row, $employeePartLoanReceivable);
        $row++;
        $balanceSheet->setCellValue('A' . $row, 'TOTAL ASET');
        $balanceSheet->setCellValue('B' . $row, $totalAssets + $customerDebt);
        $sectionRows[] = $row;
        $row++;

        $sectionRows[] = $row;
        $balanceSheet->setCellValue('A' . $row, 'KEWAJIBAN');
        $row++;
        $balanceSheet->setCellValue('A' . $row, 'Total Kewajiban');
        $balanceSheet->setCellValue('B' . $row, $totalLiabilities);
        $sectionRows[] = $row;
        $row++;

        $sectionRows[] = $row;
        $balanceSheet->setCellValue('A' . $row, 'MODAL');
        $row++;
        $balanceSheet->setCellValue('A' . $row, 'Modal (Residual)');
        $balanceSheet->setCellValue('B' . $row, $equity);
        $sectionRows[] = $row;
        $row++;

        $tableEnd = $row - 1;
        $this->applyTableBorders($balanceSheet, 'A' . $tableStart . ':B' . $tableEnd);
        $this->applyMoneyFormat($balanceSheet, 'B' . ($headerRow + 1) . ':B' . $tableEnd);
        $balanceSheet->getStyle('A' . ($headerRow + 1) . ':A' . $tableEnd)
            ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        foreach ($sectionRows as $sectionRow) {
            $balanceSheet->getStyle('A' . $sectionRow . ':B' . $sectionRow)->getFont()->setBold(true);
        }
        $balanceSheet->freezePane('A' . ($headerRow + 1));
        $this->setAutoWidth($balanceSheet, ['A', 'B']);

        $row += 1;
        $balanceSheet->mergeCells('A' . $row . ':B' . $row);
        $balanceSheet->setCellValue('A' . $row, 'Catatan: Modal dihitung residual; jika nanti ada fitur modal setoran/penarikan, gunakan akun modal.');
        $balanceSheet->getStyle('A' . $row)->getFont()->setItalic(true);

        $detailSheet = new Worksheet($spreadsheet, 'Detail Transaksi');
        $spreadsheet->addSheet($detailSheet);
        $this->buildSheetHeading($detailSheet, 'DETAIL TRANSAKSI', $start, $end, $storeName, 'G');

        $row = 5;
        $headerRow = $row;
        $detailSheet->setCellValue('A' . $row, 'Tanggal');
        $detailSheet->setCellValue('B' . $row, 'Jenis');
        $detailSheet->setCellValue('C' . $row, 'Kategori');
        $detailSheet->setCellValue('D' . $row, 'Sumber');
        $detailSheet->setCellValue('E' . $row, 'Dampak (Kas/Laba/Aset)');
        $detailSheet->setCellValue('F' . $row, 'Nominal');
        $detailSheet->setCellValue('G' . $row, 'Catatan');
        $this->applyHeaderStyle($detailSheet, 'A' . $row . ':G' . $row);
        $row++;

        $tableStart = $headerRow;

        foreach ($finances as $finance) {
            $impactLabel = 'Lainnya';
            if ($finance->source === 'kasbon') {
                $impactLabel = 'Kas & Piutang Kasbon';
            } elseif ($finance->source === 'kasbon_payment') {
                $impactLabel = 'Kas & Pelunasan Kasbon';
            } elseif ($finance->category === 'Hutang' && $finance->debt_direction === 'in') {
                $impactLabel = 'Piutang';
            } elseif ($finance->category === 'Hutang' && $finance->debt_direction === 'out') {
                $impactLabel = 'Kewajiban';
            } elseif ($finance->type === 'income' && $finance->impact_cash) {
                $impactLabel = 'Kas & Laba';
            } elseif ($finance->type === 'expense' && in_array($finance->category, self::HPP_CATEGORIES, true) && !$finance->impact_cash) {
                $impactLabel = 'Laba';
            } elseif ($finance->type === 'expense' && $finance->source === 'purchase' && $finance->impact_cash) {
                $impactLabel = 'Kas & Aset';
            } elseif ($finance->type === 'expense' && $finance->impact_cash) {
                $impactLabel = 'Kas & Laba';
            }

            $detailSheet->setCellValue('A' . $row, $finance->recorded_at->format('d-m-Y'));
            $detailSheet->setCellValue('B' . $row, ucfirst($finance->type));
            $detailSheet->setCellValue('C' . $row, $finance->category ?? '-');
            $detailSheet->setCellValue('D' . $row, $finance->source ?? '-');
            $detailSheet->setCellValue('E' . $row, $impactLabel);
            $detailSheet->setCellValue('F' . $row, $finance->nominal);
            $detailSheet->setCellValue('G' . $row, $finance->note ?? '-');
            $row++;
        }

        $tableEnd = max($row - 1, $headerRow);
        $this->applyTableBorders($detailSheet, 'A' . $tableStart . ':G' . $tableEnd);
        if ($tableEnd > $headerRow) {
            $this->applyMoneyFormat($detailSheet, 'F' . ($headerRow + 1) . ':F' . $tableEnd);
        }
        $detailSheet->getStyle('A' . ($headerRow + 1) . ':E' . $tableEnd)
            ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $detailSheet->getStyle('G' . ($headerRow + 1) . ':G' . $tableEnd)
            ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $detailSheet->freezePane('A' . ($headerRow + 1));
        $this->setAutoWidth($detailSheet, ['A', 'B', 'C', 'D', 'E', 'F', 'G']);

        $spreadsheet->setActiveSheetIndex(0);

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function buildSheetHeading(
        Worksheet $sheet,
        string $title,
        Carbon $start,
        Carbon $end,
        string $storeName,
        string $lastColumn
    ): void {
        $sheet->mergeCells('A1:' . $lastColumn . '1');
        $sheet->setCellValue('A1', $title);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        $sheet->mergeCells('A2:' . $lastColumn . '2');
        $sheet->setCellValue('A2', 'PERIODE: ' . $start->translatedFormat('d F Y') . ' s/d ' . $end->translatedFormat('d F Y'));

        $sheet->mergeCells('A3:' . $lastColumn . '3');
        $sheet->setCellValue('A3', 'Nama Toko: ' . $storeName);
        $sheet->getStyle('A1:A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
    }

    private function applyHeaderStyle(Worksheet $sheet, string $range): void
    {
        $sheet->getStyle($range)->getFont()->setBold(true);
        $sheet->getStyle($range)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('D0E0E3');
        $sheet->getStyle($range)->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);
    }

    private function applyMoneyFormat(Worksheet $sheet, string $range): void
    {
        $sheet->getStyle($range)->getNumberFormat()->setFormatCode('"Rp "#,##0');
        $sheet->getStyle($range)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
    }

    private function applyTableBorders(Worksheet $sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['argb' => '000000'],
                ],
            ],
        ]);
    }

    private function setAutoWidth(Worksheet $sheet, array $columns): void
    {
        foreach ($columns as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }
    }

    private function defaultPdfReportData(Carbon $start, Carbon $end): array
    {
        $data = [
            'start' => $start,
            'end' => $end,
            'finances' => collect(),
            'storeName' => config('app.name', 'POS KOMPUTER'),
            'appName' => config('app.name', 'Sistem Keuangan'),
        ];

        foreach ([
            'omsetPos',
            'omsetService',
            'manualIncome',
            'omsetPrinting',
            'totalIncome',
            'hppPos',
            'hppService',
            'hppPrinting',
            'hppWarranty',
            'employeePartLoanIncome',
            'employeePartLoanHpp',
            'employeePartLoanReceivable',
            'employeePartLoanPayment',
            'employeePartLoanGrossProfit',
            'totalHpp',
            'taxExpense',
            'operationalExpense',
            'grossProfit',
            'netProfit',
            'cashIn',
            'purchasingCash',
            'operationalCash',
            'netCashIncrease',
            'cashAdvanceRepayment',
            'cashAdvanceDisbursement',
            'cashAccountBalance',
            'inventoryValue',
            'customerDebt',
            'cashAdvanceReceivable',
            'supplierDebt',
            'taxPayable',
            'totalAssets',
            'totalLiabilities',
            'equity',
        ] as $moneyVariable) {
            $data[$moneyVariable] = 0;
        }

        return $data;
    }

    public function exportPdf(Request $request, FinancialReportService $reportService)
    {
        [$start, $end, $periodSlug] = $this->resolveFinanceExportPeriod($request);
        $incomeCategory = $request->input('income_category');
        $expenseCategory = $request->input('expense_category');

        $data = array_replace(
            $this->defaultPdfReportData($start, $end),
            $reportService->buildPdfData($start, $end)
        );

        $data['finances'] = $this->financeExportQuery($start, $end, $incomeCategory, $expenseCategory)
            ->orderBy('recorded_at')
            ->get();

        $pdf = Pdf::loadView('reports.finance_pdf', $data)->setPaper('a4', 'portrait');
        return $pdf->download('laporan-keuangan-' . $periodSlug . '.pdf');
    }
}
