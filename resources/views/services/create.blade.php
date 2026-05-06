<x-app-layout title="Service Baru">
    <style>
        @media (max-width: 1024px) {
            .service-create-shell {
                margin: -0.5rem -0.75rem 0;
            }
        }
    </style>
    <div class="service-create-shell max-w-3xl">
        <h1 class="text-2xl font-semibold text-gray-900">Input Service Masuk</h1>
        <p class="mb-4 text-gray-600">Catat perangkat dan keluhan pelanggan.</p>

        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm md:p-6">
            <form action="{{ route('services.store') }}" method="POST" class="space-y-4">
                @csrf

                <div class="rounded-xl border border-gray-100 bg-gray-50 p-3 md:border-0 md:bg-transparent md:p-0">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Customer</label>
                    <input
                        id="customer-search"
                        type="text"
                        class="mb-2 w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500"
                        placeholder="Cari nama atau nomor telepon customer..."
                        autocomplete="off"
                    />
                    <select name="customer_id" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                        <option value="">Pilih customer</option>
                        @foreach ($customers as $customer)
                            <option
                                value="{{ $customer->id }}"
                                data-phone="{{ strtolower($customer->phone ?? '') }}"
                                @selected(old('customer_id') == $customer->id)
                            >{{ $customer->name }}{{ $customer->phone ? ' - ' . $customer->phone : '' }}</option>
                        @endforeach
                    </select>
                    @error('customer_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="rounded-xl border border-dashed border-gray-200 bg-gray-50 p-4">
                    <p class="text-sm font-semibold text-gray-700">Customer baru</p>
                    <p class="text-xs text-gray-500">Isi jika customer belum ada di daftar.</p>

                    <div class="mt-3 grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Nama</label>
                            <input type="text" name="customer_name" value="{{ old('customer_name') }}" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" placeholder="Nama customer" />
                            @error('customer_name')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Telepon</label>
                            <input type="text" name="customer_phone" value="{{ old('customer_phone') }}" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" placeholder="Nomor telepon" />
                            @error('customer_phone')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="mt-3 grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                            <input type="email" name="customer_email" value="{{ old('customer_email') }}" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" placeholder="Alamat email" />
                            @error('customer_email')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Alamat</label>
                            <input type="text" name="customer_address" value="{{ old('customer_address') }}" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" placeholder="Alamat customer" />
                            @error('customer_address')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Perangkat</label>
                    <input type="text" name="device" value="{{ old('device') }}" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" placeholder="Contoh: Laptop Asus TUF" />
                    @error('device')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Model/Seri</label>
                        <input type="text" name="model" value="{{ old('model') }}" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" placeholder="Contoh: A456U" />
                        @error('model')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Serial Number</label>
                        <input type="text" name="serial_number" value="{{ old('serial_number') }}" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" placeholder="Opsional: SN perangkat" />
                        @error('serial_number')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Kelengkapan Perangkat</label>
                        <input type="text" name="accessories" value="{{ old('accessories') }}" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" placeholder="Contoh: charger, tas, mouse" />
                        @error('accessories')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Keluhan</label>
                    <textarea name="complaint" rows="4" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" placeholder="Tuliskan keluhan yang disampaikan pelanggan">{{ old('complaint') }}</textarea>
                    @error('complaint')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Uang Muka</label>
                    <input type="number" step="0.01" name="deposit" value="{{ old('deposit', 0) }}" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" />
                    @error('deposit')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Perkiraan Biaya Jasa</label>
                    <input type="number" step="0.01" name="service_fee" value="{{ old('service_fee', 0) }}" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" />
                    @error('service_fee')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">PPN (%)</label>
                    <input type="number" step="0.01" min="0" max="100" name="tax_rate" value="{{ old('tax_rate', 0) }}" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" />
                    <p class="mt-1 text-xs text-gray-500">Default 0%. Jika diisi 11%, nilai PPN dihitung inklusif dari harga jual.</p>
                    @error('tax_rate')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>


                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Teknisi (Opsional)</label>
                    <input type="text" name="technician_name" value="{{ old('technician_name') }}" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" placeholder="Nama teknisi yang mengerjakan" />
                    @error('technician_name')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Masa Garansi Service (hari)</label>
                    <input type="number" name="warranty_days" min="0" value="{{ old('warranty_days', 0) }}" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" />
                    @error('warranty_days')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="sticky bottom-2 z-20 rounded-xl border border-gray-200 bg-white/95 p-3 backdrop-blur md:static md:border-0 md:bg-transparent md:p-0">
                    <div class="flex gap-2">
                        <button type="submit" class="flex-1 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow hover:bg-blue-700">Simpan</button>
                        <a href="{{ route('services.index') }}" class="inline-flex items-center justify-center rounded-lg border border-gray-200 px-4 py-2.5 text-sm font-semibold text-gray-600 hover:bg-gray-50">Batal</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const searchInput = document.getElementById('customer-search');
            const customerSelect = document.querySelector('select[name="customer_id"]');
            const customerNameInput = document.querySelector('input[name="customer_name"]');
            const customerPhoneInput = document.querySelector('input[name="customer_phone"]');
            const customerEmailInput = document.querySelector('input[name="customer_email"]');
            const customerAddressInput = document.querySelector('input[name="customer_address"]');

            if (!searchInput || !customerSelect) {
                return;
            }

            const allOptions = Array.from(customerSelect.options);

            const getVisibleCustomerOptions = () => allOptions.filter((option) => option.value && !option.hidden);

            const isNewCustomerFormFilled = () => {
                return customerNameInput && customerNameInput.value.trim().length > 0;
            };

            const filterOptions = () => {
                const keyword = searchInput.value.trim().toLowerCase();
                const normalizedKeyword = keyword.replace(/\D/g, '');

                allOptions.forEach((option) => {
                    if (!option.value) {
                        option.hidden = false;
                        return;
                    }

                    const label = option.textContent?.toLowerCase() ?? '';
                    const phone = option.dataset.phone ?? '';
                    const normalizedPhone = phone.replace(/\D/g, '');
                    const matchesName = label.includes(keyword);
                    const matchesPhone = normalizedKeyword.length > 0 && normalizedPhone.includes(normalizedKeyword);

                    option.hidden = keyword.length > 0 && !matchesName && !matchesPhone;
                });

                const visibleOptions = getVisibleCustomerOptions();
                const selectedOption = customerSelect.options[customerSelect.selectedIndex];
                const selectedStillVisible = selectedOption && selectedOption.value && !selectedOption.hidden;

                // Only auto-select if there are visible options and the current selection is not visible AND no new customer form is filled
                if (visibleOptions.length > 0 && !selectedStillVisible && !isNewCustomerFormFilled()) {
                    customerSelect.value = visibleOptions[0].value;
                }
            };

            // When customer is selected from dropdown, clear new customer form fields
            customerSelect.addEventListener('change', () => {
                const selectedValue = customerSelect.value;
                if (selectedValue) {
                    // Customer selected from dropdown - clear new customer fields
                    if (customerNameInput) customerNameInput.value = '';
                    if (customerPhoneInput) customerPhoneInput.value = '';
                    if (customerEmailInput) customerEmailInput.value = '';
                    if (customerAddressInput) customerAddressInput.value = '';
                }
            });

            // When new customer name is entered, clear customer selection
            if (customerNameInput) {
                customerNameInput.addEventListener('input', () => {
                    if (customerNameInput.value.trim().length > 0) {
                        customerSelect.value = '';
                        searchInput.value = '';
                    }
                });
            }

            searchInput.addEventListener('input', filterOptions);
            searchInput.addEventListener('keydown', (event) => {
                if (event.key === 'Enter') {
                    event.preventDefault();
                }
            });
            filterOptions();
        });
    </script>


    @if (session('duplicate_customer_alert'))
        <script>
            window.addEventListener('codex:dialogs-ready', () => {
                window.appDialogs?.alert(@json(session('duplicate_customer_alert')), {
                    title: 'Informasi',
                    confirmText: 'Mengerti',
                });
            });
        </script>
    @endif

</x-app-layout>
