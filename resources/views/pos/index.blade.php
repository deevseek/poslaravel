<x-app-layout title="Point of Sale">
    <div class="mb-5 rounded-3xl bg-gradient-to-b from-slate-100 to-slate-200 p-4 shadow-sm lg:mb-6 lg:rounded-none lg:bg-transparent lg:p-0 lg:shadow-none">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-blue-600 text-lg text-white shadow">🧾</div>
                <div>
                    <h1 class="text-3xl font-bold leading-tight text-slate-800 lg:text-2xl lg:font-semibold">POS</h1>
                    <p class="text-sm text-slate-500 lg:text-gray-600">Point of Sale System</p>
                </div>
            </div>
            <a href="{{ route('products.index') }}" class="inline-flex items-center rounded-full bg-white px-3 py-1.5 text-xs font-semibold text-blue-600 shadow hover:text-blue-700 lg:text-sm">Kelola Produk</a>
        </div>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-4 lg:gap-6 lg:grid-cols-3">
        <div class="space-y-4 lg:col-span-2 lg:space-y-6">
            <form method="POST" action="{{ route('pos.cart.scan') }}" class="flex items-center gap-2 rounded-2xl bg-white p-2 shadow-sm" id="product-scan-form">
                @csrf
                <div class="relative flex-1">
                    <input type="text" name="scan_code" value="{{ old('scan_code') }}" placeholder="Scan barcode / ketik SKU lalu Enter" class="w-full rounded-xl border-gray-200 bg-slate-50 shadow-sm focus:border-blue-500 focus:ring-blue-500" id="product-scan-input" autocomplete="off" />
                    <input type="hidden" name="customer_id" id="scan-customer-id" value="" />
                </div>
                <button type="submit" class="rounded-xl bg-blue-600 px-3 py-2 text-xs font-semibold text-white shadow hover:bg-blue-700">Tambah</button>
            </form>

            <div id="mobile-barcode-scanner-wrapper" class="hidden rounded-2xl bg-white p-3 shadow-sm lg:hidden">
                <button type="button" id="mobile-barcode-scan-btn" class="w-full rounded-xl bg-emerald-600 px-3 py-2 text-xs font-semibold text-white shadow hover:bg-emerald-700">Scan Barcode</button>
                <p id="mobile-barcode-scan-help" class="mt-2 text-xs text-gray-500"></p>
                <div id="mobile-barcode-scan-preview" class="mt-3 hidden overflow-hidden rounded-xl border border-gray-200 bg-black">
                    <video id="mobile-barcode-video" class="h-56 w-full object-cover" playsinline muted></video>
                </div>
            </div>

            <form method="GET" action="{{ route('pos.index') }}" class="flex items-center gap-2 rounded-2xl bg-white p-2 shadow-sm" id="product-search-form">
                <div class="relative flex-1">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari produk..." class="w-full rounded-xl border-gray-200 bg-slate-50 shadow-sm focus:border-blue-500 focus:ring-blue-500" id="product-search-input" autocomplete="off" />
                    <button type="submit" class="absolute inset-y-0 right-0 flex items-center px-3 text-gray-500">🔍</button>
                </div>
            </form>

            <div class="grid grid-cols-3 gap-2">
                <div class="rounded-2xl bg-blue-100 p-3 text-slate-700">
                    <p class="text-xs text-slate-500">Keranjang</p>
                    <p class="text-base font-bold">{{ count($cartItems) }} item</p>
                </div>
                <div class="rounded-2xl bg-emerald-100 p-3 text-slate-700">
                    <p class="text-xs text-slate-500">Subtotal</p>
                    <p class="text-base font-bold">Rp {{ number_format($subtotal, 0, ',', '.') }}</p>
                </div>
                <div class="rounded-2xl bg-amber-100 p-3 text-slate-700">
                    <p class="text-xs text-slate-500">Diskon</p>
                    <p class="text-base font-bold">Rp {{ number_format((float) old('discount', 0), 0, ',', '.') }}</p>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4">
                @forelse ($products as $product)
                    <div class="rounded-2xl border border-gray-200 bg-white p-3 shadow-sm product-card" data-product-id="{{ $product->id }}" data-regular-price="{{ $product->price }}" data-wholesale-price="{{ $product->wholesale_price ?? $product->price }}" data-retail-price="{{ $product->retail_price ?? $product->price }}">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h3 class="line-clamp-1 text-sm font-semibold text-gray-900 sm:text-base">{{ $product->name }}</h3>
                                <p class="text-[10px] text-gray-500">SKU: {{ $product->sku }}</p>
                            </div>
                            <span class="rounded-full bg-gray-100 px-2 py-1 text-[10px] font-semibold text-gray-600">Stok: {{ $product->stock }}</span>
                        </div>
                        <p class="mt-2 text-sm font-semibold text-blue-600 sm:text-base product-price">Rp {{ number_format($product->price, 0, ',', '.') }}</p>
                        <form method="POST" action="{{ route('pos.cart.add') }}" class="mt-3 space-y-2">
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $product->id }}" />
                            <input type="hidden" name="customer_id" class="pos-customer-id-input" value="" />
                            <label class="flex items-center justify-between text-xs text-gray-700 sm:text-sm" for="quantity-{{ $product->id }}">
                                <span>Jumlah</span>
                                <input type="number" id="quantity-{{ $product->id }}" name="quantity" value="1" min="1" class="w-16 rounded-lg border-gray-300 px-2 py-1 text-xs shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:w-24 sm:text-sm" />
                            </label>
                            <button type="submit" class="w-full rounded-xl bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white shadow hover:bg-blue-700 sm:text-sm">+ Tambah</button>
                        </form>
                    </div>
                @empty
                    <p class="col-span-3 text-sm text-gray-500">Produk tidak ditemukan.</p>
                @endforelse
            </div>

            <div>
                {{ $products->links() }}
            </div>

            <div class="mt-8 hidden rounded-lg border border-gray-200 bg-white shadow-sm lg:block">
                <div class="flex flex-col sm:flex-row items-center justify-between gap-2 border-b border-gray-200 px-4 py-3">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">Daftar Transaksi</h2>
                        <p class="text-sm text-gray-500">Cari invoice lama dan cetak ulang.</p>
                    </div>
                    <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">{{ $transactions->total() }} Transaksi</span>
                </div>
                <div class="border-b border-gray-100 px-4 py-3">
                    <form method="GET" action="{{ route('pos.index') }}" class="space-y-3">
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                            <div class="relative flex-1">
                                <input type="text" name="transaction_search" value="{{ request('transaction_search') }}" placeholder="Cari nomor invoice atau customer..." class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                                <button type="submit" class="absolute inset-y-0 right-0 flex items-center px-3 text-gray-500">🔍</button>
                            </div>
                            <div class="flex items-center gap-2">
                                <input type="date" name="transaction_from" value="{{ request('transaction_from') }}" class="rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                                <span class="text-xs text-gray-500">s/d</span>
                                <input type="date" name="transaction_to" value="{{ request('transaction_to') }}" class="rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                            </div>
                        </div>
                        <div class="flex items-center gap-2 text-xs text-gray-500">
                            <span>Filter aktif akan menampilkan transaksi lama.</span>
                            @if (request()->filled('transaction_search') || request()->filled('transaction_from') || request()->filled('transaction_to'))
                                <a href="{{ route('pos.index') }}" class="text-blue-600 hover:text-blue-700">Reset</a>
                            @endif
                        </div>
                    </form>
                </div>
                <div class="divide-y divide-gray-100">
                    @forelse ($transactions as $transaction)
                        <div class="px-4 py-3">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="text-sm font-semibold text-gray-900">{{ $transaction->invoice_number }}</p>
                                    <p class="text-xs text-gray-500">{{ $transaction->created_at->format('d M Y H:i') }}</p>
                                    <p class="text-xs text-gray-500">
                                        {{ $transaction->customer?->name ?? 'Tanpa customer' }}
                                    </p>
                                    <p class="text-sm font-semibold text-emerald-600">Rp {{ number_format($transaction->total, 0, ',', '.') }}</p>
                                    @php($remainingDebt = max((float) $transaction->total - (float) $transaction->paid_amount, 0))
                                    @if ($transaction->payment_method === 'debt')
                                        <p class="text-xs font-semibold {{ $remainingDebt > 0 ? 'text-amber-600' : 'text-emerald-600' }}">
                                            {{ $remainingDebt > 0 ? 'Sisa Hutang: Rp ' . number_format($remainingDebt, 0, ',', '.') : 'Lunas' }}
                                        </p>
                                    @endif
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('pos.receipt', $transaction) }}" class="inline-flex items-center rounded-lg bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700 hover:bg-blue-100">Cetak Ulang</a>
                                    @if ($transaction->customer)
                                        <a href="{{ route('pos.receiver.print', $transaction) }}" class="inline-flex items-center rounded-lg border border-gray-200 bg-white px-3 py-1 text-xs font-semibold text-gray-700 shadow-sm hover:bg-gray-50">Cetak Penerima</a>
                                    @endif
                                    @if ($transaction->payment_method === 'debt' && ($remainingDebt >= 0.01))
                                        <form method="POST" action="{{ route('pos.transactions.settle-debt', $transaction) }}" data-confirm="Catat pelunasan hutang untuk transaksi ini?">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center rounded-lg bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700 hover:bg-amber-100">Bayar Hutang</button>
                                        </form>
                                    @endif
                                    @can('pos.delete')
                                        <form method="POST" action="{{ route('pos.transactions.destroy', $transaction) }}" data-confirm="Hapus transaksi ini?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex items-center rounded-lg bg-red-50 px-3 py-1 text-xs font-semibold text-red-700 hover:bg-red-100">Hapus</button>
                                        </form>
                                    @endcan
                                </div>
                            </div>
                        </div>
                    @empty
                        <p class="px-4 py-6 text-center text-sm text-gray-500">Belum ada transaksi yang selesai.</p>
                    @endforelse
                </div>
                <div class="border-t border-gray-100 px-4 py-3">
                    {{ $transactions->links() }}
                </div>
            </div>
        </div>

        <div class="space-y-4">
            <div class="rounded-2xl border border-gray-200 bg-white shadow-sm">
                <div class="flex items-center justify-between border-b border-gray-200 px-4 py-3">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">Keranjang</h2>
                        <p class="text-sm text-gray-500">Atur jumlah dan checkout.</p>
                    </div>
                    <span id="pos-cart-item-count" class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">{{ count($cartItems) }} Item</span>
                </div>

                <div id="pos-cart-items" class="divide-y divide-gray-100">
                    @forelse ($cartItems as $item)
                        <div class="px-4 py-3">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="text-sm font-semibold text-gray-900">{{ $item['product']->name }}</p>
                                    <p class="text-xs text-gray-500">Rp {{ number_format($item['price'], 0, ',', '.') }} x {{ $item['quantity'] }}</p>
                                    <p class="text-sm font-semibold text-blue-600">Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <form method="POST" action="{{ route('pos.cart.update', $item['product']) }}" class="flex flex-wrap items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <input type="number" name="quantity" value="{{ $item['quantity'] }}" min="1" class="w-16 rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                                        <input type="number" name="price" value="{{ $item['price'] }}" min="0" step="0.01" class="w-24 rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                                        <button type="submit" class="rounded-lg bg-gray-100 px-2 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-200">Update</button>
                                    </form>
                                    <form method="POST" action="{{ route('pos.cart.remove', $item['product']) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg bg-red-50 px-2 py-1 text-xs font-semibold text-red-700 hover:bg-red-100">Hapus</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @empty
                        <p class="px-4 py-6 text-center text-sm text-gray-500">Keranjang masih kosong.</p>
                    @endforelse
                </div>

                <div class="border-t border-gray-200 px-4 py-3 space-y-2 text-sm">
                    <div class="flex items-center justify-between font-semibold text-gray-900">
                        <span>Subtotal</span>
                        <span id="pos-cart-subtotal">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>

            <form method="POST" action="{{ route('pos.checkout') }}" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm space-y-4" data-subtotal="{{ $subtotal }}" data-default-tax-rate="{{ $defaultTaxRate }}">
                @csrf
                <div>
                    <label for="customer_search" class="text-sm font-semibold text-gray-700">Customer</label>
                    <input
                        type="text"
                        id="customer_search"
                        placeholder="Cari nama / email / nomor HP..."
                        class="mt-1 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
                    />
                    <select id="customer_id" name="customer_id" class="mt-2 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">Tanpa customer</option>
                        @foreach ($customers as $customer)
                            <option
                                value="{{ $customer->id }}"
                                data-search="{{ strtolower($customer->name.' '.($customer->email ?? '').' '.($customer->phone ?? '')) }}"
                                @selected(old('customer_id') == $customer->id)
                            >
                                {{ $customer->name }} - {{ $customer->phone ?? '-' }}
                            </option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-gray-500">Gunakan pencarian untuk mempercepat pemilihan customer.</p>
                </div>

                <div class="space-y-3 rounded-lg border border-dashed border-gray-200 bg-gray-50 p-3">
                    <div>
                        <label for="new_customer_name" class="text-sm font-semibold text-gray-700">Nama Customer Baru</label>
                        <input type="text" id="new_customer_name" name="new_customer_name" value="{{ old('new_customer_name') }}" class="mt-1 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                    </div>
                    <div>
                        <label for="new_customer_phone" class="text-sm font-semibold text-gray-700">No. HP</label>
                        <input type="text" id="new_customer_phone" name="new_customer_phone" value="{{ old('new_customer_phone') }}" class="mt-1 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                    </div>
                    <div>
                        <label for="new_customer_email" class="text-sm font-semibold text-gray-700">Email</label>
                        <input type="email" id="new_customer_email" name="new_customer_email" value="{{ old('new_customer_email') }}" class="mt-1 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                    </div>
                    <div>
                        <label for="new_customer_address" class="text-sm font-semibold text-gray-700">Alamat</label>
                        <textarea id="new_customer_address" name="new_customer_address" rows="2" class="mt-1 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">{{ old('new_customer_address') }}</textarea>
                    </div>
                </div>

                <div>
                    <label for="discount" class="text-sm font-semibold text-gray-700">Diskon</label>
                    <input type="number" step="0.01" name="discount" id="discount" value="{{ old('discount', 0) }}" min="0" class="mt-1 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                </div>

                <div>
                    <label for="tax_rate" class="text-sm font-semibold text-gray-700">PPN (%)</label>
                    <input type="number" step="0.01" name="tax_rate" id="tax_rate" value="{{ old('tax_rate', $defaultTaxRate) }}" min="0" max="100" class="mt-1 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                    <p class="mt-1 text-xs text-gray-500">Total tagihan dihitung dari harga jual setelah diskon ditambah PPN.</p>
                </div>

                <div class="rounded-lg border border-dashed border-gray-200 bg-gray-50 p-3 text-sm">
                    <div class="flex items-center justify-between text-gray-700">
                        <span>DPP</span>
                        <span id="tax_base_preview">Rp {{ number_format($defaultGrandTotal - $defaultTaxAmount, 0, ',', '.') }}</span>
                    </div>
                    <div class="mt-2 flex items-center justify-between text-gray-700">
                        <span>PPN Keluaran</span>
                        <span id="tax_amount_preview">Rp {{ number_format($defaultTaxAmount, 0, ',', '.') }}</span>
                    </div>
                    <div class="mt-2 flex items-center justify-between font-semibold text-gray-900">
                        <span>Total Tagihan</span>
                        <span id="grand_total_preview">Rp {{ number_format($defaultGrandTotal, 0, ',', '.') }}</span>
                    </div>
                </div>

                <div>
                    <label for="payment_method" class="text-sm font-semibold text-gray-700">Metode Pembayaran</label>
                    <select id="payment_method" name="payment_method" class="mt-1 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        @foreach ($paymentMethods as $value => $label)
                            <option value="{{ $value }}" @selected(old('payment_method') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="paid_amount" class="text-sm font-semibold text-gray-700">Jumlah Bayar</label>
                    <input type="number" step="0.01" name="paid_amount" id="paid_amount" value="{{ old('paid_amount', $defaultGrandTotal) }}" min="0" class="mt-1 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                </div>

                <button type="submit" class="w-full rounded-2xl bg-blue-600 px-4 py-3 text-base font-semibold text-white shadow hover:bg-blue-700">Bayar ({{ count($cartItems) }})</button>
            </form>
        </div>
    </div>

    <div class="mt-6 grid grid-cols-5 rounded-2xl bg-white p-2 text-center shadow-sm lg:hidden">
        <div class="text-blue-600">
            <p class="text-lg">🏪</p>
            <p class="text-[10px] font-semibold">POS</p>
        </div>
        <div class="text-gray-400"><p class="text-lg">🧾</p><p class="text-[10px] font-semibold">Transaksi</p></div>
        <div class="text-gray-400"><p class="text-lg">📦</p><p class="text-[10px] font-semibold">Produk</p></div>
        <div class="text-gray-400"><p class="text-lg">📊</p><p class="text-[10px] font-semibold">Laporan</p></div>
        <div class="text-gray-400"><p class="text-lg">👤</p><p class="text-[10px] font-semibold">Akun</p></div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const productSearchForm = document.querySelector('#product-search-form');
            const productSearchInput = document.querySelector('#product-search-input');
            const scanCustomerInput = document.querySelector('#scan-customer-id');
            const productScanForm = document.querySelector('#product-scan-form');
            const productScanInput = document.querySelector('#product-scan-input');
            const mobileScanWrapper = document.querySelector('#mobile-barcode-scanner-wrapper');
            const mobileScanButton = document.querySelector('#mobile-barcode-scan-btn');
            const mobileScanHelp = document.querySelector('#mobile-barcode-scan-help');
            const mobileScanPreview = document.querySelector('#mobile-barcode-scan-preview');
            const mobileScanVideo = document.querySelector('#mobile-barcode-video');

            const isMobileAndroidBrowser = /android|iphone|ipad|ipod|mobile/i.test(navigator.userAgent || '') || window.matchMedia('(max-width: 1023px)').matches;
            let mediaStream = null;
            let scanInterval = null;

            const showMobileScanMessage = (message) => {
                if (mobileScanHelp) mobileScanHelp.textContent = message;
            };

            const stopMobileScanner = () => {
                if (scanInterval) {
                    clearInterval(scanInterval);
                    scanInterval = null;
                }

                if (mediaStream) {
                    mediaStream.getTracks().forEach((track) => track.stop());
                    mediaStream = null;
                }

                if (mobileScanVideo) {
                    mobileScanVideo.pause();
                    mobileScanVideo.srcObject = null;
                }

                mobileScanPreview?.classList.add('hidden');
                mobileScanButton?.removeAttribute('disabled');
            };

            const submitScannedCode = (code) => {
                stopMobileScanner();
                if (!productScanForm || !productScanInput) return;
                productScanInput.value = code;
                productScanForm.submit();
            };

            if (isMobileAndroidBrowser && mobileScanWrapper && mobileScanButton) {
                mobileScanWrapper.classList.remove('hidden');

                const supportsCamera = !!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia);
                const supportsBarcodeDetector = typeof window.BarcodeDetector !== 'undefined';

                if (!supportsCamera || !supportsBarcodeDetector) {
                    mobileScanButton.setAttribute('disabled', 'disabled');
                    mobileScanButton.classList.add('cursor-not-allowed', 'opacity-60');
                    showMobileScanMessage('Perangkat/browser tidak mendukung scan barcode.');
                } else {
                    showMobileScanMessage('Arahkan kamera ke barcode produk.');

                    mobileScanButton.addEventListener('click', async () => {
                        try {
                            mobileScanButton.setAttribute('disabled', 'disabled');
                            mediaStream = await navigator.mediaDevices.getUserMedia({
                                video: { facingMode: { ideal: 'environment' } },
                                audio: false
                            });

                            mobileScanVideo.srcObject = mediaStream;
                            await mobileScanVideo.play();
                            mobileScanPreview.classList.remove('hidden');

                            const detector = new window.BarcodeDetector({ formats: ['ean_13', 'ean_8', 'upc_a', 'upc_e', 'code_128', 'code_39', 'itf', 'qr_code'] });

                            scanInterval = setInterval(async () => {
                                if (!mobileScanVideo || mobileScanVideo.readyState < 2) return;
                                try {
                                    const barcodes = await detector.detect(mobileScanVideo);
                                    if (Array.isArray(barcodes) && barcodes.length > 0 && barcodes[0].rawValue) {
                                        submitScannedCode(String(barcodes[0].rawValue).trim());
                                    }
                                } catch (scanError) {
                                    console.error('Gagal memindai barcode:', scanError);
                                }
                            }, 500);
                        } catch (error) {
                            stopMobileScanner();
                            showMobileScanMessage('Kamera tidak dapat diakses untuk scan barcode.');
                        }
                    });
                }
            }

            if (productSearchForm && productSearchInput) {
                let searchTimeout;
                const currentSearchValue = productSearchInput.value;

                productSearchInput.addEventListener('input', () => {
                    clearTimeout(searchTimeout);
                    searchTimeout = setTimeout(() => {
                        if (productSearchInput.value === currentSearchValue) {
                            return;
                        }
                        productSearchForm.submit();
                    }, 250);
                });
            }

            const checkoutForm = document.querySelector('form[action="{{ route('pos.checkout') }}"]');
            if (!checkoutForm) return;

            const discountInput = checkoutForm.querySelector('#discount');
            const taxRateInput = checkoutForm.querySelector('#tax_rate');
            const paidAmountInput = checkoutForm.querySelector('#paid_amount');
            const paymentMethodSelect = checkoutForm.querySelector('#payment_method');
            const taxBasePreview = checkoutForm.querySelector('#tax_base_preview');
            const taxAmountPreview = checkoutForm.querySelector('#tax_amount_preview');
            const grandTotalPreview = checkoutForm.querySelector('#grand_total_preview');
            let subtotal = Number(checkoutForm.dataset.subtotal || 0);

            const formatCurrency = (value) => `Rp ${new Intl.NumberFormat('id-ID').format(Math.round(value || 0))}`;

            const updatePaidAmount = (currentSubtotal = subtotal) => {
                if (!discountInput || !paidAmountInput) return;
                const discountValue = Number(discountInput.value || 0);
                const normalizedDiscount = Math.min(Math.max(discountValue, 0), currentSubtotal);
                const taxRate = Math.min(Math.max(Number(taxRateInput?.value || 0), 0), 100);
                const taxBase = Math.max(currentSubtotal - normalizedDiscount, 0);
                const taxAmount = Math.max(taxBase * (taxRate / 100), 0);
                const grandTotal = taxBase + taxAmount;

                if (taxBasePreview) taxBasePreview.textContent = formatCurrency(taxBase);
                if (taxAmountPreview) taxAmountPreview.textContent = formatCurrency(taxAmount);
                if (grandTotalPreview) grandTotalPreview.textContent = formatCurrency(grandTotal);

                if ((paymentMethodSelect?.value || '') === 'debt') {
                    paidAmountInput.value = '0.00';
                    return;
                }

                paidAmountInput.value = grandTotal.toFixed(2);
            };

            discountInput?.addEventListener('input', updatePaidAmount);
            taxRateInput?.addEventListener('input', updatePaidAmount);
            paymentMethodSelect?.addEventListener('change', updatePaidAmount);
            updatePaidAmount();

            const customerSearchInput = checkoutForm.querySelector('#customer_search');
            const customerSelect = checkoutForm.querySelector('#customer_id');
            const newCustomerNameInput = checkoutForm.querySelector('#new_customer_name');
            const newCustomerPhoneInput = checkoutForm.querySelector('#new_customer_phone');
            const newCustomerEmailInput = checkoutForm.querySelector('#new_customer_email');
            const newCustomerAddressInput = checkoutForm.querySelector('#new_customer_address');

            if (customerSearchInput && customerSelect) {
                const getVisibleCustomerOptions = () => Array.from(customerSelect.options)
                    .filter((option) => option.value !== '' && !option.hidden);

                const isNewCustomerFormFilled = () => {
                    return newCustomerNameInput && newCustomerNameInput.value.trim().length > 0;
                };

                const updateProductPrices = async (customerId) => {
                    if (!customerId) {
                        // Reset to regular prices
                        document.querySelectorAll('.product-card').forEach(card => {
                            const regularPrice = parseFloat(card.dataset.regularPrice);
                            const priceElement = card.querySelector('.product-price');
                            if (priceElement) {
                                priceElement.textContent = 'Rp ' + formatCurrency(regularPrice);
                            }
                        });
                    }

                    try {
                        const response = await fetch('{{ route("pos.cart.recalculate") }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({ customer_id: customerId || null })
                        });

                        if (response.ok) {
                            const cartData = await response.json();
                            updateCartUi(cartData);
                        }
                    } catch (error) {
                        console.error('Error updating prices:', error);
                    }

                    if (customerId) {
                        try {
                            const response = await fetch('{{ route("pos.products.prices") }}?customer_id=' + customerId);
                            const data = await response.json();

                            if (data.prices) {
                                document.querySelectorAll('.product-card').forEach(card => {
                                    const productId = parseInt(card.dataset.productId);
                                    const price = data.prices[productId] || parseFloat(card.dataset.regularPrice);
                                    const priceElement = card.querySelector('.product-price');
                                    if (priceElement) {
                                        priceElement.textContent = 'Rp ' + formatCurrency(price);
                                    }
                                });
                            }
                        } catch (error) {
                            console.error('Error updating product prices:', error);
                        }
                    }
                };

                const posCartUrl = '{{ url('pos/cart') }}';

                const updateAddFormCustomerId = (customerId) => {
                    document.querySelectorAll('.pos-customer-id-input').forEach((input) => {
                        input.value = customerId || '';
                    });

                    if (scanCustomerInput) {
                        scanCustomerInput.value = customerId || '';
                    }
                };

                const updateCartUi = (data) => {
                    const cartItemsContainer = document.querySelector('#pos-cart-items');
                    const cartCount = document.querySelector('#pos-cart-item-count');
                    const subtotalElement = document.querySelector('#pos-cart-subtotal');

                    if (!cartItemsContainer || !cartCount || !subtotalElement) {
                        return;
                    }

                    if (!Array.isArray(data.cartItems) || data.cartItems.length === 0) {
                        cartItemsContainer.innerHTML = '<p class="px-4 py-6 text-center text-sm text-gray-500">Keranjang masih kosong.</p>';
                        cartCount.textContent = '0 Item';
                        subtotalElement.textContent = 'Rp 0';
                        subtotal = 0;
                        checkoutForm.dataset.subtotal = subtotal;
                        updatePaidAmount(subtotal);
                        return;
                    }

                    cartItemsContainer.innerHTML = data.cartItems.map((item) => `
                        <div class="px-4 py-3">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="text-sm font-semibold text-gray-900">${item.name}</p>
                                    <p class="text-xs text-gray-500">Rp ${formatCurrency(item.price)} x ${item.quantity}</p>
                                    <p class="text-sm font-semibold text-blue-600">Rp ${formatCurrency(item.subtotal)}</p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <form method="POST" action="${posCartUrl}/${item.product_id}?_method=PATCH" class="flex flex-wrap items-center gap-2">
                                        <input type="hidden" name="_token" value="{{ csrf_token() }}" />
                                        <input type="number" name="quantity" value="${item.quantity}" min="1" class="w-16 rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                                        <input type="number" name="price" value="${item.price}" min="0" step="0.01" class="w-24 rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                                        <button type="submit" class="rounded-lg bg-gray-100 px-2 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-200">Update</button>
                                    </form>
                                    <form method="POST" action="${posCartUrl}/${item.product_id}" class="inline-block">
                                        <input type="hidden" name="_token" value="{{ csrf_token() }}" />
                                        <input type="hidden" name="_method" value="DELETE" />
                                        <button type="submit" class="rounded-lg bg-red-50 px-2 py-1 text-xs font-semibold text-red-700 hover:bg-red-100">Hapus</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    `).join('');

                    cartCount.textContent = `${data.cartItems.length} Item`;
                    subtotalElement.textContent = `Rp ${formatCurrency(data.subtotal)}`;
                    subtotal = Number(data.subtotal || 0);
                    checkoutForm.dataset.subtotal = subtotal;
                    updatePaidAmount(subtotal);
                };

                const filterCustomerOptions = () => {
                    const keyword = customerSearchInput.value.trim().toLowerCase();

                    Array.from(customerSelect.options).forEach((option) => {
                        if (option.value === '') {
                            option.hidden = false;
                            return;
                        }
                        const searchValue = option.dataset.search || option.text.toLowerCase();
                        option.hidden = keyword.length > 0 && !searchValue.includes(keyword);
                    });

                    const visibleOptions = getVisibleCustomerOptions();
                    const selectedOption = customerSelect.options[customerSelect.selectedIndex];
                    const selectedStillVisible = selectedOption && !selectedOption.hidden && selectedOption.value !== '';

                    // Only auto-select if there are visible options and the current selection is not visible AND no new customer form is filled
                    if (visibleOptions.length > 0 && !selectedStillVisible && !isNewCustomerFormFilled()) {
                        customerSelect.value = visibleOptions[0].value;
                    }
                };

                // When customer is selected from dropdown, clear new customer form fields and update prices
                customerSelect.addEventListener('change', async () => {
                    const selectedValue = customerSelect.value;
                    updateAddFormCustomerId(selectedValue);
                    if (selectedValue) {
                        // Customer selected from dropdown - clear new customer fields
                        if (newCustomerNameInput) newCustomerNameInput.value = '';
                        if (newCustomerPhoneInput) newCustomerPhoneInput.value = '';
                        if (newCustomerEmailInput) newCustomerEmailInput.value = '';
                        if (newCustomerAddressInput) newCustomerAddressInput.value = '';
                        
                        // Update product prices based on selected customer
                        await updateProductPrices(selectedValue);
                    } else {
                        // No customer selected - reset to regular prices
                        await updateProductPrices(null);
                    }
                });

                // When new customer name is entered, clear customer selection and reset prices
                if (newCustomerNameInput) {
                    newCustomerNameInput.addEventListener('input', async () => {
                        if (newCustomerNameInput.value.trim().length > 0) {
                            customerSelect.value = '';
                            customerSearchInput.value = '';
                            updateAddFormCustomerId(null);
                            // Reset to regular prices since new customer has no category yet
                            await updateProductPrices(null);
                        }
                    });
                }

                if (customerSelect.value) {
                    updateAddFormCustomerId(customerSelect.value);
                    updateProductPrices(customerSelect.value);
                } else {
                    updateAddFormCustomerId(null);
                }

                customerSearchInput.addEventListener('input', filterCustomerOptions);
                customerSearchInput.addEventListener('keydown', (event) => {
                    if (event.key === 'Enter') {
                        event.preventDefault();
                    }
                });
                filterCustomerOptions();

                // Helper function to format currency
                function formatCurrency(amount) {
                    return new Intl.NumberFormat('id-ID').format(amount);
                }
            }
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
