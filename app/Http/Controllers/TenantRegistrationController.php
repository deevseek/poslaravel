<?php

namespace App\Http\Controllers;

use App\Mail\TenantRegistrationReceived;
use App\Tenancy\Models\AppUpdate;
use App\Tenancy\Models\SubscriptionPlan;
use App\Tenancy\Models\Tenant;
use App\Tenancy\Models\TenantRegistration;
use App\Tenancy\Models\Voucher;
use App\Tenancy\Models\VoucherUsage;
use App\Tenancy\Services\LandingGrowthService;
use App\Tenancy\Services\MidtransPaymentService;
use App\Tenancy\Services\TenantRegistrationActivationService;
use App\Tenancy\Support\TenantManager;
use App\Services\TenantReferralCommissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class TenantRegistrationController extends Controller
{
    public function landing(Request $request, TenantManager $tenantManager, LandingGrowthService $landingGrowthService): View|RedirectResponse
    {
        if (! $tenantManager->isCentralHost($request->getHost())) {
            return redirect()->route('login');
        }

        if (auth()->check()) {
            return redirect()->route('dashboard');
        }

        $landingVisit = $landingGrowthService->trackVisit($request);
        $seoSetting = $landingGrowthService->activeSeoSetting();

        $plans = SubscriptionPlan::query()
            ->where($request->filled('ref') ? 'show_on_referral' : 'show_on_landing', true)
            ->orderBy('price')
            ->get();
        $appUpdates = AppUpdate::query()
            ->where('is_published', true)
            ->latest('released_at')
            ->latest()
            ->take(6)
            ->get();

        $officialPartners = Tenant::query()
            ->where('status', 'active')
            ->whereNotNull('official_partner_name')
            ->where('official_partner_name', '!=', '')
            ->whereNotNull('official_partner_logo_path')
            ->latest()
            ->take(24)
            ->get(['id', 'official_partner_name', 'official_partner_logo_path']);

        $subscribedTenants = Tenant::query()
            ->where('status', 'active')
            ->whereHas('registration', fn ($query) => $query->whereNotNull('address')->where('address', '!=', ''))
            ->with(['registration:id,tenant_id,address', 'plan:id,name'])
            ->latest()
            ->take(60)
            ->get(['id', 'name', 'subdomain']);

        return view('landing', compact('plans', 'appUpdates', 'subscribedTenants', 'officialPartners', 'seoSetting', 'landingVisit'));
    }

    public function checkVoucher(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kode_voucher' => ['required', 'string', 'max:100'],
            'paket_id' => ['required', 'exists:subscription_plans,id'],
        ]);

        $plan = SubscriptionPlan::findOrFail($validated['paket_id']);
        $normalPrice = (int) round((float) $plan->discounted_price);
        $voucher = Voucher::query()->where('kode_voucher', trim((string) $validated['kode_voucher']))->first();

        if (! $voucher || ! $voucher->is_active || ($voucher->tanggal_mulai && now()->lt($voucher->tanggal_mulai)) || ($voucher->tanggal_berakhir && now()->gt($voucher->tanggal_berakhir)) || $voucher->jumlah_terpakai >= $voucher->kuota_penggunaan || ($voucher->paket_id && (int) $voucher->paket_id !== (int) $plan->id)) {
            return response()->json([
                'status' => 'error',
                'valid' => false,
                'message' => 'Voucher tidak valid atau tidak dapat digunakan.',
                'total_harga' => $normalPrice,
            ], 422);
        }

        return response()->json([
            'status' => 'success',
            'valid' => true,
            'message' => 'Voucher berhasil digunakan. Total pembayaran menjadi Rp 0.',
            'voucher_id' => $voucher->id,
            'kode_voucher' => $voucher->kode_voucher,
            'durasi_gratis_bulan' => (int) $voucher->durasi_gratis_bulan,
            'total_harga' => 0,
        ]);
    }

    public function store(Request $request, MidtransPaymentService $midtrans, TenantRegistrationActivationService $activationService): RedirectResponse
    {
        $result = $this->registerAndCreateTransaction($request, $midtrans);

        if ($result instanceof RedirectResponse) {
            return $result;
        }

        $registration = $result;

        Mail::to($registration->email)->send(new TenantRegistrationReceived($registration));

        if ($registration->payment_amount <= 0) {
            if (! $this->activateVoucherRegistration($registration, $activationService)) {
                return back()->withErrors(['general' => 'Pendaftaran berhasil, tetapi aktivasi tenant gagal. Silakan hubungi admin.']);
            }

            return back()->with('success', 'Voucher berhasil digunakan. Tenant aktif.');
        }

        if ($registration->midtrans_redirect_url) {
            return redirect()->away($registration->midtrans_redirect_url);
        }

        return back()->with('success', 'Pendaftaran diterima. Lanjutkan pembayaran agar tenant aktif otomatis setelah status Midtrans terverifikasi.');
    }

    public function storeSnap(Request $request, MidtransPaymentService $midtrans, TenantRegistrationActivationService $activationService): JsonResponse
    {
        $result = $this->registerAndCreateTransaction($request, $midtrans);

        if ($result instanceof RedirectResponse) {
            return response()->json([
                'message' => $result->getSession()->get('errors')?->first() ?: 'Gagal memproses pendaftaran tenant.',
            ], 422);
        }

        $registration = $result;

        try {
            Mail::to($registration->email)->send(new TenantRegistrationReceived($registration));
        } catch (\Throwable $e) {
            logger()->error('Gagal mengirim email konfirmasi pendaftaran tenant.', [
                'registration_id' => $registration->id,
                'email' => $registration->email,
                'error' => $e->getMessage(),
            ]);
        }

        if ($registration->payment_amount <= 0) {
            if (! $this->activateVoucherRegistration($registration, $activationService)) {
                return response()->json(['message' => 'Pendaftaran berhasil, tetapi aktivasi tenant gagal. Silakan hubungi admin.'], 422);
            }

            return response()->json([
                'message' => 'Voucher berhasil digunakan. Tenant aktif.',
                'registration_id' => $registration->id,
                'gross_amount' => 0,
                'status' => $registration->fresh()->status,
                'is_free_voucher' => true,
                'finish_url' => route('tenant-registrations.payment-finish', ['registration_id' => $registration->id]),
            ], 201);
        }

        return response()->json([
            'message' => 'Pendaftaran berhasil dibuat. Lanjutkan pembayaran Midtrans.',
            'registration_id' => $registration->id,
            'order_id' => $registration->midtrans_order_id,
            'snap_token' => $registration->midtrans_snap_token,
            'redirect_url' => $registration->midtrans_redirect_url,
            'gross_amount' => (int) round((float) $registration->payment_amount),
            'status' => $registration->status,
        ], 201);
    }

    public function paymentFinish(Request $request, TenantManager $tenantManager): View|RedirectResponse
    {
        if (! $tenantManager->isCentralHost($request->getHost())) {
            return redirect()->route('login');
        }

        $orderId = $request->string('order_id')->toString();
        $registrationId = $request->integer('registration_id');

        $registration = filled($orderId)
            ? TenantRegistration::with('plan')->where('midtrans_order_id', $orderId)->first()
            : (filled($registrationId) ? TenantRegistration::with('plan')->find($registrationId) : null);

        return view('tenants.registrations.payment-finish', [
            'registration' => $registration,
            'transactionStatus' => $request->string('transaction_status')->toString(),
            'statusCode' => $request->string('status_code')->toString(),
            'orderId' => $orderId,
        ]);
    }

    public function index(): View
    {
        $registrations = TenantRegistration::with('plan')
            ->where('status', '!=', 'rejected')
            ->latest()
            ->paginate(10);

        return view('tenants.registrations.index', compact('registrations'));
    }

    public function approve(TenantRegistration $tenantRegistration, TenantRegistrationActivationService $activationService): RedirectResponse
    {
        if (! in_array($tenantRegistration->status, ['pending_payment', 'paid'], true)) {
            return back()->withErrors(['general' => 'Pendaftaran ini sudah diproses.']);
        }

        if (Tenant::where('subdomain', $tenantRegistration->subdomain)->exists()) {
            return back()->withErrors(['general' => 'Subdomain sudah digunakan oleh tenant lain.']);
        }

        if (! $activationService->activate($tenantRegistration)) {
            return back()->withErrors(['general' => 'Gagal mengaktifkan tenant. Silakan coba lagi.']);
        }

        return back()->with('success', 'Tenant berhasil diaktifkan dan notifikasi email telah dikirim.');
    }

    public function reject(Request $request, TenantRegistration $tenantRegistration): RedirectResponse
    {
        $validated = $request->validate([
            'admin_note' => ['nullable', 'string', 'max:500'],
        ]);

        if (! in_array($tenantRegistration->status, ['pending_payment', 'paid'], true)) {
            return back()->withErrors(['general' => 'Pendaftaran ini sudah diproses.']);
        }

        if ($tenantRegistration->payment_proof_path) {
            Storage::disk('public')->delete($tenantRegistration->payment_proof_path);
        }

        $tenantRegistration->delete();

        return back()->with('success', 'Pendaftaran ditolak dan dihapus permanen.');
    }

    protected function activateVoucherRegistration(TenantRegistration $registration, TenantRegistrationActivationService $activationService): bool
    {
        if ($registration->status === 'active') {
            return true;
        }

        if (! in_array($registration->status, ['pending_payment', 'paid'], true)) {
            return false;
        }

        if (Tenant::where('subdomain', $registration->subdomain)->exists()) {
            return false;
        }

        return $activationService->activate($registration);
    }

    protected function registerAndCreateTransaction(Request $request, MidtransPaymentService $midtrans): TenantRegistration|RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'subdomain' => ['required', 'string', 'max:50', 'alpha_dash'],
            'plan_id' => ['required', 'exists:subscription_plans,id'],
            'admin_name' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:2000'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'agreement' => ['required', 'accepted'],
            'voucher_code' => ['nullable', 'string', 'max:100'],
            'referral_code' => ['nullable', 'string', 'max:100'],
        ]);

        $subdomain = Str::slug($validated['subdomain']);

        if (Tenant::where('subdomain', $subdomain)->exists() || TenantRegistration::where('subdomain', $subdomain)->exists()) {
            return back()
                ->withInput()
                ->withErrors(['subdomain' => 'Subdomain sudah digunakan. Silakan pilih nama lain.']);
        }

        $plan = SubscriptionPlan::findOrFail($validated['plan_id']);
        $referrer = app(TenantReferralCommissionService::class)->resolveActiveReferrer($validated['referral_code'] ?? $request->query('ref'));
        $visibilityColumn = $referrer ? 'show_on_referral' : 'show_on_landing';

        if (! $plan->{$visibilityColumn}) {
            return back()
                ->withInput()
                ->withErrors(['plan_id' => 'Paket tidak tersedia untuk jalur pendaftaran ini.']);
        }
        $voucher = null;
        $freeMonths = 0;
        $isFreeByVoucher = false;

        if (filled($validated['voucher_code'] ?? null)) {
            $voucher = Voucher::query()->where('kode_voucher', trim((string) $validated['voucher_code']))->first();

            if (! $voucher || ! $voucher->is_active || ($voucher->tanggal_mulai && now()->lt($voucher->tanggal_mulai)) || ($voucher->tanggal_berakhir && now()->gt($voucher->tanggal_berakhir)) || $voucher->jumlah_terpakai >= $voucher->kuota_penggunaan || ($voucher->paket_id && (int) $voucher->paket_id !== (int) $plan->id)) {
                return back()->withInput()->withErrors(['voucher_code' => 'Voucher tidak valid atau tidak dapat digunakan.']);
            }

            if (TenantRegistration::where('email', $validated['email'])->where('voucher_id', $voucher->id)->exists()) {
                return back()->withInput()->withErrors(['voucher_code' => 'Voucher ini sudah pernah digunakan untuk tenant ini.']);
            }

            $freeMonths = (int) $voucher->durasi_gratis_bulan;
            $isFreeByVoucher = true;
        }

        if (! $isFreeByVoucher && ! $midtrans->isEnabled()) {
            return back()
                ->withInput()
                ->withErrors(['general' => 'Pembayaran Midtrans belum tersedia. Silakan hubungi admin.']);
        }

        $registration = TenantRegistration::create([
            'name' => $validated['name'],
            'subdomain' => $subdomain,
            'admin_name' => $validated['admin_name'] ?? null,
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'plan_id' => $plan->id,
            'status' => 'pending_payment',
            'payment_method' => 'midtrans',
            'payment_reference' => null,
            'payment_amount' => $isFreeByVoucher ? 0 : $plan->discounted_price,
            'payment_proof_path' => null,
            'password_encrypted' => Crypt::encryptString($validated['password']),
            'voucher_id' => $voucher?->id,
            'voucher_code' => $voucher?->kode_voucher,
            'voucher_free_months' => $freeMonths,
            'referrer_tenant_id' => $referrer?->id,
            'referral_code' => $referrer?->referral_code,
        ]);

        if ($isFreeByVoucher) {
            DB::transaction(function () use ($registration, $voucher, $freeMonths, $plan) {
                $registration->update([
                    'status' => 'paid',
                    'payment_method' => 'voucher',
                    'payment_reference' => 'voucher:'.$voucher->kode_voucher,
                    'midtrans_transaction_status' => 'free',
                    'midtrans_paid_at' => now(),
                ]);

                VoucherUsage::create([
                    'voucher_id' => $voucher->id,
                    'tenant_registration_id' => $registration->id,
                    'paket_id' => $plan->id,
                    'tanggal_digunakan' => now(),
                    'durasi_gratis_bulan' => $freeMonths,
                    'nominal_diskon' => $plan->discounted_price,
                    'status_pembayaran' => 'voucher',
                ]);

                $voucher->increment('jumlah_terpakai');
            });

            $freshRegistration = $registration->fresh();
            app(LandingGrowthService::class)->markRegistrationConversion($request, $freshRegistration);

            return $freshRegistration;
        }

        try {
            $transaction = $midtrans->createTransaction($registration->load('plan'));
            $registration->update([
                'midtrans_order_id' => $transaction['order_id'],
                'midtrans_snap_token' => $transaction['token'],
                'midtrans_redirect_url' => $transaction['redirect_url'],
                'payment_payload' => $transaction['payload'] ?? null,
                'midtrans_transaction_status' => 'pending',
            ]);
        } catch (Throwable $e) { report($e); return back()->withInput()->withErrors(['general' => 'Gagal membuat transaksi Midtrans. Silakan coba lagi.']); }

        $freshRegistration = $registration->fresh();
        app(LandingGrowthService::class)->markRegistrationConversion($request, $freshRegistration);

        return $freshRegistration;
    }
}
