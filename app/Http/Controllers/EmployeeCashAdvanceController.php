<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeCashAdvance;
use App\Models\EmployeeCashAdvancePayment;
use App\Services\EmployeeCashAdvanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmployeeCashAdvanceController extends Controller
{
    public function __construct(private readonly EmployeeCashAdvanceService $service)
    {
    }

    public function index(Request $request): View
    {
        $kasbons = EmployeeCashAdvance::with('employee')
            ->when($request->filled('employee_id'), fn ($query) => $query->where('employee_id', $request->integer('employee_id')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', (string) $request->input('status')))
            ->when($request->filled('date_from'), fn ($query) => $query->whereDate('request_date', '>=', $request->date('date_from')))
            ->when($request->filled('date_to'), fn ($query) => $query->whereDate('request_date', '<=', $request->date('date_to')))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $employees = Employee::orderBy('name')->get(['id', 'name']);
        $statuses = $this->statuses();

        return view('kasbon.index', compact('kasbons', 'employees', 'statuses'));
    }

    public function create(): View
    {
        $employees = Employee::where('is_active', true)->orderBy('name')->get();

        return view('kasbon.create', compact('employees'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedKasbon($request);

        $kasbon = DB::transaction(function () use ($validated) {
            $validated['kasbon_number'] = $this->service->generateNumber();
            $validated['remaining_amount'] = $validated['amount'];
            $validated['status'] = 'pending';
            $validated['created_by'] = auth()->id();

            return EmployeeCashAdvance::create($validated);
        });

        return redirect()->route('kasbon.show', $kasbon)->with('success', 'Kasbon berhasil dibuat.');
    }

    public function show(EmployeeCashAdvance $kasbon): View
    {
        $kasbon->load(['employee.user', 'approvedBy', 'rejectedBy', 'disbursedBy', 'createdBy', 'payments.payroll', 'payments.finance']);
        $disbursementFinance = DB::table('finances')
            ->where('reference_type', 'employee_cash_advance')
            ->where('reference_id', $kasbon->id)
            ->first();

        return view('kasbon.show', compact('kasbon', 'disbursementFinance'));
    }

    public function edit(EmployeeCashAdvance $kasbon): View
    {
        abort_if(in_array($kasbon->status, ['paid', 'rejected', 'cancelled'], true), 422, 'Kasbon dengan status ini tidak boleh diedit.');

        $employees = Employee::where('is_active', true)
            ->orWhere('id', $kasbon->employee_id)
            ->orderBy('name')
            ->get();

        return view('kasbon.edit', compact('kasbon', 'employees'));
    }

    public function update(Request $request, EmployeeCashAdvance $kasbon): RedirectResponse
    {
        if (in_array($kasbon->status, ['paid', 'rejected', 'cancelled', 'disbursed', 'partially_paid'], true)) {
            return back()->withErrors(['status' => 'Kasbon dengan status ini tidak boleh diedit.'])->withInput();
        }

        $validated = $this->validatedKasbon($request);
        $validated['remaining_amount'] = $validated['amount'];
        $kasbon->update($validated);

        return redirect()->route('kasbon.show', $kasbon)->with('success', 'Kasbon berhasil diperbarui.');
    }

    public function approve(EmployeeCashAdvance $kasbon): RedirectResponse
    {
        $this->service->approve($kasbon, auth()->id());

        return back()->with('success', 'Kasbon berhasil disetujui.');
    }

    public function reject(Request $request, EmployeeCashAdvance $kasbon): RedirectResponse
    {
        $validated = $request->validate(['note' => ['nullable', 'string', 'max:500']]);
        $this->service->reject($kasbon, auth()->id(), $validated['note'] ?? null);

        return back()->with('success', 'Kasbon berhasil ditolak.');
    }

    public function disburse(Request $request, EmployeeCashAdvance $kasbon): RedirectResponse
    {
        $validated = $request->validate(['disbursement_date' => ['required', 'date']]);
        $this->service->disburse($kasbon, $validated['disbursement_date'], auth()->id());

        return back()->with('success', 'Kasbon berhasil dicairkan dan tercatat ke keuangan.');
    }

    public function storePayment(Request $request, EmployeeCashAdvance $kasbon): RedirectResponse
    {
        $validated = $request->validate([
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:1'],
            'payment_method' => ['required', Rule::in(['manual_cash', 'manual_transfer'])],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $this->service->recordManualPayment($kasbon, $validated, auth()->id());

        return back()->with('success', 'Pembayaran kasbon berhasil dicatat.');
    }

    public function destroy(EmployeeCashAdvance $kasbon): RedirectResponse
    {
        if (in_array($kasbon->status, ['disbursed', 'partially_paid', 'paid'], true)) {
            $kasbon->update(['status' => 'cancelled']);

            return redirect()->route('kasbon.index')->with('success', 'Kasbon yang sudah cair ditandai cancelled tanpa menghapus histori.');
        }

        $kasbon->delete();

        return redirect()->route('kasbon.index')->with('success', 'Kasbon berhasil dihapus.');
    }

    public function report(Request $request): View
    {
        $query = EmployeeCashAdvance::with(['employee', 'payments'])
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('request_date', '>=', $request->date('date_from')))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('request_date', '<=', $request->date('date_to')))
            ->when($request->filled('employee_id'), fn ($q) => $q->where('employee_id', $request->integer('employee_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', (string) $request->input('status')))
            ->when($request->filled('settlement'), function ($q) use ($request) {
                (string) $request->input('settlement') === 'paid'
                    ? $q->where('remaining_amount', '<=', 0)
                    : $q->where('remaining_amount', '>', 0);
            })
            ->when($request->filled('payment_method'), fn ($q) => $q->whereHas('payments', fn ($payment) => $payment->where('payment_method', (string) $request->input('payment_method'))));

        $kasbons = (clone $query)->latest()->paginate(15)->withQueryString();
        $all = (clone $query)->get();
        $payments = EmployeeCashAdvancePayment::query()
            ->whereIn('employee_cash_advance_id', $all->pluck('id'))
            ->get();

        $summary = [
            'total_disbursed' => $all->whereIn('status', ['disbursed', 'partially_paid', 'paid'])->sum('amount'),
            'total_paid' => $payments->sum('amount'),
            'total_remaining' => $all->sum('remaining_amount'),
            'total_payroll' => $payments->where('payment_method', 'payroll_deduction')->sum('amount'),
            'total_manual' => $payments->whereIn('payment_method', ['manual_cash', 'manual_transfer'])->sum('amount'),
        ];

        $employees = Employee::orderBy('name')->get(['id', 'name']);
        $statuses = $this->statuses();

        return view('kasbon.report', compact('kasbons', 'employees', 'statuses', 'summary'));
    }

    private function validatedKasbon(Request $request): array
    {
        return $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'request_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:1'],
            'installment_amount' => ['nullable', 'numeric', 'min:0', 'lte:amount'],
            'installment_type' => ['required', Rule::in(['manual', 'payroll_deduction'])],
            'reason' => ['nullable', 'string'],
            'note' => ['nullable', 'string'],
        ]);
    }

    private function statuses(): array
    {
        return [
            'draft' => 'Draft',
            'pending' => 'Pending',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            'disbursed' => 'Disbursed',
            'partially_paid' => 'Partially Paid',
            'paid' => 'Paid',
            'cancelled' => 'Cancelled',
        ];
    }
}
