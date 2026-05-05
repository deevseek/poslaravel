@php
    $order = $order ?? null;
    $isEdit = (bool) $order;
    $previewStoreName = data_get($store ?? [], 'name', config('app.name'));
    $previewStoreAddress = data_get($store ?? [], 'address', '-');
    $previewStorePhone = data_get($store ?? [], 'phone', '-');

    $categoryOptions = ($categories ?? collect())->values();
    $productMeta = $products->mapWithKeys(fn ($product) => [
        $product->id => [
            'mode' => strtolower(trim((string) ($product->price_calculation_mode ?? 'qty'))),
            'general_min_qty' => (float) ($product->general_min_qty ?? 1),
            'minimum_order' => (float) ($product->minimum_order ?? 0),
            'unit' => $product->unit ?? 'pcs',
            'base_price' => (float) ($product->base_price ?? 0),
            'reseller_price' => (float) ($product->reseller_price ?? 0),
            'reseller_besar_price' => (float) ($product->reseller_besar_price ?? 0),
            'reseller_kecil_price' => (float) ($product->reseller_kecil_price ?? 0),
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

<div class="mb-4 rounded-xl border border-blue-200 bg-blue-50 p-4">
    <p class="text-sm font-semibold text-blue-800">Tahapan input pesanan: 1) Data Pelanggan → 2) Detail Pesanan → 3) Informasi Pembayaran → 4) Tinjau Pesanan.</p>
    <div class="mt-2 flex flex-wrap gap-2 text-xs font-semibold" id="wizard-indicators">
        <span data-step-indicator="1" class="rounded-full bg-blue-600 px-3 py-1 text-white">1. Pelanggan</span>
        <span data-step-indicator="2" class="rounded-full bg-blue-100 px-3 py-1 text-blue-700">2. Detail Pesanan</span>
        <span data-step-indicator="3" class="rounded-full bg-blue-100 px-3 py-1 text-blue-700">3. Pembayaran</span>
        <span data-step-indicator="4" class="rounded-full bg-blue-100 px-3 py-1 text-blue-700">4. Tinjau Pesanan</span>
    </div>
</div>

<section data-step-panel="1">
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
                <option value="{{ $customer->id }}" data-phone="{{ $customer->phone ?? '' }}" data-email="{{ $customer->email ?? '' }}" data-address="{{ $customer->address ?? '' }}" data-category="{{ strtolower(trim((string) ($customer->category ?? ''))) }}" @selected((string) old('customer_id', $order?->customer_id) === (string) $customer->id)>{{ $customer->name }}</option>
            @endforeach
        </select>
        <p class="mt-1 text-xs text-gray-500">Jika pelanggan belum ada, kosongkan pilihan lalu isi data pelanggan baru di bawah.</p>
    </div>

    <div class="md:col-span-2 rounded-xl border border-dashed border-gray-200 bg-gray-50 p-4">
        <p class="text-sm font-semibold text-gray-700">Pelanggan baru</p>
        <p class="text-xs text-gray-500">Isi jika pelanggan belum ada di daftar.</p>

        <div class="mt-3 grid grid-cols-1 gap-4 md:grid-cols-4">
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Nama Pelanggan Baru</label>
                <input
                    type="text"
                    name="new_customer_name"
                    value="{{ old('new_customer_name') }}"
                    class="w-full rounded-lg border-gray-300 text-sm"
                    placeholder="Nama pelanggan"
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
                    placeholder="Nomor telepon"
                >
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Email Pelanggan Baru</label>
                <input
                    type="email"
                    name="new_customer_email"
                    value="{{ old('new_customer_email') }}"
                    class="w-full rounded-lg border-gray-300 text-sm"
                    placeholder="Alamat email"
                >
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Alamat Pelanggan Baru</label>
                <input
                    type="text"
                    name="new_customer_address"
                    value="{{ old('new_customer_address') }}"
                    class="w-full rounded-lg border-gray-300 text-sm"
                    placeholder="Alamat"
                >
            </div>
        </div>
    </div>

    <input type="hidden" name="production_status" value="{{ old('production_status', $order?->production_status ?? 'menunggu') }}">

    <div>
        <label class="mb-1 block text-sm font-medium text-gray-700">Tanggal Order</label>
        <input type="date" name="order_date" value="{{ old('order_date', optional($order?->order_date)->toDateString() ?? now()->toDateString()) }}" class="w-full rounded-lg border-gray-300 text-sm" required>
    </div>

    <div>
        <label class="mb-1 block text-sm font-medium text-gray-700">Deadline</label>
        <input type="date" name="deadline" value="{{ old('deadline', optional($order?->deadline)->toDateString()) }}" class="w-full rounded-lg border-gray-300 text-sm">
    </div>
