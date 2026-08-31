<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;

class SalesReportController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'sales_user_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $dateFrom = $validated['date_from'] ?? now()->startOfMonth()->toDateString();
        $dateTo = $validated['date_to'] ?? now()->toDateString();

        $baseQuery = Transaction::query()
            ->whereNotNull('transactions.sales_user_id')
            ->whereDate('transactions.created_at', '>=', $dateFrom)
            ->whereDate('transactions.created_at', '<=', $dateTo)
            ->when($validated['sales_user_id'] ?? null, fn ($query, $salesId) => $query->where('transactions.sales_user_id', $salesId));

        $summary = (clone $baseQuery)
            ->join('users', 'users.id', '=', 'transactions.sales_user_id')
            ->leftJoin('employees', 'employees.user_id', '=', 'users.id')
            ->selectRaw('transactions.sales_user_id, COALESCE(employees.name, users.name) as sales_name, COUNT(transactions.id) as transaction_count, SUM(transactions.subtotal) as subtotal, SUM(transactions.discount) as discount, SUM(transactions.total) as total')
            ->groupBy('transactions.sales_user_id', 'employees.name', 'users.name')
            ->orderByDesc('total')
            ->get();

        $transactions = (clone $baseQuery)
            ->with(['salesUser.employee', 'customer'])
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('sales-reports.index', [
            'summary' => $summary,
            'transactions' => $transactions,
            'salesUsers' => User::query()->whereHas('roles', fn ($query) => $query->where('slug', 'sales'))->with('employee')->orderBy('name')->get(),
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
        ]);
    }
}
