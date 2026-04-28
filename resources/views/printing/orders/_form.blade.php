@php
    $order = $order ?? null;
    $isEdit = (bool) $order;
    $firstItem = $order?->items->first();

    $categoryOptions = $products->pluck('category')->filter()->unique()->values();
    $productMeta = $products->mapWithKeys(fn ($product) => [
        $product->id => [
            'mode' => strtolower(trim((string) ($product->price_calculation_mode ?? 'qty'))),
            'general_min_qty' => (float) ($product->general_min_qty ?? 1),
            'minimum_order' => (float) ($product->minimum_order ?? 0),
            'unit' => $product->unit ?? 'pcs',
            'base_price' => (float) ($product->base_price ?? 0),
        ],
    ]);

    $selectedProductId = old('items.0.product_id', $firstItem?->product_id);
    $selectedProduct = $selectedProductId ? $products->firstWhere('id', (int) $selectedProductId) : null;
    $isPxlMode = strtolower((string) ($selectedProduct?->price_calculation_mode ?? 'qty')) === 'pxl';
    $priorityOptions = [
        'normal' => 'Normal',
        'cepat' => 'Cepat',
        'urgent' => 'Urgent',
        'vip' => 'VIP',
    ];
@endphp

@if ($errors->any())
    <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
        Ada beberapa data belum valid. Silakan cek form kembali.
    </div>
@endif

