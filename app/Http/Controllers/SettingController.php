<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\DocumentTemplate;
use App\Tenancy\Models\TenantSubscriptionPayment;
use App\Tenancy\Services\MidtransPaymentService;
use App\Tenancy\Support\TenantManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(Request $request, TenantManager $tenantManager): View
    {
        $keys = [
            Setting::STORE_NAME,
            Setting::STORE_ADDRESS,
            Setting::STORE_PHONE,
            Setting::STORE_HOURS,
            Setting::TRANSACTION_PREFIX,
            Setting::TRANSACTION_PADDING,
            Setting::STORE_LOGO_PATH,
            Setting::STORE_LATITUDE,
            Setting::STORE_LONGITUDE,
            Setting::GOOGLE_REVIEW_URL,
            Setting::POS_DEFAULT_PPN_RATE,
            Setting::POS_INVOICE_TEMPLATE_HTML,
            Setting::SERVICE_INVOICE_TEMPLATE_HTML,
            Setting::SERVICE_RECEIPT_TEMPLATE_HTML,
        ];

        $settings = Setting::whereIn('key', $keys)->pluck('value', 'key');
        $settings[Setting::POS_INVOICE_TEMPLATE_HTML] = $settings[Setting::POS_INVOICE_TEMPLATE_HTML] ?? DocumentTemplate::defaultPosInvoiceTemplate();
        $settings[Setting::SERVICE_INVOICE_TEMPLATE_HTML] = $settings[Setting::SERVICE_INVOICE_TEMPLATE_HTML] ?? DocumentTemplate::defaultServiceInvoiceTemplate();
        $settings[Setting::SERVICE_RECEIPT_TEMPLATE_HTML] = $settings[Setting::SERVICE_RECEIPT_TEMPLATE_HTML] ?? DocumentTemplate::defaultServiceReceiptTemplate();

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
                        ->orWhereNotIn('transaction_status', ['expire', 'expired', 'cancel', 'deny', 'failure']);
                })
                ->whereNotNull('redirect_url')
                ->latest()
                ->first()
            : null;

        return view('settings.index', compact('settings', 'tenant', 'subscription', 'latestPayment', 'pendingRenewalPayment'));
    }

    public function update(Request $request): RedirectResponse
    {
        $current = Setting::whereIn('key', [
            Setting::STORE_NAME,
            Setting::STORE_ADDRESS,
            Setting::STORE_PHONE,
            Setting::STORE_HOURS,
            Setting::TRANSACTION_PREFIX,
            Setting::TRANSACTION_PADDING,
            Setting::STORE_LOGO_PATH,
            Setting::STORE_LATITUDE,
            Setting::STORE_LONGITUDE,
            Setting::GOOGLE_REVIEW_URL,
            Setting::POS_DEFAULT_PPN_RATE,
            Setting::POS_INVOICE_TEMPLATE_HTML,
            Setting::SERVICE_INVOICE_TEMPLATE_HTML,
            Setting::SERVICE_RECEIPT_TEMPLATE_HTML,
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
            Setting::STORE_HOURS => $request->input(Setting::STORE_HOURS, $current[Setting::STORE_HOURS] ?? ''),
            Setting::TRANSACTION_PREFIX => $request->input(Setting::TRANSACTION_PREFIX, $current[Setting::TRANSACTION_PREFIX] ?? ''),
            Setting::TRANSACTION_PADDING => $request->input(Setting::TRANSACTION_PADDING, $current[Setting::TRANSACTION_PADDING] ?? 4),
            Setting::STORE_LOGO_PATH => $logoPath,
            Setting::STORE_LATITUDE => $request->input(Setting::STORE_LATITUDE, $current[Setting::STORE_LATITUDE] ?? null),
            Setting::STORE_LONGITUDE => $request->input(Setting::STORE_LONGITUDE, $current[Setting::STORE_LONGITUDE] ?? null),
            Setting::GOOGLE_REVIEW_URL => $request->input(Setting::GOOGLE_REVIEW_URL, $current[Setting::GOOGLE_REVIEW_URL] ?? null),
            Setting::POS_DEFAULT_PPN_RATE => $request->input(Setting::POS_DEFAULT_PPN_RATE, $current[Setting::POS_DEFAULT_PPN_RATE] ?? 0),
            Setting::POS_INVOICE_TEMPLATE_HTML => $request->input(
                Setting::POS_INVOICE_TEMPLATE_HTML,
                $current[Setting::POS_INVOICE_TEMPLATE_HTML] ?? ''
            ),
            Setting::SERVICE_INVOICE_TEMPLATE_HTML => $request->input(
                Setting::SERVICE_INVOICE_TEMPLATE_HTML,
                $current[Setting::SERVICE_INVOICE_TEMPLATE_HTML] ?? ''
            ),
            Setting::SERVICE_RECEIPT_TEMPLATE_HTML => $request->input(
                Setting::SERVICE_RECEIPT_TEMPLATE_HTML,
                $current[Setting::SERVICE_RECEIPT_TEMPLATE_HTML] ?? ''
            ),
        ];

        $validated = validator($payload, [
            Setting::STORE_NAME => ['required', 'string', 'max:255'],
            Setting::STORE_ADDRESS => ['required', 'string'],
            Setting::STORE_PHONE => ['required', 'string', 'max:255'],
            Setting::STORE_HOURS => ['required', 'string', 'max:255'],
            Setting::TRANSACTION_PREFIX => ['required', 'string', 'max:10'],
            Setting::TRANSACTION_PADDING => ['required', 'integer', 'min:1', 'max:10'],
            Setting::STORE_LOGO_PATH => ['nullable', 'string', 'max:255'],
            Setting::STORE_LATITUDE => ['nullable', 'numeric', 'between:-90,90'],
            Setting::STORE_LONGITUDE => ['nullable', 'numeric', 'between:-180,180'],
            Setting::GOOGLE_REVIEW_URL => ['nullable', 'url', 'max:255'],
            Setting::POS_DEFAULT_PPN_RATE => ['required', 'numeric', 'min:0', 'max:100'],
            Setting::POS_INVOICE_TEMPLATE_HTML => ['nullable', 'string'],
            Setting::SERVICE_INVOICE_TEMPLATE_HTML => ['nullable', 'string'],
            Setting::SERVICE_RECEIPT_TEMPLATE_HTML => ['nullable', 'string'],
        ])->validate();

        foreach ($validated as $key => $value) {
            if ($this->shouldUseLegacyDesign($key, $value)) {
                Setting::query()->where('key', $key)->delete();

                continue;
            }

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
            ->whereNotNull('redirect_url')
            ->latest()
            ->first();

        if ($pendingPayment) {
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
                } catch (\Throwable $e) {
                    report($e);
                }
            }

            if (! $this->isClosedMidtransStatus($currentStatus)) {
                return redirect()->away($pendingPayment->redirect_url);
            }
        }

        if (! $midtrans->isEnabled()) {
            return back()->withErrors(['subscription' => 'Pembayaran Midtrans belum tersedia.']);
        }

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
        } catch (\Throwable $e) {
            report($e);
            $payment->delete();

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
        return in_array(Str::lower((string) $status), ['expire', 'expired', 'cancel', 'deny', 'failure'], true);
    }

    protected function shouldUseLegacyDesign(string $key, mixed $value): bool
    {
        if (! in_array($key, [
            Setting::POS_INVOICE_TEMPLATE_HTML,
            Setting::SERVICE_INVOICE_TEMPLATE_HTML,
            Setting::SERVICE_RECEIPT_TEMPLATE_HTML,
        ], true)) {
            return false;
        }

        $normalized = trim((string) $value);
        if ($normalized === '') {
            return true;
        }

        $defaultTemplates = [
            Setting::POS_INVOICE_TEMPLATE_HTML => DocumentTemplate::defaultPosInvoiceTemplate(),
            Setting::SERVICE_INVOICE_TEMPLATE_HTML => DocumentTemplate::defaultServiceInvoiceTemplate(),
            Setting::SERVICE_RECEIPT_TEMPLATE_HTML => DocumentTemplate::defaultServiceReceiptTemplate(),
        ];

        return $normalized === trim($defaultTemplates[$key] ?? '');
    }
}
