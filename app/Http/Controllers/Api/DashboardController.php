<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Finance;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Service;
use App\Models\Transaction;
use Carbon\CarbonPeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function summary(Request $request): JsonResponse
    {
        $today = now();
        $days = max(1, $request->integer('days', 7));
        $salesSources = ['pos', 'service'];

        $todaySales = Finance::withoutProductAssets()
            ->whereDate('recorded_at', $today)
            ->where('type', 'income')
            ->where('category', 'Penjualan')
            ->whereIn('source', $salesSources)
            ->sum('nominal');
        $monthlySales = Finance::withoutProductAssets()
            ->whereYear('recorded_at', $today->year)
            ->whereMonth('recorded_at', $today->month)
            ->where('type', 'income')
            ->where('category', 'Penjualan')
            ->whereIn('source', $salesSources)
            ->sum('nominal');
        $transactionsToday = Finance::whereDate('recorded_at', $today)
            ->where('type', 'income')
            ->where('category', 'Penjualan')
            ->whereIn('source', $salesSources)
            ->count();

        $customersCount = Customer::count();
        $productsCount = Product::count();
        $activeServicesCount = Service::where('status', '!=', Service::STATUS_DIAMBIL)->count();
        $outstandingPurchases = Purchase::where('payment_status', Purchase::STATUS_DEBT)->sum('total_amount');

        $recentTransactions = Transaction::with('customer')->latest()->take(5)->get();
        $recentServices = Service::with('customer')->latest()->take(5)->get();

        $financeStart = now()->subDays($days - 1)->startOfDay();
        $financeEnd = now()->endOfDay();

        $financeSummary = Finance::whereBetween('recorded_at', [$financeStart, $financeEnd])
            ->where(function ($query) {
                $query->whereNotIn('type', ['inventory', 'Persediaan'])
                    ->where(function ($builder) {
                        $builder->whereNull('category')
                            ->orWhere('category', 'not like', '%Persediaan%');
                    });
            })
            ->selectRaw('DATE(recorded_at) as date')
            ->selectRaw("SUM(CASE WHEN type = 'income' AND (reference_type IS NULL OR reference_type != 'Product') THEN nominal ELSE 0 END) as income")
            ->selectRaw("SUM(CASE WHEN type = 'expense' THEN nominal ELSE 0 END) as expense")
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->keyBy('date');

        $financeChartLabels = [];
        $financeChartIncome = [];
        $financeChartExpense = [];

        foreach (CarbonPeriod::create($financeStart, '1 day', $financeEnd) as $date) {
            $formattedDate = $date->format('Y-m-d');

            $financeChartLabels[] = $date->format('d M');
            $financeChartIncome[] = (float) ($financeSummary[$formattedDate]->income ?? 0);
            $financeChartExpense[] = (float) ($financeSummary[$formattedDate]->expense ?? 0);
        }

        return response()->json([
            'data' => [
                'today_sales' => $todaySales,
                'monthly_sales' => $monthlySales,
                'transactions_today' => $transactionsToday,
                'customers_count' => $customersCount,
                'products_count' => $productsCount,
                'active_services_count' => $activeServicesCount,
                'outstanding_purchases' => $outstandingPurchases,
                'recent_transactions' => $recentTransactions,
                'recent_services' => $recentServices,
                'finance_chart' => [
                    'labels' => $financeChartLabels,
                    'income' => $financeChartIncome,
                    'expense' => $financeChartExpense,
                ],
            ],
        ]);
    }
}
