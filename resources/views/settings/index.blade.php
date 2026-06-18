<x-app-layout title="Pengaturan">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Pengaturan</h1>
            <p class="text-gray-600">Sesuaikan identitas toko.</p>
        </div>
    </div>


    @if (isset($tenant) && $tenant)
        @php
            $isExpired = $subscription?->end_date ? $subscription->end_date->isPast() : true;
        @endphp
        <div class="mt-6 rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Status Langganan</h2>
                    <p class="mt-1 text-sm text-gray-600">Pantau masa berlaku langganan subdomain Anda.</p>
                    <div class="mt-4 space-y-1 text-sm text-gray-700">
                        <p><span class="font-medium">Paket:</span> {{ $subscription?->plan?->name ?? $tenant->plan?->name ?? '-' }}</p>
                        <p><span class="font-medium">Status:</span>
                            @if ($isExpired)
                                <span class="font-semibold text-red-600">Kadaluarsa</span>
                            @else
                                <span class="font-semibold text-emerald-600">Aktif</span>
                            @endif
                        </p>
                        <p><span class="font-medium">Berakhir:</span> {{ $subscription?->end_date?->translatedFormat('d F Y H:i') ?? '-' }}</p>
                        @if ($latestPayment)
                            <p><span class="font-medium">Pembayaran terakhir:</span> {{ strtoupper($latestPayment->status) }} ({{ $latestPayment->created_at?->format('d M Y H:i') }})</p>
                        @endif
                    </div>
                </div>

                @if ($isExpired)
                    <div class="sm:ml-6">
                        @if ($pendingRenewalPayment)
                            <form action="{{ route('settings.subscription.renew') }}" method="POST">
                                @csrf
                                <button type="submit" class="inline-flex rounded-lg bg-amber-500 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-amber-600">
                                    Lanjutkan Pembayaran Perpanjangan
                                </button>
                            </form>
                            <p class="mt-2 text-xs text-gray-500">
                                Sistem akan memeriksa status transaksi sebelum membuka halaman pembayaran.
                            </p>
                        @else
                            <form action="{{ route('settings.subscription.renew') }}" method="POST">
                                @csrf
                                <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-emerald-700">
                                    Perpanjang Langganan (Midtrans)
                                </button>
                            </form>
                        @endif
                    </div>
                @endif
            </div>
            @error('subscription')
                <p class="mt-3 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
    @endif

    <div class="mt-6">
        <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
            <form action="{{ route('settings.update') }}" method="POST" class="space-y-5" enctype="multipart/form-data">
                @csrf

                <div>
                    <label class="block text-sm font-medium text-gray-700" for="{{ App\Models\Setting::STORE_NAME }}">Nama Toko</label>
                    <input type="text" id="{{ App\Models\Setting::STORE_NAME }}"
                        name="{{ App\Models\Setting::STORE_NAME }}"
                        value="{{ old(App\Models\Setting::STORE_NAME, $settings[App\Models\Setting::STORE_NAME] ?? '') }}"
                        class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                    @error(App\Models\Setting::STORE_NAME)
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700" for="{{ App\Models\Setting::STORE_ADDRESS }}">Alamat Toko</label>
                    <textarea id="{{ App\Models\Setting::STORE_ADDRESS }}" name="{{ App\Models\Setting::STORE_ADDRESS }}" rows="2"
                        class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>{{ old(App\Models\Setting::STORE_ADDRESS, $settings[App\Models\Setting::STORE_ADDRESS] ?? '') }}</textarea>
                    @error(App\Models\Setting::STORE_ADDRESS)
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium text-gray-700" for="{{ App\Models\Setting::STORE_PHONE }}">Nomor HP</label>
                        <input type="text" id="{{ App\Models\Setting::STORE_PHONE }}"
                            name="{{ App\Models\Setting::STORE_PHONE }}"
                            value="{{ old(App\Models\Setting::STORE_PHONE, $settings[App\Models\Setting::STORE_PHONE] ?? '') }}"
                            class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                        @error(App\Models\Setting::STORE_PHONE)
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700" for="{{ App\Models\Setting::STORE_HOURS }}">Jam Operasional</label>
                        <input type="text" id="{{ App\Models\Setting::STORE_HOURS }}"
                            name="{{ App\Models\Setting::STORE_HOURS }}"
                            value="{{ old(App\Models\Setting::STORE_HOURS, $settings[App\Models\Setting::STORE_HOURS] ?? '') }}"
                            class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                        @error(App\Models\Setting::STORE_HOURS)
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        @php
                            $bankAccountValues = old(
                                App\Models\Setting::STORE_BANK_ACCOUNT_NUMBER,
                                App\Models\Setting::parseBankAccountNumbers($settings[App\Models\Setting::STORE_BANK_ACCOUNT_NUMBER] ?? '')
                            );
                            $bankAccountValues = App\Models\Setting::parseBankAccountNumbers($bankAccountValues);
                            $bankAccountValues = $bankAccountValues === [] ? [''] : $bankAccountValues;
                        @endphp
                        <div class="flex items-center justify-between gap-3">
                            <label class="block text-sm font-medium text-gray-700" for="{{ App\Models\Setting::STORE_BANK_ACCOUNT_NUMBER }}_0">Nomor Rekening</label>
                            <button type="button" id="add-bank-account" class="rounded-lg border border-blue-200 px-3 py-1 text-xs font-semibold text-blue-700 hover:bg-blue-50">+ Tambah Rekening</button>
                        </div>
                        <div id="bank-account-list" class="mt-2 space-y-2">
                            @foreach ($bankAccountValues as $index => $bankAccountValue)
                                <div class="bank-account-row flex gap-2">
                                    <input type="text" id="{{ App\Models\Setting::STORE_BANK_ACCOUNT_NUMBER }}_{{ $index }}"
                                        name="{{ App\Models\Setting::STORE_BANK_ACCOUNT_NUMBER }}[]"
                                        value="{{ $bankAccountValue }}"
                                        class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                        placeholder="Contoh: BCA 1234567890 a.n. Nama Toko">
                                    <button type="button" class="remove-bank-account rounded-lg border border-gray-200 px-3 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-50">Hapus</button>
                                </div>
                            @endforeach
                        </div>
                        <p class="mt-1 text-xs text-gray-500">Opsional. Tambahkan satu atau lebih rekening untuk ditampilkan pada invoice POS dan service.</p>
                        @error(App\Models\Setting::STORE_BANK_ACCOUNT_NUMBER)
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700" for="{{ App\Models\Setting::STORE_NPWP_NUMBER }}">Nomor NPWP</label>
                        <input type="text" id="{{ App\Models\Setting::STORE_NPWP_NUMBER }}"
                            name="{{ App\Models\Setting::STORE_NPWP_NUMBER }}"
                            value="{{ old(App\Models\Setting::STORE_NPWP_NUMBER, $settings[App\Models\Setting::STORE_NPWP_NUMBER] ?? '') }}"
                            class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            placeholder="Contoh: 12.345.678.9-012.345">
                        <p class="mt-1 text-xs text-gray-500">Opsional. Ditampilkan pada invoice POS dan service.</p>
                        @error(App\Models\Setting::STORE_NPWP_NUMBER)
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <p class="block text-sm font-medium text-gray-700">Zona Waktu Toko</p>
                    @php
                        $selectedTimezone = old(App\Models\Setting::STORE_TIMEZONE, $settings[App\Models\Setting::STORE_TIMEZONE] ?? 'Asia/Jakarta');
                        $timezoneOptions = [
                            'Asia/Jakarta' => 'WIB (UTC+7)',
                            'Asia/Makassar' => 'WITA (UTC+8)',
                            'Asia/Jayapura' => 'WIT (UTC+9)',
                        ];
                    @endphp
                    <div class="mt-2 grid gap-2 sm:grid-cols-3" id="timezone-toggle-group">
                        @foreach ($timezoneOptions as $timezoneValue => $timezoneLabel)
                            <label
                                class="timezone-toggle-item cursor-pointer rounded-lg border px-4 py-3 text-sm font-medium transition {{ $selectedTimezone === $timezoneValue ? 'border-blue-500 bg-blue-50 text-blue-700' : 'border-gray-300 text-gray-700 hover:border-blue-300' }}"
                                data-active="{{ $selectedTimezone === $timezoneValue ? 'true' : 'false' }}"
                            >
                                <input
                                    type="radio"
                                    name="{{ App\Models\Setting::STORE_TIMEZONE }}"
                                    value="{{ $timezoneValue }}"
                                    class="sr-only timezone-toggle-input"
                                    {{ $selectedTimezone === $timezoneValue ? 'checked' : '' }}
                                >
                                {{ $timezoneLabel }}
                            </label>
                        @endforeach
                    </div>
                    <p class="mt-1 text-xs text-gray-500">Pilih zona waktu lokal toko: WIB, WITA, atau WIT.</p>
                    @error(App\Models\Setting::STORE_TIMEZONE)
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700" for="{{ App\Models\Setting::GOOGLE_REVIEW_URL }}">URL Google Review</label>
                    <input type="url" id="{{ App\Models\Setting::GOOGLE_REVIEW_URL }}"
                        name="{{ App\Models\Setting::GOOGLE_REVIEW_URL }}"
                        value="{{ old(App\Models\Setting::GOOGLE_REVIEW_URL, $settings[App\Models\Setting::GOOGLE_REVIEW_URL] ?? '') }}"
                        class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        placeholder="https://g.page/r/.../review">
                    <p class="mt-1 text-xs text-gray-500">Opsional, bisa dikosongkan jika tidak digunakan.</p>
                    @error(App\Models\Setting::GOOGLE_REVIEW_URL)
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium text-gray-700" for="{{ App\Models\Setting::POS_DEFAULT_PPN_RATE }}">PPN Default POS (%)</label>
                        <input type="number" min="0" max="100" step="0.01" id="{{ App\Models\Setting::POS_DEFAULT_PPN_RATE }}"
                            name="{{ App\Models\Setting::POS_DEFAULT_PPN_RATE }}"
                            value="{{ old(App\Models\Setting::POS_DEFAULT_PPN_RATE, $settings[App\Models\Setting::POS_DEFAULT_PPN_RATE] ?? 0) }}"
                            class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                        <p class="mt-1 text-xs text-gray-500">Digunakan sebagai nilai awal PPN di checkout POS. Bisa diubah saat transaksi.</p>
                        @error(App\Models\Setting::POS_DEFAULT_PPN_RATE)
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid gap-4 lg:grid-cols-3">
                    @php
                        $posWarrantyTerms = old(App\Models\Setting::POS_WARRANTY_TERMS, $settings[App\Models\Setting::POS_WARRANTY_TERMS] ?? App\Models\Setting::defaultPosWarrantyTerms());
                        $serviceWarrantyTerms = old(App\Models\Setting::SERVICE_WARRANTY_TERMS, $settings[App\Models\Setting::SERVICE_WARRANTY_TERMS] ?? App\Models\Setting::defaultServiceWarrantyTerms());
                        $serviceReceiptTerms = old(App\Models\Setting::SERVICE_RECEIPT_TERMS, $settings[App\Models\Setting::SERVICE_RECEIPT_TERMS] ?? App\Models\Setting::defaultServiceReceiptTerms());
                    @endphp
                    <div>
                        <label class="block text-sm font-medium text-gray-700" for="{{ App\Models\Setting::POS_WARRANTY_TERMS }}">Syarat & Ketentuan Garansi POS</label>
                        <textarea id="{{ App\Models\Setting::POS_WARRANTY_TERMS }}" name="{{ App\Models\Setting::POS_WARRANTY_TERMS }}" rows="4" data-numbered-warranty-terms
                            class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">{{ App\Models\Setting::numberedWarrantyTerms($posWarrantyTerms) }}</textarea>
                        <p class="mt-1 text-xs text-gray-500">Tulis satu ketentuan per baris. Nomor tampil otomatis dan lanjut saat menekan Enter.</p>
                        @error(App\Models\Setting::POS_WARRANTY_TERMS)
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700" for="{{ App\Models\Setting::SERVICE_WARRANTY_TERMS }}">Syarat & Ketentuan Garansi Service</label>
                        <textarea id="{{ App\Models\Setting::SERVICE_WARRANTY_TERMS }}" name="{{ App\Models\Setting::SERVICE_WARRANTY_TERMS }}" rows="4" data-numbered-warranty-terms
                            class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">{{ App\Models\Setting::numberedWarrantyTerms($serviceWarrantyTerms) }}</textarea>
                        <p class="mt-1 text-xs text-gray-500">Tulis satu ketentuan per baris. Nomor tampil otomatis dan lanjut saat menekan Enter.</p>
                        @error(App\Models\Setting::SERVICE_WARRANTY_TERMS)
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700" for="{{ App\Models\Setting::SERVICE_RECEIPT_TERMS }}">Syarat & Ketentuan Tanda Terima Service</label>
                        <textarea id="{{ App\Models\Setting::SERVICE_RECEIPT_TERMS }}" name="{{ App\Models\Setting::SERVICE_RECEIPT_TERMS }}" rows="4" data-numbered-warranty-terms
                            class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">{{ App\Models\Setting::numberedWarrantyTerms($serviceReceiptTerms) }}</textarea>
                        <p class="mt-1 text-xs text-gray-500">Tampil di cetakan tanda terima service. Nomor tampil otomatis dan lanjut saat menekan Enter.</p>
                        @error(App\Models\Setting::SERVICE_RECEIPT_TERMS)
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium text-gray-700" for="{{ App\Models\Setting::TRANSACTION_PREFIX }}">Prefix Nomor Transaksi</label>
                        <input type="text" id="{{ App\Models\Setting::TRANSACTION_PREFIX }}"
                            name="{{ App\Models\Setting::TRANSACTION_PREFIX }}"
                            value="{{ old(App\Models\Setting::TRANSACTION_PREFIX, $settings[App\Models\Setting::TRANSACTION_PREFIX] ?? 'INV') }}"
                            class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                        @error(App\Models\Setting::TRANSACTION_PREFIX)
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700" for="{{ App\Models\Setting::TRANSACTION_PADDING }}">Padding Nomor</label>
                        <input type="number" min="1" max="10" id="{{ App\Models\Setting::TRANSACTION_PADDING }}"
                            name="{{ App\Models\Setting::TRANSACTION_PADDING }}"
                            value="{{ old(App\Models\Setting::TRANSACTION_PADDING, $settings[App\Models\Setting::TRANSACTION_PADDING] ?? 4) }}"
                            class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                        @error(App\Models\Setting::TRANSACTION_PADDING)
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium text-gray-700" for="{{ App\Models\Setting::STORE_LATITUDE }}">Latitude Toko</label>
                        <input type="number" step="0.0000001" id="{{ App\Models\Setting::STORE_LATITUDE }}"
                            name="{{ App\Models\Setting::STORE_LATITUDE }}"
                            value="{{ old(App\Models\Setting::STORE_LATITUDE, $settings[App\Models\Setting::STORE_LATITUDE] ?? '') }}"
                            class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" placeholder="-6.2000000">
                        @error(App\Models\Setting::STORE_LATITUDE)
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700" for="{{ App\Models\Setting::STORE_LONGITUDE }}">Longitude Toko</label>
                        <input type="number" step="0.0000001" id="{{ App\Models\Setting::STORE_LONGITUDE }}"
                            name="{{ App\Models\Setting::STORE_LONGITUDE }}"
                            value="{{ old(App\Models\Setting::STORE_LONGITUDE, $settings[App\Models\Setting::STORE_LONGITUDE] ?? '') }}"
                            class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" placeholder="106.8000000">
                        @error(App\Models\Setting::STORE_LONGITUDE)
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700" for="{{ App\Models\Setting::STORE_LOGO_PATH }}">Logo Toko</label>
                    <input type="file" id="{{ App\Models\Setting::STORE_LOGO_PATH }}"
                        name="{{ App\Models\Setting::STORE_LOGO_PATH }}"
                        accept="image/*"
                        class="mt-2 w-full rounded-lg border-gray-300 bg-white shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    @if (!empty($settings[App\Models\Setting::STORE_LOGO_PATH]))
                        <div class="mt-3 flex items-center gap-3 rounded-lg border border-gray-200 bg-gray-50 p-3">
                            <img src="{{ asset($settings[App\Models\Setting::STORE_LOGO_PATH]) }}" alt="Logo toko" class="h-12 w-12 rounded object-cover">
                            <div>
                                <p class="text-sm font-medium text-gray-700">Logo saat ini</p>
                                <p class="text-xs text-gray-500">{{ $settings[App\Models\Setting::STORE_LOGO_PATH] }}</p>
                            </div>
                        </div>
                    @endif
                    @error(App\Models\Setting::STORE_LOGO_PATH)
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>


                @if($hasShippingFeature)
                <div class="rounded-lg border border-orange-200 bg-orange-50 p-5">
                    <h2 class="text-lg font-semibold text-gray-900">J&amp;T Pickup / Origin Toko</h2>
                    <p class="mt-1 text-sm text-gray-600">Credential J&amp;T platform dikelola pusat. Tenant hanya mengatur pickup/origin toko dan fallback ongkir manual.</p>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        @foreach ([App\Models\Setting::JNT_TENANT_ENABLED => 'Aktifkan J&T untuk toko ini', App\Models\Setting::JNT_FALLBACK_ENABLED => 'Aktifkan fallback ongkir manual'] as $key => $label)
                            <label class="flex items-center gap-2 rounded-lg border border-orange-100 bg-white p-3 text-sm font-medium text-gray-700">
                                <input type="checkbox" name="{{ $key }}" value="1" class="rounded border-gray-300 text-orange-600" @checked(old($key, $settings[$key] ?? false))>
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        @foreach ([
                            App\Models\Setting::JNT_SHIPPER_NAME => 'Nama pengirim',
                            App\Models\Setting::JNT_SHIPPER_CONTACT => 'Kontak pengirim',
                            App\Models\Setting::JNT_SHIPPER_PHONE => 'Nomor HP pengirim (+62)',
                            App\Models\Setting::JNT_ORIGIN_CODE => 'Origin Code J&T',
                            App\Models\Setting::JNT_SEND_SITE_CODE => 'Send Site Code J&T',
                            App\Models\Setting::JNT_FALLBACK_COST => 'Nominal fallback ongkir',
                            App\Models\Setting::JNT_FALLBACK_SERVICE_NAME => 'Nama layanan fallback',
                            App\Models\Setting::JNT_FALLBACK_ETD => 'ETD fallback',
                        ] as $key => $label)
                            <div>
                                <label class="block text-sm font-medium text-gray-700" for="{{ $key }}">{{ $label }}</label>
                                <input type="text" id="{{ $key }}" name="{{ $key }}" value="{{ old($key, $settings[$key] ?? '') }}" class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500">
                                @error($key)<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                            </div>
                        @endforeach
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-medium text-gray-700" for="{{ App\Models\Setting::JNT_SHIPPER_ADDRESS }}">Alamat pickup</label>
                            <textarea id="{{ App\Models\Setting::JNT_SHIPPER_ADDRESS }}" name="{{ App\Models\Setting::JNT_SHIPPER_ADDRESS }}" rows="2" class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500">{{ old(App\Models\Setting::JNT_SHIPPER_ADDRESS, $settings[App\Models\Setting::JNT_SHIPPER_ADDRESS] ?? '') }}</textarea>
                            @error(App\Models\Setting::JNT_SHIPPER_ADDRESS)<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>
                @endif

                <div class="flex justify-end">
                    <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700">Simpan Pengaturan</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const group = document.getElementById('timezone-toggle-group');

            if (group) {
                const labels = Array.from(group.querySelectorAll('.timezone-toggle-item'));

                const activate = (selectedInput) => {
                    labels.forEach((label) => {
                        const input = label.querySelector('.timezone-toggle-input');
                        const isActive = input === selectedInput;

                        label.dataset.active = isActive ? 'true' : 'false';
                        label.classList.toggle('border-blue-500', isActive);
                        label.classList.toggle('bg-blue-50', isActive);
                        label.classList.toggle('text-blue-700', isActive);
                        label.classList.toggle('border-gray-300', !isActive);
                        label.classList.toggle('text-gray-700', !isActive);
                        label.classList.toggle('hover:border-blue-300', !isActive);
                    });
                };

                labels.forEach((label) => {
                    const input = label.querySelector('.timezone-toggle-input');

                    label.addEventListener('click', () => activate(input));
                    input.addEventListener('change', () => activate(input));

                    if (input.checked) {
                        activate(input);
                    }
                });
            }


            const stripWarrantyNumber = (line) => line.replace(/^\s*\d+[.)]\s*/, '').trim();

            const renumberWarrantyTerms = (textarea) => {
                const lines = textarea.value.split(/\r?\n/)
                    .map(stripWarrantyNumber)
                    .filter((line) => line !== '');

                textarea.value = lines.map((line, index) => `${index + 1}. ${line}`).join('\n');
            };

            const nextWarrantyNumber = (textarea, cursorPosition) => {
                const beforeCursor = textarea.value.slice(0, cursorPosition);
                const lines = beforeCursor.split(/\r?\n/);
                const currentLine = lines[lines.length - 1] || '';
                const currentMatch = currentLine.match(/^\s*(\d+)[.)]\s*/);

                if (currentMatch) {
                    return Number(currentMatch[1]) + 1;
                }

                return textarea.value.slice(0, cursorPosition).split(/\r?\n/)
                    .filter((line) => stripWarrantyNumber(line) !== '')
                    .length + 1;
            };

            document.querySelectorAll('[data-numbered-warranty-terms]').forEach((textarea) => {
                renumberWarrantyTerms(textarea);

                textarea.addEventListener('keydown', (event) => {
                    if (event.key !== 'Enter') {
                        return;
                    }

                    event.preventDefault();

                    const start = textarea.selectionStart;
                    const end = textarea.selectionEnd;
                    const number = nextWarrantyNumber(textarea, start);
                    const insertion = `\n${number}. `;

                    textarea.value = textarea.value.slice(0, start) + insertion + textarea.value.slice(end);
                    textarea.selectionStart = textarea.selectionEnd = start + insertion.length;
                });

                textarea.addEventListener('blur', () => renumberWarrantyTerms(textarea));
            });

            const bankAccountList = document.getElementById('bank-account-list');
            const addBankAccountButton = document.getElementById('add-bank-account');

            const updateBankAccountRemoveButtons = () => {
                if (!bankAccountList) {
                    return;
                }

                const rows = bankAccountList.querySelectorAll('.bank-account-row');

                rows.forEach((row) => {
                    const removeButton = row.querySelector('.remove-bank-account');

                    if (removeButton) {
                        removeButton.disabled = rows.length <= 1;
                        removeButton.classList.toggle('opacity-50', rows.length <= 1);
                        removeButton.classList.toggle('cursor-not-allowed', rows.length <= 1);
                    }
                });
            };

            const bindBankAccountRemove = (row) => {
                const removeButton = row.querySelector('.remove-bank-account');

                if (!removeButton) {
                    return;
                }

                removeButton.addEventListener('click', () => {
                    const rows = bankAccountList.querySelectorAll('.bank-account-row');

                    if (rows.length <= 1) {
                        row.querySelector('input').value = '';
                    } else {
                        row.remove();
                    }

                    updateBankAccountRemoveButtons();
                });
            };

            if (bankAccountList && addBankAccountButton) {
                bankAccountList.querySelectorAll('.bank-account-row').forEach(bindBankAccountRemove);

                addBankAccountButton.addEventListener('click', () => {
                    const index = bankAccountList.querySelectorAll('.bank-account-row').length;
                    const row = document.createElement('div');

                    row.className = 'bank-account-row flex gap-2';
                    row.innerHTML = `
                        <input type="text" id="{{ App\Models\Setting::STORE_BANK_ACCOUNT_NUMBER }}_${index}"
                            name="{{ App\Models\Setting::STORE_BANK_ACCOUNT_NUMBER }}[]"
                            class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            placeholder="Contoh: BCA 1234567890 a.n. Nama Toko">
                        <button type="button" class="remove-bank-account rounded-lg border border-gray-200 px-3 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-50">Hapus</button>
                    `;

                    bankAccountList.appendChild(row);
                    bindBankAccountRemove(row);
                    updateBankAccountRemoveButtons();
                    row.querySelector('input').focus();
                });

                updateBankAccountRemoveButtons();
            }
        });
    </script>
</x-app-layout>
