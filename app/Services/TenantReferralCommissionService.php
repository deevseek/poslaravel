<?php

namespace App\Services;

use App\Models\Setting;
use App\Tenancy\Models\Tenant;
use App\Tenancy\Models\TenantReferral;
use App\Tenancy\Models\TenantReferralCommission;
use App\Tenancy\Models\TenantReferralWithdrawal;
use App\Tenancy\Models\TenantSubscriptionPayment;
use App\Tenancy\Models\TenantRegistration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class TenantReferralCommissionService
{
    public function generateReferralCode(Tenant $tenant): string
    {
        do { $code = strtoupper(Str::slug(substr($tenant->subdomain ?: $tenant->name, 0, 8), '').random_int(1000, 9999)); }
        while (Tenant::where('referral_code', $code)->whereKeyNot($tenant->id)->exists());
        return $code;
    }

    public function referralUrl(?string $code): string
    {
        if (blank($code)) {
            return '-';
        }

        $baseUrl = $this->centralBaseUrl();

        return $baseUrl.'/?ref='.urlencode(trim($code));
    }

    private function centralBaseUrl(): string
    {
        $domain = trim((string) config('app.domain', ''));

        if ($domain !== '') {
            if (parse_url($domain, PHP_URL_SCHEME)) {
                return rtrim($domain, '/');
            }

            $appUrl = (string) config('app.url', '');
            $scheme = parse_url($appUrl, PHP_URL_SCHEME) ?: (request()->isSecure() ? 'https' : 'http');

            return $scheme.'://'.trim($domain, '/');
        }

        return rtrim(URL::to('/'), '/');
    }

    public function resolveActiveReferrer(?string $code): ?Tenant
    {
        if (! $this->globalEnabled() || blank($code)) return null;
        return Tenant::where('referral_code', trim($code))->where('referral_enabled', true)->where('referral_status', 'active')->first();
    }

    public function createReferralFromRegistration(Tenant $tenant): ?TenantReferral
    {
        $registration = $tenant->registration;
        if (! $registration?->referrer_tenant_id || (int) $registration->referrer_tenant_id === (int) $tenant->id) return null;
        return DB::transaction(fn () => TenantReferral::firstOrCreate(
            ['referred_tenant_id' => $tenant->id],
            ['referrer_tenant_id' => $registration->referrer_tenant_id, 'referral_code' => $registration->referral_code ?: '', 'status' => 'pending']
        ));
    }

    public function createCommissionForSubscriptionPayment(Tenant $tenant, TenantSubscriptionPayment $payment): ?TenantReferralCommission
    {
        if (! $this->globalEnabled() || ! $this->recurringAllowed() || $payment->status !== 'paid') return null;
        if (TenantReferralCommission::where('tenant_subscription_payment_id', $payment->id)->exists()) return null;
        $referral = TenantReferral::with('referrer')->where('referred_tenant_id', $tenant->id)->whereIn('status', ['pending','active'])->first();
        $referrer = $referral?->referrer;
        if (! $referral || ! $referrer || ! $referrer->referral_enabled || $referrer->referral_status !== 'active' || (int) $referrer->id === (int) $tenant->id) return null;
        $percentage = (float) ($referrer->commission_percentage ?: Setting::getValue(Setting::TENANT_REFERRAL_DEFAULT_COMMISSION_PERCENTAGE, 10));
        $baseAmount = (float) $payment->amount; // Net amount charged by subscription billing after voucher/discount; tax is not separately stored here.
        if ($baseAmount <= 0 || $percentage <= 0) return null;
        return DB::transaction(function () use ($referral, $referrer, $tenant, $payment, $percentage, $baseAmount) {
            $referral->update(['status' => 'active', 'started_at' => $referral->started_at ?: now(), 'stopped_at' => null]);
            return TenantReferralCommission::firstOrCreate(
                ['tenant_subscription_payment_id' => $payment->id],
                [
                    'tenant_referral_id' => $referral->id,
                    'referrer_tenant_id' => $referrer->id,
                    'referred_tenant_id' => $tenant->id,
                    'period_month' => (int) ($payment->paid_at ?: now())->month,
                    'period_year' => (int) ($payment->paid_at ?: now())->year,
                    'base_amount' => $baseAmount,
                    'commission_percentage' => $percentage,
                    'commission_amount' => $this->calculateCommissionAmount($baseAmount, $percentage),
                    'status' => 'pending',
                    'available_at' => now()->addDays((int) Setting::getValue(Setting::TENANT_REFERRAL_COMMISSION_HOLD_DAYS, 7)),
                    'notes' => 'Komisi recurring dari pembayaran subscription '.$payment->order_id,
                ]
            );
        });
    }

    public function createCommissionForRegistrationPayment(Tenant $tenant, TenantRegistration $registration): ?TenantReferralCommission
    {
        if (! $this->globalEnabled() || (float) $registration->payment_amount <= 0 || ! in_array($registration->payment_status, ['paid', null], true)) return null;
        if (TenantReferralCommission::where('tenant_registration_id', $registration->id)->exists()) return null;
        $referral = TenantReferral::with('referrer')->where('referred_tenant_id', $tenant->id)->whereIn('status', ['pending','active'])->first();
        $referrer = $referral?->referrer;
        if (! $referral || ! $referrer || ! $referrer->referral_enabled || $referrer->referral_status !== 'active' || (int) $referrer->id === (int) $tenant->id) return null;
        $percentage = (float) ($referrer->commission_percentage ?: Setting::getValue(Setting::TENANT_REFERRAL_DEFAULT_COMMISSION_PERCENTAGE, 10));
        $baseAmount = (float) $registration->payment_amount; // Net registration subscription amount after discount/voucher; tax is not separately stored here.
        return DB::transaction(function () use ($referral, $referrer, $tenant, $registration, $percentage, $baseAmount) {
            $referral->update(['status' => 'active', 'started_at' => $referral->started_at ?: now(), 'stopped_at' => null]);
            return TenantReferralCommission::firstOrCreate(['tenant_registration_id' => $registration->id], [
                'tenant_referral_id' => $referral->id, 'referrer_tenant_id' => $referrer->id, 'referred_tenant_id' => $tenant->id,
                'period_month' => (int) ($registration->midtrans_paid_at ?: now())->month, 'period_year' => (int) ($registration->midtrans_paid_at ?: now())->year,
                'base_amount' => $baseAmount, 'commission_percentage' => $percentage, 'commission_amount' => $this->calculateCommissionAmount($baseAmount, $percentage),
                'status' => 'pending', 'available_at' => now()->addDays((int) Setting::getValue(Setting::TENANT_REFERRAL_COMMISSION_HOLD_DAYS, 7)),
                'notes' => 'Komisi referral dari pembayaran awal tenant registration '.$registration->midtrans_order_id,
            ]);
        });
    }

    public function calculateCommissionAmount(float $baseAmount, float $percentage): float { return round($baseAmount * $percentage / 100, 2); }

    public function releaseAvailableCommissions(): int
    {
        return TenantReferralCommission::where('status', 'pending')->where('available_at', '<=', now())->update(['status' => 'available']);
    }

    public function cancelCommissionForPayment(TenantSubscriptionPayment $payment): int
    {
        return TenantReferralCommission::where('tenant_subscription_payment_id', $payment->id)->whereIn('status', ['pending','available'])->update(['status' => 'cancelled', 'notes' => DB::raw("CONCAT(COALESCE(notes,''), ' | Payment cancelled/refunded')")]);
    }

    public function markCommissionsAsPaid(TenantReferralWithdrawal $withdrawal): void
    {
        DB::transaction(function () use ($withdrawal): void {
            $withdrawal->commissions()->where('status', 'available')->update(['status' => 'paid', 'paid_at' => now()]);
            $withdrawal->update(['status' => 'paid', 'paid_at' => now()]);
        });
    }

    public function balances(Tenant $tenant): array
    {
        return TenantReferralCommission::where('referrer_tenant_id', $tenant->id)->selectRaw("SUM(CASE WHEN status='pending' THEN commission_amount ELSE 0 END) pending, SUM(CASE WHEN status='available' THEN commission_amount ELSE 0 END) available, SUM(CASE WHEN status='paid' THEN commission_amount ELSE 0 END) paid, SUM(CASE WHEN status='cancelled' THEN commission_amount ELSE 0 END) cancelled")->first()->toArray();
    }

    private function globalEnabled(): bool { return filter_var(Setting::getValue(Setting::TENANT_REFERRAL_ENABLED, '0'), FILTER_VALIDATE_BOOL); }
    private function recurringAllowed(): bool { return filter_var(Setting::getValue(Setting::TENANT_REFERRAL_ALLOW_RECURRING_COMMISSION, '1'), FILTER_VALIDATE_BOOL); }
}
