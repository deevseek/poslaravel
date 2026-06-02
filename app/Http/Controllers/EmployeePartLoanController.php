<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeePartLoan;
use App\Models\EmployeePartLoanPayment;
use App\Models\Finance;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\EmployeePartLoanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmployeePartLoanController extends Controller
{
    public function __construct(private readonly EmployeePartLoanService $service) {}

    public function index(Request $request): View
    {
        $loans = EmployeePartLoan::with('employee')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('employee_id'), fn ($q) => $q->where('employee_id', $request->integer('employee_id')))
            ->latest()->paginate(15)->withQueryString();
        $employees = Employee::orderBy('name')->get(['id', 'name']);
        $statuses = $this->statuses();
        return view('employee-part-loans.index', compact('loans', 'employees', 'statuses'));
    }

    public function create(): View
    {
        return view('employee-part-loans.create', $this->formData(new EmployeePartLoan(['request_date' => now(), 'installment_type' => EmployeePartLoan::INSTALLMENT_PAYROLL])));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedLoan($request);
        $loan = DB::transaction(function () use ($validated) {
            $items = $validated['items'];
            unset($validated['items']);
            $loan = EmployeePartLoan::create($validated + [
                'loan_number' => $this->service->generateNumber(),
                'created_by' => auth()->id(),
                'status' => EmployeePartLoan::STATUS_PENDING,
            ]);
            $this->syncItems($loan, $items);
            return $this->service->calculateTotals($loan);
        });
        return redirect()->route('employee-part-loans.show', $loan)->with('success', 'Bon Sparepart Karyawan berhasil dibuat.');
    }

    public function show(EmployeePartLoan $employeePartLoan): View
    {
        $employeePartLoan->load(['employee', 'items.product', 'payments.payroll', 'payments.finance', 'approvedBy', 'rejectedBy', 'issuedBy', 'returnedBy']);
        $stockMovements = StockMovement::with('product')->where('reference_type', 'employee_part_loan')->where('reference_id', $employeePartLoan->id)->latest()->get();
        $finances = Finance::where(function ($q) use ($employeePartLoan) {
            $q->where('reference_type', 'employee_part_loan')->where('reference_id', $employeePartLoan->id);
        })->orWhereIn('id', $employeePartLoan->payments->pluck('finance_id')->filter())->latest()->get();
        return view('employee-part-loans.show', compact('employeePartLoan', 'stockMovements', 'finances'));
    }

    public function edit(EmployeePartLoan $employeePartLoan): View|RedirectResponse
    {
        if (! in_array($employeePartLoan->status, [EmployeePartLoan::STATUS_DRAFT, EmployeePartLoan::STATUS_PENDING, EmployeePartLoan::STATUS_APPROVED], true)) {
            return back()->withErrors(['status' => 'Bon yang sudah barang keluar/lunas tidak boleh diedit.']);
        }
        $employeePartLoan->load('items');
        return view('employee-part-loans.edit', $this->formData($employeePartLoan));
    }

    public function update(Request $request, EmployeePartLoan $employeePartLoan): RedirectResponse
    {
        if (! in_array($employeePartLoan->status, [EmployeePartLoan::STATUS_DRAFT, EmployeePartLoan::STATUS_PENDING, EmployeePartLoan::STATUS_APPROVED], true)) {
            return back()->withErrors(['status' => 'Bon yang sudah barang keluar/lunas tidak boleh diedit.'])->withInput();
        }
        $validated = $this->validatedLoan($request);
        DB::transaction(function () use ($employeePartLoan, $validated) {
            $items = $validated['items'];
            unset($validated['items']);
            $employeePartLoan->update($validated);
            $this->syncItems($employeePartLoan, $items);
            $this->service->calculateTotals($employeePartLoan);
        });
        return redirect()->route('employee-part-loans.show', $employeePartLoan)->with('success', 'Bon Sparepart Karyawan berhasil diperbarui.');
    }

    public function approve(EmployeePartLoan $employeePartLoan): RedirectResponse
    {
        $this->service->approve($employeePartLoan, auth()->id());
        return back()->with('success', 'Bon Sparepart Karyawan disetujui.');
    }

    public function reject(Request $request, EmployeePartLoan $employeePartLoan): RedirectResponse
    {
        $validated = $request->validate(['note' => ['nullable', 'string', 'max:500']]);
        $this->service->reject($employeePartLoan, $validated['note'] ?? null, auth()->id());
        return back()->with('success', 'Bon Sparepart Karyawan ditolak.');
    }

    public function issue(Request $request, EmployeePartLoan $employeePartLoan): RedirectResponse
    {
        $validated = $request->validate(['issued_date' => ['nullable', 'date']]);
        $this->service->issue($employeePartLoan, auth()->id(), $validated['issued_date'] ?? null);
        return back()->with('success', 'Barang keluar diproses, stok berkurang, dan finance piutang tercatat.');
    }

    public function storePayment(Request $request, EmployeePartLoan $employeePartLoan): RedirectResponse
    {
        $validated = $request->validate([
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:1', 'max:'.$employeePartLoan->remaining_amount],
            'payment_method' => ['required', Rule::in(['manual_cash', 'manual_transfer'])],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        $this->service->recordManualPayment($employeePartLoan, $validated, auth()->id());
        return back()->with('success', 'Pembayaran manual tercatat dan otomatis masuk Keuangan.');
    }

    public function returnItems(EmployeePartLoan $employeePartLoan): RedirectResponse
    {
        $this->service->returnItems($employeePartLoan, auth()->id());
        return back()->with('success', 'Barang dikembalikan dan stok masuk tercatat.');
    }

    public function destroy(EmployeePartLoan $employeePartLoan): RedirectResponse
    {
        if (in_array($employeePartLoan->status, [EmployeePartLoan::STATUS_ISSUED, EmployeePartLoan::STATUS_PARTIALLY_PAID, EmployeePartLoan::STATUS_PAID], true)) {
            return back()->withErrors(['status' => 'Bon yang sudah barang keluar tidak boleh dihapus langsung; gunakan pengembalian barang.']);
        }
        $employeePartLoan->update(['status' => EmployeePartLoan::STATUS_CANCELLED]);
        return redirect()->route('employee-part-loans.index')->with('success', 'Bon Sparepart Karyawan dibatalkan.');
    }

    public function report(Request $request): View
    {
        $query = EmployeePartLoan::with(['employee', 'payments'])
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('request_date', '>=', $request->date('date_from')))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('request_date', '<=', $request->date('date_to')))
            ->when($request->filled('employee_id'), fn ($q) => $q->where('employee_id', $request->integer('employee_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('installment_type'), fn ($q) => $q->where('installment_type', $request->input('installment_type')))
            ->when($request->filled('payment_method'), fn ($q) => $q->whereHas('payments', fn ($payment) => $payment->where('payment_method', $request->input('payment_method'))))
            ->when($request->filled('settlement'), fn ($q) => $request->input('settlement') === 'paid' ? $q->where('remaining_amount', '<=', 0) : $q->where('remaining_amount', '>', 0));
        $loans = (clone $query)->latest()->paginate(15)->withQueryString();
        $all = (clone $query)->get();
        $payments = EmployeePartLoanPayment::whereIn('employee_part_loan_id', $all->pluck('id'))->get();
        $summary = [
            'total_issued' => $all->whereIn('status', ['issued', 'partially_paid', 'paid', 'returned'])->sum('total_charge_price'),
            'total_charge' => $all->sum('total_charge_price'),
            'total_paid' => $payments->sum('amount'),
            'total_remaining' => $all->sum('remaining_amount'),
            'total_payroll' => $payments->where('payment_method', 'payroll_deduction')->sum('amount'),
            'total_manual' => $payments->whereIn('payment_method', ['manual_cash', 'manual_transfer'])->sum('amount'),
        ];
        $employees = Employee::orderBy('name')->get(['id', 'name']);
        $statuses = $this->statuses();
        return view('employee-part-loans.report', compact('loans', 'employees', 'statuses', 'summary'));
    }

    private function validatedLoan(Request $request): array
    {
        return $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'request_date' => ['required', 'date'],
            'installment_type' => ['required', Rule::in(['payroll_deduction', 'manual'])],
            'installment_amount' => ['nullable', 'numeric', 'min:0', 'required_if:installment_type,payroll_deduction', 'exclude_unless:installment_type,payroll_deduction', 'gt:0'],
            'purpose' => ['nullable', 'string'],
            'note' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.cost_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.charge_price' => ['required', 'numeric', 'min:0'],
            'items.*.note' => ['nullable', 'string', 'max:255'],
        ]);
    }

    private function syncItems(EmployeePartLoan $loan, array $items): void
    {
        $loan->items()->delete();
        foreach ($items as $item) {
            $qty = (int) $item['qty'];
            $cost = (float) ($item['cost_price'] ?? 0);
            $charge = (float) $item['charge_price'];
            $loan->items()->create($item + [
                'qty' => $qty,
                'cost_price' => $cost,
                'charge_price' => $charge,
                'subtotal_cost' => $qty * $cost,
                'subtotal_charge' => $qty * $charge,
            ]);
        }
    }

    private function formData(EmployeePartLoan $loan): array
    {
        return [
            'loan' => $loan,
            'employees' => Employee::where('is_active', true)->orWhere('id', $loan->employee_id)->orderBy('name')->get(),
            'products' => Product::orderBy('name')->get(['id', 'name', 'stock', 'cost_price', 'avg_cost', 'price']),
        ];
    }

    private function statuses(): array
    {
        return ['draft' => 'Draft', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'issued' => 'Issued', 'partially_paid' => 'Partially Paid', 'paid' => 'Paid', 'returned' => 'Returned', 'cancelled' => 'Cancelled'];
    }
}
