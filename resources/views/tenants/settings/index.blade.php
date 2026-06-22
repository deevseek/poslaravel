<x-app-layout title="Pengaturan Tenant">
    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-gray-900">Pengaturan Tenant</h1>
        <p class="text-gray-600">Atur default paket, status, dan modul yang aktif untuk tenant baru.</p>
    </div>

    <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
        @if (session('success'))
            <div class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ session('error') }}
            </div>
        @endif

        <form action="{{ route('tenant-settings.update') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-gray-700" for="default_plan_id">Paket Default</label>
                    <select id="default_plan_id" name="default_plan_id"
                        class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">Ikuti pilihan paket saat provisioning</option>
                        @foreach ($plans as $plan)
                            <option value="{{ $plan->id }}" @selected(old('default_plan_id', $defaultPlanId) == $plan->id)>
                                {{ $plan->name }} - {{ number_format($plan->price, 0, ',', '.') }}/{{ $plan->billing_cycle }}
                            </option>
                        @endforeach
                    </select>
                    @error('default_plan_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700" for="default_status">Status Default</label>
                    <select id="default_status" name="default_status" required
                        class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="active" @selected(old('default_status', $defaultStatus) === 'active')>Aktif</option>
                        <option value="suspended" @selected(old('default_status', $defaultStatus) === 'suspended')>Ditangguhkan</option>
                    </select>
                    @error('default_status')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <div class="flex items-center justify-between">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Fitur Modul Default</label>
                        <p class="mt-1 text-xs text-gray-500">Pilih modul yang otomatis aktif untuk tenant baru.</p>
                    </div>
                </div>
                <div class="mt-4 grid gap-3 md:grid-cols-2">
                    @foreach ($featureOptions as $feature)
                        @php
                            $featureValue = $feature['value'];
                            $featureLabel = $feature['label'];
                        @endphp
                        <label class="flex items-center gap-3 rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-700">
                            <input type="checkbox" name="default_features[]" value="{{ $featureValue }}"
                                @checked(in_array($featureValue, old('default_features', $selectedFeatures), true))
                                class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                            <span>{{ $featureLabel }}</span>
                        </label>
                    @endforeach
                </div>
                @error('default_features')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
                @error('default_features.*')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700">Rekening Pembayaran Landing Page</label>
                    <p class="mt-1 text-xs text-gray-500">Informasi rekening yang ditampilkan pada metode pembayaran di landing page.</p>
                </div>
                <div class="grid gap-4 md:grid-cols-3">
                    <div>
                        <label class="block text-sm font-medium text-gray-700" for="payment_bank_name">Nama Bank</label>
                        <input id="payment_bank_name" name="payment_bank_name" type="text"
                            value="{{ old('payment_bank_name', $paymentBankName) }}"
                            class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            placeholder="Contoh: BCA">
                        @error('payment_bank_name')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700" for="payment_account_name">Nama Pemilik Rekening</label>
                        <input id="payment_account_name" name="payment_account_name" type="text"
                            value="{{ old('payment_account_name', $paymentAccountName) }}"
                            class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            placeholder="Contoh: PT Maju Jaya">
                        @error('payment_account_name')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700" for="payment_account_number">Nomor Rekening</label>
                        <input id="payment_account_number" name="payment_account_number" type="text"
                            value="{{ old('payment_account_number', $paymentAccountNumber) }}"
                            class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            placeholder="Contoh: 1234567890">
                        @error('payment_account_number')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="space-y-4 border-t border-gray-100 pt-6">
                @php
                    $midtransWebhookPath = route('midtrans.webhook.tenant-subscription', absolute: false);
                    $midtransWebhookUrl = rtrim((string) config('app.url'), '/') . $midtransWebhookPath;
                @endphp
                <div>
                    <label class="block text-sm font-medium text-gray-700">Integrasi Midtrans</label>
                    <p class="mt-1 text-xs text-gray-500">
                        Aktifkan pembayaran otomatis tenant lewat Midtrans.
                        Isi <span class="font-semibold">Payment Notification URL</span> di dashboard Midtrans dengan:
                        <code class="rounded bg-gray-100 px-1 py-0.5">{{ $midtransWebhookUrl }}</code>
                    </p>
                </div>
                <div class="grid gap-4 md:grid-cols-2">
                    <label class="flex items-center gap-2 text-sm text-gray-700">
                        <input type="checkbox" name="midtrans_enabled" value="1" @checked(old('midtrans_enabled', $midtransEnabled)) class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                        Aktifkan Midtrans
                    </label>
                    <label class="flex items-center gap-2 text-sm text-gray-700">
                        <input type="checkbox" name="midtrans_is_production" value="1" @checked(old('midtrans_is_production', $midtransIsProduction)) class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                        Gunakan Production
                    </label>
                </div>
                <div class="grid gap-4 md:grid-cols-3">
                    <div>
                        <label class="block text-sm font-medium text-gray-700" for="midtrans_merchant_id">Merchant ID</label>
                        <input id="midtrans_merchant_id" name="midtrans_merchant_id" type="text" value="{{ old('midtrans_merchant_id', $midtransMerchantId) }}" class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700" for="midtrans_client_key">Client Key</label>
                        <input id="midtrans_client_key" name="midtrans_client_key" type="text" value="{{ old('midtrans_client_key', $midtransClientKey) }}" class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700" for="midtrans_server_key">Server Key</label>
                        <input id="midtrans_server_key" name="midtrans_server_key" type="text" value="{{ old('midtrans_server_key', $midtransServerKey) }}" class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    </div>
                </div>
            </div>

            <div class="rounded-lg border border-purple-100 bg-purple-50 p-5 dark:border-purple-900 dark:bg-purple-950/30">
                <h2 class="text-lg font-semibold text-purple-900 dark:text-purple-100">Pengaturan Referral Global</h2>
                <p class="mt-1 text-sm text-purple-700 dark:text-purple-200">Komisi dihitung recurring dari pembayaran subscription paid/settlement dan dicatat di ledger.</p>
                <div class="mt-4 grid gap-4 md:grid-cols-2">
                    <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-200"><input type="checkbox" name="referral_enabled" value="1" @checked(old('referral_enabled', $referralEnabled))> Aktifkan referral global</label>
                    <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-200"><input type="checkbox" name="allow_recurring_commission" value="1" @checked(old('allow_recurring_commission', $allowRecurringCommission))> Izinkan komisi recurring</label>
                    <div><label class="block text-sm font-medium text-gray-700">Default komisi (%)</label><input name="default_commission_percentage" type="number" step="0.01" value="{{ old('default_commission_percentage', $defaultCommissionPercentage) }}" class="mt-2 w-full rounded-lg border-gray-300"></div>
                    <div><label class="block text-sm font-medium text-gray-700">Minimum withdraw</label><input name="minimum_withdrawal_amount" type="number" value="{{ old('minimum_withdrawal_amount', $minimumWithdrawalAmount) }}" class="mt-2 w-full rounded-lg border-gray-300"></div>
                    <div><label class="block text-sm font-medium text-gray-700">Hold days</label><input name="commission_hold_days" type="number" value="{{ old('commission_hold_days', $commissionHoldDays) }}" class="mt-2 w-full rounded-lg border-gray-300"></div>
                </div>
            </div>


            <div class="space-y-4 border-t border-gray-100 pt-6">
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Integrasi J&T Express Global</h2>
                    <p class="mt-1 text-xs text-gray-500">Pengaturan ini berlaku untuk semua tenant. Jangan isi credential asli di repository; simpan di .env server atau di pengaturan tenant ini.</p>
                </div>
                <label class="flex items-center gap-2 text-sm text-gray-700">
                    <input type="checkbox" name="{{ App\Models\Setting::JNT_ENABLED }}" value="1" @checked(old(App\Models\Setting::JNT_ENABLED, $jntSettings[App\Models\Setting::JNT_ENABLED] ?? '0') == '1') class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                    Aktifkan J&T untuk semua tenant
                </label>

                <div class="rounded-lg border border-gray-200 p-4">
                    <label class="block text-sm font-medium text-gray-700" for="{{ App\Models\Setting::JNT_LOGO_PATH }}">Logo J&T global</label>
                    <input type="file" id="{{ App\Models\Setting::JNT_LOGO_PATH }}" name="{{ App\Models\Setting::JNT_LOGO_PATH }}" accept="image/*" class="mt-2 block w-full text-sm text-gray-700">
                    <p class="mt-1 text-xs text-gray-500">Upload sekali di central; logo ini dipakai pada label J&T semua tenant.</p>
                    @if (!empty($jntSettings[App\Models\Setting::JNT_LOGO_PATH]))
                        <div class="mt-3 flex items-center gap-3">
                            <img src="{{ asset(ltrim($jntSettings[App\Models\Setting::JNT_LOGO_PATH], '/')) }}" alt="Logo J&T global" class="h-12 w-24 rounded border object-contain p-1">
                            <p class="text-xs text-gray-500">{{ $jntSettings[App\Models\Setting::JNT_LOGO_PATH] }}</p>
                        </div>
                    @endif
                    @error(App\Models\Setting::JNT_LOGO_PATH)<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div class="grid gap-4 md:grid-cols-2">
                    @foreach ([App\Models\Setting::JNT_ENV=>'Mode sandbox/production',App\Models\Setting::JNT_ORDER_ENDPOINT=>'Endpoint order',App\Models\Setting::JNT_TARIFF_ENDPOINT=>'Endpoint tariff',App\Models\Setting::JNT_TRACK_ENDPOINT=>'Endpoint tracking',App\Models\Setting::JNT_CANCEL_ENDPOINT=>'Endpoint cancel',App\Models\Setting::JNT_CUS_NAME=>'Customer name / cusName',App\Models\Setting::JNT_ECCOMPANY_ID=>'eccompanyid'] as $key => $label)
                        <div>
                            <label class="block text-sm font-medium text-gray-700">{{ $label }}</label>
                            <input name="{{ $key }}" value="{{ old($key, $jntSettings[$key] ?? ($key === App\Models\Setting::JNT_ENV ? 'sandbox' : '')) }}" class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        </div>
                    @endforeach
                    @foreach ([App\Models\Setting::JNT_USERNAME=>'Username',App\Models\Setting::JNT_API_KEY=>'API key',App\Models\Setting::JNT_ORDER_KEY=>'Order signature key',App\Models\Setting::JNT_TARIFF_KEY=>'Tariff check key',App\Models\Setting::JNT_CANCEL_KEY=>'Cancel signature key',App\Models\Setting::JNT_TRACK_BASIC_USERNAME=>'Tracking basic auth username / e-company ID',App\Models\Setting::JNT_TRACK_BASIC_PASSWORD=>'Tracking basic auth password',App\Models\Setting::JNT_SIGNATURE_KEY=>'Legacy signature key (fallback)'] as $key => $label)
                        <div>
                            <label class="block text-sm font-medium text-gray-700">{{ $label }}</label>
                            <input type="password" name="{{ $key }}" placeholder="Kosongkan jika tidak ingin mengubah" class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="flex items-center justify-end gap-3">
                <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700">Simpan Pengaturan</button>
            </div>
        </form>
    </div>

    <div class="mt-6 rounded-lg border border-emerald-100 bg-emerald-50 p-6 shadow-sm">
        <div class="mb-4">
            <h2 class="text-lg font-semibold text-emerald-900">Sinkronisasi Modul Paket ke Tenant</h2>
            <p class="mt-1 text-sm text-emerald-800">
                Gunakan fitur ini setelah modul pada paket langganan ditambah. Sistem akan menambahkan modul paket yang belum ada
                ke tenant yang memakai paket tersebut tanpa menghapus modul custom yang sudah aktif di tenant.
            </p>
        </div>
        <form action="{{ route('tenant-settings.sync-plan-modules') }}" method="POST" class="grid gap-4 md:grid-cols-[1fr_auto] md:items-end">
            @csrf
            <div>
                <label class="block text-sm font-medium text-emerald-900" for="sync_plan_id">Paket yang Disinkronkan</label>
                <select id="sync_plan_id" name="plan_id"
                    class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Semua paket tenant</option>
                    @foreach ($plans as $plan)
                        <option value="{{ $plan->id }}" @selected(old('plan_id') == $plan->id)>
                            {{ $plan->name }} - {{ $plan->feature_labels ? count($plan->feature_labels) : 0 }} modul
                        </option>
                    @endforeach
                </select>
                @error('plan_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-emerald-700"
                data-confirm="Sinkronkan modul paket ke tenant yang memakai paket terpilih?">
                Sinkronkan Modul
            </button>
        </form>
    </div>

    <div class="mt-6 rounded-lg border border-blue-100 bg-blue-50 p-6 shadow-sm">
        <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            <div>
                <h2 class="text-lg font-semibold text-blue-900">Backup Database Multi Tenant</h2>
                <p class="mt-1 text-sm text-blue-800">
                    Backup ini mencakup database central dan seluruh database tenant/subdomain dalam 1 file ZIP
                    (berisi <code>central.sql</code>, folder <code>tenants/*.sql</code>, dan <code>manifest.json</code>)
                    agar mudah dipindahkan ke perangkat/server lain lalu di-import ulang.
                </p>
            </div>
            <form action="{{ route('tenant-settings.backup') }}" method="POST" class="shrink-0">
                @csrf
                <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700">
                    Download Backup Lengkap
                </button>
            </form>
        </div>
    </div>


    <div class="mt-6 rounded-lg border border-amber-100 bg-amber-50 p-6 shadow-sm">
        <div class="mb-4">
            <h2 class="text-lg font-semibold text-amber-900">Import Backup Database Multi Tenant</h2>
            <p class="mt-1 text-sm text-amber-800">
                Upload file backup ZIP yang berisi <code>central.sql</code>, <code>tenants/*.sql</code>, dan <code>manifest.json</code>.
                Proses ini akan menimpa data database central dan tenant sesuai isi backup.
            </p>
        </div>
        <form action="{{ route('tenant-settings.import') }}" method="POST" enctype="multipart/form-data" class="grid gap-4 md:grid-cols-[1fr_auto] md:items-end">
            @csrf
            <div>
                <label class="block text-sm font-medium text-amber-900" for="backup_file">File Backup (.zip)</label>
                <input id="backup_file" name="backup_file" type="file" accept=".zip"
                    class="mt-2 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-amber-500 focus:ring-amber-500" required>
                @error('backup_file')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" class="rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-amber-700">
                Import Backup
            </button>
        </form>
    </div>

</x-app-layout>