</div>
<div class="mt-4 flex justify-end">
    <button type="button" data-next-step="2" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Next: Item Pesanan</button>
</div>
</section>

<section data-step-panel="2" class="hidden">
<div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
    <div class="mb-4 flex items-center justify-between gap-3">
        <h2 class="text-sm font-semibold uppercase tracking-wide text-gray-700">Item Pesanan</h2>
        <button type="button" id="add_item_btn" class="rounded-lg bg-blue-600 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-700">+ Tambah Item Produk</button>
    </div>

    <div id="item_rows" class="space-y-4"></div>
</div>
<div class="mt-4 flex justify-between">
    <button type="button" data-prev-step="1" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700">Kembali</button>
    <button type="button" data-next-step="3" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Next: Pembayaran</button>
</div>
</section>

<section data-step-panel="3" class="hidden">
    <div class="rounded-xl border border-amber-200 bg-amber-50 p-4">
        <h2 class="text-sm font-semibold uppercase tracking-wide text-amber-700">Ringkasan Pembayaran Awal</h2>
        <p class="mt-2 text-sm text-gray-700">Total estimasi: <span id="estimated_total" class="font-semibold">Rp 0</span></p>
        <p class="mt-1 text-sm text-gray-700">Sisa setelah DP: <span id="estimated_remaining" class="font-semibold">Rp 0</span></p>
        <p class="mt-1 text-xs text-gray-500">Nilai final dihitung saat simpan berdasarkan seluruh komponen biaya order.</p>

    <div class="mt-4 grid gap-4 md:grid-cols-2">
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
    </div>

    </div>
<div class="mt-4 flex justify-between">
    <button type="button" data-prev-step="2" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700">Kembali</button>
    <button type="button" data-next-step="4" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Next: Preview</button>
</div>
</section>

<section data-step-panel="4" class="hidden">
    <div class="rounded-xl border border-gray-300 bg-gray-100 p-4 font-mono text-[13px] text-black shadow-inner">
        <div class="flex items-start justify-between border-b-2 border-gray-700 pb-3">
            <div>
                <p class="text-lg font-bold tracking-wide">{{ $previewStoreName }}</p>
                <p class="mt-1">{{ $previewStoreAddress }}</p>
                <p>Telp/WA: {{ $previewStorePhone }}</p>
            </div>
            <div class="text-right">
                <p class="text-lg font-bold">TANDA TERIMA PESANAN</p>
                <p class="mt-2">No: <span id="preview-number">{{ old('preview_order_number', $order->code ?? $order->order_number ?? 'AUTO') }}</span></p>
                <p>Tgl: <span id="preview-date">-</span></p>
            </div>
        </div>

        <div class="mt-2 grid grid-cols-1 gap-0 border-y-2 border-dashed border-gray-700 md:grid-cols-2">
            <div class="border-b border-dashed border-gray-700 p-3 md:border-b-0 md:border-r-2">
                <p class="mb-1 font-bold">[ DATA PESANAN PERCETAKAN ]</p>
                <p>Pelanggan : <span id="preview-customer" class="font-bold">-</span></p>
                <p>Qty Total  : <span id="preview-items" class="font-bold">0</span></p>
                <p>Deadline   : <span id="preview-deadline">-</span></p>
                <p>Sisa Bayar : <span id="preview-total" class="font-bold">Rp 0</span></p>
            </div>
            <div class="p-3">
                <p class="font-bold">Ringkasan Item:</p>
                <ol id="preview-item-list" class="list-decimal pl-5">
                    <li>-</li>
                </ol>
            </div>
        </div>

        <p class="mt-4 text-center text-xs font-semibold">SCAN QRCODE UNTUK CEK STATUS PROGRESS PESANAN</p>
    </div>
    <p class="mt-2 text-xs text-gray-500">Preview ini hanya tampilan referensi (main logic tidak diubah).</p>
    <div class="mt-4 flex items-center justify-between gap-3">
        <button type="button" data-prev-step="3" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700">Kembali</button>
        <button type="submit" class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700">
            {{ $isEdit ? 'Update Pesanan' : 'Simpan Pesanan' }}
        </button>
    </div>
