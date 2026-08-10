<?php

namespace App\Http\Controllers;

use App\Models\ShippingDepositOrder;
use App\Models\ShippingWalletTransaction;
use App\Services\Shipping\ShippingDepositService;
use App\Services\Shipping\ShippingWalletService;
use App\Tenancy\Support\TenantManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShippingWalletController extends Controller
{
    public function index(TenantManager $tenantManager, ShippingWalletService $wallets): View
    {
        $tenant = $tenantManager->current() ?: $tenantManager->resolve(request()); abort_unless($tenant, 404);
        $wallet = $wallets->getOrCreateWalletForTenant($tenant);
        return view('shipping-wallet.index', ['wallet'=>$wallet,'deposits'=>ShippingDepositOrder::where('tenant_id',$tenant->id)->latest()->paginate(10),'transactions'=>ShippingWalletTransaction::where('tenant_id',$tenant->id)->latest()->limit(50)->get()]);
    }
    public function store(Request $request, TenantManager $tenantManager, ShippingDepositService $deposits): RedirectResponse
    {
        $tenant = $tenantManager->current() ?: $tenantManager->resolve($request); abort_unless($tenant, 404);
        $data = $request->validate(['amount'=>'required|numeric|min:10000']);
        try { $order = $deposits->createDepositOrder($tenant, $request->user(), (float)$data['amount']); }
        catch (\Throwable $e) { return back()->withErrors(['amount'=>$e->getMessage()])->withInput(); }
        return redirect()->route('shipping-wallet.deposits.show', $order)->with('success', 'Order deposit dibuat. Silakan bayar via Midtrans.');
    }
    public function show(ShippingDepositOrder $depositOrder, TenantManager $tenantManager, ShippingDepositService $deposits): View
    {
        $tenant = $tenantManager->current() ?: $tenantManager->resolve(request()); abort_unless($tenant && (int)$depositOrder->tenant_id === (int)$tenant->id, 404);
        if ($depositOrder->status === 'pending') {
            try {
                $depositOrder = $depositOrder->hasSnapTransaction()
                    ? $deposits->syncMidtransStatus($depositOrder)
                    : $deposits->createMidtransSnap($depositOrder);
            } catch (\Throwable) { /* manual refresh button remains available */ }
        }
        return view('shipping-wallet.show', ['order'=>$depositOrder]);
    }

    public function refresh(ShippingDepositOrder $depositOrder, TenantManager $tenantManager, ShippingDepositService $deposits): RedirectResponse
    {
        $tenant = $tenantManager->current() ?: $tenantManager->resolve(request()); abort_unless($tenant && (int)$depositOrder->tenant_id === (int)$tenant->id, 404);
        try { $depositOrder->hasSnapTransaction() ? $deposits->syncMidtransStatus($depositOrder) : $deposits->createMidtransSnap($depositOrder); }
        catch (\Throwable $e) { return back()->withErrors(['deposit' => 'Gagal cek status Midtrans: '.$e->getMessage()]); }
        return back()->with('success', 'Status/link pembayaran Midtrans berhasil disinkronkan.');
    }

}
