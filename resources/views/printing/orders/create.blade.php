<x-app-layout title="Transaksi Penjualan">
    <div class="mb-5 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <h1 class="text-2xl font-semibold text-gray-900">🛒 Transaksi Penjualan</h1>
        <nav class="text-sm text-gray-500">
            <ol class="flex items-center gap-2">
                <li><a href="{{ route('printing.index') }}" class="hover:text-blue-600">Dashboard</a></li>
                <li>›</li>
                <li class="font-medium text-gray-700">Transaksi</li>
            </ol>
        </nav>
    </div>

    @php
        $selectedCustomerId = old('customer_id');
        $selectedCustomer = $customers->firstWhere('id', (int) $selectedCustomerId);
    @endphp

    <div class="grid gap-5 xl:grid-cols-12">
        <div class="xl:col-span-4">
            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="border-b border-gray-200 bg-gray-50 px-4 py-3">
                    <h2 class="text-xl font-medium text-gray-800">Data Pelanggan</h2>
                </div>
                <div class="space-y-4 px-4 py-4 text-sm">
                    <div>
                        <p class="mb-1 text-gray-600">Nama</p>
                        <p class="font-semibold text-gray-900" id="customer-name-preview">{{ $selectedCustomer?->name ?? 'Customer Umum' }}</p>
                    </div>
                    <div>
                        <p class="mb-1 text-gray-600">Type</p>
                        <span id="customer-type-preview" class="inline-flex rounded bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-700">
                            {{ $selectedCustomer?->category ? ucfirst($selectedCustomer->category) : 'Umum' }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="xl:col-span-8">
            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm lg:p-8">
        <div class="mb-5 border-b border-gray-200">
            <nav class="-mb-px flex gap-6 text-sm font-medium">
                <button type="button" data-tab-target="input-pesanan" class="tab-trigger border-b-2 border-blue-600 px-1 py-3 text-blue-600">Input Pesanan</button>
                <button type="button" data-tab-target="tambahan-lain" class="tab-trigger border-b-2 border-transparent px-1 py-3 text-gray-500">Tambahan Lain</button>
            </nav>
        </div>

        <form id="printing-order-form" action="{{ route('printing.orders.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @php
                $categoryOptions = $products->pluck('category')->filter()->unique()->values();
                $customerMeta = $customers->mapWithKeys(fn ($customer) => [
                    $customer->id => [
                        'category' => strtolower(trim((string) ($customer->category ?? 'pelanggan biasa'))),
                    ],
                ]);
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
            @endphp

            @if ($errors->any())
                <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    Mohon cek kembali input form. Ada data yang belum valid.
                </div>
            @endif

            <div data-tab-panel="input-pesanan" class="space-y-6">
                <input type="hidden" name="order_date" value="{{ old('order_date', now()->toDateString()) }}">
                <input type="hidden" name="production_status" value="menunggu">
                <input type="hidden" name="items[0][material_id]" value="">

                <div class="grid gap-6 lg:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">Kategori</label>
                        <select name="items[0][category_id]" id="category_id" class="w-full rounded-lg border-gray-300 text-sm">
                            <option value="">Pilih kategori</option>
                            @foreach($categoryOptions as $index => $category)
                                <option value="{{ $index + 1 }}" @selected(old('items.0.category_id') == ($index + 1))>{{ $category }}</option>
                            @endforeach
                        </select>
                        @error('items.0.category_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">Prioritas Cetak</label>
                        <select name="items[0][priority]" id="priority" class="w-full rounded-lg border-gray-300 text-sm">
                            @foreach($priorities as $value => $label)
                                <option value="{{ $value }}" @selected(old('items.0.priority', 'normal') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">Produk</label>
                        <select id="product_id" name="items[0][product_id]" class="w-full rounded-lg border-gray-300 text-sm">
                            <option value="">Pilih produk</option>
                            @foreach($products as $product)
                                <option value="{{ $product->id }}" data-category="{{ $product->category }}" data-mode="{{ strtolower((string) ($product->price_calculation_mode ?? '')) }}" @selected(old('items.0.product_id') == $product->id)>{{ $product->name }}</option>
                            @endforeach
                        </select>
                        @error('items.0.product_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label id="size-label" class="mb-2 block text-sm font-medium text-gray-700">Ukuran</label>
                        <div id="size-wrapper" class="space-y-2">
                            <select name="items[0][size_id]" id="size_id" class="w-full rounded-lg border-gray-300 text-sm">
                                <option value="">Pilih ukuran</option>
                                @foreach($sizes as $size)
                                    <option value="{{ $size->id }}" @selected(old('items.0.size_id') == $size->id)>{{ $size->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <input id="ukuran_text" name="items[0][ukuran_text]" value="{{ old('items.0.ukuran_text') }}" class="mt-2 w-full rounded-lg border-gray-300 text-sm" placeholder="Ukuran custom (opsional)">
                        <div id="size-pxl-wrapper" class="hidden">
                            <div class="grid grid-cols-2 gap-3">
                                <div class="flex">
                                    <input type="number" min="0" step="0.01" id="dimension_p" name="items[0][dimension_p]" value="{{ old('items.0.dimension_p') }}" class="w-full rounded-l-lg border border-r-0 border-gray-300 text-sm" placeholder="Panjang">
                                    <span class="inline-flex items-center rounded-r-lg border border-gray-300 bg-gray-50 px-3 text-sm text-gray-600">m</span>
                                </div>
                                <div class="flex">
                                    <input type="number" min="0" step="0.01" id="dimension_l" name="items[0][dimension_l]" value="{{ old('items.0.dimension_l') }}" class="w-full rounded-l-lg border border-r-0 border-gray-300 text-sm" placeholder="Lebar">
                                    <span class="inline-flex items-center rounded-r-lg border border-gray-300 bg-gray-50 px-3 text-sm text-gray-600">m</span>
                                </div>
                            </div>
                            <p class="mt-1 text-xs text-gray-500">Isi panjang & lebar. Qty otomatis = Panjang × Lebar.</p>
                        </div>
                    </div>

                    <div class="lg:col-span-2">
                        <label class="mb-2 block text-sm font-medium text-gray-700">Nama Pesanan</label>
                        <input type="text" id="order_name" name="items[0][order_name]" value="{{ old('items.0.order_name') }}" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Contoh: Brosur Promo Mei">
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">Qty</label>
                        <input type="number" min="1" step="1" id="qty" name="items[0][qty]" value="{{ old('items.0.qty', 1) }}" class="w-full rounded-lg border-gray-300 text-sm" required>
                        <p class="mt-1 text-xs text-gray-500" id="qty-helper">Min Order: 1 pcs</p>
                        @error('items.0.qty') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">Keterangan</label>
                        <textarea name="items[0][notes]" rows="3" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Keterangan pesanan">{{ old('items.0.notes') }}</textarea>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">Waktu Selesai</label>
                        <div class="grid grid-cols-2 gap-3">
                            <input type="date" name="items[0][due_date]" value="{{ old('items.0.due_date', now()->toDateString()) }}" class="rounded-lg border-gray-300 text-sm">
                            <input type="time" name="items[0][due_time]" value="{{ old('items.0.due_time') }}" class="rounded-lg border-gray-300 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">Pelanggan</label>
                        <select name="customer_id" id="customer_id" class="w-full rounded-lg border-gray-300 text-sm">
                            <option value="">Umum / Walk-in</option>
                            <option value="__new__" @selected(old('customer_id') === '__new__')>+ Tambah customer baru</option>
                            @foreach($customers as $customer)
                                <option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)>{{ $customer->name }}</option>
                            @endforeach
                        </select>
                        <div id="new-customer-wrapper" class="mt-2 hidden space-y-2 rounded-lg border border-gray-200 bg-gray-50 p-3">
                            <input type="text" name="new_customer_name" value="{{ old('new_customer_name') }}" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Nama customer baru">
                            <input type="text" name="new_customer_phone" value="{{ old('new_customer_phone') }}" class="w-full rounded-lg border-gray-300 text-sm" placeholder="No. HP (opsional)">
                            <input type="email" name="new_customer_email" value="{{ old('new_customer_email') }}" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Email (opsional)">
                            <textarea name="new_customer_address" rows="2" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Alamat (opsional)">{{ old('new_customer_address') }}</textarea>
                        </div>
                        @error('new_customer_name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        @error('new_customer_email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">Finishing</label>
                        <select name="items[0][finishing_id]" id="finishing_id" class="w-full rounded-lg border-gray-300 text-sm">
                            <option value="">Pilih finishing</option>
                            @foreach($finishings as $finishing)
                                <option value="{{ $finishing->id }}" @selected(old('items.0.finishing_id') == $finishing->id)>{{ $finishing->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">Potong</label>
                        <select name="items[0][cutting_type]" id="cutting_type" class="w-full rounded-lg border-gray-300 text-sm">
                            @foreach($cuttingTypes as $value => $label)
                                <option value="{{ $value }}" @selected(old('items.0.cutting_type', 'standar') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">Divisi</label>
                        <select name="items[0][division_id]" class="w-full rounded-lg border-gray-300 text-sm">
                            <option value="">Pilih divisi</option>
                            @foreach($divisions as $id => $division)
                                <option value="{{ $id }}" @selected(old('items.0.division_id') == $id)>{{ $division }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">Upload File</label>
                        <input type="file" name="design_file" class="w-full rounded-lg border-gray-300 text-sm" accept=".pdf,.cdr,.ai,.eps,.psd,.jpg,.jpeg,.png">
                        <p class="mt-1 text-xs text-gray-500">max file upload 20 MB</p>
                        @error('design_file') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">Harga Satuan</label>
                        <input type="text" id="unit_price_preview" class="w-full rounded-lg border-gray-300 bg-gray-50 text-sm" readonly>
                        <input type="hidden" id="unit_price" name="items[0][unit_price]" value="{{ old('items.0.unit_price', 0) }}">
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">Subtotal</label>
                        <input type="text" id="subtotal_preview" class="w-full rounded-lg border-gray-300 bg-gray-50 text-sm" readonly>
                        <input type="hidden" id="subtotal_hidden" name="items[0][price]" value="{{ old('items.0.unit_price', 0) }}">
                    </div>
                </div>
            </div>

            <div data-tab-panel="tambahan-lain" class="hidden">
                <div class="grid gap-6 lg:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">Biaya Desain</label>
                        <input type="number" min="0" step="0.01" id="design_cost" name="design_cost" value="{{ old('design_cost', 0) }}" class="w-full rounded-lg border-gray-300 text-sm">
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">Biaya Revisi</label>
                        <input type="number" min="0" step="0.01" id="revision_cost" name="revision_cost" value="{{ old('revision_cost', 0) }}" class="w-full rounded-lg border-gray-300 text-sm">
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">Biaya Ekspedisi</label>
                        <input type="number" min="0" step="0.01" id="shipping_cost" name="shipping_cost" value="{{ old('shipping_cost', 0) }}" class="w-full rounded-lg border-gray-300 text-sm">
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">Biaya Custom Lain</label>
                        <input type="number" min="0" step="0.01" id="extra_cost" name="extra_cost" value="{{ old('extra_cost', 0) }}" class="w-full rounded-lg border-gray-300 text-sm">
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">Diskon</label>
                        <input type="number" min="0" step="0.01" id="discount" name="discount" value="{{ old('discount', 0) }}" class="w-full rounded-lg border-gray-300 text-sm">
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">Pajak (%)</label>
                        <input type="number" min="0" step="0.01" id="tax" name="tax" value="{{ old('tax', 0) }}" class="w-full rounded-lg border-gray-300 text-sm">
                    </div>
                    <div class="lg:col-span-2">
                        <label class="mb-2 block text-sm font-medium text-gray-700">Catatan Tambahan</label>
                        <textarea rows="4" name="additional_notes" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Catatan biaya tambahan, permintaan khusus, dll.">{{ old('additional_notes') }}</textarea>
                    </div>
                </div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                <h3 class="text-sm font-semibold text-gray-800">Ringkasan Pembayaran</h3>
                <div class="mt-3 grid gap-4 lg:grid-cols-2">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-gray-500">Total Tagihan</label>
                            <input type="text" id="grand_total_preview" class="w-full rounded-lg border-gray-300 bg-white text-sm" readonly>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-gray-500">DP</label>
                            <input type="number" min="0" step="0.01" id="dp_amount" name="dp_amount" value="{{ old('dp_amount', 0) }}" class="w-full rounded-lg border-gray-300 text-sm">
                            @error('dp_amount') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-gray-500">Kekurangan Pembayaran</label>
                            <input type="text" id="remaining_payment_preview" class="w-full rounded-lg border-gray-300 bg-white text-sm font-semibold text-amber-700" readonly>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-gray-500">Status Pembayaran</label>
                            <input type="text" id="payment_status_preview" class="w-full rounded-lg border-gray-300 bg-white text-sm" readonly>
                        </div>
                    </div>
                </div>
                <p class="mt-2 text-xs text-gray-500">
                    DP akan otomatis mengurangi kekurangan pembayaran. Saat pesanan disimpan, DP dan sisa tagihan langsung tercatat di keuangan.
                </p>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-3 border-t border-gray-200 pt-5">
                <button type="button" id="estimate-btn" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Cek Estimasi Harga</button>
                <button type="submit" class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700">Tambahkan</button>
            </div>
        </form>
            </div>
        </div>
    </div>

    <div class="mt-5 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-200 bg-gray-50 px-4 py-3">
            <h3 class="text-xl font-medium text-gray-800">Daftar Pesanan</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-gray-700">
                    <tr>
                        <th class="px-4 py-3 text-left">No</th>
                        <th class="px-4 py-3 text-left">Detail Pesanan</th>
                        <th class="px-4 py-3 text-left">Ukuran</th>
                        <th class="px-4 py-3 text-left">Divisi</th>
                        <th class="px-4 py-3 text-left">Harga</th>
                        <th class="px-4 py-3 text-left">Qty</th>
                        <th class="px-4 py-3 text-left">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td colspan="7" class="px-4 py-5 text-center text-gray-500">Belum ada item yang ditambahkan.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        (() => {
            const tabTriggers = document.querySelectorAll('.tab-trigger');
            const tabPanels = document.querySelectorAll('[data-tab-panel]');
            const formatter = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });

            tabTriggers.forEach((trigger) => {
                trigger.addEventListener('click', () => {
                    const target = trigger.dataset.tabTarget;
                    tabTriggers.forEach((item) => item.className = 'tab-trigger border-b-2 border-transparent px-1 py-3 text-gray-500');
                    trigger.className = 'tab-trigger border-b-2 border-blue-600 px-1 py-3 text-blue-600';
                    tabPanels.forEach((panel) => panel.classList.toggle('hidden', panel.dataset.tabPanel !== target));
                });
            });

            const estimateBtn = document.getElementById('estimate-btn');
            const unitPriceInput = document.getElementById('unit_price');
            const unitPricePreview = document.getElementById('unit_price_preview');
            const subtotalPreview = document.getElementById('subtotal_preview');
            const priceHidden = document.getElementById('subtotal_hidden');
            const productInput = document.getElementById('product_id');
            const categoryInput = document.getElementById('category_id');
            const qtyInput = document.getElementById('qty');
            const qtyHelper = document.getElementById('qty-helper');
            const orderNameInput = document.getElementById('order_name');
            const customerInput = document.getElementById('customer_id');
            const newCustomerWrapper = document.getElementById('new-customer-wrapper');
            const customerNamePreview = document.getElementById('customer-name-preview');
            const customerTypePreview = document.getElementById('customer-type-preview');
            const sizeInput = document.getElementById('size_id');
            const sizeWrapper = document.getElementById('size-wrapper');
            const sizePxlWrapper = document.getElementById('size-pxl-wrapper');
            const sizeLabel = document.getElementById('size-label');
            const ukuranTextInput = document.getElementById('ukuran_text');
            const dimensionP = document.getElementById('dimension_p');
            const dimensionL = document.getElementById('dimension_l');
            const designCostInput = document.getElementById('design_cost');
            const revisionCostInput = document.getElementById('revision_cost');
            const shippingCostInput = document.getElementById('shipping_cost');
            const extraCostInput = document.getElementById('extra_cost');
            const discountInput = document.getElementById('discount');
            const taxInput = document.getElementById('tax');
            const dpAmountInput = document.getElementById('dp_amount');
            const grandTotalPreview = document.getElementById('grand_total_preview');
            const remainingPaymentPreview = document.getElementById('remaining_payment_preview');
            const paymentStatusPreview = document.getElementById('payment_status_preview');
            const productMeta = @json($productMeta);
            const customerMeta = @json($customerMeta);
            const categories = @json($categoryOptions->values());

            const setPrice = (unitPrice, subtotal) => {
                unitPriceInput.value = unitPrice;
                priceHidden.value = unitPrice;
                unitPricePreview.value = formatter.format(unitPrice || 0);
                subtotalPreview.value = formatter.format(subtotal || 0);
                recalculatePaymentSummary();
            };

            setPrice(Number(unitPriceInput.value || 0), Number({{ old('items.0.qty', 1) }} * (unitPriceInput.value || 0)));
            const oldDimensionP = Number(@json(old('items.0.dimension_p', 0)) || 0);
            const oldDimensionL = Number(@json(old('items.0.dimension_l', 0)) || 0);
            let lastAutoOrderName = '';

            const syncOrderNameWithProduct = () => {
                const productName = productMeta[productInput.value]?.name ?? '';
                if (!orderNameInput || !productName) {
                    return;
                }

                if (!orderNameInput.value || orderNameInput.value === lastAutoOrderName) {
                    orderNameInput.value = productName;
                    lastAutoOrderName = productName;
                }
            };

            const toggleNewCustomerForm = () => {
                if (!customerInput || !newCustomerWrapper) return;
                newCustomerWrapper.classList.toggle('hidden', customerInput.value !== '__new__');
            };

            const syncCustomerPreview = () => {
                if (!customerInput || !customerNamePreview || !customerTypePreview) return;

                const selectedValue = customerInput.value;
                const selectedLabel = customerInput.selectedOptions?.[0]?.textContent?.trim() || 'Customer Umum';
                const isGeneral = !selectedValue || selectedValue === '__new__';
                const customerCategory = customerMeta[selectedValue]?.category || 'umum';

                customerNamePreview.textContent = isGeneral
                    ? (selectedValue === '__new__' ? 'Customer Baru' : 'Customer Umum')
                    : selectedLabel;
                customerTypePreview.textContent = isGeneral ? 'Umum' : (customerCategory.charAt(0).toUpperCase() + customerCategory.slice(1));
            };

            const normalizeText = (value) => String(value ?? '').trim().toLowerCase();

            const getCategoryNameFromSelect = () => {
                const selectedIndex = Number(categoryInput.value || 0) - 1;
                return selectedIndex >= 0 ? (categories[selectedIndex] ?? null) : null;
            };

            const renderProductsByCategory = () => {
                const selectedCategoryName = getCategoryNameFromSelect();
                const selectableValues = [];

                // Filter produk berdasarkan kategori yang dipilih
                if (!selectedCategoryName) {
                    // Jika kategori tidak dipilih, tampilkan semua produk
                    Array.from(productInput.options).forEach((option) => {
                        if (option.value) {
                            option.hidden = false;
                            option.disabled = false;
                            selectableValues.push(option.value);
                        }
                    });
                } else {
                    // Filter hanya produk yang sesuai dengan kategori
                    Array.from(productInput.options).forEach((option) => {
                        if (!option.value) {
                            option.hidden = false;
                            return;
                        }

                        const optionCategory = normalizeText(option.dataset.category);
                        const isMatch = optionCategory === normalizeText(selectedCategoryName);
                        option.hidden = !isMatch;
                        option.disabled = !isMatch;

                        if (isMatch) {
                            selectableValues.push(option.value);
                        }
                    });
                }

                // Reset produk jika tidak valid
                if (!selectableValues.includes(productInput.value)) {
                    productInput.value = selectableValues[0] ?? '';
                }

                syncOrderNameWithProduct();
            };

            const getCalculationMode = () => {
                if (!productInput.value) return 'qty';
                
                const meta = productMeta[productInput.value] ?? null;
                const selectedMode = productInput?.selectedOptions?.[0]?.dataset?.mode ?? '';
                const mode = String(meta?.mode ?? selectedMode ?? '').toLowerCase().trim();
                
                // Deteksi mode pxl dengan berbagai variasi nama
                const isPxL = mode.includes('pxl') 
                    || mode === 'p x l' 
                    || mode === 'p*l' 
                    || mode === 'p×l'
                    || mode.includes('panjang')
                    || mode.includes('lebar');
                    
                return isPxL ? 'pxl' : 'qty';
            };

            const updateQtyMode = () => {
                if (!productInput.value) {
                    // Reset ke default jika tidak ada produk
                    sizeWrapper?.classList.remove('hidden');
                    sizePxlWrapper?.classList.add('hidden');
                    if (qtyInput) qtyInput.readOnly = false;
                    return;
                }

                const meta = productMeta[productInput.value] ?? null;
                const mode = getCalculationMode();
                const isPxL = mode === 'pxl';
                
                const defaultMin = isPxL 
                    ? Math.max(Number(meta?.minimum_order || 0), 0.01)
                    : Math.max(Number(meta?.general_min_qty || 1), 1);
                const unit = (meta?.unit === 'meter' || meta?.unit === 'm') ? 'm²' : (meta?.unit || 'pcs');

                // Konfigurasi input qty
                qtyInput.min = defaultMin;
                qtyInput.step = isPxL ? '0.01' : '1';
                qtyInput.readOnly = isPxL;
                
                // Toggle tampilan size/dimension fields
                sizeWrapper?.classList.toggle('hidden', isPxL);
                sizePxlWrapper?.classList.toggle('hidden', !isPxL);
                
                // Update label
                if (sizeLabel) {
                    sizeLabel.textContent = isPxL ? 'Ukuran (P x L)' : 'Ukuran Terkunci';
                }
                
                // Update helper text
                qtyHelper.textContent = isPxL 
                    ? `Min Order: ${defaultMin} ${unit}`
                    : `Qty otomatis diisi saat dimension P x L diisi`;
                
                // Disable size select (selalu terkunci)
                if (sizeInput) {
                    sizeInput.disabled = true;
                    sizeInput.value = '';
                }
                
                // Update text input ukuran
                if (ukuranTextInput) {
                    ukuranTextInput.readOnly = true;
                    if (isPxL) {
                        const p = Number(dimensionP.value || 0);
                        const l = Number(dimensionL.value || 0);
                        ukuranTextInput.value = (p > 0 && l > 0) ? `${p} x ${l} m` : '';
                        ukuranTextInput.placeholder = 'Otomatis dari Panjang x Lebar';
                    } else {
                        ukuranTextInput.value = '';
                        ukuranTextInput.placeholder = 'Ukuran terkunci untuk produk hitung Qty';
                    }
                }

                // Clear dimension jika bukan pxl mode
                if (!isPxL) {
                    dimensionP.value = '';
                    dimensionL.value = '';
                }
            };

            const syncQtyFromDimension = () => {
                if (sizePxlWrapper?.classList.contains('hidden')) {
                    return;
                }

                const p = Number(dimensionP.value || 0);
                const l = Number(dimensionL.value || 0);
                const area = p > 0 && l > 0 ? Number((p * l).toFixed(4)) : 0;
                qtyInput.value = area > 0 ? area : '';
                if (ukuranTextInput) {
                    ukuranTextInput.value = area > 0 ? `${p} x ${l} m` : '';
                }
            };

            const toPositiveNumber = (value) => {
                const numericValue = Number(value || 0);
                return Number.isFinite(numericValue) ? Math.max(numericValue, 0) : 0;
            };

            const recalculatePaymentSummary = () => {
                const subtotal = toPositiveNumber(qtyInput.value) * toPositiveNumber(unitPriceInput.value);
                const designCost = toPositiveNumber(designCostInput?.value);
                const revisionCost = toPositiveNumber(revisionCostInput?.value);
                const shippingCost = toPositiveNumber(shippingCostInput?.value);
                const extraCost = toPositiveNumber(extraCostInput?.value);
                const discount = toPositiveNumber(discountInput?.value);
                const taxRate = toPositiveNumber(taxInput?.value);

                const beforeTax = Math.max(subtotal + designCost + revisionCost + shippingCost + extraCost - discount, 0);
                const taxNominal = beforeTax * (taxRate / 100);
                const grandTotal = Math.max(beforeTax + taxNominal, 0);

                let dpValue = toPositiveNumber(dpAmountInput?.value);
                if (dpValue > grandTotal) {
                    dpValue = grandTotal;
                    if (dpAmountInput) dpAmountInput.value = dpValue.toFixed(2);
                }

                const remaining = Math.max(grandTotal - dpValue, 0);
                const status = dpValue <= 0
                    ? 'Belum Bayar'
                    : (remaining <= 0 ? 'Lunas' : 'DP / Sebagian');

                if (grandTotalPreview) grandTotalPreview.value = formatter.format(grandTotal);
                if (remainingPaymentPreview) remainingPaymentPreview.value = formatter.format(remaining);
                if (paymentStatusPreview) paymentStatusPreview.value = status;
            };

            // Event listeners untuk kategori change
            categoryInput.addEventListener('change', () => {
                renderProductsByCategory();
                updateQtyMode();
                recalculatePaymentSummary();
            });
            
            // Event listeners untuk produk change
            productInput.addEventListener('change', () => {
                updateQtyMode();
                syncOrderNameWithProduct();
                recalculatePaymentSummary();
            });
            
            // Event listeners lainnya
            customerInput?.addEventListener('change', () => {
                toggleNewCustomerForm();
                syncCustomerPreview();
            });
            dimensionP.addEventListener('input', () => {
                syncQtyFromDimension();
                recalculatePaymentSummary();
            });
            dimensionL.addEventListener('input', () => {
                syncQtyFromDimension();
                recalculatePaymentSummary();
            });
            
            // Restore old dimension values jika ada
            if (oldDimensionP > 0) dimensionP.value = oldDimensionP;
            if (oldDimensionL > 0) dimensionL.value = oldDimensionL;
            
            // Inisialisasi form
            renderProductsByCategory();
            updateQtyMode();
            syncQtyFromDimension();
            syncOrderNameWithProduct();
            toggleNewCustomerForm();
            syncCustomerPreview();
            recalculatePaymentSummary();

            [qtyInput, unitPriceInput, designCostInput, revisionCostInput, shippingCostInput, extraCostInput, discountInput, taxInput, dpAmountInput]
                .filter(Boolean)
                .forEach((input) => {
                    input.addEventListener('input', recalculatePaymentSummary);
                    input.addEventListener('change', recalculatePaymentSummary);
                });

            estimateBtn.addEventListener('click', async () => {
                const payload = {
                    customer_id: (() => {
                        const selectedCustomerId = document.getElementById('customer_id').value;
                        return (selectedCustomerId && selectedCustomerId !== '__new__') ? selectedCustomerId : null;
                    })(),
                    customer_category: (() => {
                        const selectedCustomerId = document.getElementById('customer_id').value;
                        if (!selectedCustomerId || selectedCustomerId === '__new__') {
                            return 'pelanggan biasa';
                        }

                        return customerMeta[selectedCustomerId]?.category || 'pelanggan biasa';
                    })(),
                    product_id: document.getElementById('product_id').value,
                    finishing_id: document.getElementById('finishing_id').value,
                    qty: document.getElementById('qty').value || 1,
                    priority: document.getElementById('priority').value,
                    cutting_type: document.getElementById('cutting_type').value,
                    extra_cost: document.getElementById('extra_cost').value || 0,
                    design_cost: document.getElementById('design_cost').value || 0,
                    revision_cost: document.getElementById('revision_cost').value || 0,
                    shipping_cost: document.getElementById('shipping_cost').value || 0,
                    discount: document.getElementById('discount').value || 0,
                    tax: document.getElementById('tax').value || 0,
                    dimension_p: dimensionP?.value || 0,
                    dimension_l: dimensionL?.value || 0,
                };

                const response = await fetch('{{ route('printing.orders.estimate') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify(payload),
                });

                if (!response.ok) {
                    alert('Estimasi harga gagal dihitung. Periksa input terlebih dahulu.');
                    return;
                }

                const data = await response.json();
                setPrice(Number(data.unit_price || 0), Number(data.subtotal || 0));
            });
        })();
    </script>
</x-app-layout>