</section>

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
        const customerPhoneInput = document.querySelector('input[name="new_customer_phone"]');
        const customerEmailInput = document.querySelector('input[name="new_customer_email"]');
        const customerAddressInput = document.querySelector('textarea[name="new_customer_address"]');
        const previewCustomer = document.getElementById('preview-customer');
        const previewItems = document.getElementById('preview-items');
        const previewTotal = document.getElementById('preview-total');
        const previewItemList = document.getElementById('preview-item-list');
        const previewDeadline = document.getElementById('preview-deadline');
        const previewDate = document.getElementById('preview-date');
        const previewNumber = document.getElementById('preview-number');

        if (!container || !addButton) return;

        const normalize = (v) => String(v ?? '').trim().toLowerCase();
        const toNumber = (value) => {
            const parsed = Number(value);
            return Number.isFinite(parsed) ? parsed : 0;
        };

        const formatIdr = (value) => `Rp ${Math.max(value, 0).toLocaleString('id-ID')}`;

        const resolvePriceByCustomerCategory = (meta) => {
            if (!meta) return 0;

            const selectedCustomer = customerSelect?.options?.[customerSelect.selectedIndex];
            const category = normalize(selectedCustomer?.dataset?.category || '');

            if (category === 'pelanggan pedagang besar') {
                return toNumber(meta.reseller_besar_price || meta.reseller_price || meta.base_price || 0);
            }

            if (category === 'pelanggan pedagang kecil') {
                return toNumber(meta.reseller_kecil_price || meta.reseller_price || meta.base_price || 0);
            }

            return toNumber(meta.base_price || 0);
        };
        const stepPanels = Array.from(document.querySelectorAll('[data-step-panel]'));
        const stepIndicators = Array.from(document.querySelectorAll('[data-step-indicator]'));
        const setStep = (step) => {
            stepPanels.forEach((panel) => panel.classList.toggle('hidden', Number(panel.dataset.stepPanel) !== step));
            stepIndicators.forEach((indicator) => {
                const active = Number(indicator.dataset.stepIndicator) === step;
                indicator.classList.toggle('bg-blue-600', active);
                indicator.classList.toggle('text-white', active);
                indicator.classList.toggle('bg-blue-100', !active);
                indicator.classList.toggle('text-blue-700', !active);
            });
            if (step === 4) updatePreview();
        };

        const updatePreview = () => {
            const selected = customerSelect?.options?.[customerSelect.selectedIndex];
            const customerLabel = (customerNameInput?.value ?? '').trim() || (selected?.value ? (selected.textContent ?? '').trim() : 'Umum / Walk-in');
            const cards = [...container.querySelectorAll('[data-index]')];
            const formatDate = (value) => {
                if (!value || !value.includes('-')) return value || '-';
                const [year, month, day] = value.split('-');
                return `${day}/${month}/${year}`;
            };

            if (previewCustomer) previewCustomer.textContent = customerLabel || '-';
            if (previewItems) previewItems.textContent = String(cards.length);
            if (previewTotal) previewTotal.textContent = estimatedRemaining?.textContent || estimatedTotal?.textContent || 'Rp 0';

            const deadlineInput = document.querySelector('input[name="deadline"]');
            if (previewDeadline) previewDeadline.textContent = formatDate(deadlineInput?.value || '-');
            if (previewDate) previewDate.textContent = formatDate(document.querySelector('input[name="order_date"]')?.value || '-');
            if (previewNumber && !previewNumber.textContent.trim()) previewNumber.textContent = 'AUTO';

            if (previewItemList) {
                const lines = cards.map((card) => {
                    const productName = card.querySelector('[data-field="product_id"] option:checked')?.textContent?.trim() || 'Produk belum dipilih';
                    const qty = card.querySelector('[data-field="qty"]')?.value || '0';
                    return `${productName} (${qty})`;
                });
                previewItemList.innerHTML = (lines.length ? lines : ['-']).map((line) => `<li>${line}</li>`).join('');
            }
        };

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
                            value="${products.find((product) => String(product.id) === String(item.product_id ?? ''))?.name ?? ''}"
                            class="mb-2 w-full rounded-lg border-gray-300 text-sm"
                            placeholder="Ketik nama produk..."
                        >
                        <select data-field="product_id" class="w-full rounded-lg border-gray-300 text-sm" required>
                            <option value="">Pilih produk</option>
                            ${products.map((product) => `<option value="${product.id}" data-category="${product.category ?? ''}" ${String(item.product_id ?? '') === String(product.id) ? 'selected' : ''}>${product.name}</option>`).join('')}
                        </select>
                    </div>
                    <div data-pxl-wrapper class="${modeClass} md:col-span-2">
                        <label class="mb-1 block text-sm font-medium text-gray-700">Dimensi P x L (meter)</label>
                        <div class="grid gap-3 md:grid-cols-2">
                            <input data-field="dimension_p" type="number" min="0" step="0.01" value="${item.dimension_p ?? ''}" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Panjang">
                            <input data-field="dimension_l" type="number" min="0" step="0.01" value="${item.dimension_l ?? ''}" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Lebar">
                        </div>
                    </div>
                    <div data-print-wrapper class="${modeClass}">
                        <label class="mb-1 block text-sm font-medium text-gray-700">Jumlah Cetakan</label>
                        <input data-field="print_count" type="number" min="1" step="1" value="${item.print_count ?? 1}" class="w-full rounded-lg border-gray-300 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Jumlah</label>
                        <input data-field="qty" type="number" min="0.01" step="0.01" value="${item.qty ?? 1}" class="w-full rounded-lg border-gray-300 text-sm" required>
                        <p data-helper class="mt-1 text-xs text-gray-500">Min order: 1 pcs</p>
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

        const syncProductSearchValue = (card) => {
            const productSearch = card.querySelector('[data-field="product_search"]');
            const productSelect = card.querySelector('[data-field="product_id"]');
            if (!productSearch || !productSelect) return;

            const selectedProduct = products.find((product) => String(product.id) === String(productSelect.value || ''));
            productSearch.value = selectedProduct?.name ?? productSearch.value;
        };

        const syncProductByCategory = (card, keyword = '', forceSelectFirst = false) => {
            const categorySelect = card.querySelector('[data-field="category_id"]');
            const productSelect = card.querySelector('[data-field="product_id"]');
            if (!categorySelect || !productSelect) return;

            const selectedCategory = categories[String(categorySelect.value || '')] ?? '';
            const normalizedKeyword = normalize(keyword);
            const hasKeyword = normalizedKeyword.length >= 1;
            const hasCategory = normalize(selectedCategory).length >= 1;
            const currentValue = String(productSelect.value || '');

            const filteredProducts = hasCategory
                ? products.filter((product) => {
                    const sameCategory = normalize(product.category) === normalize(selectedCategory);
                    const sameKeyword = !hasKeyword || normalize(product.name).includes(normalizedKeyword);
                    return sameCategory && sameKeyword;
                })
                : [];

            productSelect.innerHTML = '<option value="">Pilih produk</option>'
                + filteredProducts.map((product) => `<option value="${product.id}" data-category="${product.category ?? ''}">${product.name}</option>`).join('');

            const shouldKeepCurrent = filteredProducts.some((product) => String(product.id) === currentValue) && !forceSelectFirst;
            productSelect.value = shouldKeepCurrent ? currentValue : '';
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
                priceInput.value = resolvePriceByCustomerCategory(meta);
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
            updatePreview();
        };

        const bindItemEvents = (card) => {
            const categorySelect = card.querySelector('[data-field="category_id"]');
            const productSelect = card.querySelector('[data-field="product_id"]');
            const productSearch = card.querySelector('[data-field="product_search"]');
            const removeButton = card.querySelector('.remove-item');

            const visibleProductOptions = () => [...(productSelect?.options ?? [])].filter((option) => option.value && !option.hidden);
            const filterProducts = () => {
                if (!productSearch || !productSelect) return;
                syncProductByCategory(card, productSearch.value, false);

                const selectedOption = productSelect.options[productSelect.selectedIndex];
                const selectedStillVisible = selectedOption && selectedOption.value && !selectedOption.hidden;
                const visible = visibleProductOptions();

                if (visible.length > 0 && !selectedStillVisible) {
                    productSelect.value = '';
                    syncCardMode(card, false);
                    syncPaymentSummary();
                }

                if (visible.length === 0) {
                    productSelect.value = '';
                    syncCardMode(card, false);
                    syncPaymentSummary();
                }
            };

            categorySelect?.addEventListener('change', () => {
                syncProductByCategory(card, productSearch?.value ?? '', true);
                filterProducts();
            });

            productSelect?.addEventListener('change', () => {
                syncProductSearchValue(card);
                syncCardMode(card);
                syncPaymentSummary();
            });

            productSearch?.addEventListener('input', () => {
                filterProducts();
            });

            productSearch?.addEventListener('keydown', (event) => {
                if (event.key === 'Enter') event.preventDefault();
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

            filterProducts();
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
                if (shouldAutoPrice) {
                    [...container.querySelectorAll('[data-index]')].forEach((card) => syncCardMode(card));
                    syncPaymentSummary();
                }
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
        const findDuplicateNewCustomer = () => {
            const name = normalize(customerNameInput?.value);
            const phone = normalize(customerPhoneInput?.value);
            const email = normalize(customerEmailInput?.value);
            const address = normalize(customerAddressInput?.value);

            if (!name && !phone && !email && !address) return null;

            return Array.from(customerSelect?.options ?? []).find((option) => {
                if (!option.value) return false;

                const existingName = normalize(option.textContent);
                const existingPhone = normalize(option.dataset.phone);
                const existingEmail = normalize(option.dataset.email);
                const existingAddress = normalize(option.dataset.address);

                return (name && existingName === name)
                    || (phone && existingPhone === phone)
                    || (email && existingEmail === email)
                    || (address && existingAddress === address);
            }) ?? null;
        };

        const showPrintingAlert = (message) => {
            if (window.appDialogs?.alert) {
                window.appDialogs.alert(message, {
                    title: 'Informasi Pesanan',
                    confirmText: 'OK',
                });
                return;
            }

            window.alert(message);
        };

        document.querySelectorAll('[data-next-step]').forEach((button) => {
            button.addEventListener('click', () => {
                const nextStep = Number(button.dataset.nextStep);

                if (nextStep === 2 && !customerSelect?.value && (customerNameInput?.value ?? '').trim().length > 0) {
                    const duplicate = findDuplicateNewCustomer();
                    if (duplicate) {
                        showPrintingAlert(`data pelanggan ini sudah ada di database dengan atas nama ${duplicate.textContent.trim()} nomer telp ${duplicate.dataset.phone?.trim() || '-'}. Silakan isi ulang data customer baru.`);
                        if (customerNameInput) customerNameInput.value = '';
                        if (customerPhoneInput) customerPhoneInput.value = '';
                        if (customerEmailInput) customerEmailInput.value = '';
                        if (customerAddressInput) customerAddressInput.value = '';
                        customerNameInput?.focus();
                        return;
                    }
                }

                setStep(nextStep);
            });
        });
        document.querySelectorAll('[data-prev-step]').forEach((button) => {
            button.addEventListener('click', () => setStep(Number(button.dataset.prevStep)));
        });
        setStep(1);
        renameInputNames();
        syncPaymentSummary();

        @if (session('duplicate_customer_alert'))
            showPrintingAlert(@json(session('duplicate_customer_alert')));
        @endif
    })();
</script>
