@php
    $order = $order ?? null;
    $isEdit = (bool) $order;

    $categoryOptions = ($categories ?? collect())->values();
    $productMeta = $products->mapWithKeys(fn ($product) => [
        $product->id => [
            'mode' => strtolower(trim((string) ($product->price_calculation_mode ?? 'qty'))),
            'general_min_qty' => (float) ($product->general_min_qty ?? 1),
            'minimum_order' => (float) ($product->minimum_order ?? 0),
            'unit' => $product->unit ?? 'pcs',
            'base_price' => (float) ($product->base_price ?? 0),
            'category' => strtolower(trim((string) ($product->category ?? ''))),
        ],
    ]);

    $priorityOptions = [
        'normal' => 'Normal',
        'cepat' => 'Cepat',
        'urgent' => 'Urgent',
        'vip' => 'VIP',
    ];

    $oldItems = old('items');
    $formItems = collect();

    if (is_array($oldItems) && count($oldItems) > 0) {
        $formItems = collect($oldItems);
    } elseif ($order && $order->relationLoaded('items') && $order->items->isNotEmpty()) {
        $formItems = $order->items->map(fn ($item) => [
            'category_id' => $item->category_id,
            'product_id' => $item->product_id,
            'qty' => $item->qty,
            'print_count' => 1,
            'price' => $item->price,
            'material_id' => $item->material_id,
            'finishing_id' => $item->finishing_id,
            'priority' => $item->priority ?? 'normal',
            'size_id' => $item->size_id,
            'ukuran_text' => $item->ukuran_text,
            'order_name' => $item->order_name,
            'dimension_p' => $item->dimension_p,
            'dimension_l' => $item->dimension_l,
            'notes' => $item->notes,
        ]);
    }

    if ($formItems->isEmpty()) {
        $formItems = collect([[
            'category_id' => null,
            'product_id' => null,
            'qty' => 1,
            'print_count' => 1,
            'price' => 0,
            'material_id' => null,
            'finishing_id' => null,
            'priority' => 'normal',
            'size_id' => null,
            'ukuran_text' => null,
            'order_name' => null,
            'dimension_p' => null,
            'dimension_l' => null,
            'notes' => null,
        ]]);
    }
@endphp

@if ($errors->any())
    <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
        Ada beberapa data belum valid. Silakan cek form kembali.
    </div>
@endif