<div class="grid gap-4 md:grid-cols-2">
    <div>
        <label class="mb-1 block text-sm font-medium text-gray-700">Pelanggan</label>
        <select name="customer_id" class="w-full rounded-lg border-gray-300 text-sm">
            <option value="">Umum / Walk-in</option>
            @foreach($customers as $customer)
                <option value="{{ $customer->id }}" @selected((string) old('customer_id', $order?->customer_id) === (string) $customer->id)>{{ $customer->name }}</option>
            @endforeach
        </select>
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
    <h2 class="mb-4 text-sm font-semibold uppercase tracking-wide text-gray-700">Item Pesanan</h2>

    <div class="grid gap-4 md:grid-cols-2">
        <div>
            <label class="mb-1 block text-sm font-medium text-gray-700">Kategori</label>
            <select id="order_category_id" name="items[0][category_id]" class="w-full rounded-lg border-gray-300 text-sm">
                <option value="">Pilih kategori</option>
                @foreach($categoryOptions as $index => $category)
                    <option value="{{ $index + 1 }}" @selected((string) old('items.0.category_id', $firstItem?->category_id) === (string) ($index + 1))>{{ $category }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium text-gray-700">Produk</label>
            <select id="order_product_id" name="items[0][product_id]" class="w-full rounded-lg border-gray-300 text-sm" required>
                <option value="">Pilih produk</option>
                @foreach($products as $product)
                    <option value="{{ $product->id }}" data-category="{{ $product->category }}" @selected((string) old('items.0.product_id', $firstItem?->product_id) === (string) $product->id)>{{ $product->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium text-gray-700">Jumlah</label>
            <input id="order_qty" type="number" name="items[0][qty]" min="0.01" step="0.01" value="{{ old('items.0.qty', $firstItem?->qty ?? 1) }}" class="w-full rounded-lg border-gray-300 text-sm" required>
            <p id="qty_helper" class="mt-1 text-xs text-gray-500">Min order: 1 pcs</p>
        </div>

        <div id="print_count_wrapper" class="{{ $isPxlMode ? '' : 'hidden' }}">
            <label class="mb-1 block text-sm font-medium text-gray-700">Jumlah Cetakan</label>
            <input id="print_count" type="number" name="items[0][print_count]" min="1" step="1" value="{{ old('items.0.print_count', 1) }}" class="w-full rounded-lg border-gray-300 text-sm">
            <p class="mt-1 text-xs text-gray-500">Dipakai untuk produk mode PXL (subtotal = qty PXL × harga satuan × jumlah cetakan).</p>
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium text-gray-700">Harga Satuan</label>
            <input type="number" name="items[0][price]" min="0" step="0.01" value="{{ old('items.0.price', $firstItem?->price ?? 0) }}" class="w-full rounded-lg border-gray-300 text-sm" required>
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium text-gray-700">Bahan</label>
            <select name="items[0][material_id]" class="w-full rounded-lg border-gray-300 text-sm">
                <option value="">-</option>
                @foreach($materials as $material)
                    <option value="{{ $material->id }}" @selected((string) old('items.0.material_id', $firstItem?->material_id) === (string) $material->id)>{{ $material->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium text-gray-700">Finishing</label>
            <select name="items[0][finishing_id]" class="w-full rounded-lg border-gray-300 text-sm">
                <option value="">-</option>
                @foreach($finishings as $finishing)
                    <option value="{{ $finishing->id }}" @selected((string) old('items.0.finishing_id', $firstItem?->finishing_id) === (string) $finishing->id)>{{ $finishing->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium text-gray-700">Prioritas Cetak</label>
            <select name="items[0][priority]" class="w-full rounded-lg border-gray-300 text-sm">
                @foreach($priorityOptions as $priorityValue => $priorityLabel)
                    <option value="{{ $priorityValue }}" @selected(old('items.0.priority', $firstItem?->priority ?? 'normal') === $priorityValue)>{{ $priorityLabel }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium text-gray-700">Ukuran Preset</label>
            <select id="order_size_id" name="items[0][size_id]" class="w-full rounded-lg border-gray-300 text-sm">
                <option value="">-</option>
                @foreach($sizes as $size)
                    <option value="{{ $size->id }}" @selected((string) old('items.0.size_id', $firstItem?->size_id) === (string) $size->id)>{{ $size->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium text-gray-700">Ukuran Custom</label>
            <input id="order_ukuran_text" type="text" name="items[0][ukuran_text]" value="{{ old('items.0.ukuran_text', $firstItem?->ukuran_text) }}" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Contoh: 40 x 60 cm">
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium text-gray-700">Nama File Desain</label>
            <input type="text" name="items[0][order_name]" value="{{ old('items.0.order_name', $firstItem?->order_name) }}" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Contoh: brosur-promosi-v3.cdr">
        </div>

        <div id="pxl_inputs" class="{{ $isPxlMode ? '' : 'hidden' }} md:col-span-2">
            <label class="mb-1 block text-sm font-medium text-gray-700">Dimensi P x L (meter)</label>
            <div class="grid gap-3 md:grid-cols-2">
                <input id="dimension_p" type="number" min="0" step="0.01" name="items[0][dimension_p]" value="{{ old('items.0.dimension_p', $firstItem?->dimension_p) }}" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Panjang">
                <input id="dimension_l" type="number" min="0" step="0.01" name="items[0][dimension_l]" value="{{ old('items.0.dimension_l', $firstItem?->dimension_l) }}" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Lebar">
            </div>
            <p class="mt-1 text-xs text-gray-500">Untuk produk mode PXL, qty dihitung otomatis dari panjang × lebar.</p>
        </div>

        <div class="md:col-span-2">
            <label class="mb-1 block text-sm font-medium text-gray-700">Catatan Item</label>
            <textarea name="items[0][notes]" rows="2" class="w-full rounded-lg border-gray-300 text-sm">{{ old('items.0.notes', $firstItem?->notes) }}</textarea>
        </div>
    </div>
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
        const categories = @json($categoryOptions->values());
        const shouldAutoPrice = @json(! $isEdit);

        const categorySelect = document.getElementById('order_category_id');
        const productSelect = document.getElementById('order_product_id');
        const qtyInput = document.getElementById('order_qty');
        const priceInput = document.querySelector('input[name="items[0][price]"]');
        const discountInput = document.querySelector('input[name="discount"]');
        const shippingInput = document.querySelector('input[name="shipping_cost"]');
        const dpInput = document.getElementById('dp_amount');
        const estimatedTotal = document.getElementById('estimated_total');
        const estimatedRemaining = document.getElementById('estimated_remaining');
        const helper = document.getElementById('qty_helper');
        const pxlInputs = document.getElementById('pxl_inputs');
        const dimensionP = document.getElementById('dimension_p');
        const dimensionL = document.getElementById('dimension_l');
        const ukuranText = document.getElementById('order_ukuran_text');
        const sizeSelect = document.getElementById('order_size_id');
        const printCountWrapper = document.getElementById('print_count_wrapper');
        const printCountInput = document.getElementById('print_count');

        if (!categorySelect || !productSelect || !qtyInput) return;

        const normalize = (v) => String(v ?? '').trim().toLowerCase();
        const toNumber = (value) => {
            const parsed = Number(value);
            return Number.isFinite(parsed) ? parsed : 0;
        };
        const formatIdr = (value) => `Rp ${Math.max(value, 0).toLocaleString('id-ID')}`;

        const syncProductByCategory = () => {
            const index = Number(categorySelect.value || 0) - 1;
            const selectedCategory = index >= 0 ? categories[index] : '';
            const allowed = [];

            [...productSelect.options].forEach((option) => {
                if (!option.value) return;
                const match = !selectedCategory || normalize(option.dataset.category) === normalize(selectedCategory);
                option.hidden = !match;
                option.disabled = !match;
                if (match) allowed.push(option.value);
            });

            if (productSelect.value && !allowed.includes(productSelect.value)) {
                productSelect.value = allowed[0] ?? '';
            }
        };

        const applyMode = () => {
            const meta = productMeta[productSelect.value] ?? null;
            const mode = normalize(meta?.mode || 'qty');
            const isPxl = mode === 'pxl';

            const min = isPxl ? Math.max(Number(meta?.minimum_order || 0), 0.01) : Math.max(Number(meta?.general_min_qty || 1), 1);
            const unit = meta?.unit || 'pcs';

            qtyInput.min = min;
            qtyInput.step = isPxl ? '0.01' : '1';
            qtyInput.readOnly = isPxl;
            if (helper) helper.textContent = isPxl ? 'Qty otomatis dari P x L.' : `Min order: ${min} ${unit}`;

            pxlInputs?.classList.toggle('hidden', !isPxl);
            printCountWrapper?.classList.toggle('hidden', !isPxl);
            if (sizeSelect) sizeSelect.disabled = isPxl;
            if (ukuranText) ukuranText.readOnly = false;

            if (!isPxl) {
                if (dimensionP) dimensionP.value = '';
                if (dimensionL) dimensionL.value = '';
                if (printCountInput) printCountInput.value = '1';
            }

            if (shouldAutoPrice && priceInput && meta) {
                priceInput.value = Number(meta.base_price || 0);
            }
        };

        const syncQtyFromDimension = () => {
            if (pxlInputs?.classList.contains('hidden')) return;
            const p = Number(dimensionP?.value || 0);
            const l = Number(dimensionL?.value || 0);
            const area = p > 0 && l > 0 ? Number((p * l).toFixed(4)) : 0;
            qtyInput.value = area > 0 ? area : '';
            if (ukuranText) ukuranText.value = area > 0 ? `${p} x ${l} m` : '';
        };

        const syncPaymentSummary = () => {
            if (!estimatedTotal || !estimatedRemaining) return;

            const qty = Math.max(toNumber(qtyInput?.value), 0);
            const price = Math.max(toNumber(priceInput?.value), 0);
            const discount = Math.max(toNumber(discountInput?.value), 0);
            const shipping = Math.max(toNumber(shippingInput?.value), 0);
            const dp = Math.max(toNumber(dpInput?.value), 0);

            const isPxl = !pxlInputs?.classList.contains('hidden');
            const printCount = isPxl ? Math.max(toNumber(printCountInput?.value), 1) : 1;
            const subtotal = qty * price * printCount;
            const total = Math.max(subtotal - discount + shipping, 0);
            const remaining = Math.max(total - dp, 0);

            estimatedTotal.textContent = formatIdr(total);
            estimatedRemaining.textContent = formatIdr(remaining);
        };

        categorySelect.addEventListener('change', () => {
            syncProductByCategory();
            applyMode();
            syncPaymentSummary();
        });
        productSelect.addEventListener('change', () => {
            applyMode();
            syncPaymentSummary();
        });
        qtyInput.addEventListener('input', syncPaymentSummary);
        priceInput?.addEventListener('input', syncPaymentSummary);
        discountInput?.addEventListener('input', syncPaymentSummary);
        shippingInput?.addEventListener('input', syncPaymentSummary);
        dpInput?.addEventListener('input', syncPaymentSummary);
        printCountInput?.addEventListener('input', syncPaymentSummary);
        dimensionP?.addEventListener('input', () => {
            syncQtyFromDimension();
            syncPaymentSummary();
        });
        dimensionL?.addEventListener('input', () => {
            syncQtyFromDimension();
            syncPaymentSummary();
        });

        syncProductByCategory();
        applyMode();
        syncQtyFromDimension();
        syncPaymentSummary();
    })();
</script>
