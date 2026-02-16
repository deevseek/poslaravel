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

        <form action="{{ route('tenant-settings.update') }}" method="POST" class="space-y-6">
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
                <div>
                    <label class="block text-sm font-medium text-gray-700">Integrasi Midtrans</label>
                    <p class="mt-1 text-xs text-gray-500">Aktifkan pembayaran otomatis tenant lewat Midtrans.</p>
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

                <div class="rounded-lg border border-blue-100 bg-blue-50 p-4">
                    <h4 class="text-sm font-semibold text-blue-900">Cara pengaturan dari sisi Midtrans</h4>
                    <ol class="mt-2 list-decimal space-y-1 pl-5 text-xs text-blue-900/90">
                        <li>Login ke <span class="font-semibold">Midtrans Dashboard</span> sesuai environment (Sandbox/Production).</li>
                        <li>Masuk ke menu <span class="font-semibold">Settings → Access Keys</span>, lalu salin Merchant ID, Client Key, dan Server Key ke form ini.</li>
                        <li>Masuk ke menu <span class="font-semibold">Settings → Configuration → Payment Notification URL</span> dan isi URL berikut:</li>
                    </ol>
                    <div class="mt-2 rounded border border-blue-200 bg-white px-3 py-2">
                        <code class="text-xs text-blue-800">{{ $midtransWebhookUrl }}</code>
                    </div>
                    <ul class="mt-3 list-disc space-y-1 pl-5 text-xs text-blue-900/90">
                        <li>Centang <span class="font-semibold">Aktifkan Midtrans</span> di atas, lalu simpan pengaturan.</li>
                        <li>Pastikan scheduler Laravel aktif agar command <code>tenant-registrations:sync-midtrans</code> berjalan tiap 5 menit sebagai fallback jika webhook terlambat.</li>
                        <li>Gunakan mode Sandbox dulu untuk uji coba transaksi, lalu pindah ke Production saat go-live.</li>
                    </ul>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3">
                <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700">Simpan Pengaturan</button>
            </div>
        </form>
    </div>
</x-app-layout>