<div class="grid gap-4 md:grid-cols-2">
    <div>
        <label class="mb-1 block text-sm font-medium text-gray-700">Cari Pelanggan</label>
        <input
            type="text"
            id="customer-search"
            class="mb-2 w-full rounded-lg border-gray-300 text-sm"
            placeholder="Ketik nama / no HP pelanggan..."
        >
        <label class="mb-1 block text-sm font-medium text-gray-700">Pelanggan</label>
        <select name="customer_id" class="w-full rounded-lg border-gray-300 text-sm">
            <option value="">Umum / Walk-in</option>
            @foreach($customers as $customer)
                <option value="{{ $customer->id }}" data-phone="{{ $customer->phone ?? '' }}" @selected((string) old('customer_id', $order?->customer_id) === (string) $customer->id)>{{ $customer->name }}</option>
            @endforeach
        </select>
        <p class="mt-1 text-xs text-gray-500">Jika pelanggan belum ada, kosongkan pilihan lalu isi data pelanggan baru di bawah.</p>
    </div>

    <div>
        <label class="mb-1 block text-sm font-medium text-gray-700">Nama Pelanggan Baru</label>
        <input
            type="text"
            name="new_customer_name"
            value="{{ old('new_customer_name') }}"
            class="w-full rounded-lg border-gray-300 text-sm"
            placeholder="Isi jika pelanggan belum terdaftar"
        >
        @error('new_customer_name')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label class="mb-1 block text-sm font-medium text-gray-700">No. HP Pelanggan Baru</label>
        <input
            type="text"
            name="new_customer_phone"
            value="{{ old('new_customer_phone') }}"
            class="w-full rounded-lg border-gray-300 text-sm"
            placeholder="Opsional"
        >
    </div>

    <div>
        <label class="mb-1 block text-sm font-medium text-gray-700">Email Pelanggan Baru</label>
        <input
            type="email"
            name="new_customer_email"
            value="{{ old('new_customer_email') }}"
            class="w-full rounded-lg border-gray-300 text-sm"
            placeholder="Opsional"
        >
    </div>

    <div class="md:col-span-2">
        <label class="mb-1 block text-sm font-medium text-gray-700">Alamat Pelanggan Baru</label>
        <textarea
            name="new_customer_address"
            rows="2"
            class="w-full rounded-lg border-gray-300 text-sm"
            placeholder="Opsional"
        >{{ old('new_customer_address') }}</textarea>
    </div>

    <div>
        <label class="mb-1 block text-sm font-medium text-gray-700">Status Produksi</label>
        <select name="production_status" class="w-full rounded-lg border-gray-300 text-sm">
            @foreach($statuses as $status)
                <option value="{{ $status }}" @selected(old('production_status', $order?->production_status ?? 'menunggu') === $status)>
                    {{ ucfirst($status) }}
                </option>
            @endforeach
        </select>
    </div>

    <div>
        <label class="mb-1 block text-sm font-medium text-gray-700">Tanggal Order</label>
        <input type="date" name="order_date" value="{{ old('order_date', optional($order?->order_date)->toDateString() ?? now()->toDateString()) }}" class="w-full rounded-lg border-gray-300 text-sm" required>
    </div>

    <div>
        <label class="mb-1 block text-sm font-medium text-gray-700">Deadline</label>
        <input type="date" name="deadline" value="{{ old('deadline', optional($order?->deadline)->toDateString()) }}" class="w-full rounded-lg border-gray-300 text-sm">
    </div>

    <div>
        <label class="mb-1 block text-sm font-medium text-gray-700">Diskon</label>
        <input type="number" name="discount" min="0" step="0.01" value="{{ old('discount', $order?->discount ?? 0) }}" class="w-full rounded-lg border-gray-300 text-sm">
    </div>

    <div>
        <label class="mb-1 block text-sm font-medium text-gray-700">Ongkir</label>
        <input type="number" name="shipping_cost" min="0" step="0.01" value="{{ old('shipping_cost', $order?->shipping_cost ?? 0) }}" class="w-full rounded-lg border-gray-300 text-sm">
    </div>

    @if (! $isEdit)
        <div>
            <label class="mb-1 block text-sm font-medium text-gray-700">DP Awal</label>
            <input id="dp_amount" type="number" name="dp_amount" min="0" step="0.01" value="{{ old('dp_amount', 0) }}" class="w-full rounded-lg border-gray-300 text-sm">
            <p class="mt-1 text-xs text-gray-500">DP akan langsung tercatat ke keuangan sebagai pembayaran awal order.</p>
        </div>
    @endif

    <div class="md:col-span-2">
        <label class="mb-1 block text-sm font-medium text-gray-700">Catatan</label>
        <textarea name="notes" rows="2" class="w-full rounded-lg border-gray-300 text-sm">{{ old('notes', $order?->notes) }}</textarea>
    </div>
</div>

<div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
    <div class="mb-4 flex items-center justify-between gap-3">
        <h2 class="text-sm font-semibold uppercase tracking-wide text-gray-700">Item Pesanan</h2>
        <button type="button" id="add_item_btn" class="rounded-lg bg-blue-600 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-700">+ Tambah Item Produk</button>
    </div>

    <div id="item_rows" class="space-y-4"></div>
</div>

