<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Tenancy\Models\SubscriptionPlan;
use App\Tenancy\Services\DatabaseBackupService;
use App\Tenancy\Services\TenantPlanModuleSynchronizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
