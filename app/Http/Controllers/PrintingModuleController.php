<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Customer;
use App\Models\Payroll;
use App\Models\Service;
use App\Models\StockOpname;
use App\Models\Supplier;
use App\Models\Transaction;
use Illuminate\Contracts\View\View;

class PrintingModuleController extends Controller
{
    public function index(): View
    {
        $posTransactions = Transaction::query()
            ->latest('created_at')
            ->limit(8)
            ->get(['id', 'invoice_number', 'created_at']);

        $serviceOrders = Service::query()
            ->latest('created_at')
            ->limit(8)
            ->get(['id', 'created_at', 'received_at']);

        $stockOpnames = StockOpname::query()
            ->latest('finalized_at')
            ->limit(8)
            ->get(['id', 'document_number', 'status', 'finalized_at', 'created_at']);

        $payrolls = Payroll::query()
            ->with('employee:id,name')
            ->latest('pay_date')
            ->limit(8)
            ->get(['id', 'employee_id', 'pay_date', 'created_at']);

        $customers = Customer::query()
            ->latest('created_at')
            ->limit(8)
            ->get(['id', 'name', 'created_at']);

        $suppliers = Supplier::query()
            ->latest('created_at')
            ->limit(8)
            ->get(['id', 'name', 'created_at']);

        $latestAttendanceDate = Attendance::query()->latest('attendance_date')->value('attendance_date');

        return view('printing.index', [
            'posTransactions' => $posTransactions,
            'serviceOrders' => $serviceOrders,
            'stockOpnames' => $stockOpnames,
            'payrolls' => $payrolls,
            'customers' => $customers,
            'suppliers' => $suppliers,
            'latestAttendanceDate' => $latestAttendanceDate,
        ]);
    }
}
