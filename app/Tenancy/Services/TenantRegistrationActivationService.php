<?php

namespace App\Tenancy\Services;

use App\Mail\TenantRegistrationApproved;
use App\Tenancy\Models\Tenant;
use App\Tenancy\Models\TenantRegistration;
use App\Tenancy\Models\VoucherUsage;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use App\Services\TenantReferralCommissionService;
use Throwable;

class TenantRegistrationActivationService
{
    public function __construct(private TenantProvisioningService $provisioningService)
    {
    }

    public function activate(TenantRegistration $registration): bool
    {
        if (! in_array($registration->status, ['pending_payment', 'paid'], true)) {
            return false;
        }

        if (Tenant::where('subdomain', $registration->subdomain)->exists()) {
            return false;
        }

        $payload = [
            'name' => $registration->name,
            'subdomain' => $registration->subdomain,
            'plan_id' => $registration->plan_id,
            'admin_name' => $registration->admin_name,
            'email' => $registration->email,
        ];

        try {
            $payload['password'] = Crypt::decryptString($registration->password_encrypted);
        } catch (DecryptException) {
            $info = Hash::info($registration->password_encrypted);
            if (($info['algo'] ?? 0) !== 0) {
                $payload['password_hash'] = $registration->password_encrypted;
                $payload['password'] = $registration->password_encrypted;
            } else {
                $payload['password'] = $registration->password_encrypted;
            }
        }

        try {
            $tenant = $this->provisioningService->provision($payload);
        } catch (Throwable $e) {
            report($e);

            return false;
        }


        $startDate = now();
        $endDate = $startDate->copy()->addMonths(max(1, (int) ($registration->voucher_free_months ?? 1)));
        $tenant->subscriptions()->create([
            'plan_id' => $registration->plan_id,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'status' => 'active',
            'auto_renew' => false,
        ]);

        if ($registration->voucher_id) {
            VoucherUsage::where('tenant_registration_id', $registration->id)->update(['tenant_id' => $tenant->id]);
        }

        $registration->update([
            'status' => 'active',
            'approved_at' => now(),
            'tenant_id' => $tenant->id,
        ]);

        $referralService = app(TenantReferralCommissionService::class);
        $referralService->createReferralFromRegistration($tenant);
        $referralService->createCommissionForRegistrationPayment($tenant, $registration->fresh());

        $domain = config('app.domain', parse_url(config('app.url'), PHP_URL_HOST) ?? 'contoh.com');
        $loginUrl = 'https://'.$registration->subdomain.'.'.$domain;

        Mail::to($registration->email)->send(new TenantRegistrationApproved(
            $registration,
            $loginUrl,
            $payload['password'] ?? '',
        ));

        return true;
    }
}
