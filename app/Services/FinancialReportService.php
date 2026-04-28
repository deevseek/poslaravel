<?php

namespace App\Services;

use App\Models\CashAccount;
use App\Models\Finance;
use App\Models\Product;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class FinancialReportService
{
    private const HPP_CATEGORIES = ['HPP', 'HPP Garansi'];
    private const NON_OPERATIONAL_EXPENSE_CATEGORIES = ['PPN Keluaran'];

    public function buildPdfData(Carbon $start, Carbon $end): array
    {
        $finances = Finance::whereBetween('recorded_at', [$start, $end])
            ->orderBy('recorded_at')
            ->get();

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
        $manualIncome = Finance::withoutProductAssets()
            ->whereBetween('recorded_at', [$start, $end])
            ->where('type', 'income')
            ->where('impact_cash', true)
            ->where(function ($query) {
                $query->where('category', '!=', 'Penjualan')
                    ->orWhereNull('source')
                    ->orWhereNotIn('source', ['pos', 'service']);
            })
            ->sum('nominal');
        $totalIncome = $omsetPos + $omsetService + $manualIncome;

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
        $hppWarranty = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'expense')
            ->where('category', 'HPP Garansi')
            ->where('source', 'service')
            ->sum('nominal');
        $totalHpp = $hppPos + $hppService + $hppWarranty;

        $taxExpense = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'expense')
            ->where('category', 'PPN Keluaran')
            ->sum('nominal');

        $operationalExpense = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'expense')
            ->where('impact_cash', true)
            ->whereNotIn('category', array_merge(self::HPP_CATEGORIES, self::NON_OPERATIONAL_EXPENSE_CATEGORIES))
            ->where(function ($query) {
                $query->whereNull('source')
                    ->orWhere('source', '!=', 'purchase');
            })
            ->sum('nominal');

        $grossProfit = $totalIncome - $totalHpp;
        $netProfit = $grossProfit - $operationalExpense;

        $cashIn = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'income')
            ->where('impact_cash', true)
            ->sum('nominal');
        $purchasingCash = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'expense')
            ->where('impact_cash', true)
            ->where('source', 'purchase')
            ->sum('nominal');
        $operationalCash = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'expense')
            ->where('impact_cash', true)
            ->whereNotIn('category', array_merge(self::HPP_CATEGORIES, self::NON_OPERATIONAL_EXPENSE_CATEGORIES))
            ->where(function ($query) {
                $query->whereNull('source')
                    ->orWhere('source', '!=', 'purchase');
            })
            ->sum('nominal');
        $netCashIncrease = $cashIn - ($purchasingCash + $operationalCash);

        $cashAccountBalance = (float) CashAccount::sum('balance');
        $inventoryValue = (float) Product::where('stock', '>', 0)
            ->where('cost_price', '>', 0)
            ->sum(DB::raw('stock * cost_price'));
        $customerDebt = (float) Finance::where('category', 'Hutang')
            ->where('debt_direction', 'in')
            ->sum('nominal');
        $supplierDebt = (float) Finance::where('category', 'Hutang')
            ->where('debt_direction', 'out')
            ->sum('nominal');
        $taxPayable = (float) Finance::where('category', 'PPN Keluaran')->sum('nominal');

        $totalAssets = $cashAccountBalance + $inventoryValue + $customerDebt;
        $totalLiabilities = $supplierDebt + $taxPayable;
        $equity = $totalAssets - $totalLiabilities;

        return [
            'start' => $start,
            'end' => $end,
            'finances' => $finances,
            'omsetPos' => $omsetPos,
            'omsetService' => $omsetService,
            'manualIncome' => $manualIncome,
            'totalIncome' => $totalIncome,
            'hppPos' => $hppPos,
            'hppService' => $hppService,
            'hppWarranty' => $hppWarranty,
            'totalHpp' => $totalHpp,
            'taxExpense' => $taxExpense,
            'operationalExpense' => $operationalExpense,
            'grossProfit' => $grossProfit,
            'netProfit' => $netProfit,
            'cashIn' => $cashIn,
            'purchasingCash' => $purchasingCash,
            'operationalCash' => $operationalCash,
            'netCashIncrease' => $netCashIncrease,
            'cashAccountBalance' => $cashAccountBalance,
            'inventoryValue' => $inventoryValue,
            'customerDebt' => $customerDebt,
            'supplierDebt' => $supplierDebt,
            'taxPayable' => $taxPayable,
            'totalAssets' => $totalAssets,
            'totalLiabilities' => $totalLiabilities,
            'equity' => $equity,
            'storeName' => Setting::getValue(Setting::STORE_NAME, 'POS KOMPUTER'),
            'appName' => config('app.name', 'Sistem Keuangan'),
        ];
    }
}
