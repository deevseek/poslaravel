<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Tenancy\Models\SubscriptionPlan;
use App\Tenancy\Services\DatabaseBackupService;
use App\Tenancy\Services\TenantPlanModuleSynchronizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class TenantSettingController extends Controller
{
    public function index(): View
    {
        $plans = SubscriptionPlan::orderBy('price')->get();
        $featureOptions = config('modules.subscription_features', []);
        $featureValues = collect($featureOptions)->pluck('value')->all();
        $settings = Setting::whereIn('key', [
            Setting::TENANT_DEFAULT_PLAN_ID,
            Setting::TENANT_DEFAULT_STATUS,
            Setting::TENANT_DEFAULT_FEATURES,
            Setting::TENANT_PAYMENT_BANK_NAME,
            Setting::TENANT_PAYMENT_ACCOUNT_NAME,
            Setting::TENANT_PAYMENT_ACCOUNT_NUMBER,
            Setting::MIDTRANS_ENABLED,
            Setting::MIDTRANS_IS_PRODUCTION,
            Setting::MIDTRANS_MERCHANT_ID,
            Setting::MIDTRANS_SERVER_KEY,
            Setting::MIDTRANS_CLIENT_KEY,
            Setting::TENANT_REFERRAL_ENABLED,
            Setting::TENANT_REFERRAL_DEFAULT_COMMISSION_PERCENTAGE,
            Setting::TENANT_REFERRAL_MINIMUM_WITHDRAWAL_AMOUNT,
            Setting::TENANT_REFERRAL_COMMISSION_HOLD_DAYS,
            Setting::TENANT_REFERRAL_ALLOW_RECURRING_COMMISSION,
            Setting::JNT_ENABLED,
            Setting::JNT_LOGO_PATH,
            Setting::JNT_ENV,
            Setting::JNT_ORDER_ENDPOINT,
            Setting::JNT_TARIFF_ENDPOINT,
            Setting::JNT_TRACK_ENDPOINT,
            Setting::JNT_CANCEL_ENDPOINT,
            Setting::JNT_USERNAME,
            Setting::JNT_API_KEY,
            Setting::JNT_ORDER_KEY,
            Setting::JNT_TARIFF_KEY,
            Setting::JNT_CANCEL_KEY,
            Setting::JNT_SIGNATURE_KEY,
            Setting::JNT_CUS_NAME,
            Setting::JNT_ECCOMPANY_ID,
            Setting::JNT_TRACK_BASIC_USERNAME,
            Setting::JNT_TRACK_BASIC_PASSWORD,
        ])->pluck('value', 'key');

        $selectedFeatures = [];
        if (! empty($settings[Setting::TENANT_DEFAULT_FEATURES])) {
            $decoded = json_decode($settings[Setting::TENANT_DEFAULT_FEATURES], true);
            $selectedFeatures = is_array($decoded) ? $decoded : [];
        }

        if ($selectedFeatures === []) {
            $selectedFeatures = $featureValues;
        }

        $defaultPlanId = $settings[Setting::TENANT_DEFAULT_PLAN_ID] ?? '';
        $defaultStatus = $settings[Setting::TENANT_DEFAULT_STATUS] ?? 'active';
        $paymentBankName = $settings[Setting::TENANT_PAYMENT_BANK_NAME] ?? '';
        $paymentAccountName = $settings[Setting::TENANT_PAYMENT_ACCOUNT_NAME] ?? '';
        $paymentAccountNumber = $settings[Setting::TENANT_PAYMENT_ACCOUNT_NUMBER] ?? '';
        $midtransEnabled = filter_var($settings[Setting::MIDTRANS_ENABLED] ?? false, FILTER_VALIDATE_BOOL);
        $midtransIsProduction = filter_var($settings[Setting::MIDTRANS_IS_PRODUCTION] ?? false, FILTER_VALIDATE_BOOL);
        $midtransMerchantId = $settings[Setting::MIDTRANS_MERCHANT_ID] ?? '';
        $midtransServerKey = $settings[Setting::MIDTRANS_SERVER_KEY] ?? '';
        $midtransClientKey = $settings[Setting::MIDTRANS_CLIENT_KEY] ?? '';
        $referralEnabled = filter_var($settings[Setting::TENANT_REFERRAL_ENABLED] ?? false, FILTER_VALIDATE_BOOL);
        $defaultCommissionPercentage = $settings[Setting::TENANT_REFERRAL_DEFAULT_COMMISSION_PERCENTAGE] ?? '10';
        $minimumWithdrawalAmount = $settings[Setting::TENANT_REFERRAL_MINIMUM_WITHDRAWAL_AMOUNT] ?? '50000';
        $commissionHoldDays = $settings[Setting::TENANT_REFERRAL_COMMISSION_HOLD_DAYS] ?? '7';
        $allowRecurringCommission = filter_var($settings[Setting::TENANT_REFERRAL_ALLOW_RECURRING_COMMISSION] ?? true, FILTER_VALIDATE_BOOL);

        $jntSettings = $settings->only([
            Setting::JNT_ENABLED,
            Setting::JNT_LOGO_PATH,
            Setting::JNT_ENV,
            Setting::JNT_ORDER_ENDPOINT,
            Setting::JNT_TARIFF_ENDPOINT,
            Setting::JNT_TRACK_ENDPOINT,
            Setting::JNT_CANCEL_ENDPOINT,
            Setting::JNT_USERNAME,
            Setting::JNT_API_KEY,
            Setting::JNT_ORDER_KEY,
            Setting::JNT_TARIFF_KEY,
            Setting::JNT_CANCEL_KEY,
            Setting::JNT_SIGNATURE_KEY,
            Setting::JNT_CUS_NAME,
            Setting::JNT_ECCOMPANY_ID,
            Setting::JNT_TRACK_BASIC_USERNAME,
            Setting::JNT_TRACK_BASIC_PASSWORD,
        ]);

        return view('tenants.settings.index', compact(
            'plans',
            'featureOptions',
            'selectedFeatures',
            'defaultPlanId',
            'defaultStatus',
            'paymentBankName',
            'paymentAccountName',
            'paymentAccountNumber',
            'midtransEnabled',
            'midtransIsProduction',
            'midtransMerchantId',
            'midtransServerKey',
            'midtransClientKey',
            'referralEnabled',
            'defaultCommissionPercentage',
            'minimumWithdrawalAmount',
            'commissionHoldDays',
            'allowRecurringCommission',
            'jntSettings',
        ));
    }

    public function update(Request $request): RedirectResponse
    {
        $featureOptions = config('modules.subscription_features', []);
        $featureValues = collect($featureOptions)->pluck('value')->all();

        $validated = $request->validate([
            'default_plan_id' => ['nullable', 'exists:subscription_plans,id'],
            'default_status' => ['required', 'in:active,suspended'],
            'default_features' => ['required', 'array', 'min:1'],
            'default_features.*' => ['string', 'in:'.implode(',', $featureValues)],
            'payment_bank_name' => ['nullable', 'string', 'max:255'],
            'payment_account_name' => ['nullable', 'string', 'max:255'],
            'payment_account_number' => ['nullable', 'string', 'max:100'],
            'midtrans_enabled' => ['nullable', 'boolean'],
            'midtrans_is_production' => ['nullable', 'boolean'],
            'midtrans_merchant_id' => ['nullable', 'string', 'max:255'],
            'midtrans_server_key' => ['nullable', 'string', 'max:255'],
            'midtrans_client_key' => ['nullable', 'string', 'max:255'],
            'referral_enabled' => ['nullable', 'boolean'],
            'default_commission_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'minimum_withdrawal_amount' => ['required', 'numeric', 'min:0'],
            'commission_hold_days' => ['required', 'integer', 'min:0', 'max:365'],
            'allow_recurring_commission' => ['nullable', 'boolean'],
            Setting::JNT_ENABLED => ['nullable', 'boolean'],
            Setting::JNT_ENV => ['nullable', 'string', 'max:5000'],
            Setting::JNT_ORDER_ENDPOINT => ['nullable', 'string', 'max:5000'],
            Setting::JNT_TARIFF_ENDPOINT => ['nullable', 'string', 'max:5000'],
            Setting::JNT_TRACK_ENDPOINT => ['nullable', 'string', 'max:5000'],
            Setting::JNT_CANCEL_ENDPOINT => ['nullable', 'string', 'max:5000'],
            Setting::JNT_USERNAME => ['nullable', 'string', 'max:5000'],
            Setting::JNT_API_KEY => ['nullable', 'string', 'max:5000'],
            Setting::JNT_ORDER_KEY => ['nullable', 'string', 'max:5000'],
            Setting::JNT_TARIFF_KEY => ['nullable', 'string', 'max:5000'],
            Setting::JNT_CANCEL_KEY => ['nullable', 'string', 'max:5000'],
            Setting::JNT_SIGNATURE_KEY => ['nullable', 'string', 'max:5000'],
            Setting::JNT_CUS_NAME => ['nullable', 'string', 'max:5000'],
            Setting::JNT_ECCOMPANY_ID => ['nullable', 'string', 'max:5000'],
            Setting::JNT_TRACK_BASIC_USERNAME => ['nullable', 'string', 'max:5000'],
            Setting::JNT_TRACK_BASIC_PASSWORD => ['nullable', 'string', 'max:5000'],
            Setting::JNT_LOGO_PATH => ['nullable', 'image', 'max:2048'],
        ]);

        Setting::setValue(Setting::TENANT_DEFAULT_PLAN_ID, $validated['default_plan_id'] ?? '');
        Setting::setValue(Setting::TENANT_DEFAULT_STATUS, $validated['default_status']);
        Setting::setValue(Setting::TENANT_DEFAULT_FEATURES, json_encode($validated['default_features']));
        Setting::setValue(Setting::TENANT_PAYMENT_BANK_NAME, $validated['payment_bank_name'] ?? '');
        Setting::setValue(Setting::TENANT_PAYMENT_ACCOUNT_NAME, $validated['payment_account_name'] ?? '');
        Setting::setValue(Setting::TENANT_PAYMENT_ACCOUNT_NUMBER, $validated['payment_account_number'] ?? '');
        Setting::setValue(Setting::MIDTRANS_ENABLED, (string) ($request->boolean('midtrans_enabled') ? '1' : '0'));
        Setting::setValue(Setting::MIDTRANS_IS_PRODUCTION, (string) ($request->boolean('midtrans_is_production') ? '1' : '0'));
        Setting::setValue(Setting::MIDTRANS_MERCHANT_ID, $validated['midtrans_merchant_id'] ?? '');
        Setting::setValue(Setting::MIDTRANS_SERVER_KEY, $validated['midtrans_server_key'] ?? '');
        Setting::setValue(Setting::MIDTRANS_CLIENT_KEY, $validated['midtrans_client_key'] ?? '');
        Setting::setValue(Setting::TENANT_REFERRAL_ENABLED, (string) ($request->boolean('referral_enabled') ? '1' : '0'));
        Setting::setValue(Setting::TENANT_REFERRAL_DEFAULT_COMMISSION_PERCENTAGE, $validated['default_commission_percentage']);
        Setting::setValue(Setting::TENANT_REFERRAL_MINIMUM_WITHDRAWAL_AMOUNT, $validated['minimum_withdrawal_amount']);
        Setting::setValue(Setting::TENANT_REFERRAL_COMMISSION_HOLD_DAYS, $validated['commission_hold_days']);
        Setting::setValue(Setting::TENANT_REFERRAL_ALLOW_RECURRING_COMMISSION, (string) ($request->boolean('allow_recurring_commission') ? '1' : '0'));


        $currentJntSettings = Setting::whereIn('key', [
            Setting::JNT_USERNAME,
            Setting::JNT_API_KEY,
            Setting::JNT_ORDER_KEY,
            Setting::JNT_TARIFF_KEY,
            Setting::JNT_CANCEL_KEY,
            Setting::JNT_SIGNATURE_KEY,
            Setting::JNT_TRACK_BASIC_USERNAME,
            Setting::JNT_TRACK_BASIC_PASSWORD,
            Setting::JNT_LOGO_PATH,
        ])->pluck('value', 'key');

        $jntLogoPath = $currentJntSettings[Setting::JNT_LOGO_PATH] ?? '';
        if ($request->hasFile(Setting::JNT_LOGO_PATH)) {
            $path = $request->file(Setting::JNT_LOGO_PATH)->store('jnt-logos', 'public');
            $jntLogoPath = Storage::url($path);
        }

        $jntPayload = [
            Setting::JNT_ENABLED => $request->boolean(Setting::JNT_ENABLED) ? '1' : '0',
            Setting::JNT_LOGO_PATH => $jntLogoPath,
            Setting::JNT_ENV => $validated[Setting::JNT_ENV] ?? 'sandbox',
            Setting::JNT_ORDER_ENDPOINT => $validated[Setting::JNT_ORDER_ENDPOINT] ?? '',
            Setting::JNT_TARIFF_ENDPOINT => $validated[Setting::JNT_TARIFF_ENDPOINT] ?? '',
            Setting::JNT_TRACK_ENDPOINT => $validated[Setting::JNT_TRACK_ENDPOINT] ?? '',
            Setting::JNT_CANCEL_ENDPOINT => $validated[Setting::JNT_CANCEL_ENDPOINT] ?? '',
            Setting::JNT_USERNAME => $request->filled(Setting::JNT_USERNAME) ? $validated[Setting::JNT_USERNAME] : ($currentJntSettings[Setting::JNT_USERNAME] ?? ''),
            Setting::JNT_API_KEY => $request->filled(Setting::JNT_API_KEY) ? $validated[Setting::JNT_API_KEY] : ($currentJntSettings[Setting::JNT_API_KEY] ?? ''),
            Setting::JNT_ORDER_KEY => $request->filled(Setting::JNT_ORDER_KEY) ? $validated[Setting::JNT_ORDER_KEY] : ($currentJntSettings[Setting::JNT_ORDER_KEY] ?? ''),
            Setting::JNT_TARIFF_KEY => $request->filled(Setting::JNT_TARIFF_KEY) ? $validated[Setting::JNT_TARIFF_KEY] : ($currentJntSettings[Setting::JNT_TARIFF_KEY] ?? ''),
            Setting::JNT_CANCEL_KEY => $request->filled(Setting::JNT_CANCEL_KEY) ? $validated[Setting::JNT_CANCEL_KEY] : ($currentJntSettings[Setting::JNT_CANCEL_KEY] ?? ''),
            Setting::JNT_SIGNATURE_KEY => $request->filled(Setting::JNT_SIGNATURE_KEY) ? $validated[Setting::JNT_SIGNATURE_KEY] : ($currentJntSettings[Setting::JNT_SIGNATURE_KEY] ?? ''),
            Setting::JNT_CUS_NAME => $validated[Setting::JNT_CUS_NAME] ?? '',
            Setting::JNT_ECCOMPANY_ID => $validated[Setting::JNT_ECCOMPANY_ID] ?? '',
            Setting::JNT_TRACK_BASIC_USERNAME => $request->filled(Setting::JNT_TRACK_BASIC_USERNAME) ? $validated[Setting::JNT_TRACK_BASIC_USERNAME] : ($currentJntSettings[Setting::JNT_TRACK_BASIC_USERNAME] ?? ''),
            Setting::JNT_TRACK_BASIC_PASSWORD => $request->filled(Setting::JNT_TRACK_BASIC_PASSWORD) ? $validated[Setting::JNT_TRACK_BASIC_PASSWORD] : ($currentJntSettings[Setting::JNT_TRACK_BASIC_PASSWORD] ?? ''),
        ];

        foreach ($jntPayload as $key => $value) {
            Setting::setValue($key, $value);
        }

        return back()->with('success', 'Pengaturan tenant berhasil diperbarui.');
    }

    public function syncPlanModules(Request $request, TenantPlanModuleSynchronizer $synchronizer): RedirectResponse
    {
        $validated = $request->validate([
            'plan_id' => ['nullable', 'exists:subscription_plans,id'],
        ]);

        $plan = null;
        if (! empty($validated['plan_id'])) {
            $plan = SubscriptionPlan::findOrFail($validated['plan_id']);
        }

        $summary = $synchronizer->sync($plan);
        $scope = $plan ? " untuk paket {$plan->name}" : ' untuk semua paket';

        return back()->with(
            'success',
            sprintf(
                'Sinkronisasi modul%s selesai. %d paket diproses, %d tenant diperiksa, %d tenant diperbarui, dan %d modul ditambahkan.',
                $scope,
                $summary['plans_processed'],
                $summary['tenants_checked'],
                $summary['tenants_updated'],
                $summary['modules_added'],
            )
        );
    }

    public function import(Request $request, DatabaseBackupService $databaseBackupService): RedirectResponse
    {
        $validated = $request->validate([
            'backup_file' => ['required', 'file', 'mimes:zip', 'max:512000'],
        ]);

        try {
            $result = $databaseBackupService->importFullBackup($validated['backup_file']);

            return back()->with(
                'success',
                sprintf(
                    'Import backup berhasil. Database central [%s] dan %d database tenant telah dipulihkan.',
                    $result['central_database'],
                    $result['tenant_count']
                )
            );
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', 'Gagal import backup database: '.$exception->getMessage());
        }
    }

    public function backup(DatabaseBackupService $databaseBackupService): BinaryFileResponse|RedirectResponse
    {
        try {
            $backup = $databaseBackupService->createFullBackup();

            return response()->download($backup['path'], $backup['filename'])->deleteFileAfterSend(true);
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', 'Gagal membuat backup database: '.$exception->getMessage());
        }
    }
}
