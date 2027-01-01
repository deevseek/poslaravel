<?php

namespace App\Http\Controllers\Api;

use App\Models\CashAccount;
use App\Models\CashSession;
use App\Models\EmployeeCashAdvance;
use App\Models\Finance;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\FinanceController as WebFinanceController;
use App\Services\FinancialReportService;

class FinanceController extends BaseApiResourceController
{
    private const HPP_CATEGORIES = ['HPP', 'HPP Garansi'];

    protected string $model = Finance::class;

    protected array $searchable = ['type', 'category', 'note', 'source'];

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('finance.view', Finance::class);

        $month = $request->input('month', now()->format('Y-m'));
        $date = $request->input('date');
        $year = $request->input('year');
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

        if (! $date && $year) {
            try {
                $start = Carbon::createFromFormat('!Y', $year)->startOfYear();
                $year = $start->format('Y');
            } catch (\Exception $e) {
                $start = now()->startOfYear();
                $year = $start->format('Y');
            }

            $end = (clone $start)->endOfYear();
            $month = $start->format('Y-m');
        } elseif (! $date) {
            try {
                $start = Carbon::createFromFormat('!Y-m', $month)->startOfMonth();
            } catch (\Exception $e) {
                $start = now()->startOfMonth();
                $month = $start->format('Y-m');
            }

            $end = (clone $start)->endOfMonth();
        }

        $query = Finance::with('cashSession')
            ->whereBetween('recorded_at', [$start, $end])
            ->where(function ($query) {
                $query->whereNotIn('type', ['inventory', 'Persediaan'])
                    ->where(function ($builder) {
                        $builder->whereNull('category')
                            ->orWhere('category', 'not like', '%Persediaan%');
                    });
            })
            ->orderByDesc('recorded_at')
            ->latest();

        if ($request->filled('search')) {
            $search = (string) $request->input('search');
            $query->where(function ($builder) use ($search): void {
                foreach ($this->searchable as $column) {
                    $builder->orWhere($column, 'like', "%{$search}%");
                }
            });
        }

        if ($request->filled('type')) {
            $query->where('type', $request->string('type'));
        }

        if ($request->filled('income_category') || $request->filled('expense_category')) {
            $incomeCategory = $request->filled('income_category')
                ? (string) $request->input('income_category')
                : null;
            $expenseCategory = $request->filled('expense_category')
                ? (string) $request->input('expense_category')
                : null;

            $query->where(function ($builder) use ($incomeCategory, $expenseCategory): void {
                if ($incomeCategory) {
                    $builder->where(function ($inner) use ($incomeCategory): void {
                        $inner->where('type', 'income')
                            ->where('category', $incomeCategory);
                    });
                }

                if ($expenseCategory) {
                    $builder->orWhere(function ($inner) use ($expenseCategory): void {
                        $inner->where('type', 'expense')
                            ->where('category', $expenseCategory);
                    });
                }
            });
        }

