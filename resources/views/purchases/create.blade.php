@extends('layouts.app')

@section('content')
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Tambah Pembelian</h1>
            <p class="text-gray-600">Catat pembelian, tambah stok otomatis, dan pantau status pembayaran.</p>
        </div>

        <a href="{{ route('purchases.index') }}"
            class="inline-flex items-center rounded-lg bg-gray-100 px-4 py-2 text-sm font-semibold text-gray-800 shadow hover:bg-gray-200">
            Kembali ke Riwayat
        </a>
    </div>

    @if ($errors->any())
        <div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">
            Terdapat kesalahan input. Silakan periksa kembali formulir di bawah.
        </div>
    @endif

    <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
        <h2 class="text-lg font-semibold text-gray-900">Form Input Pembelian</h2>
        <p class="text-sm text-gray-600 mb-4">Masukkan detail pembelian dari supplier.</p>

        <form action="{{ route('purchases.store') }}" method="POST" class="space-y-4" id="purchase-form">
            @csrf

            <div>
                <label class="block text-sm font-medium text-gray-700" for="supplier_id">Supplier</label>
                <select id="supplier_id" name="supplier_id" required
                    class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">Pilih supplier</option>
                    @foreach ($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" @selected(old('supplier_id') == $supplier->id)>
                            {{ $supplier->name }}</option>
                    @endforeach
                </select>
                @error('supplier_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-3 md:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-gray-700" for="invoice_number">Nomor Invoice Supplier (opsional)</label>
                    <input type="text" id="invoice_number" name="invoice_number" value="{{ old('invoice_number') }}"
                        placeholder="Isi sesuai nomor faktur/invoice supplier"
                        class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <p class="mt-1 text-xs text-gray-500">Kosongkan jika ingin sistem membuat nomor invoice otomatis.</p>
                    @error('invoice_number')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700" for="purchase_date">Tanggal</label>
                    <input type="date" id="purchase_date" name="purchase_date" value="{{ old('purchase_date', now()->toDateString()) }}"
                        required class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    @error('purchase_date')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700" for="payment_status">Status Pembayaran</label>
                    <select id="payment_status" name="payment_status" required
                        class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">Pilih status</option>
                        <option value="{{ \App\Models\Purchase::STATUS_PAID }}" @selected(old('payment_status') === \App\Models\Purchase::STATUS_PAID)>
                            Lunas</option>
                        <option value="{{ \App\Models\Purchase::STATUS_DEBT }}" @selected(old('payment_status') === \App\Models\Purchase::STATUS_DEBT)>
                            Hutang</option>
                    </select>
                    @error('payment_status')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Item Pembelian</label>
                <p class="text-sm text-gray-500 mb-2">Tambahkan produk, jumlah, dan harga beli.</p>
                @php
                    $oldItems = old('items', [[
                        'product_id' => '',
                        'quantity' => 1,
                        'price' => '',
                        'pricing_mode' => \App\Models\Product::PRICING_MODE_MANUAL,
                        'selling_price' => '',
                        'margin_percentage' => '',
                        'retail_pricing_mode' => \App\Models\Product::PRICING_MODE_MANUAL,
                        'retail_price' => '',
                        'retail_margin_percentage' => '',
                        'wholesale_pricing_mode' => \App\Models\Product::PRICING_MODE_MANUAL,
                        'wholesale_price' => '',
                        'wholesale_margin_percentage' => '',
                    ]]);
                @endphp
                <div class="space-y-3" id="purchase-items">
                    @foreach ($oldItems as $index => $item)
                        <div class="rounded-lg border border-gray-200 p-3" data-item-row>
                            <div class="grid gap-3 md:grid-cols-5 md:items-end">
                                <div class="relative">
                                    <label class="block text-sm text-gray-700" for="items_{{ $index }}_product_search">Cari Produk</label>
                                    <input type="text" id="items_{{ $index }}_product_search"
                                        placeholder="Cari nama, harga, atau HPP..."
                                        autocomplete="off"
                                        class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                        data-product-search>
                                    <div class="absolute z-20 mt-1 hidden max-h-64 w-full overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg"
                                        data-product-suggestions></div>
                                </div>
                                <div>
                                    <label class="block text-sm text-gray-700" for="items_{{ $index }}_product_id">Produk</label>
                                    <select id="items_{{ $index }}_product_id" name="items[{{ $index }}][product_id]" required
                                        class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                        data-product-select>
                                        <option value="">Pilih produk</option>
                                        @foreach ($products as $product)
                                            <option value="{{ $product->id }}"
                                                data-pricing-mode="{{ $product->pricing_mode }}"
                                                data-selling-price="{{ $product->price }}"
                                                data-cost-price="{{ $product->cost_price }}"
                                                data-margin-percentage="{{ $product->margin_percentage }}"
                                                data-retail-pricing-mode="{{ $product->retail_pricing_mode }}"
                                                data-retail-price="{{ $product->retail_price }}"
                                                data-retail-margin-percentage="{{ $product->retail_margin_percentage }}"
                                                data-wholesale-pricing-mode="{{ $product->wholesale_pricing_mode }}"
                                                data-wholesale-price="{{ $product->wholesale_price }}"
                                                data-wholesale-margin-percentage="{{ $product->wholesale_margin_percentage }}"
                                                @selected($item['product_id'] == $product->id)>{{ $product->name }} (Stok: {{ $product->stock }})</option>
                                        @endforeach
                                    </select>
                                    @error('items.' . $index . '.product_id')
                                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <label class="block text-sm text-gray-700" for="items_{{ $index }}_quantity">Jumlah</label>
                                    <input type="number" id="items_{{ $index }}_quantity" name="items[{{ $index }}][quantity]" min="1" value="{{ $item['quantity'] }}"
                                        class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                                    @error('items.' . $index . '.quantity')
                                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <label class="block text-sm text-gray-700" for="items_{{ $index }}_price">Harga Beli</label>
                                    <input type="number" step="0.01" id="items_{{ $index }}_price" name="items[{{ $index }}][price]" value="{{ $item['price'] }}" required
                                        class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                    @error('items.' . $index . '.price')
                                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <label class="block text-sm text-gray-700">HPP Terakhir</label>
                                    <input type="text" value="-" readonly data-last-hpp
                                        class="mt-2 w-full rounded-lg border-gray-200 bg-gray-50 text-gray-700 shadow-sm focus:border-gray-200 focus:ring-0">
                                    <p class="mt-1 text-xs text-gray-500">Diambil dari HPP produk saat ini.</p>
                                </div>
                            </div>
                            @include('purchases.partials.pricing-fields', ['index' => $index, 'item' => $item])
                            <div class="mt-3" data-serial-section>
                                <label class="block text-sm text-gray-700">Serial Number (opsional)</label>
                                @php
                                    $serialNumbers = preg_split('/[\r\n,]+/', (string) ($item['serial_numbers_text'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: [''];
                                @endphp
                                <div class="mt-2 space-y-2" data-serial-list>
                                    @foreach ($serialNumbers as $serialIndex => $serialNumber)
                                        <div class="flex items-center gap-2" data-serial-row>
                                            <input type="text" value="{{ trim($serialNumber) }}" maxlength="255"
                                                aria-label="Serial number {{ $serialIndex + 1 }}"
                                                placeholder="Masukkan serial number"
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
                                <textarea id="items_{{ $index }}_serial_numbers_text" name="items[{{ $index }}][serial_numbers_text]"
                                    class="hidden" data-serial-value>{{ $item['serial_numbers_text'] ?? '' }}</textarea>
                                <p class="mt-1 text-xs text-gray-500">Klik tanda + untuk memasukkan serial number lain. Jumlahnya tidak boleh melebihi jumlah barang.</p>
                                @error('items.' . $index . '.serial_numbers_text')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="flex justify-end mt-2">
                                <button type="button" class="text-sm text-red-600 hover:underline" data-remove-item>Hapus</button>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="flex justify-end mt-3">
                    <button type="button" id="add-item" class="text-sm text-blue-600 font-semibold hover:underline">+ Tambah Item</button>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700" for="notes">Catatan (opsional)</label>
                <textarea id="notes" name="notes" rows="3" class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">{{ old('notes') }}</textarea>
                @error('notes')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-end">
                <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700">Simpan Pembelian</button>
            </div>
        </form>
    </div>

    <template id="purchase-item-template">
        <div class="rounded-lg border border-gray-200 p-3" data-item-row>
            <div class="grid gap-3 md:grid-cols-5 md:items-end">
                <div class="relative">
                    <label class="block text-sm text-gray-700">Cari Produk</label>
                    <input type="text" placeholder="Cari nama, harga, atau HPP..."
                        autocomplete="off"
                        class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        data-product-search>
                    <div class="absolute z-20 mt-1 hidden max-h-64 w-full overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg"
                        data-product-suggestions></div>
                </div>
                <div>
                    <label class="block text-sm text-gray-700">Produk</label>
                    <select name="items[__INDEX__][product_id]" required
                        class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        data-product-select>
                        <option value="">Pilih produk</option>
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}"
                                data-pricing-mode="{{ $product->pricing_mode }}"
                                data-selling-price="{{ $product->price }}"
                                data-cost-price="{{ $product->cost_price }}"
                                data-margin-percentage="{{ $product->margin_percentage }}"
                                data-retail-pricing-mode="{{ $product->retail_pricing_mode }}"
                                data-retail-price="{{ $product->retail_price }}"
                                data-retail-margin-percentage="{{ $product->retail_margin_percentage }}"
                                data-wholesale-pricing-mode="{{ $product->wholesale_pricing_mode }}"
                                data-wholesale-price="{{ $product->wholesale_price }}"
                                data-wholesale-margin-percentage="{{ $product->wholesale_margin_percentage }}">{{ $product->name }} (Stok: {{ $product->stock }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm text-gray-700">Jumlah</label>
                    <input type="number" name="items[__INDEX__][quantity]" min="1" value="1" required
                        class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-sm text-gray-700">Harga Beli</label>
                    <input type="number" step="0.01" name="items[__INDEX__][price]" value="0" required
                        class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-sm text-gray-700">HPP Terakhir</label>
                    <input type="text" value="-" readonly data-last-hpp
                        class="mt-2 w-full rounded-lg border-gray-200 bg-gray-50 text-gray-700 shadow-sm focus:border-gray-200 focus:ring-0">
                    <p class="mt-1 text-xs text-gray-500">Diambil dari HPP produk saat ini.</p>
                </div>
            </div>
            @include('purchases.partials.pricing-fields', ['index' => '__INDEX__', 'item' => [
                'pricing_mode' => \App\Models\Product::PRICING_MODE_MANUAL,
                'selling_price' => '',
                'margin_percentage' => '',
                'retail_pricing_mode' => \App\Models\Product::PRICING_MODE_MANUAL,
                'retail_price' => '',
                'retail_margin_percentage' => '',
                'wholesale_pricing_mode' => \App\Models\Product::PRICING_MODE_MANUAL,
                'wholesale_price' => '',
                'wholesale_margin_percentage' => '',
            ]])
            <div class="mt-3" data-serial-section>
                <label class="block text-sm text-gray-700">Serial Number (opsional)</label>
                <div class="mt-2 space-y-2" data-serial-list>
                    <div class="flex items-center gap-2" data-serial-row>
                        <input type="text" maxlength="255" aria-label="Serial number 1" placeholder="Masukkan serial number"
                            class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            data-serial-input>
                        <button type="button" aria-label="Tambah serial number"
                            class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-blue-600 text-xl font-semibold text-blue-600 hover:bg-blue-50"
                            data-add-serial>+</button>
                        <button type="button" aria-label="Hapus serial number"
                            class="hidden h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-red-200 text-xl text-red-600 hover:bg-red-50"
                            data-remove-serial>&times;</button>
                    </div>
                </div>
                <textarea name="items[__INDEX__][serial_numbers_text]" class="hidden" data-serial-value></textarea>
                <p class="mt-1 text-xs text-gray-500">Klik tanda + untuk memasukkan serial number lain. Jumlahnya tidak boleh melebihi jumlah barang.</p>
            </div>
            <div class="flex justify-end mt-2">
                <button type="button" class="text-sm text-red-600 hover:underline" data-remove-item>Hapus</button>
            </div>
        </div>
    </template>

    <script>
        const initializePurchaseForm = () => {
            const itemsContainer = document.querySelector('#purchase-items');
            const addButton = document.querySelector('#add-item');
            const template = document.querySelector('#purchase-item-template').innerHTML;

            if (!itemsContainer || itemsContainer.dataset.initialized === 'true') {
                return;
            }

            itemsContainer.dataset.initialized = 'true';

            let itemIndex = itemsContainer.querySelectorAll('[data-item-row]').length;
            const rupiahFormatter = new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                minimumFractionDigits: 0,
                maximumFractionDigits: 2,
            });

            const formatRupiah = (value) => {
                const amount = Number.parseFloat(value);

                if (Number.isNaN(amount) || amount <= 0) {
                    return '-';
                }

                return rupiahFormatter.format(amount);
            };

            const setupPricingModeToggle = (row) => {
                row.querySelectorAll('[data-price-tier]').forEach((tier) => {
                    const mode = tier.querySelector('[data-tier-mode]');
                    const price = tier.querySelector('[data-tier-price]');
                    const margin = tier.querySelector('[data-tier-margin]');

                    if (!mode || !price || !margin) {
                        return;
                    }

                    const toggle = () => {
                        const percentage = mode.value === 'percentage';
                        price.classList.toggle('hidden', percentage);
                        price.required = !percentage;
                        margin.classList.toggle('hidden', !percentage);
                        margin.required = percentage;
                    };

                    mode.addEventListener('change', toggle);
                    toggle();
                });
            };

            const syncSerialNumbers = (section) => {
                const valueField = section.querySelector('[data-serial-value]');
                const serialRows = [...section.querySelectorAll('[data-serial-row]')];

                if (!valueField) {
                    return;
                }

                valueField.value = serialRows
                    .map((serialRow) => serialRow.querySelector('[data-serial-input]')?.value.trim() ?? '')
                    .filter(Boolean)
                    .join('\n');

                serialRows.forEach((serialRow, index) => {
                    const input = serialRow.querySelector('[data-serial-input]');
                    const removeButton = serialRow.querySelector('[data-remove-serial]');
                    input?.setAttribute('aria-label', `Serial number ${index + 1}`);
                    removeButton?.classList.toggle('hidden', serialRows.length === 1);
                    removeButton?.classList.toggle('inline-flex', serialRows.length > 1);
                });
            };

            const setupSerialNumbers = (row) => {
                const section = row.querySelector('[data-serial-section]');

                if (section) {
                    syncSerialNumbers(section);
                }
            };

            const setupProductSearch = (row) => {
                const searchInput = row.querySelector('[data-product-search]');
                const productSelect = row.querySelector('[data-product-select]');
                const suggestionBox = row.querySelector('[data-product-suggestions]');

                if (!searchInput || !productSelect || !suggestionBox) {
                    return;
                }

                const setLastHppFromSelected = () => {
                    const hppInput = row.querySelector('[data-last-hpp]');
                    const selectedOption = productSelect.options[productSelect.selectedIndex];

                    if (!hppInput) {
                        return;
                    }

                    hppInput.value = selectedOption && selectedOption.value
                        ? formatRupiah(selectedOption.dataset.costPrice)
                        : '-';
                };

                const setSearchFromSelected = () => {
                    const selectedOption = productSelect.options[productSelect.selectedIndex];
                    if (!selectedOption || !selectedOption.value) {
                        setLastHppFromSelected();
                        return;
                    }

                    searchInput.value = selectedOption.text.replace(/\s*\(Stok:.*\)$/i, '').trim();
                    setLastHppFromSelected();
                };

                const normalizeSearchPrice = (value) => String(value ?? '')
                    .replace(/[^0-9]/g, '')
                    .replace(/^0+(?=\d)/, '');

                const normalizeStoredPrice = (value) => {
                    const amount = Number.parseFloat(value);
                    return Number.isFinite(amount) ? String(Math.round(amount)) : '';
                };

                const syncPricingFromSelected = () => {
                    const selectedOption = productSelect.options[productSelect.selectedIndex];

                    if (!selectedOption || !selectedOption.value) {
                        return;
                    }

                    const mappings = {
                        pricing_mode: selectedOption.dataset.pricingMode,
                        selling_price: selectedOption.dataset.sellingPrice,
                        margin_percentage: selectedOption.dataset.marginPercentage,
                        retail_pricing_mode: selectedOption.dataset.retailPricingMode,
                        retail_price: selectedOption.dataset.retailPrice,
                        retail_margin_percentage: selectedOption.dataset.retailMarginPercentage,
                        wholesale_pricing_mode: selectedOption.dataset.wholesalePricingMode,
                        wholesale_price: selectedOption.dataset.wholesalePrice,
                        wholesale_margin_percentage: selectedOption.dataset.wholesaleMarginPercentage,
                    };

                    Object.entries(mappings).forEach(([key, value]) => {
                        const input = row.querySelector(`[name$="[${key}]"]`);

                        if (input && value !== undefined) {
                            input.value = value;
                            input.dispatchEvent(new Event('change'));
                        }
                    });
                };

                const selectProduct = (productId) => {
                    productSelect.value = productId;
                    setSearchFromSelected();
                    syncPricingFromSelected();
                    suggestionBox.classList.add('hidden');
                };

                const filterOptions = (clearSelection = false) => {
                    const keyword = searchInput.value.trim().toLowerCase();

                    // Keep the product empty until the user explicitly chooses a search result.
                    if (clearSelection && keyword.length > 0) {
                        productSelect.value = '';
                    }

                    const isHppSearch = /\bhpp\b|harga\s*beli|\bmodal\b/i.test(keyword);
                    const isRetailSearch = /\becer\b|\bretail\b/i.test(keyword);
                    const isWholesaleSearch = /\bgrosir\b|\bwholesale\b/i.test(keyword);
                    const isSellingPriceSearch = /harga\s*jual|\bharga\b|\bjual\b/i.test(keyword)
                        && !isHppSearch;
                    const isPurePriceSearch = /^(?:rp\s*)?[0-9][0-9.,\s]*$/i.test(keyword);
                    const usePriceFilter = isHppSearch
                        || isRetailSearch
                        || isWholesaleSearch
                        || isSellingPriceSearch
                        || isPurePriceSearch;
                    const numberKeyword = usePriceFilter ? normalizeSearchPrice(keyword) : '';

                    const ignoredSearchWords = [
                        'harga', 'jual', 'beli', 'hpp', 'modal',
                        'ecer', 'retail', 'grosir', 'wholesale', 'rp',
                    ];

                    const nameKeywords = keyword
                        .split(/\s+/)
                        .map((word) => word.replace(/[^a-z0-9_-]/gi, ''))
                        .filter((word) => word.length > 0)
                        .filter((word) => !ignoredSearchWords.includes(word))
                        .filter((word) => !usePriceFilter || !/[0-9]/.test(word));

                    const matchingOptions = [...productSelect.options].filter((option, index) => {
                        if (index === 0) {
                            return false;
                        }

                        const optionText = option.text.toLowerCase();
                        const nameMatches = nameKeywords.every((word) => optionText.includes(word));

                        let searchablePrices;

                        if (isHppSearch) {
                            searchablePrices = [option.dataset.costPrice];
                        } else if (isRetailSearch) {
                            searchablePrices = [option.dataset.retailPrice];
                        } else if (isWholesaleSearch) {
                            searchablePrices = [option.dataset.wholesalePrice];
                        } else if (isSellingPriceSearch) {
                            searchablePrices = [
                                option.dataset.sellingPrice,
                                option.dataset.retailPrice,
                                option.dataset.wholesalePrice,
                            ];
                        } else {
                            searchablePrices = [
                                option.dataset.sellingPrice,
                                option.dataset.costPrice,
                                option.dataset.retailPrice,
                                option.dataset.wholesalePrice,
                            ];
                        }

                        const priceMatches = !usePriceFilter || numberKeyword.length === 0 || searchablePrices.some((price) => {
                            const normalizedPrice = normalizeStoredPrice(price);
                            return normalizedPrice.length > 0 && normalizedPrice.startsWith(numberKeyword);
                        });

                        return keyword.length === 0 || (nameMatches && priceMatches);
                    });

                    suggestionBox.replaceChildren();
                    matchingOptions.forEach((option) => {
                        const suggestion = document.createElement('button');
                        suggestion.type = 'button';
                        suggestion.dataset.productId = option.value;
                        suggestion.textContent = option.text;
                        suggestion.className = 'block w-full px-3 py-2 text-left text-sm text-gray-700 hover:bg-blue-50 focus:bg-blue-50 focus:outline-none';
                        suggestionBox.appendChild(suggestion);
                    });
                    suggestionBox.classList.toggle('hidden', keyword.length === 0 || matchingOptions.length === 0);

                    setLastHppFromSelected();
                };

                if (productSelect.value) {
                    setSearchFromSelected();
                }

                searchInput.addEventListener('input', () => filterOptions(true));
                searchInput.addEventListener('focus', filterOptions);
                searchInput.addEventListener('keydown', (event) => {
                    if (event.key === 'Enter') {
                        const firstSuggestion = suggestionBox.querySelector('[data-product-id]');
                        if (firstSuggestion && !suggestionBox.classList.contains('hidden')) {
                            event.preventDefault();
                            selectProduct(firstSuggestion.dataset.productId);
                        }
                    } else if (event.key === 'Escape') {
                        suggestionBox.classList.add('hidden');
                    }
                });

                suggestionBox.addEventListener('click', (event) => {
                    const suggestion = event.target.closest('[data-product-id]');
                    if (suggestion) {
                        selectProduct(suggestion.dataset.productId);
                    }
                });

                productSelect.addEventListener('change', () => {
                    setSearchFromSelected();
                    setLastHppFromSelected();
                    syncPricingFromSelected();
                });

                if (!row.dataset.pricingInitialized) {
                    row.dataset.pricingInitialized = 'true';
                    setupPricingModeToggle(row);
                }

                filterOptions();
            };

            itemsContainer.querySelectorAll('[data-item-row]').forEach((row) => {
                setupProductSearch(row);
                setupSerialNumbers(row);
            });

            addButton?.addEventListener('click', () => {
                const newRow = document.createElement('div');
                newRow.innerHTML = template.replace(/__INDEX__/g, itemIndex);
                itemIndex++;
                const rowElement = newRow.firstElementChild;
                itemsContainer.appendChild(rowElement);
                setupProductSearch(rowElement);
                setupSerialNumbers(rowElement);
            });

            itemsContainer?.addEventListener('click', (event) => {
                const addSerialButton = event.target.closest('[data-add-serial]');
                if (addSerialButton) {
                    const section = addSerialButton.closest('[data-serial-section]');
                    const list = section?.querySelector('[data-serial-list]');
                    const sourceRow = addSerialButton.closest('[data-serial-row]');

                    if (section && list && sourceRow) {
                        const newSerialRow = sourceRow.cloneNode(true);
                        const input = newSerialRow.querySelector('[data-serial-input]');
                        if (input) {
                            input.value = '';
                        }
                        list.appendChild(newSerialRow);
                        syncSerialNumbers(section);
                        input?.focus();
                    }
                    return;
                }

                const removeSerialButton = event.target.closest('[data-remove-serial]');
                if (removeSerialButton) {
                    const section = removeSerialButton.closest('[data-serial-section]');
                    const serialRow = removeSerialButton.closest('[data-serial-row]');
                    if (section && serialRow && section.querySelectorAll('[data-serial-row]').length > 1) {
                        serialRow.remove();
                        syncSerialNumbers(section);
                    }
                    return;
                }

                if (event.target.matches('[data-remove-item]')) {
                    const row = event.target.closest('[data-item-row]');
                    if (row && itemsContainer.children.length > 1) {
                        row.remove();
                    }
                }
            });

            itemsContainer.addEventListener('input', (event) => {
                if (event.target.matches('[data-serial-input]')) {
                    const section = event.target.closest('[data-serial-section]');
                    if (section) {
                        syncSerialNumbers(section);
                    }
                }
            });
        };

        initializePurchaseForm();
    </script>
@endsection