@if (! $isEdit)
    <div class="rounded-xl border border-amber-200 bg-amber-50 p-4">
        <h2 class="text-sm font-semibold uppercase tracking-wide text-amber-700">Ringkasan Pembayaran Awal</h2>
        <p class="mt-2 text-sm text-gray-700">Total estimasi: <span id="estimated_total" class="font-semibold">Rp 0</span></p>
        <p class="mt-1 text-sm text-gray-700">Sisa setelah DP: <span id="estimated_remaining" class="font-semibold">Rp 0</span></p>
        <p class="mt-1 text-xs text-gray-500">Nilai final dihitung saat simpan berdasarkan seluruh komponen biaya order.</p>
    </div>
@endif

<script>
    (() => {
        const productMeta = @json($productMeta);
        const categories = @json($categoryOptions->pluck('name', 'id'));
        const shouldAutoPrice = @json(! $isEdit);
        const priorityOptions = @json($priorityOptions);
        const initialItems = @json($formItems->values());
        const materials = @json($materials->map(fn ($material) => ['id' => $material->id, 'name' => $material->name])->values());
        const finishings = @json($finishings->map(fn ($finishing) => ['id' => $finishing->id, 'name' => $finishing->name])->values());
        const sizes = @json($sizes->map(fn ($size) => ['id' => $size->id, 'name' => $size->name])->values());
        const products = @json($products->map(fn ($product) => ['id' => $product->id, 'name' => $product->name, 'category' => $product->category])->values());

        const container = document.getElementById('item_rows');
        const addButton = document.getElementById('add_item_btn');
        const discountInput = document.querySelector('input[name="discount"]');
        const shippingInput = document.querySelector('input[name="shipping_cost"]');
        const dpInput = document.getElementById('dp_amount');
        const estimatedTotal = document.getElementById('estimated_total');
        const estimatedRemaining = document.getElementById('estimated_remaining');
        const customerSearch = document.getElementById('customer-search');
        const customerSelect = document.querySelector('select[name="customer_id"]');
        const customerNameInput = document.querySelector('input[name="new_customer_name"]');

        if (!container || !addButton) return;

        const normalize = (v) => String(v ?? '').trim().toLowerCase();
        const toNumber = (value) => {
            const parsed = Number(value);
            return Number.isFinite(parsed) ? parsed : 0;
        };

        const formatIdr = (value) => `Rp ${Math.max(value, 0).toLocaleString('id-ID')}`;

        const buildOptions = (list, selected, placeholder = '-', includeEmpty = true) => {
            const options = includeEmpty ? `<option value="">${placeholder}</option>` : '';
            return options + list.map((item) => `<option value="${item.id}" ${String(selected ?? '') === String(item.id) ? 'selected' : ''}>${item.name}</option>`).join('');
        };

        const buildPriorityOptions = (selected) => Object.entries(priorityOptions)
            .map(([value, label]) => `<option value="${value}" ${String(selected ?? 'normal') === value ? 'selected' : ''}>${label}</option>`)
            .join('');

        const renderItem = (item = {}, index = 0) => {
            const selectedProductMeta = productMeta[item.product_id] ?? null;
            const isPxl = normalize(selectedProductMeta?.mode || 'qty') === 'pxl';
            const modeClass = isPxl ? '' : 'hidden';

            const card = document.createElement('div');
            card.className = 'rounded-xl border border-gray-200 bg-white p-4';
            card.dataset.index = index;

            card.innerHTML = `
                <div class="mb-3 flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-gray-700">Produk #${index + 1}</h3>
                    <button type="button" class="remove-item rounded-md border border-red-200 px-2 py-1 text-xs font-semibold text-red-600 hover:bg-red-50">Hapus</button>
                </div>
                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Kategori</label>
                        <select data-field="category_id" class="w-full rounded-lg border-gray-300 text-sm">${buildOptions(Object.entries(categories).map(([id, name]) => ({ id, name })), item.category_id, 'Pilih kategori')}</select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Produk</label>
                        <input
                            type="text"
                            data-field="product_search"
                            list="product_list_${index}"
                            value="${products.find((product) => String(product.id) === String(item.product_id ?? ''))?.name ?? ''}"
                            class="mb-2 w-full rounded-lg border-gray-300 text-sm"
                            placeholder="Ketik nama produk..."
                        >
                        <datalist id="product_list_${index}">
                            ${products.map((product) => `<option value="${product.name}" data-product-id="${product.id}" data-category="${product.category ?? ''}"></option>`).join('')}
                        </datalist>
                        <select data-field="product_id" class="w-full rounded-lg border-gray-300 text-sm" required>
                            <option value="">Pilih produk</option>
                            ${products.map((product) => `<option value="${product.id}" data-category="${product.category ?? ''}" ${String(item.product_id ?? '') === String(product.id) ? 'selected' : ''}>${product.name}</option>`).join('')}
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Jumlah</label>
                        <input data-field="qty" type="number" min="0.01" step="0.01" value="${item.qty ?? 1}" class="w-full rounded-lg border-gray-300 text-sm" required>
                        <p data-helper class="mt-1 text-xs text-gray-500">Min order: 1 pcs</p>
                    </div>
                    <div data-print-wrapper class="${modeClass}">
                        <label class="mb-1 block text-sm font-medium text-gray-700">Jumlah Cetakan</label>
                        <input data-field="print_count" type="number" min="1" step="1" value="${item.print_count ?? 1}" class="w-full rounded-lg border-gray-300 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Harga Satuan</label>
                        <input data-field="price" type="number" min="0" step="0.01" value="${item.price ?? 0}" class="w-full rounded-lg border-gray-300 text-sm" required>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Bahan</label>
                        <select data-field="material_id" class="w-full rounded-lg border-gray-300 text-sm">${buildOptions(materials, item.material_id)}</select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Finishing</label>
                        <select data-field="finishing_id" class="w-full rounded-lg border-gray-300 text-sm">${buildOptions(finishings, item.finishing_id)}</select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Prioritas Cetak</label>
                        <select data-field="priority" class="w-full rounded-lg border-gray-300 text-sm">${buildPriorityOptions(item.priority)}</select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Ukuran Preset</label>
                        <select data-field="size_id" class="w-full rounded-lg border-gray-300 text-sm">${buildOptions(sizes, item.size_id)}</select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Ukuran Custom</label>
                        <input data-field="ukuran_text" type="text" value="${item.ukuran_text ?? ''}" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Contoh: 40 x 60 cm">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Nama File Desain</label>
                        <input data-field="order_name" type="text" value="${item.order_name ?? ''}" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Contoh: brosur-promosi-v3.cdr">
                    </div>
                    <div data-pxl-wrapper class="${modeClass} md:col-span-2">
                        <label class="mb-1 block text-sm font-medium text-gray-700">Dimensi P x L (meter)</label>
                        <div class="grid gap-3 md:grid-cols-2">
                            <input data-field="dimension_p" type="number" min="0" step="0.01" value="${item.dimension_p ?? ''}" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Panjang">
                            <input data-field="dimension_l" type="number" min="0" step="0.01" value="${item.dimension_l ?? ''}" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Lebar">
                        </div>
                    </div>
                    <div class="md:col-span-2">
                        <label class="mb-1 block text-sm font-medium text-gray-700">Catatan Item</label>
                        <textarea data-field="notes" rows="2" class="w-full rounded-lg border-gray-300 text-sm">${item.notes ?? ''}</textarea>
                    </div>
                </div>
            `;

            container.appendChild(card);
            bindItemEvents(card);
            renameInputNames();
            syncCardMode(card, false);
            syncPaymentSummary();
        };

        const renameInputNames = () => {
            [...container.querySelectorAll('[data-index]')].forEach((card, index) => {
                card.dataset.index = index;
                const title = card.querySelector('h3');
                if (title) title.textContent = `Produk #${index + 1}`;
                card.querySelectorAll('[data-field]').forEach((input) => {
                    input.name = `items[${index}][${input.dataset.field}]`;
                });
                const removeButton = card.querySelector('.remove-item');
                if (removeButton) {
                    removeButton.disabled = container.children.length === 1;
                    removeButton.classList.toggle('opacity-50', container.children.length === 1);
                    removeButton.classList.toggle('cursor-not-allowed', container.children.length === 1);
                }
            });
        };

        const syncProductSearchList = (card) => {
            const productSearch = card.querySelector('[data-field="product_search"]');
            const productSelect = card.querySelector('[data-field="product_id"]');
            const dataList = card.querySelector('datalist');
            if (!productSearch || !productSelect || !dataList) return;

            const selectedCategory = categories[String(card.querySelector('[data-field="category_id"]')?.value || '')] ?? '';
            const keyword = normalize(productSearch.value);

            const filtered = products.filter((product) => {
                const sameCategory = !selectedCategory || normalize(product.category) === normalize(selectedCategory);
                const sameKeyword = !keyword || normalize(product.name).includes(keyword);
                return sameCategory && sameKeyword;
            });

            dataList.innerHTML = filtered
                .map((product) => `<option value="${product.name}" data-product-id="${product.id}" data-category="${product.category ?? ''}"></option>`)
                .join('');
        };

        const syncProductSearchValue = (card) => {
            const productSearch = card.querySelector('[data-field="product_search"]');
            const productSelect = card.querySelector('[data-field="product_id"]');
            if (!productSearch || !productSelect) return;

            const selectedProduct = products.find((product) => String(product.id) === String(productSelect.value || ''));
            productSearch.value = selectedProduct?.name ?? productSearch.value;
        };

        const syncProductByCategory = (card, keyword = '') => {
            const categorySelect = card.querySelector('[data-field="category_id"]');
            const productSelect = card.querySelector('[data-field="product_id"]');
            if (!categorySelect || !productSelect) return;

            const selectedCategory = categories[String(categorySelect.value || '')] ?? '';
            const normalizedKeyword = normalize(keyword);
            const hasKeyword = normalizedKeyword.length >= 1;
            const allowed = [];

            [...productSelect.options].forEach((option) => {
                if (!option.value) return;
                const sameCategory = !selectedCategory || normalize(option.dataset.category) === normalize(selectedCategory);
                const sameKeyword = !hasKeyword || normalize(option.textContent || '').includes(normalizedKeyword);
                const match = sameCategory && sameKeyword;
                option.hidden = !match;
                option.disabled = !match;
                if (match) allowed.push(option.value);
            });

            if (productSelect.value && !allowed.includes(productSelect.value)) {
                productSelect.value = allowed[0] ?? '';
            }
        };

        const syncCardMode = (card, autoPrice = true) => {
            const productSelect = card.querySelector('[data-field="product_id"]');
            const qtyInput = card.querySelector('[data-field="qty"]');
            const helper = card.querySelector('[data-helper]');
            const pxlWrapper = card.querySelector('[data-pxl-wrapper]');
            const printWrapper = card.querySelector('[data-print-wrapper]');
            const priceInput = card.querySelector('[data-field="price"]');
            const sizeSelect = card.querySelector('[data-field="size_id"]');
            const dimP = card.querySelector('[data-field="dimension_p"]');
            const dimL = card.querySelector('[data-field="dimension_l"]');
            const printCountInput = card.querySelector('[data-field="print_count"]');
            const ukuranTextInput = card.querySelector('[data-field="ukuran_text"]');

            if (!productSelect || !qtyInput) return;

            const meta = productMeta[productSelect.value] ?? null;
            const mode = normalize(meta?.mode || 'qty');
            const isPxl = mode === 'pxl';

            const min = isPxl ? Math.max(Number(meta?.minimum_order || 0), 0.01) : Math.max(Number(meta?.general_min_qty || 1), 1);
            const unit = meta?.unit || 'pcs';

            qtyInput.min = min;
            qtyInput.step = isPxl ? '0.01' : '1';
            qtyInput.readOnly = isPxl;
            if (helper) helper.textContent = isPxl ? 'Qty otomatis dari P x L.' : `Min order: ${min} ${unit}`;

            pxlWrapper?.classList.toggle('hidden', !isPxl);
            printWrapper?.classList.toggle('hidden', !isPxl);
            if (sizeSelect) sizeSelect.disabled = isPxl;

            if (!isPxl) {
                if (printCountInput && !printCountInput.value) printCountInput.value = '1';
                if (dimP) dimP.value = '';
                if (dimL) dimL.value = '';
            }

            if (shouldAutoPrice && autoPrice && priceInput && meta) {
                priceInput.value = Number(meta.base_price || 0);
            }

            if (isPxl) {
                const p = Number(dimP?.value || 0);
                const l = Number(dimL?.value || 0);
                const area = p > 0 && l > 0 ? Number((p * l).toFixed(4)) : 0;
                qtyInput.value = area > 0 ? area : '';
                if (ukuranTextInput) ukuranTextInput.value = area > 0 ? `${p} x ${l} m` : ukuranTextInput.value;
            }
        };

        const syncPaymentSummary = () => {
            if (!estimatedTotal || !estimatedRemaining) return;

            const subtotal = [...container.querySelectorAll('[data-index]')].reduce((acc, card) => {
                const qtyInput = card.querySelector('[data-field="qty"]');
                const priceInput = card.querySelector('[data-field="price"]');
                const isPxl = !card.querySelector('[data-pxl-wrapper]')?.classList.contains('hidden');
                const printCountInput = card.querySelector('[data-field="print_count"]');
                const qty = Math.max(toNumber(qtyInput?.value), 0);
                const price = Math.max(toNumber(priceInput?.value), 0);
                const printCount = isPxl ? Math.max(toNumber(printCountInput?.value), 1) : 1;
                return acc + (qty * price * printCount);
            }, 0);

            const discount = Math.max(toNumber(discountInput?.value), 0);
            const shipping = Math.max(toNumber(shippingInput?.value), 0);
            const dp = Math.max(toNumber(dpInput?.value), 0);
            const total = Math.max(subtotal - discount + shipping, 0);
            const remaining = Math.max(total - dp, 0);

            estimatedTotal.textContent = formatIdr(total);
            estimatedRemaining.textContent = formatIdr(remaining);
        };

        const bindItemEvents = (card) => {
            const categorySelect = card.querySelector('[data-field="category_id"]');
            const productSelect = card.querySelector('[data-field="product_id"]');
            const productSearch = card.querySelector('[data-field="product_search"]');
            const removeButton = card.querySelector('.remove-item');

            categorySelect?.addEventListener('change', () => {
                syncProductByCategory(card, productSearch?.value || '');
                syncProductSearchList(card);
                syncProductSearchValue(card);
                syncCardMode(card);
                syncPaymentSummary();
            });

            productSelect?.addEventListener('change', () => {
                syncProductSearchValue(card);
                syncCardMode(card);
                syncPaymentSummary();
            });

            productSearch?.addEventListener('input', () => {
                syncProductSearchList(card);
                syncProductByCategory(card, productSearch.value);
                const typed = normalize(productSearch.value);
                const selectedCategory = categories[String(categorySelect?.value || '')] ?? '';
                const matchedProduct = products.find((product) => {
                    const sameCategory = !selectedCategory || normalize(product.category) === normalize(selectedCategory);
                    return sameCategory && normalize(product.name) === typed;
                });

                const fallbackProduct = typed
                    ? products.find((product) => {
                        const sameCategory = !selectedCategory || normalize(product.category) === normalize(selectedCategory);
                        return sameCategory && normalize(product.name).includes(typed);
                    })
                    : null;

                const chosenProduct = matchedProduct ?? fallbackProduct;

                if (chosenProduct) {
                    productSelect.value = String(chosenProduct.id);
                    syncProductSearchValue(card);
                    syncCardMode(card);
                    syncPaymentSummary();
                    return;
                }

                if (!typed) {
                    productSelect.value = '';
                    syncCardMode(card, false);
                    syncPaymentSummary();
                }
            });

            card.querySelectorAll('[data-field="qty"], [data-field="price"], [data-field="print_count"], [data-field="dimension_p"], [data-field="dimension_l"]').forEach((input) => {
                input.addEventListener('input', () => {
                    syncCardMode(card, false);
                    syncPaymentSummary();
                });
            });

            removeButton?.addEventListener('click', () => {
                if (container.children.length <= 1) return;
                card.remove();
                renameInputNames();
                syncPaymentSummary();
            });

            syncProductByCategory(card);
            syncProductSearchList(card);
            syncProductSearchValue(card);
        };

        addButton.addEventListener('click', () => {
            renderItem({
                category_id: '',
                product_id: '',
                qty: 1,
                print_count: 1,
                price: 0,
                material_id: '',
                finishing_id: '',
                priority: 'normal',
                size_id: '',
                ukuran_text: '',
                order_name: '',
                dimension_p: '',
                dimension_l: '',
                notes: '',
            }, container.children.length);
        });

        discountInput?.addEventListener('input', syncPaymentSummary);
        shippingInput?.addEventListener('input', syncPaymentSummary);
        dpInput?.addEventListener('input', syncPaymentSummary);

        if (customerSearch && customerSelect) {
            const customerOptions = Array.from(customerSelect.options);
            const visibleCustomerOptions = () => customerOptions.filter((option) => option.value && !option.hidden);
            const isNewCustomerFilled = () => (customerNameInput?.value ?? '').trim().length > 0;

            const filterCustomers = () => {
                const keyword = (customerSearch.value ?? '').trim().toLowerCase();
                const normalizedKeyword = keyword.replace(/\D/g, '');

                customerOptions.forEach((option) => {
                    if (!option.value) {
                        option.hidden = false;
                        return;
                    }

                    const label = (option.textContent ?? '').toLowerCase();
                    const phone = String(option.dataset.phone ?? '');
                    const normalizedPhone = phone.replace(/\D/g, '');
                    const matchesName = label.includes(keyword);
                    const matchesPhone = normalizedKeyword.length > 0 && normalizedPhone.includes(normalizedKeyword);
                    option.hidden = keyword.length > 0 && !matchesName && !matchesPhone;
                });

                const selectedOption = customerSelect.options[customerSelect.selectedIndex];
                const selectedStillVisible = selectedOption && selectedOption.value && !selectedOption.hidden;
                const visible = visibleCustomerOptions();

                if (visible.length > 0 && !selectedStillVisible && !isNewCustomerFilled()) {
                    customerSelect.value = visible[0].value;
                }
            };

            customerSelect.addEventListener('change', () => {
                const selected = customerSelect.options[customerSelect.selectedIndex];
                customerSearch.value = selected?.value ? (selected.textContent ?? '').trim() : '';
            });

            customerNameInput?.addEventListener('input', () => {
                if ((customerNameInput.value ?? '').trim().length > 0) {
                    customerSelect.value = '';
                    customerSearch.value = '';
                }
            });

            customerSearch.addEventListener('input', filterCustomers);
            customerSearch.addEventListener('keydown', (event) => {
                if (event.key === 'Enter') event.preventDefault();
            });

            const preselectedCustomer = customerSelect.options[customerSelect.selectedIndex];
            if (preselectedCustomer?.value) {
                customerSearch.value = (preselectedCustomer.textContent ?? '').trim();
            }
            filterCustomers();
        }

        initialItems.forEach((item, index) => renderItem(item, index));
        renameInputNames();
        syncPaymentSummary();
    })();
</script>
