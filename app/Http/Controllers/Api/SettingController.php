<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\SubscriptionFeatureService;
use App\Support\SubscriptionStatus;
use App\Tenancy\Support\TenantManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class SettingController extends Controller
{
    public function __construct(private TenantManager $tenantManager)
    {
    }

    public function appConfig(SubscriptionFeatureService $subscriptionFeatureService): JsonResponse
    {
        $tenant = $this->tenantManager->current();

        return response()->json([
            'tenant_name' => $tenant?->name ?? Setting::getValue(Setting::STORE_NAME),
            'logo' => Setting::getValue(Setting::STORE_LOGO_PATH),
            'theme_color' => Setting::getValue('theme_color', '#2563EB'),
            'modules' => $subscriptionFeatureService->currentFeatures() ?? [],
            'subscription' => $tenant ? SubscriptionStatus::array($tenant) : null,
        ]);
    }

    /**
     * @var array<int, string>
     */
    private array $settingKeys = [
        Setting::STORE_NAME,
        Setting::STORE_ADDRESS,
        Setting::STORE_PHONE,
        Setting::STORE_BANK_ACCOUNT_NUMBER,
        Setting::STORE_NPWP_NUMBER,
        Setting::STORE_HOURS,
        Setting::TRANSACTION_PREFIX,
        Setting::TRANSACTION_PADDING,
        Setting::STORE_LOGO_PATH,
        Setting::STORE_LATITUDE,
        Setting::STORE_LONGITUDE,
        Setting::GOOGLE_REVIEW_URL,
    ];

    public function index(): JsonResponse
    {
        $settings = Setting::query()
            ->whereIn('key', $this->settingKeys)
            ->get()
            ->keyBy('key');

        return response()->json([
            'data' => [
                Setting::STORE_NAME => $settings->get(Setting::STORE_NAME)?->value,
                Setting::STORE_ADDRESS => $settings->get(Setting::STORE_ADDRESS)?->value,
                Setting::STORE_PHONE => $settings->get(Setting::STORE_PHONE)?->value,
                Setting::STORE_BANK_ACCOUNT_NUMBER => $settings->get(Setting::STORE_BANK_ACCOUNT_NUMBER)?->value,
                'store_bank_account_numbers' => Setting::parseBankAccountNumbers($settings->get(Setting::STORE_BANK_ACCOUNT_NUMBER)?->value),
                Setting::STORE_NPWP_NUMBER => $settings->get(Setting::STORE_NPWP_NUMBER)?->value,
                Setting::STORE_HOURS => $settings->get(Setting::STORE_HOURS)?->value,
                Setting::TRANSACTION_PREFIX => $settings->get(Setting::TRANSACTION_PREFIX)?->value,
                Setting::TRANSACTION_PADDING => $settings->get(Setting::TRANSACTION_PADDING)?->value,
                Setting::STORE_LOGO_PATH => $settings->get(Setting::STORE_LOGO_PATH)?->value,
                Setting::STORE_LATITUDE => $settings->get(Setting::STORE_LATITUDE)?->value,
                Setting::STORE_LONGITUDE => $settings->get(Setting::STORE_LONGITUDE)?->value,
                Setting::GOOGLE_REVIEW_URL => $settings->get(Setting::GOOGLE_REVIEW_URL)?->value,
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $current = Setting::query()->whereIn('key', $this->settingKeys)->pluck('value', 'key');

        $logoPath = $current[Setting::STORE_LOGO_PATH] ?? null;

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
            Setting::TRANSACTION_PREFIX => $request->input(Setting::TRANSACTION_PREFIX, $current[Setting::TRANSACTION_PREFIX] ?? ''),
            Setting::TRANSACTION_PADDING => $request->input(Setting::TRANSACTION_PADDING, $current[Setting::TRANSACTION_PADDING] ?? 4),
            Setting::STORE_LOGO_PATH => $logoPath,
            Setting::STORE_LATITUDE => $request->input(Setting::STORE_LATITUDE, $current[Setting::STORE_LATITUDE] ?? null),
            Setting::STORE_LONGITUDE => $request->input(Setting::STORE_LONGITUDE, $current[Setting::STORE_LONGITUDE] ?? null),
            Setting::GOOGLE_REVIEW_URL => $request->input(Setting::GOOGLE_REVIEW_URL, $current[Setting::GOOGLE_REVIEW_URL] ?? null),
        ];

        $validated = validator($payload, [
            Setting::STORE_NAME => ['required', 'string', 'max:255'],
            Setting::STORE_ADDRESS => ['required', 'string'],
            Setting::STORE_PHONE => ['required', 'string', 'max:255'],
            Setting::STORE_BANK_ACCOUNT_NUMBER => ['nullable', 'string', 'max:2000'],
            Setting::STORE_NPWP_NUMBER => ['nullable', 'string', 'max:255'],
            Setting::STORE_HOURS => ['required', 'string', 'max:255'],
            Setting::TRANSACTION_PREFIX => ['required', 'string', 'max:10'],
            Setting::TRANSACTION_PADDING => ['required', 'integer', 'min:1', 'max:10'],
            Setting::STORE_LOGO_PATH => ['nullable', 'string', 'max:255'],
            Setting::STORE_LATITUDE => ['nullable', 'numeric', 'between:-90,90'],
            Setting::STORE_LONGITUDE => ['nullable', 'numeric', 'between:-180,180'],
            Setting::GOOGLE_REVIEW_URL => ['nullable', 'url', 'max:255'],
        ])->validate();

        foreach ($validated as $key => $value) {
            Setting::setValue($key, $value);
        }

        return response()->json([
            'message' => 'Pengaturan berhasil diperbarui.',
            'data' => $validated,
        ], 201);
    }

    public function show(Setting $setting): JsonResponse
    {
        return response()->json([
            'data' => $setting,
        ]);
    }

    public function update(Request $request, Setting $setting): JsonResponse
    {
        $rules = [
            'key' => ['sometimes', 'string', Rule::unique('settings', 'key')->ignore($setting->id)],
            'value' => ['sometimes', 'nullable', 'string'],
        ];

        if ($setting->key === Setting::STORE_LOGO_PATH && $request->hasFile('value_file')) {
            $request->validate([
                'value_file' => ['image', 'max:2048'],
            ]);

            $path = $request->file('value_file')->store('store-logos', 'public');
            $request->merge(['value' => Storage::url($path)]);
        }

        $validated = $request->validate($rules);

        $setting->fill($validated);
        $setting->save();

        return response()->json([
            'message' => 'Setting berhasil diperbarui.',
            'data' => $setting,
        ]);
    }

    public function destroy(Setting $setting): JsonResponse
    {
        $setting->delete();

        return response()->json([
            'message' => 'Deleted.',
        ]);
    }
}