        $perPage = $request->integer('per_page', 15);
        $paginator = $query->paginate($perPage);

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
                    ->orWhereNotIn('source', ['pos', 'service', 'printing', 'kasbon', 'kasbon_payment', 'payroll_payment']);
            })
            ->whereNotIn('category', ['Penjualan', 'Penjualan Percetakan'])
            ->sum('nominal');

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

        $totalHpp = $hppPos + $hppService + $hppPrinting + $hppWarranty;

        $operationalExpense = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'expense')
            ->whereNotIn('category', array_merge(self::HPP_CATEGORIES, ['Pembayaran Payroll']))
            ->where(function ($query) {
                $query->whereNull('source')
                    ->orWhereNotIn('source', ['purchase', 'kasbon', 'kasbon_payment', 'payroll_payment']);
            })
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
        $totalIncome = $omsetPos + $omsetService + $omsetPrinting + $manualIncome;

        $today = now()->toDateString();

        $productInventoryValue = (float) Product::where('stock', '>', 0)
            ->where('cost_price', '>', 0)
            ->sum(DB::raw('stock * cost_price'));

        $incomeCategories = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'income')
            ->distinct()
            ->pluck('category')
            ->filter()
            ->values();
        $expenseCategories = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'expense')
            ->distinct()
            ->pluck('category')
            ->filter()
            ->values();

        return response()->json([
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
            'links' => [
                'first' => $paginator->url(1),
                'last' => $paginator->url($paginator->lastPage()),
                'prev' => $paginator->previousPageUrl(),
                'next' => $paginator->nextPageUrl(),
            ],
            'income_categories' => $incomeCategories,
            'expense_categories' => $expenseCategories,
            'summary' => [
                'pos_income' => $omsetPos,
                'service_income' => $omsetService,
                'printing_income' => $omsetPrinting,
                'manual_income' => $manualIncome,
                'total_income' => $totalIncome,
                'pos_hpp' => $hppPos,
                'service_hpp' => $hppService,
                'printing_hpp' => $hppPrinting,
                'warranty_hpp' => $hppWarranty,
                'total_hpp' => $totalHpp,
                'operational_expense' => $operationalExpense,
                'gross_profit' => ($totalIncome - $totalHpp),
                'net_profit' => (($totalIncome - $totalHpp) - $operationalExpense),
                'cash_advance_disbursement' => $cashAdvanceDisbursement,
                'cash_advance_repayment' => $cashAdvanceRepayment,
                'cash_advance_receivable' => $cashAdvanceReceivable,
                'today_income' => Finance::withoutProductAssets()
                    ->whereDate('recorded_at', $today)
                    ->where('type', 'income')
                    ->where('impact_cash', true)
                    ->sum('nominal'),
                'today_expense' => Finance::whereDate('recorded_at', $today)
                    ->where('type', 'expense')
                    ->where('impact_cash', true)
                    ->sum('nominal'),
                'inventory_asset_value' => $productInventoryValue,
                'cash_account_balance' => CashAccount::query()->value('balance') ?? 0,
            ],
            'period' => [
                'month' => $month,
                'year' => $year,
                'filter_date' => $filterDate,
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:income,expense'],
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
            'photo' => ['nullable', 'image', 'max:2048'],
            'recorded_at' => ['required', 'date'],
            'source' => ['nullable', 'string', 'max:50'],
        ]);

        Gate::authorize(
            $validated['type'] === 'income' ? 'finance.create_income' : 'finance.create_expense',
            Finance::class,
        );

        $session = CashSession::active()->latest('opened_at')->first();

        if ($validated['type'] === 'expense' && ! $session) {
            return response()->json([
                'message' => 'Buka kas dahulu sebelum mencatat pengeluaran tunai.',
            ], 422);
        }

        $impactCash = $validated['type'] === 'income' || ! in_array($validated['category'], self::HPP_CATEGORIES, true);

        $finance = DB::transaction(function () use ($request, $session, $validated, $impactCash): Finance {
            $finance = Finance::create([
                'cash_session_id' => $session?->id,
                'type' => $validated['type'],
                'category' => $validated['category'],
                'nominal' => $validated['nominal'],
                'note' => $validated['note'] ?? null,
                'recorded_at' => $validated['recorded_at'],
                'impact_cash' => $impactCash,
                'source' => $validated['source'] ?? null,
            ]);

            if ($impactCash) {
                $cashAccount = CashAccount::query()->firstOrCreate(
                    ['name' => 'Kas Toko'],
                    ['balance' => 0]
                );

                if ($validated['type'] === 'income') {
                    $cashAccount->increment('balance', $validated['nominal']);
                } else {
                    $cashAccount->decrement('balance', $validated['nominal']);
                }
            }

            if ($request->hasFile('photo')) {
                $finance->forceFill([
                    'photo_path' => $request->file('photo')->store('finance-photos', 'local'),
                ])->save();
            }

            return $finance;
        });

        return response()->json([
            'message' => 'Transaksi keuangan berhasil dicatat.',
            'data' => $finance->fresh(),
        ], 201);
    }

    public function update(Request $request): JsonResponse
    {
        $finance = $this->findModel($request);
        Gate::authorize('finance.update', $finance);

        $validated = $request->validate($this->rules());
        unset($validated['impact_cash'], $validated['cash_session_id'], $validated['photo']);

        $finance->fill($validated)->save();

        if ($request->hasFile('photo')) {
            if ($finance->photo_path) {
                Storage::disk('local')->delete($finance->photo_path);
            }

            $finance->forceFill([
                'photo_path' => $request->file('photo')->store('finance-photos', 'local'),
            ])->save();
        }

        return response()->json(['data' => $finance->fresh()]);
    }

    public function photo(Request $request, Finance $finance)
    {
        Gate::authorize('finance.view', $finance);

        if (! $finance->photo_path) {
            return response()->json(['message' => 'Foto tidak tersedia.'], 404);
        }

        return Storage::disk('local')->response($finance->photo_path);
    }

    public function destroy(Request $request): JsonResponse
    {
        $finance = $this->findModel($request);
        Gate::authorize('finance.delete', $finance);
        $finance->delete();

        return response()->json(['message' => 'Transaksi keuangan berhasil dihapus.']);
    }

    public function exportCsv(Request $request)
    {
        $this->authorizeExport();
        $this->validateExportRequest($request);

        return app(WebFinanceController::class)->export($request);
    }

    public function exportXlsx(Request $request)
    {
        $this->authorizeExport();
        $this->validateExportRequest($request);

        return app(WebFinanceController::class)->exportXlsx($request);
    }

    public function exportPdf(Request $request)
    {
        $this->authorizeExport();
        $this->validateExportRequest($request);

        return app(WebFinanceController::class)->exportPdf(
            $request,
            app(FinancialReportService::class),
        );
    }

    private function authorizeExport(): void
    {
        Gate::authorize('finance.report', Finance::class);
    }

    private function validateExportRequest(Request $request): void
    {
        $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'year' => ['nullable', 'digits:4'],
            'month' => ['nullable', 'date_format:Y-m'],
            'income_category' => ['nullable', 'string', 'max:100'],
            'expense_category' => ['nullable', 'string', 'max:100'],
        ]);
    }

    protected function rules(): array
    {
        return [
            'type' => ['sometimes', 'in:income,expense'],
            'category' => ['sometimes', 'string', 'max:100'],
            'nominal' => ['sometimes', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:500'],
            'photo' => ['nullable', 'image', 'max:2048'],
            'recorded_at' => ['sometimes', 'date'],
            'impact_cash' => ['sometimes', 'boolean'],
            'source' => ['nullable', 'string', 'max:50'],
            'cash_session_id' => ['nullable', 'exists:cash_sessions,id'],
        ];
    }
}
