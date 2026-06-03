<?php

namespace App\Services;

use App\Models\CashAccount;
use App\Models\EmployeeCashAdvance;
use App\Models\EmployeePartLoan;
use App\Models\Finance;
use App\Models\Product;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class FinancialReportService
{
    private const HPP_CATEGORIES = ['HPP', 'HPP Garansi', 'HPP Bon Sparepart Karyawan'];
    private const NON_OPERATIONAL_EXPENSE_CATEGORIES = ['PPN Keluaran', 'Bon Sparepart Karyawan'];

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
                $query->whereNull('source')
                    ->orWhereNotIn('source', ['pos', 'service', 'printing', 'kasbon', 'kasbon_payment', 'employee_part_loan', 'employee_part_loan_revenue', 'employee_part_loan_return_revenue', 'employee_part_loan_payment', 'employee_part_loan_receivable']);
            })
            ->whereNotIn('category', ['Penjualan', 'Penjualan Percetakan', 'Pembayaran Piutang Bon Sparepart Karyawan', 'Pembayaran Bon Sparepart Karyawan', 'Piutang Bon Sparepart Karyawan'])
            ->sum('nominal');
        $omsetPrinting = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'income')
            ->whereIn('category', ['Penjualan', 'Penjualan Percetakan'])
            ->where('source', 'printing')
            ->sum('nominal');
        $employeePartLoanIncome = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'income')
            ->where('category', 'Pendapatan Bon Sparepart Karyawan')
            ->whereIn('source', ['employee_part_loan_revenue', 'employee_part_loan', 'employee_part_loan_return_revenue'])
            ->sum('nominal');

        $employeePartLoanPayment = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'income')
            ->whereIn('category', ['Pembayaran Piutang Bon Sparepart Karyawan', 'Pembayaran Bon Sparepart Karyawan'])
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
        $employeePartLoanHpp = Finance::whereBetween('recorded_at', [$start, $end])
            ->where('type', 'expense')
            ->where('category', 'HPP Bon Sparepart Karyawan')
            ->whereIn('source', ['employee_part_loan_hpp', 'employee_part_loan_return_hpp'])
            ->sum('nominal');

        $totalHpp = $hppPos + $hppService + $hppPrinting + $hppWarranty + $employeePartLoanHpp;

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
                    ->orWhereNotIn('source', ['purchase', 'kasbon', 'kasbon_payment', 'employee_part_loan', 'employee_part_loan_revenue', 'employee_part_loan_return_revenue', 'employee_part_loan_hpp', 'employee_part_loan_return_hpp', 'employee_part_loan_receivable', 'employee_part_loan_return_receivable', 'employee_part_loan_payment']);
            })
            ->sum('nominal');

        $grossProfit = $totalIncome - $totalHpp;
        $netProfit = $grossProfit - $operationalExpense;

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
                    ->orWhereNotIn('source', ['purchase', 'kasbon', 'kasbon_payment', 'employee_part_loan', 'employee_part_loan_revenue', 'employee_part_loan_return_revenue', 'employee_part_loan_hpp', 'employee_part_loan_return_hpp', 'employee_part_loan_receivable', 'employee_part_loan_return_receivable', 'employee_part_loan_payment']);
            })
            ->sum('nominal');
        $netCashIncrease = $cashIn - ($purchasingCash + $operationalCash + $cashAdvanceDisbursement);

        $cashAccountBalance = (float) CashAccount::sum('balance');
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
        $customerDebt = (float) Finance::where('category', 'Hutang')
            ->where('debt_direction', 'in')
            ->sum('nominal');
        $supplierDebt = (float) Finance::where('category', 'Hutang')
            ->where('debt_direction', 'out')
            ->sum('nominal');
        $taxPayable = (float) Finance::where('category', 'PPN Keluaran')->sum('nominal');

        $totalAssets = $cashAccountBalance + $inventoryValue + $customerDebt + $cashAdvanceReceivable + $employeePartLoanReceivable;
        $totalLiabilities = $supplierDebt + $taxPayable;
        $equity = $totalAssets - $totalLiabilities;

        return [
            'start' => $start,
            'end' => $end,
            'finances' => $finances,
            'omsetPos' => $omsetPos,
            'omsetService' => $omsetService,
            'manualIncome' => $manualIncome,
            'omsetPrinting' => $omsetPrinting,
            'totalIncome' => $totalIncome,
            'hppPos' => $hppPos,
            'hppService' => $hppService,
            'hppPrinting' => $hppPrinting,
            'hppWarranty' => $hppWarranty,
            'employeePartLoanIncome' => $employeePartLoanIncome,
            'employeePartLoanHpp' => $employeePartLoanHpp,
            'employeePartLoanReceivable' => $employeePartLoanReceivable,
            'employeePartLoanPayment' => $employeePartLoanPayment,
            'employeePartLoanGrossProfit' => $employeePartLoanGrossProfit,
            'totalHpp' => $totalHpp,
            'taxExpense' => $taxExpense,
            'operationalExpense' => $operationalExpense,
            'grossProfit' => $grossProfit,
            'netProfit' => $netProfit,
            'cashIn' => $cashIn,
            'purchasingCash' => $purchasingCash,
            'operationalCash' => $operationalCash,
            'netCashIncrease' => $netCashIncrease,
            'cashAdvanceRepayment' => $cashAdvanceRepayment,
            'cashAdvanceDisbursement' => $cashAdvanceDisbursement,
            'cashAccountBalance' => $cashAccountBalance,
            'inventoryValue' => $inventoryValue,
            'customerDebt' => $customerDebt,
            'cashAdvanceReceivable' => $cashAdvanceReceivable,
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
