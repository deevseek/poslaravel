<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\TenantReferralCommissionService;
use App\Tenancy\Models\Tenant;
use App\Tenancy\Models\TenantReferralCommission;
use App\Tenancy\Models\TenantReferralWithdrawal;
use App\Tenancy\Support\TenantManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TenantReferralWithdrawalController extends Controller
{
    public function index(Request $request): View
    {
        $withdrawals = TenantReferralWithdrawal::with('tenant')->when($request->status, fn($q,$s)=>$q->where('status',$s))->latest()->paginate(15);
        return view('tenants.referral-withdrawals.index', compact('withdrawals'));
    }
    public function approve(TenantReferralWithdrawal $withdrawal): RedirectResponse { $withdrawal->update(['status'=>'approved','approved_at'=>now(),'admin_id'=>auth()->id()]); return back()->with('success','Withdraw disetujui.'); }
    public function reject(Request $request, TenantReferralWithdrawal $withdrawal): RedirectResponse { $data=$request->validate(['rejection_note'=>'required|string|max:1000']); $withdrawal->commissions()->detach(); $withdrawal->update(['status'=>'rejected','rejected_at'=>now(),'rejection_note'=>$data['rejection_note'],'admin_id'=>auth()->id()]); return back()->with('success','Withdraw ditolak.'); }
    public function markPaid(TenantReferralWithdrawal $withdrawal, TenantReferralCommissionService $service): RedirectResponse { $service->markCommissionsAsPaid($withdrawal); return back()->with('success','Withdraw ditandai paid dan ledger komisi diperbarui.'); }
    public function my(TenantManager $tenantManager, TenantReferralCommissionService $service): View
    {
        $tenant = $this->activeReferralTenant($tenantManager);
        $balances = $service->balances($tenant);
        $minimumWithdrawalAmount = (float) Setting::getValue(Setting::TENANT_REFERRAL_MINIMUM_WITHDRAWAL_AMOUNT, 50000);
        $referrals = $tenant->referralsMade()->with('referred')->latest()->get();
        $referralStats = [
            'total' => $referrals->count(),
            'active' => $referrals->where('status', 'active')->count(),
        ];
        $commissions = TenantReferralCommission::where('referrer_tenant_id', $tenant->id)->latest()->paginate(15);
        $withdrawals = TenantReferralWithdrawal::where('tenant_id', $tenant->id)->latest()->get();
        $referralUrl = $service->referralUrl($tenant->referral_code);

        return view('tenants.referrals.my', compact('tenant', 'balances', 'minimumWithdrawalAmount', 'referrals', 'referralStats', 'commissions', 'withdrawals', 'referralUrl'));
    }
    public function store(Request $request, TenantManager $tenantManager): RedirectResponse
    {
        $tenant = $this->activeReferralTenant($tenantManager);
        $data=$request->validate(['amount'=>'required|numeric|min:1','bank_name'=>'required|string|max:255','bank_account_name'=>'required|string|max:255','bank_account_number'=>'required|string|max:100']);
        $min=(float) Setting::getValue(Setting::TENANT_REFERRAL_MINIMUM_WITHDRAWAL_AMOUNT, 50000);
        if ((float)$data['amount'] < $min) return back()->withErrors(['amount'=>'Minimal withdraw Rp '.number_format($min,0,',','.')]);
        DB::transaction(function() use($tenant,$data){
            $commissions=TenantReferralCommission::where('referrer_tenant_id',$tenant->id)->where('status','available')->whereDoesntHave('withdrawals')->lockForUpdate()->oldest()->get();
            if ($commissions->sum('commission_amount') < (float)$data['amount']) abort(422,'Saldo available tidak cukup.');
            $selected=collect(); $sum=0; foreach($commissions as $c){ $selected->push($c); $sum+=(float)$c->commission_amount; if($sum >= (float)$data['amount']) break; }
            $w=TenantReferralWithdrawal::create($data+['tenant_id'=>$tenant->id,'status'=>'pending','requested_at'=>now(),'amount'=>$selected->sum('commission_amount')]);
            $w->commissions()->attach($selected->pluck('id'));
        });
        return back()->with('success','Pengajuan withdraw berhasil dikirim.');
    }

    private function activeReferralTenant(TenantManager $tenantManager): Tenant
    {
        $tenant = $tenantManager->current() ?? $tenantManager->resolve(request());

        abort_unless(
            $tenant && $tenant->referral_enabled && $tenant->referral_status === 'active' && filled($tenant->referral_code),
            404
        );

        return $tenant;
    }
}
