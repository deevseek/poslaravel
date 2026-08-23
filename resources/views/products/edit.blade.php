<x-app-layout title="Edit Produk">
    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-gray-900">Edit Produk</h1>
        <p class="text-sm text-gray-600 sm:text-base">Perbarui informasi produk.</p>
    </div>

    <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm sm:p-6">
        <form action="{{ route('products.update', $product) }}" method="POST" class="space-y-5">
            @csrf
            @method('PUT')
            <input type="hidden" name="page" value="{{ $page ?? 1 }}" />

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-gray-700" for="name">Nama</label>
                    <input type="text" id="name" name="name" value="{{ old('name', $product->name) }}" required
                        class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    @error('name')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700" for="sku">SKU</label>
                    <input type="text" id="sku" name="sku" value="{{ old('sku', $product->sku) }}"
                        placeholder="Kosongkan untuk membuat SKU otomatis"
                        class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <p class="mt-1 text-sm text-gray-500">Biarkan kosong jika ingin SKU dibuat otomatis.</p>
                    @error('sku')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-gray-700" for="category_id">Kategori</label>
                    <select id="category_id" name="category_id" required
                        class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">Pilih kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('category_id', $product->category_id) == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                    @error('category_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium text-gray-700" for="cost_price">HPP (Cost Price)</label>
                        <input type="number" step="0.01" id="cost_price" name="cost_price" value="{{ old('cost_price', $product->cost_price) }}" min="0"
                            class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <p class="mt-1 text-xs text-gray-500">Biaya perolehan rata-rata yang menjadi dasar harga otomatis.</p>
                        @error('cost_price')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700" for="stock">Stok</label>
                        <input type="number" id="stock" name="stock" value="{{ old('stock', $product->stock) }}" min="0" required
                            class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        @error('stock')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="md:col-span-2">
                    <div class="rounded-lg border border-gray-200 p-4">
                        <p class="text-sm font-medium text-gray-800">Pengaturan Harga Jual</p>
                        <p class="mt-1 text-xs text-gray-500">Harga otomatis dihitung dari HPP menggunakan margin persentase.</p>

                        @php
                            $costPriceValue = old('cost_price', $product->cost_price);
                            $hasCostPrice = !is_null($costPriceValue) && $costPriceValue !== '' && (float) $costPriceValue > 0;
                            $selectedPricingMode = old('pricing_mode', $product->pricing_mode ?? \App\Models\Product::PRICING_MODE_MANUAL);
                            $selectedWholesalePricingMode = old('wholesale_pricing_mode', $product->wholesale_pricing_mode ?? \App\Models\Product::PRICING_MODE_MANUAL);
                            $selectedRetailPricingMode = old('retail_pricing_mode', $product->retail_pricing_mode ?? \App\Models\Product::PRICING_MODE_MANUAL);
                        @endphp

                        <div class="mt-3 grid gap-4 md:grid-cols-2">
                            <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-gray-200 p-3">
                                <input type="radio" name="pricing_mode" value="manual" class="mt-1" @checked($selectedPricingMode === \App\Models\Product::PRICING_MODE_MANUAL)>
                                <div>
                                    <span class="text-sm font-semibold text-gray-800">Manual</span>
                                    <p class="text-xs text-gray-500">Harga jual diisi langsung dan tidak mengikuti perubahan HPP.</p>
                                </div>
                            </label>
                            <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-gray-200 p-3" id="auto_pricing_option">
                                <input type="radio" name="pricing_mode" value="percentage" class="mt-1"
                                    @checked($selectedPricingMode === \App\Models\Product::PRICING_MODE_PERCENTAGE) @disabled(!$hasCostPrice)>
                                <div class="flex-1">
                                    <span class="text-sm font-semibold text-gray-800">Otomatis (HPP + %)</span>
                                    <p class="text-xs text-gray-500">Harga mengikuti HPP dengan margin persentase yang ditentukan.</p>
                                    <p class="mt-1 text-[11px] text-amber-600" id="auto_pricing_notice" @class(['hidden' => $hasCostPrice])>
                                        Belum ada HPP
                                    </p>
                                </div>
                            </label>
                        </div>

                        <div class="mt-4 grid gap-4 md:grid-cols-2">
                            <div id="manual_fields">
                                <div class="grid gap-3">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700" for="price">Harga Jual</label>
                                        <input type="number" step="0.01" id="price" name="price" value="{{ old('price', $product->price) }}"
                                            class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                        @error('price')
                                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700" for="manual_profit">Keuntungan</label>
                                        <input type="number" step="0.01" id="manual_profit"
                                            value="{{ old('manual_profit', max(((float) ($product->price ?? 0)) - ((float) ($product->cost_price ?? 0)), 0)) }}" min="0"
                                            class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                        <p class="mt-1 text-xs text-gray-500">Bisa diubah manual. Harga jual akan mengikuti HPP + keuntungan.</p>
                                    </div>
                                </div>
                            </div>
                            <div id="percentage_fields" class="hidden">
                                <div class="grid gap-3">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700" for="margin_percentage">Margin (%)</label>
                                        <input type="number" step="0.01" id="margin_percentage" name="margin_percentage" value="{{ old('margin_percentage', $product->margin_percentage) }}"
                                            class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                        @error('margin_percentage')
                                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700" for="preview_price">Preview Harga Jual</label>
                                        <input type="text" id="preview_price" value="" readonly
                                            class="mt-2 w-full rounded-lg border-gray-200 bg-gray-50 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                        <p class="mt-1 text-xs text-gray-500">Ditampilkan berdasarkan HPP dan margin yang diisi.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="md:col-span-2 grid gap-4 md:grid-cols-2">
                    @foreach ([['prefix' => 'wholesale', 'label' => 'Pedagang Besar', 'price' => $product->wholesale_price, 'margin' => $product->wholesale_margin_percentage], ['prefix' => 'retail', 'label' => 'Pedagang Kecil', 'price' => $product->retail_price, 'margin' => $product->retail_margin_percentage]] as $tier)
                        @php
                            $prefix = $tier['prefix'];
                            $modeOld = old($prefix . '_pricing_mode', $prefix === 'wholesale' ? $selectedWholesalePricingMode : $selectedRetailPricingMode);
                        @endphp
                        <div class="rounded-lg border border-gray-200 p-4">
                            <p class="text-sm font-semibold text-gray-800">Harga {{ $tier['label'] }}</p>
                            <div class="mt-3 grid gap-3">
                                <label class="flex items-start gap-2 rounded border border-gray-200 p-2">
                                    <input type="radio" name="{{ $prefix }}_pricing_mode" value="manual" class="mt-1" @checked($modeOld === \App\Models\Product::PRICING_MODE_MANUAL)>
                                    <span class="text-xs text-gray-600">Manual</span>
                                </label>
                                <label class="flex items-start gap-2 rounded border border-gray-200 p-2">
                                    <input type="radio" name="{{ $prefix }}_pricing_mode" value="percentage" class="mt-1 tier-percentage-mode"
                                        @checked($modeOld === \App\Models\Product::PRICING_MODE_PERCENTAGE) @disabled(!$hasCostPrice)>
                                    <span class="text-xs text-gray-600">Persentase dari HPP</span>
                                </label>
                            </div>
                            <p class="mt-2 text-[11px] text-amber-600 tier-notice @if($hasCostPrice) hidden @endif">Isi HPP untuk mengaktifkan mode persentase.</p>
                            <div class="mt-3 grid gap-3">
                                <div class="tier-manual-field">
                                    <label class="block text-sm font-medium text-gray-700" for="{{ $prefix }}_price">Harga Jual</label>
                                    <input type="number" step="0.01" id="{{ $prefix }}_price" name="{{ $prefix }}_price" value="{{ old($prefix . '_price', $tier['price']) }}"
                                        class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                    <label class="mt-3 block text-sm font-medium text-gray-700" for="{{ $prefix }}_profit">Keuntungan</label>
                                    <input type="text" id="{{ $prefix }}_profit" readonly
                                        class="mt-2 w-full rounded-lg border-gray-200 bg-gray-50 shadow-sm">
                                </div>
                                <div class="tier-percentage-field hidden">
                                    <label class="block text-sm font-medium text-gray-700" for="{{ $prefix }}_margin_percentage">Margin (%)</label>
                                    <input type="number" step="0.01" id="{{ $prefix }}_margin_percentage" name="{{ $prefix }}_margin_percentage" value="{{ old($prefix . '_margin_percentage', $tier['margin']) }}"
                                        class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                    <input type="text" id="{{ $prefix }}_preview_price" readonly
                                        class="mt-2 w-full rounded-lg border-gray-200 bg-gray-50 shadow-sm">
                                    <label class="mt-2 block text-sm font-medium text-gray-700" for="{{ $prefix }}_preview_profit">Preview Keuntungan</label>
                                    <input type="text" id="{{ $prefix }}_preview_profit" readonly
                                        class="mt-2 w-full rounded-lg border-gray-200 bg-gray-50 shadow-sm">
                                </div>
                            </div>
                            @error($prefix . '_price')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                            @error($prefix . '_margin_percentage')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700" for="warranty_days">Masa Garansi (hari)</label>
                    <input type="number" id="warranty_days" name="warranty_days" value="{{ old('warranty_days', $product->warranty_days) }}" min="0"
                        class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    @error('warranty_days')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div data-serial-section>
                <label class="block text-sm font-medium text-gray-700">Serial Number (opsional)</label>
                @php
                    $serialNumbersText = old('serial_numbers_text', $product->serialNumbers->pluck('serial_number')->implode("\n"));
                    $serialNumbers = preg_split('/[\r\n,]+/', (string) $serialNumbersText, -1, PREG_SPLIT_NO_EMPTY) ?: [''];
                @endphp
                <div class="mt-2 space-y-2" data-serial-list>
                    @foreach ($serialNumbers as $serialIndex => $serialNumber)
                        <div class="flex items-center gap-2" data-serial-row>
                            <input type="text" value="{{ trim($serialNumber) }}" maxlength="255"
                                aria-label="Serial number {{ $serialIndex + 1 }}" placeholder="Masukkan serial number"
                                class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                data-serial-input>
                            <button type="button" aria-label="Tambah serial number"
                                class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-blue-600 text-xl font-semibold text-blue-600 hover:bg-blue-50"
                                data-add-serial>+</button>
                            <button type="button" aria-label="Hapus serial number"
                                class="hidden h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-red-200 text-xl text-red-600 hover:bg-red-50"
                                data-remove-serial>&times;</button>
                        </div>
                    @endforeach
                </div>
                <textarea id="serial_numbers_text" name="serial_numbers_text" class="hidden" data-serial-value>{{ $serialNumbersText }}</textarea>
                <p class="mt-1 text-xs text-gray-500">Klik tanda + untuk memasukkan serial number lain.</p>
                @error('serial_numbers_text')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700" for="description">Deskripsi</label>
                <textarea id="description" name="description" rows="3"
                    class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">{{ old('description', $product->description) }}</textarea>
                @error('description')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-col-reverse gap-3 border-t border-gray-100 pt-4 sm:flex-row sm:items-center sm:justify-end">
                <a href="{{ route('products.index') }}" class="inline-flex w-full items-center justify-center rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 sm:w-auto">Batal</a>
                <button type="submit" class="inline-flex w-full items-center justify-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700 sm:w-auto">Perbarui</button>
            </div>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const manualFields = document.getElementById('manual_fields');
            const percentageFields = document.getElementById('percentage_fields');
            const priceInput = document.getElementById('price');
            const marginInput = document.getElementById('margin_percentage');
            const previewInput = document.getElementById('preview_price');
            const costPriceInput = document.getElementById('cost_price');
            const manualProfitInput = document.getElementById('manual_profit');
            const autoRadio = document.querySelector('input[name="pricing_mode"][value="percentage"]');
            const manualRadio = document.querySelector('input[name="pricing_mode"][value="manual"]');
            const notice = document.getElementById('auto_pricing_notice');
            let manualSyncLock = false;

            const serialSection = document.querySelector('[data-serial-section]');
            const syncSerialNumbers = () => {
                if (!serialSection) {
                    return;
                }

                const valueField = serialSection.querySelector('[data-serial-value]');
                const serialRows = [...serialSection.querySelectorAll('[data-serial-row]')];
                valueField.value = serialRows
                    .map((serialRow) => serialRow.querySelector('[data-serial-input]')?.value.trim() ?? '')
                    .filter(Boolean)
                    .join('\n');

                serialRows.forEach((serialRow, index) => {
                    serialRow.querySelector('[data-serial-input]')?.setAttribute('aria-label', `Serial number ${index + 1}`);
                    const removeButton = serialRow.querySelector('[data-remove-serial]');
                    removeButton?.classList.toggle('hidden', serialRows.length === 1);
                    removeButton?.classList.toggle('inline-flex', serialRows.length > 1);
                });
            };

            serialSection?.addEventListener('click', (event) => {
                const addButton = event.target.closest('[data-add-serial]');
                if (addButton) {
                    const sourceRow = addButton.closest('[data-serial-row]');
                    const newSerialRow = sourceRow.cloneNode(true);
                    const input = newSerialRow.querySelector('[data-serial-input]');
                    input.value = '';
                    serialSection.querySelector('[data-serial-list]').appendChild(newSerialRow);
                    syncSerialNumbers();
                    input.focus();
                    return;
                }

                const removeButton = event.target.closest('[data-remove-serial]');
                if (removeButton && serialSection.querySelectorAll('[data-serial-row]').length > 1) {
                    removeButton.closest('[data-serial-row]').remove();
                    syncSerialNumbers();
                }
            });

            serialSection?.addEventListener('input', (event) => {
                if (event.target.matches('[data-serial-input]')) {
                    syncSerialNumbers();
                }
            });

            syncSerialNumbers();

            const toggleFields = (mode) => {
                if (mode === 'percentage') {
                    manualFields.classList.add('hidden');
                    percentageFields.classList.remove('hidden');
                    priceInput.required = false;
                    priceInput.disabled = true;
                    marginInput.required = true;
                    marginInput.disabled = false;
                    updatePreview();
                } else {
                    manualFields.classList.remove('hidden');
                    percentageFields.classList.add('hidden');
                    priceInput.required = true;
                    priceInput.disabled = false;
                    marginInput.required = false;
                    marginInput.disabled = true;
                    previewInput.value = '';
                }
            };

            const updatePreview = () => {
                const costPrice = parseFloat(costPriceInput.value);
                const margin = parseFloat(marginInput.value);

                if (!Number.isNaN(costPrice) && costPrice > 0 && !Number.isNaN(margin)) {
                    const calculatedPrice = costPrice + costPrice * (margin / 100);
                    previewInput.value = calculatedPrice.toFixed(2);
                } else {
                    previewInput.value = '';
                }
            };

            const updateManualProfitFromPrice = () => {
                if (manualSyncLock || !manualProfitInput) {
                    return;
                }

                const costPrice = parseFloat(costPriceInput.value);
                const sellingPrice = parseFloat(priceInput.value);

                if (!Number.isNaN(costPrice) && costPrice >= 0 && !Number.isNaN(sellingPrice)) {
                    manualSyncLock = true;
                    manualProfitInput.value = Math.max(sellingPrice - costPrice, 0).toFixed(2);
                    manualSyncLock = false;
                }
            };

            const updatePriceFromManualProfit = () => {
                if (manualSyncLock || !manualProfitInput) {
                    return;
                }

                const costPrice = parseFloat(costPriceInput.value);
                const manualProfit = parseFloat(manualProfitInput.value);

                if (!Number.isNaN(costPrice) && costPrice >= 0 && !Number.isNaN(manualProfit) && manualProfit >= 0) {
                    manualSyncLock = true;
                    priceInput.value = (costPrice + manualProfit).toFixed(2);
                    manualSyncLock = false;
                }
            };

            const syncAutoAvailability = () => {
                const costPrice = parseFloat(costPriceInput.value);
                const hasCostPrice = !Number.isNaN(costPrice) && costPrice > 0;

                autoRadio.disabled = !hasCostPrice;
                notice.classList.toggle('hidden', hasCostPrice);

                if (!hasCostPrice && autoRadio.checked) {
                    manualRadio.checked = true;
                    toggleFields('manual');
                }
            };

            const setupTierPricing = (prefix) => {
                const manualField = document.querySelector(`#${prefix}_price`)?.closest('.tier-manual-field');
                const percentageField = document.querySelector(`#${prefix}_margin_percentage`)?.closest('.tier-percentage-field');
                const manualRadio = document.querySelector(`input[name="${prefix}_pricing_mode"][value="manual"]`);
                const percentageRadio = document.querySelector(`input[name="${prefix}_pricing_mode"][value="percentage"]`);
                const marginInput = document.getElementById(`${prefix}_margin_percentage`);
                const previewInput = document.getElementById(`${prefix}_preview_price`);
                const manualPriceInput = document.getElementById(`${prefix}_price`);
                const manualProfitInput = document.getElementById(`${prefix}_profit`);
                const previewProfitInput = document.getElementById(`${prefix}_preview_profit`);
                const notice = percentageRadio?.closest('div.rounded-lg')?.querySelector('.tier-notice');

                if (!manualField || !percentageField || !manualRadio || !percentageRadio || !marginInput || !previewInput || !manualPriceInput || !manualProfitInput || !previewProfitInput) {
                    return;
                }

                const toggleMode = (mode) => {
                    if (mode === 'percentage') {
                        manualField.classList.add('hidden');
                        percentageField.classList.remove('hidden');
                    } else {
                        manualField.classList.remove('hidden');
                        percentageField.classList.add('hidden');
                        previewInput.value = '';
                        previewProfitInput.value = '';
                    }
                };

                const updatePreview = () => {
                    const costPrice = parseFloat(costPriceInput.value);
                    const margin = parseFloat(marginInput.value);
                    if (!Number.isNaN(costPrice) && costPrice >= 0 && !Number.isNaN(margin)) {
                        const calculatedPrice = costPrice + (costPrice * margin / 100);
                        previewInput.value = calculatedPrice.toFixed(2);
                        previewProfitInput.value = (calculatedPrice - costPrice).toFixed(2);
                        return;
                    }

                    previewInput.value = '';
                    previewProfitInput.value = '';
                };

                const updateManualProfit = () => {
                    const costPrice = parseFloat(costPriceInput.value);
                    const sellingPrice = parseFloat(manualPriceInput.value);
                    manualProfitInput.value = !Number.isNaN(costPrice) && costPrice >= 0 && !Number.isNaN(sellingPrice)
                        ? (sellingPrice - costPrice).toFixed(2)
                        : '';
                };

                const syncAvailability = () => {
                    const costPrice = parseFloat(costPriceInput.value);
                    const hasCostPrice = !Number.isNaN(costPrice) && costPrice > 0;
                    percentageRadio.disabled = !hasCostPrice;
                    notice?.classList.toggle('hidden', hasCostPrice);
                    if (!hasCostPrice && percentageRadio.checked) {
                        manualRadio.checked = true;
                        toggleMode('manual');
                    }
                };

                document.querySelectorAll(`input[name="${prefix}_pricing_mode"]`).forEach((radio) => {
                    radio.addEventListener('change', (event) => toggleMode(event.target.value));
                });
                marginInput.addEventListener('input', updatePreview);
                manualPriceInput.addEventListener('input', updateManualProfit);
                costPriceInput.addEventListener('input', () => {
                    syncAvailability();
                    updatePreview();
                    updateManualProfit();
                });

                syncAvailability();
                const checked = document.querySelector(`input[name="${prefix}_pricing_mode"]:checked`);
                toggleMode(checked ? checked.value : 'manual');
                updatePreview();
                updateManualProfit();
            };

            document.querySelectorAll('input[name="pricing_mode"]').forEach((radio) => {
                radio.addEventListener('change', (event) => toggleFields(event.target.value));
            });

            marginInput.addEventListener('input', updatePreview);
            priceInput.addEventListener('input', updateManualProfitFromPrice);
            manualProfitInput?.addEventListener('input', updatePriceFromManualProfit);
            costPriceInput.addEventListener('input', () => {
                syncAutoAvailability();
                updatePreview();
                if (manualRadio.checked) {
                    updatePriceFromManualProfit();
                } else {
                    updateManualProfitFromPrice();
                }
            });

            syncAutoAvailability();
            const checked = document.querySelector('input[name="pricing_mode"]:checked');
            toggleFields(checked ? checked.value : 'manual');
            updatePreview();
            updateManualProfitFromPrice();
            setupTierPricing('wholesale');
            setupTierPricing('retail');
        });
    </script>
</x-app-layout>
