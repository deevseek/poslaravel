<?php

namespace App\Http\Controllers;

use App\Services\TenantReferralCommissionService;
use App\Tenancy\Models\Tenant;
use App\Tenancy\Models\TenantReferralCommission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TenantReferralController extends Controller
{
    public function index(): View
    {
        $tenants = Tenant::withCount('referralsMade')->withSum('referralCommissions as referral_commissions_sum', 'commission_amount')->latest()->paginate(15);
        return view('tenants.referrals.index', compact('tenants'));
    }
    public function show(Tenant $tenant, TenantReferralCommissionService $service): View
    {
        $tenant->load(['referralsMade.referred', 'referralCommissions.payment']);
        $commissions = TenantReferralCommission::with(['referred','payment'])->where('referrer_tenant_id', $tenant->id)->latest()->paginate(20);
        $referralUrl = $service->referralUrl($tenant->referral_code);

        return view('tenants.referrals.show', compact('tenant','commissions', 'referralUrl'));
    }
    public function update(Request $request, Tenant $tenant, TenantReferralCommissionService $service): RedirectResponse
    {
        $validated = $request->validate(['referral_enabled'=>'nullable|boolean','commission_percentage'=>'nullable|numeric|min:0|max:100','referral_status'=>'required|in:active,suspended,disabled','referral_notes'=>'nullable|string|max:1000']);
        $tenant->fill($validated);
        $tenant->referral_enabled = $request->boolean('referral_enabled');
        if (! $tenant->referral_code) $tenant->referral_code = $service->generateReferralCode($tenant);
        $tenant->save();
        return back()->with('success','Pengaturan referral tenant diperbarui.');
    }
    public function regenerateCode(Tenant $tenant, TenantReferralCommissionService $service): RedirectResponse
    {
        $tenant->update(['referral_code' => $service->generateReferralCode($tenant)]);
        return back()->with('success','Kode referral berhasil dibuat ulang.');
    }
}
