<?php

namespace App\Http\Controllers;

use App\Http\Requests\VoucherRequest;
use App\Tenancy\Models\SubscriptionPlan;
use App\Tenancy\Models\Voucher;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class VoucherController extends Controller
{
    public function index(): View { $vouchers = Voucher::with('paket')->latest()->paginate(10); return view('vouchers.index', compact('vouchers')); }
    public function create(): View { $plans = SubscriptionPlan::orderBy('name')->get(); return view('vouchers.create', compact('plans')); }
    public function store(VoucherRequest $request): RedirectResponse { Voucher::create($request->validated() + ['is_active' => $request->boolean('is_active')]); return redirect()->route('vouchers.index')->with('success','Voucher berhasil ditambahkan.'); }
    public function edit(Voucher $voucher): View { $plans = SubscriptionPlan::orderBy('name')->get(); return view('vouchers.edit', compact('voucher','plans')); }
    public function update(VoucherRequest $request, Voucher $voucher): RedirectResponse { $voucher->update($request->validated() + ['is_active' => $request->boolean('is_active')]); return redirect()->route('vouchers.index')->with('success','Voucher berhasil diperbarui.'); }
    public function destroy(Voucher $voucher): RedirectResponse { $voucher->delete(); return redirect()->route('vouchers.index')->with('success','Voucher berhasil dihapus.'); }
}
