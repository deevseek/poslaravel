<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Finance;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Service;
use App\Models\ServiceItem;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Carbon\CarbonPeriod;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $today = now();
        $salesSources = ['pos', 'service'];

        $todaySales = Finance::withoutProductAssets()
            ->whereDate('recorded_at', $today)
            ->where('type', 'income')
            ->where('category', 'Penjualan')
            ->whereIn('source', $salesSources)
            ->sum('nominal');
        $transactionsToday = Finance::whereDate('recorded_at', $today)
            ->where('type', 'income')
            ->where('category', 'Penjualan')
            ->whereIn('source', $salesSources)
            ->count();
        $averageTransactionToday = $transactionsToday > 0
            ? $todaySales / $transactionsToday
            : 0;

        $posHppToday = TransactionItem::query()
            ->whereHas('transaction', function ($query) use ($today) {
                $query->whereDate('created_at', $today);
            })
            ->sum('subtotal_hpp');

        $serviceHppToday = ServiceItem::query()
            ->whereHas('service', function ($query) use ($today) {
                $query->whereDate('created_at', $today);
            })
            ->selectRaw('COALESCE(SUM(COALESCE(hpp, 0) * quantity), 0) as total_hpp')
            ->value('total_hpp');

        $totalHppToday = (float) $posHppToday + (float) $serviceHppToday;

        $customersCount = Customer::count();
        $productsCount = Product::count();
        $activeServicesCount = Service::where('status', '!=', Service::STATUS_DIAMBIL)->count();
        $outstandingPurchases = Purchase::where('payment_status', Purchase::STATUS_DEBT)->sum('total_amount');

        $recentTransactions = Transaction::with('customer')->latest()->take(5)->get();
        $recentServices = Service::with('customer')->latest()->take(5)->get();

        $financeStart = now()->subDays(6)->startOfDay();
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

        $topProducts = TransactionItem::query()
            ->select('product_id', 'product_name', 'product_sku', 'product_warranty_days')
            ->selectRaw('SUM(quantity) as total_quantity')
            ->selectRaw('SUM(total) as total_sales')
            ->with('product:id,name')
            ->groupBy('product_id', 'product_name', 'product_sku', 'product_warranty_days')
            ->orderByDesc('total_quantity')
            ->limit(5)
            ->get();

        $topCustomers = Transaction::query()
            ->select('customer_id')
            ->selectRaw('COUNT(*) as total_transactions')
            ->selectRaw('SUM(total) as total_spent')
            ->with('customer:id,name')
            ->whereNotNull('customer_id')
            ->groupBy('customer_id')
            ->orderByDesc(DB::raw('SUM(total)'))
            ->limit(5)
            ->get();

        return view('dashboard', [
            'todaySales' => $todaySales,
            'transactionsToday' => $transactionsToday,
            'averageTransactionToday' => $averageTransactionToday,
            'totalHppToday' => $totalHppToday,
            'customersCount' => $customersCount,
            'productsCount' => $productsCount,
            'activeServicesCount' => $activeServicesCount,
            'outstandingPurchases' => $outstandingPurchases,
            'recentTransactions' => $recentTransactions,
            'recentServices' => $recentServices,
            'financeChartLabels' => $financeChartLabels,
            'financeChartIncome' => $financeChartIncome,
            'financeChartExpense' => $financeChartExpense,
            'topProducts' => $topProducts,
            'topCustomers' => $topCustomers,
        ]);
    }
}
