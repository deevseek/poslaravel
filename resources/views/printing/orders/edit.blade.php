<x-app-layout title="Edit Pesanan Percetakan">
    @php
        $item = $order->items->first();
        $categoryOptions = $products->pluck('category')->filter()->unique()->values();
        $productMeta = $products->mapWithKeys(fn ($product) => [
            $product->id => [
                'name' => $product->name,
                'category' => $product->category,
                'mode' => strtolower(trim((string) ($product->price_calculation_mode ?? ''))),
                'production_system' => strtolower(trim((string) ($product->production_system ?? ''))),
                'product_size' => strtolower(trim((string) ($product->product_size ?? ''))),
                'minimum_order' => (float) ($product->minimum_order ?? 0),
                'general_min_qty' => (float) ($product->general_min_qty ?? 1),
                'unit' => $product->unit ?? 'pcs',
            ],
        ]);
        $selectedProduct = $item?->product_id ? $products->firstWhere('id', $item->product_id) : null;
    @endphp
    <div class="mb-6 flex items-center justify-between">
        <h1 class="text-2xl font-semibold">Edit Pesanan {{ $order->code ?? $order->order_number }}</h1>
        <a href="{{ route('printing.show', $order) }}" class="rounded-lg border px-3 py-2 text-sm">Kembali ke Detail</a>
    </div>

    <div class="rounded-xl border bg-white p-5">
        <form action="{{ route('printing.orders.update', $order) }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <div class="grid gap-3 md:grid-cols-2">
                <select name="customer_id" class="rounded-lg border-gray-300 text-sm"><option value="">-- Pelanggan --</option>@foreach($customers as $customer)<option value="{{ $customer->id }}" {{ $order->customer_id === $customer->id ? 'selected' : '' }}>{{ $customer->name }}</option>@endforeach</select>
                <select name="production_status" class="rounded-lg border-gray-300 text-sm">@foreach($statuses as $st)<option value="{{ $st }}" {{ $order->production_status === $st ? 'selected' : '' }}>{{ strtoupper($st) }}</option>@endforeach</select>
                <input type="date" name="order_date" value="{{ optional($order->order_date)->toDateString() }}" class="rounded-lg border-gray-300 text-sm" required>
                <input type="date" name="deadline" value="{{ optional($order->deadline)->toDateString() }}" class="rounded-lg border-gray-300 text-sm">
                <input name="discount" type="number" step="0.01" min="0" placeholder="Diskon" value="{{ $order->discount }}" class="rounded-lg border-gray-300 text-sm">
                <input name="shipping_cost" type="number" step="0.01" min="0" placeholder="Ongkir" value="{{ $order->shipping_cost }}" class="rounded-lg border-gray-300 text-sm">
                <textarea name="notes" class="rounded-lg border-gray-300 text-sm md:col-span-2" placeholder="Catatan">{{ $order->notes }}</textarea>
            </div>
            <div class="rounded-lg bg-gray-50 p-4">
                <p class="mb-3 font-semibold">Item Pesanan</p>
                <div class="grid gap-2 md:grid-cols-3">
                    <select name="items[0][category_id]" id="edit_category_id" class="rounded-lg border-gray-300 text-sm"><option value="">-- Kategori --</option>@foreach($categoryOptions as $index => $category)<option value="{{ $index + 1 }}" {{ (($item?->category_id ?? old('items.0.category_id')) == ($index + 1)) ? 'selected' : '' }}>{{ $category }}</option>@endforeach</select>
                    <select name="items[0][product_id]" id="edit_product_id" class="rounded-lg border-gray-300 text-sm"><option value="">-- Produk/Layanan --</option>@foreach($products as $product)<option value="{{ $product->id }}" data-category="{{ $product->category }}" data-mode="{{ strtolower((string) ($product->price_calculation_mode ?? '')) }}" {{ $item?->product_id === $product->id ? 'selected' : '' }}>{{ $product->name }}</option>@endforeach</select>
                    <select name="items[0][material_id]" class="rounded-lg border-gray-300 text-sm"><option value="">-- Bahan --</option>@foreach($materials as $material)<option value="{{ $material->id }}" {{ $item?->material_id === $material->id ? 'selected' : '' }}>{{ $material->name }}</option>@endforeach</select>
                    <div id="edit-size-field">
                        <label id="edit-size-label" class="mb-1 block text-xs font-medium uppercase tracking-wide text-gray-500">Ukuran</label>
                        <div id="edit-size-wrapper">
                        <select name="items[0][size_id]" id="edit_size_id" class="w-full rounded-lg border-gray-300 text-sm"><option value="">-- Ukuran --</option>@foreach($sizes as $size)<option value="{{ $size->id }}" {{ $item?->size_id === $size->id ? 'selected' : '' }}>{{ $size->name }}</option>@endforeach</select>
                        </div>
                    </div>
                    <input id="edit_ukuran_text" name="items[0][ukuran_text]" value="{{ old('items.0.ukuran_text', $item?->ukuran_text) }}" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Ukuran custom (opsional)">
                    <div id="edit-size-pxl-wrapper" class="{{ ($selectedProduct?->price_calculation_mode ?? 'qty') === 'pxl' ? '' : 'hidden' }}">
                        <div class="grid grid-cols-2 gap-3">
                            <div class="flex">
                                <input type="number" min="0" step="0.01" id="edit_dimension_p" name="items[0][dimension_p]" value="{{ old('items.0.dimension_p', $item?->dimension_p) }}" class="w-full rounded-l-lg border border-r-0 border-gray-300 text-sm" placeholder="Panjang">
                                <span class="inline-flex items-center rounded-r-lg border border-gray-300 bg-gray-50 px-3 text-sm text-gray-600">m</span>
                            </div>
                            <div class="flex">
                                <input type="number" min="0" step="0.01" id="edit_dimension_l" name="items[0][dimension_l]" value="{{ old('items.0.dimension_l', $item?->dimension_l) }}" class="w-full rounded-l-lg border border-r-0 border-gray-300 text-sm" placeholder="Lebar">
                                <span class="inline-flex items-center rounded-r-lg border border-gray-300 bg-gray-50 px-3 text-sm text-gray-600">m</span>
                            </div>
                        </div>
                        <p class="mt-1 text-xs text-gray-500">Isi panjang & lebar. Qty otomatis = Panjang × Lebar.</p>
                    </div>
                    <select name="items[0][finishing_id]" class="rounded-lg border-gray-300 text-sm"><option value="">-- Finishing --</option>@foreach($finishings as $finishing)<option value="{{ $finishing->id }}" {{ $item?->finishing_id === $finishing->id ? 'selected' : '' }}>{{ $finishing->name }}</option>@endforeach</select>
                    <div>
                        <input name="items[0][qty]" id="edit_qty" type="number" min="0.01" step="0.01" value="{{ $item?->qty ?? 1 }}" class="w-full rounded-lg border-gray-300 text-sm" required>
                        <p class="mt-1 text-xs text-gray-500" id="edit-qty-helper">Min Order: {{ $selectedProduct?->general_min_qty ?? 1 }} {{ $selectedProduct?->unit ?? 'pcs' }}</p>
                    </div>
                    <input name="items[0][price]" type="number" min="0" step="0.01" value="{{ $item?->price ?? 0 }}" class="rounded-lg border-gray-300 text-sm" required>
                    <textarea name="items[0][notes]" class="rounded-lg border-gray-300 text-sm md:col-span-3" placeholder="Catatan item">{{ $item?->notes }}</textarea>
                </div>
            </div>
            <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white">Update Pesanan</button>
        </form>
    </div>
    <script>
        (() => {
            const productMeta = @json($productMeta);
            const productSelect = document.getElementById('edit_product_id');
            const categorySelect = document.getElementById('edit_category_id');
            const qtyInput = document.getElementById('edit_qty');
            const qtyHelper = document.getElementById('edit-qty-helper');
            const sizeInput = document.getElementById('edit_size_id');
            const sizeWrapper = document.getElementById('edit-size-wrapper');
            const sizePxlWrapper = document.getElementById('edit-size-pxl-wrapper');
            const sizeLabel = document.getElementById('edit-size-label');
            const ukuranTextInput = document.getElementById('edit_ukuran_text');
            const dimensionP = document.getElementById('edit_dimension_p');
            const dimensionL = document.getElementById('edit_dimension_l');
            const categories = @json($categoryOptions->values());

            if (!productSelect || !categorySelect || !qtyInput || !qtyHelper || !sizePxlWrapper) return;

            const normalizeText = (value) => String(value ?? '').trim().toLowerCase();

            const getCategoryNameFromSelect = () => {
                const selectedIndex = Number(categorySelect.value || 0) - 1;
                return selectedIndex >= 0 ? (categories[selectedIndex] ?? null) : null;
            };

            const filterProductsByCategory = () => {
                const selectedCategoryName = getCategoryNameFromSelect();
                const selectableValues = [];

                Array.from(productSelect.options).forEach((option) => {
                    if (!option.value) {
                        option.hidden = false;
                        return;
                    }

                    const isMatch = !selectedCategoryName
                        || normalizeText(option.dataset.category) === normalizeText(selectedCategoryName);
                    option.hidden = !isMatch;
                    option.disabled = !isMatch;

                    if (isMatch) {
                        selectableValues.push(option.value);
                    }
                });

                if (productSelect.value && !selectableValues.includes(productSelect.value)) {
                    productSelect.value = selectableValues[0] ?? '';
                }
            };

            const getCalculationMode = () => {
                const meta = productMeta[productSelect.value] ?? null;
                const selectedMode = productSelect?.selectedOptions?.[0]?.dataset?.mode ?? '';
                const mode = String(meta?.mode || selectedMode || '').toLowerCase().trim();
                const productionSystem = String(meta?.production_system || '').toLowerCase().trim();
                const productSize = String(meta?.product_size || '').toLowerCase().trim();
                const unit = String(meta?.unit || '').toLowerCase().trim();
                const isPxL = mode === 'pxl'
                    || mode === 'p x l'
                    || mode === 'p*l'
                    || mode === 'p×l'
                    || productionSystem === 'pl'
                    || productSize.includes('p x l')
                    || productSize.includes('pxl')
                    || unit === 'm2'
                    || unit === 'm²';
                return isPxL ? 'pxl' : 'qty';
            };

            const updateQtyMode = () => {
                const meta = productMeta[productSelect.value] ?? null;
                const mode = getCalculationMode();
                const isPxL = mode === 'pxl';
                const defaultMin = isPxL ? Number(meta?.minimum_order || 0) : Number(meta?.general_min_qty || 1);
                const minQty = Math.max(defaultMin, 0.01);
                const unit = (meta?.unit === 'meter' || meta?.unit === 'm') ? 'm²' : (meta?.unit || 'pcs');

                qtyInput.min = minQty;
                qtyInput.step = isPxL ? '0.01' : '1';
                qtyInput.readOnly = isPxL;
                sizeWrapper?.classList.toggle('hidden', isPxL);
                sizePxlWrapper?.classList.toggle('hidden', !isPxL);
                if (sizeLabel) {
                    sizeLabel.textContent = isPxL ? 'Ukuran (P x L)' : 'Ukuran (Terkunci)';
                }
                qtyHelper.textContent = `Min Order: ${minQty} ${unit}`;
                if (sizeInput) {
                    sizeInput.disabled = true;
                    sizeInput.value = '';
                }
                if (ukuranTextInput) {
                    ukuranTextInput.readOnly = true;
                    ukuranTextInput.placeholder = isPxL ? 'Panjang x Lebar (otomatis)' : 'Ukuran dikunci untuk produk hitung Qty';
                    ukuranTextInput.classList.remove('hidden');
                    if (!isPxL || !(Number(dimensionP.value || 0) > 0 && Number(dimensionL.value || 0) > 0)) {
                        ukuranTextInput.value = '';
                    }
                }

                if (!isPxL && sizeInput) {
                    dimensionP.value = '';
                    dimensionL.value = '';
                }
            };

            const syncQtyFromDimension = () => {
                if (sizePxlWrapper.classList.contains('hidden')) return;
                const p = Number(dimensionP.value || 0);
                const l = Number(dimensionL.value || 0);
                const area = p > 0 && l > 0 ? Number((p * l).toFixed(4)) : 0;
                qtyInput.value = area > 0 ? area : '';
                if (ukuranTextInput) {
                    ukuranTextInput.value = area > 0 ? `${p} x ${l} m` : '';
                }
            };

            categorySelect.addEventListener('change', () => {
                filterProductsByCategory();
                updateQtyMode();
            });
            productSelect.addEventListener('change', updateQtyMode);
            dimensionP?.addEventListener('input', syncQtyFromDimension);
            dimensionL?.addEventListener('input', syncQtyFromDimension);

            filterProductsByCategory();
            updateQtyMode();
            syncQtyFromDimension();
        })();
    </script>
</x-app-layout>
