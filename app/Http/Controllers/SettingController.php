<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\SubscriptionFeatureService;
use App\Tenancy\Models\TenantSubscriptionPayment;
use App\Tenancy\Services\MidtransPaymentService;
use App\Tenancy\Support\TenantManager;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(Request $request, TenantManager $tenantManager, SubscriptionFeatureService $featureService): View
    {
        $keys = [
            Setting::STORE_NAME,
            Setting::STORE_ADDRESS,
            Setting::STORE_PHONE,
            Setting::STORE_BANK_ACCOUNT_NUMBER,
            Setting::STORE_NPWP_NUMBER,
            Setting::STORE_HOURS,
            Setting::STORE_TIMEZONE,
            Setting::TRANSACTION_PREFIX,
            Setting::TRANSACTION_PADDING,
            Setting::STORE_LOGO_PATH,
            Setting::STORE_LATITUDE,
            Setting::STORE_LONGITUDE,
            Setting::GOOGLE_REVIEW_URL,
            Setting::POS_DEFAULT_PPN_RATE,
            Setting::POS_WARRANTY_TERMS,
            Setting::SERVICE_WARRANTY_TERMS,
            Setting::SERVICE_RECEIPT_TERMS,
            Setting::JNT_TENANT_ENABLED,
            Setting::JNT_SHIPPER_NAME,
            Setting::JNT_SHIPPER_CONTACT,
            Setting::JNT_SHIPPER_PHONE,
            Setting::JNT_SHIPPER_ADDRESS,
            Setting::JNT_ORIGIN_CODE,
            Setting::JNT_SEND_SITE_CODE,
            Setting::JNT_FALLBACK_ENABLED,
            Setting::JNT_FALLBACK_COST,
            Setting::JNT_FALLBACK_SERVICE_NAME,
            Setting::JNT_FALLBACK_ETD,
        ];

        $settings = Setting::whereIn('key', $keys)->pluck('value', 'key');

        $tenant = $tenantManager->current() ?? $tenantManager->resolve($request);
        $subscription = $tenant?->latestSubscription()->with('plan')->first();
        $latestPayment = $tenant
            ? TenantSubscriptionPayment::query()
                ->where('tenant_id', $tenant->id)
                ->latest()
                ->first()
            : null;

        $pendingRenewalPayment = $tenant
            ? TenantSubscriptionPayment::query()
                ->where('tenant_id', $tenant->id)
                ->where('status', 'pending')
                ->where(function ($query) {
                    $query->whereNull('transaction_status')
                        ->orWhereNotIn('transaction_status', TenantSubscriptionPayment::CLOSED_TRANSACTION_STATUSES);
                })
                ->where('created_at', '>', now()->subHours(TenantSubscriptionPayment::RENEWAL_LINK_LIFETIME_HOURS))
                ->whereNotNull('redirect_url')
                ->latest()
                ->first()
            : null;

        $hasShippingFeature = $featureService->hasFeature('shipping');

        return view('settings.index', compact('settings', 'tenant', 'subscription', 'latestPayment', 'pendingRenewalPayment', 'hasShippingFeature'));
    }

    public function update(Request $request): RedirectResponse
    {
        $current = Setting::whereIn('key', [
            Setting::STORE_NAME,
            Setting::STORE_ADDRESS,
            Setting::STORE_PHONE,
            Setting::STORE_BANK_ACCOUNT_NUMBER,
            Setting::STORE_NPWP_NUMBER,
            Setting::STORE_HOURS,
            Setting::STORE_TIMEZONE,
            Setting::TRANSACTION_PREFIX,
            Setting::TRANSACTION_PADDING,
            Setting::STORE_LOGO_PATH,
            Setting::STORE_LATITUDE,
            Setting::STORE_LONGITUDE,
            Setting::GOOGLE_REVIEW_URL,
            Setting::POS_DEFAULT_PPN_RATE,
            Setting::POS_WARRANTY_TERMS,
            Setting::SERVICE_WARRANTY_TERMS,
            Setting::SERVICE_RECEIPT_TERMS,
            Setting::JNT_TENANT_ENABLED,
            Setting::JNT_SHIPPER_NAME,
            Setting::JNT_SHIPPER_CONTACT,
            Setting::JNT_SHIPPER_PHONE,
            Setting::JNT_SHIPPER_ADDRESS,
            Setting::JNT_ORIGIN_CODE,
            Setting::JNT_SEND_SITE_CODE,
            Setting::JNT_FALLBACK_ENABLED,
            Setting::JNT_FALLBACK_COST,
            Setting::JNT_FALLBACK_SERVICE_NAME,
            Setting::JNT_FALLBACK_ETD,
        ])->pluck('value', 'key');

        $logoPath = $current[Setting::STORE_LOGO_PATH] ?? '';
        if ($request->hasFile(Setting::STORE_LOGO_PATH)) {
            $request->validate([
                Setting::STORE_LOGO_PATH => ['image', 'max:2048'],
            ]);

            $path = $request->file(Setting::STORE_LOGO_PATH)->store('store-logos', 'public');
            $logoPath = Storage::url($path);
        }

        $payload = [
            Setting::STORE_NAME => $request->input(Setting::STORE_NAME, $current[Setting::STORE_NAME] ?? ''),
            Setting::STORE_ADDRESS => $request->input(Setting::STORE_ADDRESS, $current[Setting::STORE_ADDRESS] ?? ''),
            Setting::STORE_PHONE => $request->input(Setting::STORE_PHONE, $current[Setting::STORE_PHONE] ?? ''),
            Setting::STORE_BANK_ACCOUNT_NUMBER => Setting::normalizeBankAccountNumbers($request->input(Setting::STORE_BANK_ACCOUNT_NUMBER, $current[Setting::STORE_BANK_ACCOUNT_NUMBER] ?? '')),
            Setting::STORE_NPWP_NUMBER => $request->input(Setting::STORE_NPWP_NUMBER, $current[Setting::STORE_NPWP_NUMBER] ?? ''),
            Setting::STORE_HOURS => $request->input(Setting::STORE_HOURS, $current[Setting::STORE_HOURS] ?? ''),
            Setting::STORE_TIMEZONE => $request->input(Setting::STORE_TIMEZONE, $current[Setting::STORE_TIMEZONE] ?? 'Asia/Jakarta'),
            Setting::TRANSACTION_PREFIX => $request->input(Setting::TRANSACTION_PREFIX, $current[Setting::TRANSACTION_PREFIX] ?? ''),
            Setting::TRANSACTION_PADDING => $request->input(Setting::TRANSACTION_PADDING, $current[Setting::TRANSACTION_PADDING] ?? 4),
            Setting::STORE_LOGO_PATH => $logoPath,
            Setting::STORE_LATITUDE => $request->input(Setting::STORE_LATITUDE, $current[Setting::STORE_LATITUDE] ?? null),
            Setting::STORE_LONGITUDE => $request->input(Setting::STORE_LONGITUDE, $current[Setting::STORE_LONGITUDE] ?? null),
            Setting::GOOGLE_REVIEW_URL => $request->input(Setting::GOOGLE_REVIEW_URL, $current[Setting::GOOGLE_REVIEW_URL] ?? null),
            Setting::POS_DEFAULT_PPN_RATE => $request->input(Setting::POS_DEFAULT_PPN_RATE, $current[Setting::POS_DEFAULT_PPN_RATE] ?? 0),
            Setting::POS_WARRANTY_TERMS => Setting::normalizeWarrantyTerms($request->input(Setting::POS_WARRANTY_TERMS, $current[Setting::POS_WARRANTY_TERMS] ?? Setting::defaultPosWarrantyTerms())),
            Setting::SERVICE_WARRANTY_TERMS => Setting::normalizeWarrantyTerms($request->input(Setting::SERVICE_WARRANTY_TERMS, $current[Setting::SERVICE_WARRANTY_TERMS] ?? Setting::defaultServiceWarrantyTerms())),
            Setting::SERVICE_RECEIPT_TERMS => Setting::normalizeWarrantyTerms($request->input(Setting::SERVICE_RECEIPT_TERMS, $current[Setting::SERVICE_RECEIPT_TERMS] ?? Setting::defaultServiceReceiptTerms())),
            Setting::JNT_TENANT_ENABLED => $request->boolean(Setting::JNT_TENANT_ENABLED) ? '1' : '0',
            Setting::JNT_SHIPPER_NAME => $request->input(Setting::JNT_SHIPPER_NAME, $current[Setting::JNT_SHIPPER_NAME] ?? ''),
            Setting::JNT_SHIPPER_CONTACT => $request->input(Setting::JNT_SHIPPER_CONTACT, $current[Setting::JNT_SHIPPER_CONTACT] ?? ''),
            Setting::JNT_SHIPPER_PHONE => $request->input(Setting::JNT_SHIPPER_PHONE, $current[Setting::JNT_SHIPPER_PHONE] ?? ''),
            Setting::JNT_SHIPPER_ADDRESS => $request->input(Setting::JNT_SHIPPER_ADDRESS, $current[Setting::JNT_SHIPPER_ADDRESS] ?? ''),
            Setting::JNT_ORIGIN_CODE => mb_strtoupper((string) $request->input(Setting::JNT_ORIGIN_CODE, $current[Setting::JNT_ORIGIN_CODE] ?? '')),
            Setting::JNT_SEND_SITE_CODE => mb_strtoupper((string) $request->input(Setting::JNT_SEND_SITE_CODE, $current[Setting::JNT_SEND_SITE_CODE] ?? '')),
            Setting::JNT_FALLBACK_ENABLED => $request->boolean(Setting::JNT_FALLBACK_ENABLED) ? '1' : '0',
            Setting::JNT_FALLBACK_COST => $request->input(Setting::JNT_FALLBACK_COST, $current[Setting::JNT_FALLBACK_COST] ?? 0),
            Setting::JNT_FALLBACK_SERVICE_NAME => $request->input(Setting::JNT_FALLBACK_SERVICE_NAME, $current[Setting::JNT_FALLBACK_SERVICE_NAME] ?? 'J&T Manual'),
            Setting::JNT_FALLBACK_ETD => $request->input(Setting::JNT_FALLBACK_ETD, $current[Setting::JNT_FALLBACK_ETD] ?? ''),

        ];

        $validated = validator($payload, [
            Setting::STORE_NAME => ['required', 'string', 'max:255'],
            Setting::STORE_ADDRESS => ['required', 'string'],
            Setting::STORE_PHONE => ['required', 'string', 'max:255'],
            Setting::STORE_BANK_ACCOUNT_NUMBER => ['nullable', 'string', 'max:2000'],
            Setting::STORE_NPWP_NUMBER => ['nullable', 'string', 'max:255'],
            Setting::STORE_HOURS => ['required', 'string', 'max:255'],
            Setting::STORE_TIMEZONE => ['required', 'in:Asia/Jakarta,Asia/Makassar,Asia/Jayapura'],
            Setting::TRANSACTION_PREFIX => ['required', 'string', 'max:10'],
            Setting::TRANSACTION_PADDING => ['required', 'integer', 'min:1', 'max:10'],
            Setting::STORE_LOGO_PATH => ['nullable', 'string', 'max:255'],
            Setting::STORE_LATITUDE => ['nullable', 'numeric', 'between:-90,90'],
            Setting::STORE_LONGITUDE => ['nullable', 'numeric', 'between:-180,180'],
            Setting::GOOGLE_REVIEW_URL => ['nullable', 'url', 'max:255'],
            Setting::POS_DEFAULT_PPN_RATE => ['required', 'numeric', 'min:0', 'max:100'],
            Setting::POS_WARRANTY_TERMS => ['nullable', 'string', 'max:5000'],
            Setting::SERVICE_WARRANTY_TERMS => ['nullable', 'string', 'max:5000'],
            Setting::SERVICE_RECEIPT_TERMS => ['nullable', 'string', 'max:5000'],
            Setting::JNT_TENANT_ENABLED => ['nullable', 'in:0,1'],
            Setting::JNT_SHIPPER_NAME => ['nullable', 'string', 'max:255'],
            Setting::JNT_SHIPPER_CONTACT => ['nullable', 'string', 'max:255'],
            Setting::JNT_SHIPPER_PHONE => ['nullable', 'string', 'max:15', 'regex:/^(\+62|62|0)\d{8,13}$/'],
            Setting::JNT_SHIPPER_ADDRESS => ['nullable', 'string', 'max:200'],
            Setting::JNT_ORIGIN_CODE => ['nullable', 'string', 'max:50'],
            Setting::JNT_SEND_SITE_CODE => ['nullable', 'string', 'max:50'],
            Setting::JNT_FALLBACK_ENABLED => ['nullable', 'in:0,1'],
            Setting::JNT_FALLBACK_COST => ['nullable', 'numeric', 'min:0'],
            Setting::JNT_FALLBACK_SERVICE_NAME => ['nullable', 'string', 'max:100'],
            Setting::JNT_FALLBACK_ETD => ['nullable', 'string', 'max:50'],
        ])->validate();

        foreach ($validated as $key => $value) {
            Setting::setValue($key, $value);
        }

        return back()->with('success', 'Pengaturan berhasil diperbarui.');
    }

    public function renewSubscription(Request $request, TenantManager $tenantManager, MidtransPaymentService $midtrans): RedirectResponse
    {
        $tenant = $tenantManager->current() ?? $tenantManager->resolve($request);

        if (! $tenant) {
            return back()->withErrors(['subscription' => 'Tenant tidak ditemukan untuk domain ini.']);
        }

        $subscription = $tenant->latestSubscription()->with('plan')->first();
        $plan = $subscription?->plan ?: $tenant->plan;

        if (! $plan) {
            return back()->withErrors(['subscription' => 'Paket langganan tenant belum ditentukan.']);
        }

        $pendingPayment = TenantSubscriptionPayment::query()
            ->where('tenant_id', $tenant->id)
            ->where('status', 'pending')
            ->latest()
            ->first();

        if ($pendingPayment && filled($pendingPayment->redirect_url)) {
            $currentStatus = Str::lower((string) $pendingPayment->transaction_status);

            if (! $this->isClosedMidtransStatus($currentStatus)) {
                try {
                    $midtransStatus = $midtrans->fetchTransactionStatus($pendingPayment->order_id);
                    $currentStatus = Str::lower((string) ($midtransStatus['transaction_status'] ?? $currentStatus));
                    $isPaid = $midtrans->isPaidStatus(
                        $midtransStatus['transaction_status'] ?? null,
                        $midtransStatus['fraud_status'] ?? null
                    );

                    $pendingPayment->update([
                        'transaction_status' => $midtransStatus['transaction_status'] ?? $pendingPayment->transaction_status,
                        'payment_type' => $midtransStatus['payment_type'] ?? $pendingPayment->payment_type,
                        'transaction_id' => $midtransStatus['transaction_id'] ?? $pendingPayment->transaction_id,
                        'payment_payload' => $midtransStatus,
                        'checked_at' => now(),
                        'paid_at' => $isPaid ? now() : $pendingPayment->paid_at,
                        'status' => $isPaid ? 'paid' : ($this->isClosedMidtransStatus($currentStatus) ? 'expired' : $pendingPayment->status),
                    ]);
                } catch (ConnectionException $e) {
                    Log::warning('Unable to check pending Midtrans renewal status.', [
                        'tenant_id' => $tenant->id,
                        'order_id' => $pendingPayment->order_id,
                        'error' => $e->getMessage(),
                    ]);
                } catch (\Throwable $e) {
                    report($e);
                }
            }

            $pendingPayment->refresh();

            if ($pendingPayment->hasReusableRedirectUrl()) {
                return redirect()->away($pendingPayment->redirect_url);
            }

            if ($pendingPayment->status === 'pending') {
                $pendingPayment->update([
                    'status' => 'expired',
                    'transaction_status' => $pendingPayment->transaction_status ?: 'expire',
                    'checked_at' => now(),
                ]);
            }
        }

        if (! $midtrans->isEnabled()) {
            return back()->withErrors(['subscription' => 'Pembayaran Midtrans belum tersedia.']);
        }

        if ($pendingPayment && blank($pendingPayment->redirect_url)) {
            $payment = $pendingPayment;
            $orderId = $payment->order_id;
            $amount = (int) round((float) $payment->amount);
            $plan = $payment->plan;
        } else {
            $amount = (int) round((float) $plan->discounted_price);
            $orderId = $this->generateRenewalOrderId($tenant->id);

            $payment = TenantSubscriptionPayment::create([
                'tenant_id' => $tenant->id,
                'subscription_id' => $subscription?->id,
                'plan_id' => $plan->id,
                'order_id' => $orderId,
                'amount' => $amount,
                'status' => 'pending',
            ]);
        }

        try {
            $transaction = $midtrans->createSubscriptionRenewalTransaction(
                tenant: $tenant,
                plan: $plan,
                grossAmount: $amount,
                orderId: $orderId,
                customerEmail: auth()->user()?->email,
                customerPhone: Setting::getValue(Setting::STORE_PHONE),
            );

            $payment->update([
                'snap_token' => $transaction['token'] ?? null,
                'redirect_url' => $transaction['redirect_url'] ?? null,
                'payment_payload' => $transaction['payload'] ?? null,
                'transaction_status' => 'pending',
            ]);
        } catch (ConnectionException $e) {
            Log::warning('Unable to create Midtrans renewal transaction because the gateway is unreachable.', [
                'tenant_id' => $tenant->id,
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);
            return back()->withErrors([
                'subscription' => 'Tidak dapat terhubung ke Midtrans. Silakan coba lagi beberapa saat, lalu pastikan server hosting mengizinkan koneksi keluar HTTPS ke app.midtrans.com:443.',
            ]);
        } catch (RequestException $e) {
            $status = $e->response?->status();

            if (in_array($status, [400, 401, 403, 404, 409, 422], true)) {
                $payment->update([
                    'status' => 'failed',
                    'transaction_status' => 'invalid_request',
                    'checked_at' => now(),
                ]);
            }

            report($e);

            return back()->withErrors(['subscription' => 'Gagal membuat transaksi Midtrans untuk perpanjangan.']);
        } catch (\Throwable $e) {
            report($e);
            return back()->withErrors(['subscription' => 'Gagal membuat transaksi Midtrans untuk perpanjangan.']);
        }

        if (! $payment->redirect_url) {
            return back()->withErrors(['subscription' => 'URL pembayaran Midtrans tidak tersedia.']);
        }

        return redirect()->away($payment->redirect_url);
    }

    protected function generateRenewalOrderId(int $tenantId): string
    {
        do {
            $orderId = 'TENANT-RENEW-'.$tenantId.'-'.strtoupper(Str::random(8));
        } while (TenantSubscriptionPayment::where('order_id', $orderId)->exists());

        return $orderId;
    }

    protected function isClosedMidtransStatus(?string $status): bool
    {
        return in_array(Str::lower((string) $status), TenantSubscriptionPayment::CLOSED_TRANSACTION_STATUSES, true);
    }
}
