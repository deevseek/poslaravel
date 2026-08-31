<x-app-layout title="Point of Sale">
    <div class="app-page app-modern-scope pos-readable space-y-5">
        <div class="app-page-header flex-col items-start sm:flex-row sm:items-center">
            <div class="flex items-center gap-3">
                <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-blue-600 text-xl text-white shadow-sm">
                    <i class="fas fa-cash-register"></i>
                </div>
                <div>
                    <h1 class="app-page-title">POS</h1>
                    <p class="app-page-subtitle">Point of Sale System</p>
                </div>
            </div>
            <a href="{{ route('products.index') }}" class="app-btn-secondary">
                <i class="fas fa-boxes-stacked"></i>
                Kelola Produk
            </a>
        </div>

        @if (session('success'))
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700">
                <i class="fas fa-circle-check mr-2"></i>{{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                <p class="font-semibold"><i class="fas fa-triangle-exclamation mr-2"></i>Periksa kembali input berikut:</p>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="app-card inline-flex flex-wrap gap-2 rounded-2xl p-1.5">
            <a href="{{ route('pos.index') }}" class="rounded-xl px-4 py-2 text-sm font-bold transition {{ $activeTab === 'pos' ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800' }}">Transaksi POS</a>
            <a href="{{ route('pos.index', ['tab' => 'sold-products']) }}" class="rounded-xl px-4 py-2 text-sm font-bold transition {{ $activeTab === 'sold-products' ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800' }}">Laporan Barang Terjual</a>
        </div>

        @if ($activeTab === 'pos')
            <div class="grid gap-5 xl:grid-cols-12">
                <section class="space-y-4 xl:col-span-8 2xl:col-span-9">
                    <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-8">
                        <form method="POST" action="{{ route('pos.cart.scan') }}" class="app-card flex items-center gap-2 p-2 xl:col-span-2" id="barcode-scan-form">
                            @csrf
                            <input type="hidden" name="customer_id" id="scan-customer-id" value="{{ old('customer_id', $selectedCustomerId) }}" />
                            <div class="relative flex-1">
                                <i class="fas fa-barcode absolute left-3 top-1/2 -translate-y-1/2 text-slate-600"></i>
                                <input type="text" name="code" value="" placeholder="Scan barcode / ketik SKU lalu Enter" class="app-input pl-10" id="barcode-scan-input" autocomplete="off" autofocus />
                            </div>
                            <button type="button" id="mobile-scan-barcode-btn" class="app-btn-primary px-3 lg:hidden">Scan</button>
                        </form>

                        <form method="GET" action="{{ route('pos.index') }}" class="app-card flex items-center gap-2 p-2 xl:col-span-2" id="product-search-form">
                            <div class="relative flex-1">
                                <i class="fas fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-600"></i>
                                @if ($selectedProductCategoryId)
                                    <input type="hidden" name="category_id" value="{{ $selectedProductCategoryId }}" />
                                @endif
                                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari produk, SKU, atau serial number..." class="app-input pl-10 pr-10" id="product-search-input" autocomplete="off" />
                                <button type="submit" class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-600 hover:text-blue-700"><i class="fas fa-arrow-right"></i></button>
                            </div>
                        </form>

                        <div class="app-stat-card xl:col-span-1"><p class="text-xs font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">Keranjang</p><p id="pos-summary-cart-count" class="mt-1 text-xl font-extrabold text-slate-900 dark:text-slate-100">{{ count($cartItems) }} item</p></div>
                        <div class="app-stat-card xl:col-span-1"><p class="text-xs font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">Subtotal</p><p id="pos-summary-subtotal" class="mt-1 text-xl font-extrabold text-slate-900 dark:text-slate-100">Rp {{ number_format($subtotal, 0, ',', '.') }}</p></div>
                        <div class="app-stat-card xl:col-span-1"><p class="text-xs font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">Diskon</p><p id="pos-summary-discount" class="mt-1 text-xl font-extrabold text-slate-900 dark:text-slate-100">Rp {{ number_format(min((float) old('discount', 0) + ($subtotal * ((float) old('discount_percentage', 0) / 100)), $subtotal), 0, ',', '.') }}</p></div>
                        <div class="app-stat-card app-total-card xl:col-span-1"><p class="app-total-label text-xs font-bold uppercase tracking-wide">Total</p><p id="pos-summary-total" class="app-total-value mt-1 text-2xl font-extrabold">Rp {{ number_format($subtotal, 0, ',', '.') }}</p></div>
                    </div>

                    <div id="mobile-scan-barcode-panel" class="hidden rounded-2xl border border-blue-100 bg-white p-3 shadow-sm lg:hidden">
                        <p class="text-xs font-medium text-slate-700">Arahkan kamera ke barcode produk.</p>
                        <video id="mobile-scan-video" class="mt-2 hidden w-full rounded-xl bg-black" playsinline muted></video>
                        <p id="mobile-scan-message" class="mt-2 text-xs font-medium text-slate-600"></p>
                        <button type="button" id="mobile-scan-stop-btn" class="app-btn-ghost mt-3 hidden px-3 py-1.5 text-xs">Tutup Kamera</button>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-900">
                        <div class="mb-4 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                            <div>
                                <h2 class="text-lg font-extrabold text-slate-900 dark:text-slate-100">Pilih Produk</h2>
                                <p class="text-sm text-slate-600">Tambah produk ke keranjang kasir.</p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                @php
                                    $categoryFilterParams = request()->only('search');
                                @endphp
                                <a href="{{ route('pos.index', $categoryFilterParams) }}" class="rounded-full border px-3 py-1.5 text-xs font-extrabold transition {{ ! $selectedProductCategoryId ? 'border-blue-600 bg-blue-600 text-white shadow-sm' : 'border-slate-200 bg-white text-slate-600 hover:bg-blue-50 hover:text-blue-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300' }}">Semua</a>
                                @foreach ($productCategories as $category)
                                    <a href="{{ route('pos.index', array_merge($categoryFilterParams, ['category_id' => $category->id])) }}" class="rounded-full border px-3 py-1.5 text-xs font-extrabold transition {{ $selectedProductCategoryId === $category->id ? 'border-blue-600 bg-blue-600 text-white shadow-sm' : 'border-slate-200 bg-white text-slate-600 hover:bg-blue-50 hover:text-blue-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300' }}">{{ $category->name }}</a>
                                @endforeach
                                <span class="app-badge">{{ $products->total() }} Produk</span>
                            </div>
                        </div>
                        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-900">
                            <div class="hidden grid-cols-[minmax(0,2.2fr)_0.75fr_0.9fr_0.55fr_1fr_0.75fr] items-center gap-4 border-b border-slate-200 bg-slate-50 px-4 py-3 text-xs font-extrabold uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 md:grid">
                                <div>Produk</div>
                                <div>Stok</div>
                                <div>Harga</div>
                                <div class="text-center">Qty</div>
                                <div>Serial Number</div>
                                <div class="text-right">Aksi</div>
                            </div>
                            <div class="divide-y divide-slate-100 dark:divide-slate-800">
                                @forelse ($products as $product)
                                    <form method="POST" action="{{ route('pos.cart.add') }}" class="product-list-row grid gap-3 bg-white px-4 py-3 text-slate-900 transition hover:bg-slate-50 dark:bg-slate-900 dark:text-white dark:hover:bg-slate-800/80 md:grid-cols-[minmax(0,2.2fr)_0.75fr_0.9fr_0.55fr_1fr_0.75fr] md:items-center md:gap-4" data-product-id="{{ $product->id }}" data-regular-price="{{ $product->price }}" data-wholesale-price="{{ $product->wholesale_price ?? $product->price }}" data-retail-price="{{ $product->retail_price ?? $product->price }}">
                                        @csrf
                                        <input type="hidden" name="product_id" value="{{ $product->id }}" />
                                        <input type="hidden" name="customer_id" class="pos-customer-id-input" value="{{ old('customer_id', $selectedCustomerId) }}" />

                                        <div class="flex min-w-0 items-center gap-3">
                                            <div class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-slate-100 text-blue-600 ring-1 ring-slate-200 dark:bg-slate-800 dark:text-blue-300 dark:ring-slate-700">
                                                <i class="fas fa-box-open text-lg"></i>
                                            </div>
                                            <div class="min-w-0">
                                                <h3 class="truncate text-sm font-extrabold leading-snug text-slate-900 dark:text-white">{{ $product->name }}</h3>
                                                <p class="mt-1 truncate text-xs font-semibold text-slate-500 dark:text-slate-400">SKU: {{ $product->sku ?: '-' }}</p>
                                            </div>
                                        </div>

                                        <div class="flex items-center justify-between gap-2 md:block">
                                            <span class="text-xs font-bold uppercase tracking-wide text-slate-500 md:hidden">Stok</span>
                                            <span class="inline-flex rounded-full border border-emerald-100 bg-emerald-50 px-2.5 py-1 text-xs font-extrabold text-emerald-700 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">Stok {{ $product->stock }}</span>
                                        </div>

                                        <div class="flex items-center justify-between gap-2 md:block">
                                            <span class="text-xs font-bold uppercase tracking-wide text-slate-500 md:hidden">Harga</span>
                                            <p class="product-price text-sm font-extrabold text-blue-600 dark:text-blue-400">Rp {{ number_format($product->price, 0, ',', '.') }}</p>
                                        </div>

                                        <div class="flex items-center justify-between gap-2 md:block">
                                            <label class="text-xs font-bold uppercase tracking-wide text-slate-500 md:sr-only" for="quantity-{{ $product->id }}">Qty</label>
                                            @if ($product->serialNumbers->isNotEmpty())
                                                <input type="number" id="quantity-{{ $product->id }}" name="quantity" value="1" min="1" max="1" readonly class="app-input h-10 w-24 border-slate-300 bg-slate-100 text-center text-sm font-semibold text-slate-900 dark:border-slate-600 dark:bg-slate-700 dark:text-white md:w-16" />
                                            @else
                                                <input type="number" id="quantity-{{ $product->id }}" name="quantity" value="1" min="1" class="app-input h-10 w-24 border-slate-300 bg-white text-center text-sm font-semibold text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-white md:w-20" />
                                            @endif
                                        </div>

                                        <div class="flex items-center justify-between gap-2 md:block">
                                            <label class="text-xs font-bold uppercase tracking-wide text-slate-500 md:sr-only" for="serial-number-{{ $product->id }}">Serial Number</label>
                                            @if ($product->serialNumbers->isNotEmpty())
                                                <select id="serial-number-{{ $product->id }}" name="serial_number" aria-label="Serial number {{ $product->name }}" class="app-input h-10 w-full text-sm" required>
                                                    <option value="">Pilih SN</option>
                                                    @foreach ($product->serialNumbers as $serialNumber)
                                                        <option value="{{ $serialNumber->serial_number }}" @selected(request('search') === $serialNumber->serial_number)>{{ $serialNumber->serial_number }}</option>
                                                    @endforeach
                                                </select>
                                            @else
                                                <span class="text-sm font-semibold text-slate-400">—</span>
                                            @endif
                                        </div>

                                        <div class="flex justify-end">
                                            <button type="submit" class="app-btn-primary h-10 w-full rounded-xl px-4 text-sm font-extrabold md:w-auto"><i class="fas fa-plus"></i><span>Tambah</span></button>
                                        </div>
                                    </form>
                                @empty
                                    <div class="px-4 py-8 text-center text-sm font-semibold text-slate-600 dark:text-slate-300">Produk tidak ditemukan.</div>
                                @endforelse
                            </div>
                        </div>
                        <div class="mt-3 flex flex-col gap-3 text-xs font-semibold text-slate-500 dark:text-slate-400 sm:flex-row sm:items-center sm:justify-between">
                            <span>Menampilkan {{ $products->firstItem() ?? 0 }}–{{ $products->lastItem() ?? 0 }} dari {{ $products->total() }} produk</span>
                        </div>
                        <div class="mt-4">{{ $products->links() }}</div>
                    </div>

                    <div class="app-card hidden overflow-hidden lg:block">
                        <div class="app-card-header">
                            <div>
                                <h2 class="text-lg font-extrabold text-slate-900 dark:text-slate-100">Riwayat Transaksi</h2>
                                <p class="text-sm text-slate-600">Cari invoice lama dan cetak ulang.</p>
                            </div>
                            <span class="app-badge">{{ $transactions->total() }} Transaksi</span>
                        </div>
                        <form method="GET" action="{{ route('pos.index') }}" class="grid gap-3 border-b border-slate-200 p-4 md:grid-cols-[1fr_auto_auto] dark:border-slate-700">
                            <input type="text" name="transaction_search" value="{{ request('transaction_search') }}" placeholder="Cari nomor invoice atau customer..." class="app-input" />
                            <input type="date" name="transaction_from" value="{{ request('transaction_from') }}" class="app-input" />
                            <div class="flex gap-2"><input type="date" name="transaction_to" value="{{ request('transaction_to') }}" class="app-input" /><button type="submit" class="app-btn-primary"><i class="fas fa-search"></i></button></div>
                        </form>
                        <div class="overflow-x-auto">
                            <table class="app-table">
                                <thead><tr><th>No Invoice</th><th>Tanggal</th><th>Customer</th><th class="text-right">Total</th><th>Status</th><th class="text-right">Aksi</th></tr></thead>
                                <tbody>
                                    @forelse ($transactions as $transaction)
                                        @php
                                            $remainingDebt = max((float) $transaction->total - (float) $transaction->paid_amount, 0);
                                            $service = $transaction->service;
                                        @endphp
                                        <tr>
                                            <td class="font-bold text-blue-600 dark:text-blue-400">
                                                {{ $transaction->invoice_number }}
                                                @if ($service)
                                                    <div class="mt-1 text-xs font-extrabold text-indigo-600 dark:text-indigo-300">Invoice Service {{ $service->service_number }}</div>
                                                @endif
                                            </td>
                                            <td>{{ $transaction->created_at->format('d M Y H:i') }}</td>
                                            <td>
                                                {{ $transaction->customer?->name ?? 'Tanpa customer' }}
                                                @if ($service)
                                                    <div class="text-xs font-medium text-slate-500">{{ $service->device ?? 'Perangkat service' }}</div>
                                                @endif
                                            </td>
                                            <td class="text-right font-bold text-emerald-600">Rp {{ number_format($transaction->total, 0, ',', '.') }}</td>
                                            <td>
                                                @if ($transaction->payment_method === 'debt')
                                                    <span class="app-badge {{ $remainingDebt > 0 ? '!border-amber-200 !bg-amber-50 !text-amber-700' : '!border-emerald-200 !bg-emerald-50 !text-emerald-700' }}">{{ $remainingDebt > 0 ? 'Hutang' : 'Lunas' }}</span>
                                                @else
                                                    <span class="app-badge !border-emerald-200 !bg-emerald-50 !text-emerald-700">Lunas</span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="flex flex-wrap justify-end gap-2">
                                                    @if ($service)
                                                        <a href="{{ route('services.invoice', $service) }}" class="app-btn-secondary px-3 py-1.5 text-xs"><i class="fas fa-tools"></i> Invoice Service</a>
                                                        <a href="{{ route('services.invoice.pdf', $service) }}" class="app-btn-ghost px-3 py-1.5 text-xs"><i class="fas fa-file-pdf"></i> PDF</a>
                                                        @if ($transaction->customer?->phone)
                                                            <a href="{{ route('services.invoice.whatsapp', $service) }}" class="app-btn-ghost px-3 py-1.5 text-xs text-green-700" target="_blank"><i class="fab fa-whatsapp"></i> WA Invoice</a>
                                                        @endif
                                                        @if ($transaction->payment_method === 'debt' && ($remainingDebt >= 0.01))
                                                            <form method="POST" action="{{ route('services.settle-debt', $service) }}" data-confirm="Catat pelunasan hutang untuk invoice service ini?">
                                                                @csrf
                                                                <button type="submit" class="app-btn-ghost px-3 py-1.5 text-xs text-amber-700"><i class="fas fa-wallet"></i></button>
                                                            </form>
                                                        @endif
                                                    @else
                                                        <a href="{{ route('pos.receipt', $transaction) }}" class="app-btn-secondary px-3 py-1.5 text-xs"><i class="fas fa-print"></i> Invoice</a>
                                                        <a href="{{ route('pos.invoice.pdf', $transaction) }}" class="app-btn-ghost px-3 py-1.5 text-xs"><i class="fas fa-file-pdf"></i> PDF</a>
                                                        @if ($transaction->customer?->phone)
                                                            <a href="{{ route('pos.invoice.whatsapp', $transaction) }}" class="app-btn-ghost px-3 py-1.5 text-xs text-green-700" target="_blank"><i class="fab fa-whatsapp"></i> WA Invoice</a>
                                                        @endif
                                                        @if ($transaction->customer)
                                                            <a href="{{ route('pos.receiver.print', $transaction) }}" class="app-btn-ghost px-3 py-1.5 text-xs"><i class="fas fa-user-check"></i></a>
                                                        @endif
                                                        @if ($transaction->payment_method === 'debt' && ($remainingDebt >= 0.01))
                                                            <form method="POST" action="{{ route('pos.transactions.settle-debt', $transaction) }}" data-confirm="Catat pelunasan hutang untuk transaksi ini?">
                                                                @csrf
                                                                <button type="submit" class="app-btn-ghost px-3 py-1.5 text-xs text-amber-700"><i class="fas fa-wallet"></i></button>
                                                            </form>
                                                        @endif
                                                        @can('pos.delete')
                                                            <form method="POST" action="{{ route('pos.transactions.destroy', $transaction) }}" data-confirm="Hapus transaksi ini?">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" class="app-btn-danger px-3 py-1.5 text-xs"><i class="fas fa-trash"></i></button>
                                                            </form>
                                                        @endcan
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="6" class="py-8 text-center font-medium text-slate-600">Belum ada transaksi yang selesai.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-700">{{ $transactions->links() }}</div>
                    </div>
                </section>

                <aside class="space-y-4 xl:col-span-4 2xl:col-span-3">
                    <div class="app-card overflow-hidden">
                        <div class="app-card-header bg-white dark:bg-slate-900">
                            <div class="flex items-center gap-3">
                                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-600 text-sm font-extrabold text-white">1</span>
                                <div><h2 class="text-lg font-extrabold text-slate-900 dark:text-slate-100">Keranjang</h2><p class="text-sm font-medium text-slate-600">Atur jumlah dan harga.</p></div>
                            </div>
                            <span id="pos-cart-item-count" class="app-badge">{{ count($cartItems) }} Item</span>
                        </div>
                        <div id="pos-cart-items" class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse ($cartItems as $item)
                                <div class="p-4">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="flex min-w-0 items-start gap-3">
                                            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-blue-100 bg-blue-50 text-blue-700 dark:border-blue-500/30 dark:bg-blue-500/10 dark:text-blue-200">
                                                <i class="fas fa-box text-sm"></i>
                                            </div>
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-extrabold text-slate-900 dark:text-slate-100">{{ $item['product']->name }}</p>
                                                <p class="text-xs font-medium text-slate-600">Rp {{ number_format($item['price'], 0, ',', '.') }} x {{ $item['quantity'] }}</p>
                                                @if (! empty($item['serial_numbers']))
                                                    <p class="mt-1 text-xs font-bold text-emerald-700">SN: {{ implode(', ', $item['serial_numbers']) }}</p>
                                                @endif
                                                <p class="text-sm font-extrabold text-blue-600">Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</p>
                                            </div>
                                        </div>
                                        <form method="POST" action="{{ route('pos.cart.remove', $item['product']) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="app-btn-danger px-2.5 py-2 text-xs"><i class="fas fa-trash"></i></button>
                                        </form>
                                    </div>
                                    <form method="POST" action="{{ route('pos.cart.update', $item['product']) }}" class="mt-3 grid grid-cols-[72px_1fr_auto] gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <input type="number" name="quantity" value="{{ $item['quantity'] }}" min="1" class="app-input text-center" />
                                        <input type="number" name="price" value="{{ $item['price'] }}" min="0" step="0.01" class="app-input" />
                                        <button type="submit" class="app-btn-ghost px-3"><i class="fas fa-rotate"></i></button>
                                    </form>
                                </div>
                            @empty
                                <div class="px-4 py-8 text-center text-sm text-slate-600">Keranjang masih kosong.</div>
                            @endforelse
                        </div>
                        <div class="border-t border-slate-200 p-4 dark:border-slate-700">
                            <div class="flex items-center justify-between text-sm font-extrabold text-slate-900 dark:text-slate-100"><span>Subtotal</span><span id="pos-cart-subtotal">Rp {{ number_format($subtotal, 0, ',', '.') }}</span></div>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('pos.checkout') }}" class="space-y-4" data-subtotal="{{ $subtotal }}" data-default-tax-rate="{{ $defaultTaxRate }}">
                        @csrf
                        <input type="hidden" name="delivery_method" value="pickup" />
                        <div class="rounded-2xl border border-slate-200 bg-white p-4 text-slate-900 shadow-sm dark:border-slate-700 dark:bg-slate-900 dark:text-white">
                            <div class="flex items-center gap-3">
                                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-600 text-sm font-extrabold text-white">2</span>
                                <div><h2 class="text-lg font-extrabold text-slate-900 dark:text-slate-100">Customer</h2><p class="text-sm font-medium text-slate-600 dark:text-slate-400">Pilih existing atau tambah baru.</p></div>
                            </div>
                            <div class="mt-4">
                                <label for="customer_search" class="text-sm font-bold text-slate-700 dark:text-slate-200">Customer</label>
                                <input type="text" id="customer_search" placeholder="Cari nama / email / nomor HP..." class="app-input mt-1" />
                                <select id="customer_id" name="customer_id" class="app-select mt-2">
                                    <option value="">Tanpa customer</option>
                                    @foreach ($customers as $customer)
                                        <option value="{{ $customer->id }}" data-search="{{ strtolower($customer->name.' '.($customer->email ?? '').' '.($customer->phone ?? '').' '.($customer->category ?? '')) }}" data-name="{{ e($customer->name) }}" data-phone="{{ e($customer->phone ?? '') }}" data-address="{{ e($customer->address ?? '') }}" @selected(old('customer_id', $selectedCustomerId) == $customer->id)>{{ $customer->name }} - {{ $customer->phone ?? '-' }} @if($customer->category) ({{ $customer->category }}) @endif</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mt-4">
                                <label for="sales_user_id" class="text-sm font-bold text-slate-700 dark:text-slate-200">Sales <span class="font-normal text-slate-500">(opsional)</span></label>
                                <select id="sales_user_id" name="sales_user_id" class="app-select mt-1">
                                    <option value="">Tanpa sales</option>
                                    @foreach ($salesUsers as $sales)
                                        <option value="{{ $sales->id }}" @selected(old('sales_user_id') == $sales->id)>{{ $sales->employee?->name ?: $sales->name }}</option>
                                    @endforeach
                                </select>
                                <p class="mt-1 text-xs font-medium text-slate-500">Daftar hanya menampilkan user/karyawan yang memiliki role Sales.</p>
                            </div>
                            <details class="mt-4 rounded-2xl border border-dashed border-blue-200 bg-blue-50/50 p-3 dark:border-slate-700 dark:bg-slate-800">
                                <summary class="cursor-pointer text-sm font-extrabold text-blue-600 dark:text-blue-300">+ Customer Baru</summary>
                                <div class="mt-3 space-y-3">
                                    <div><label for="new_customer_name" class="app-label">Nama Customer Baru</label><input type="text" id="new_customer_name" name="new_customer_name" value="{{ old('new_customer_name') }}" class="app-input mt-1" /></div>
                                    <div><label for="new_customer_phone" class="app-label">No. HP</label><input type="text" id="new_customer_phone" name="new_customer_phone" value="{{ old('new_customer_phone') }}" class="app-input mt-1" /></div>
                                    <div><label for="new_customer_email" class="app-label">Email</label><input type="email" id="new_customer_email" name="new_customer_email" value="{{ old('new_customer_email') }}" class="app-input mt-1" /></div>
                                    <div><label for="new_customer_address" class="app-label">Alamat</label><textarea id="new_customer_address" name="new_customer_address" rows="2" class="app-textarea mt-1">{{ old('new_customer_address') }}</textarea></div>
                                </div>
                            </details>
                        </div>


                        @feature('shipping')
                        <div class="rounded-2xl border border-slate-200 bg-white p-4 text-slate-900 shadow-sm dark:border-slate-700 dark:bg-slate-900 dark:text-white">
                            <div class="flex items-center gap-3">
                                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-600 text-sm font-extrabold text-white">3</span>
                                <div><h2 class="text-lg font-extrabold text-slate-900 dark:text-slate-100">Pengiriman Barang</h2><p class="text-sm font-medium text-slate-600 dark:text-slate-400">Ambil di toko atau kirim J&T.</p></div>
                            </div>
                            <div class="mt-4 grid gap-2 sm:grid-cols-2">
                                <label class="rounded-xl border p-3 text-sm font-bold"><input type="radio" name="delivery_method" value="pickup" checked class="mr-2">Ambil di toko</label>
                                <label class="rounded-xl border p-3 text-sm font-bold"><input type="radio" name="delivery_method" value="jnt" class="mr-2">Kirim J&T</label>
                            </div>
                            <div id="jnt-shipping-fields" class="mt-4 hidden space-y-3">
                                <input type="hidden" name="shipping_quote_id" id="shipping_quote_id">
                                <input type="hidden" name="shipping_service_id" id="shipping_service_id">
                                <div class="grid gap-3 sm:grid-cols-2"><div><label class="app-label">Penerima</label><input name="receiver_name" class="app-input mt-1" value="{{ old('receiver_name') }}"></div><div><label class="app-label">No HP Penerima</label><input name="receiver_phone" class="app-input mt-1" value="{{ old('receiver_phone') }}"></div></div>
                                <div><label class="app-label">Alamat Lengkap</label><textarea name="receiver_address" rows="2" class="app-textarea mt-1">{{ old('receiver_address') }}</textarea><p class="mt-1 text-xs font-medium text-slate-500">Otomatis terisi dari alamat customer yang dipilih jika tersedia.</p></div>
                                <div class="grid gap-3 sm:grid-cols-2"><div><label class="app-label">Kode Pos</label><input name="receiver_zip" class="app-input mt-1" value="{{ old('receiver_zip') }}"></div><div><label class="app-label">Berat (kg)</label><input type="number" step="0.01" min="0.1" max="100" name="weight_kg" value="{{ old('weight_kg', 1) }}" class="app-input mt-1"></div></div>
                                <div>
                                    <label for="jnt_mapping_search" class="app-label">Mapping Area J&T</label>
                                    <input type="text" id="jnt_mapping_search" class="app-input mt-1" placeholder="Cari kecamatan, kota, kode pos, receiver area, atau destAreaCode...">
                                    <select name="mapping_id" id="jnt_mapping_id" class="app-select mt-2">
                                        <option value="">Pilih kecamatan/kota</option>
                                        @foreach($jntAreaMappings as $mapping)
                                            <option value="{{ $mapping->id }}" data-search="{{ strtolower(trim(($mapping->district ?? '').' '.($mapping->city ?? '').' '.($mapping->province ?? '').' '.($mapping->postal_code ?? '').' '.($mapping->destination_code ?? '').' '.($mapping->receiver_area ?? '').' '.($mapping->send_site_code ?? '').' '.($mapping->dest_area_code ?? ''))) }}">
                                                {{ $mapping->district ?: 'Tanpa kecamatan' }} - {{ $mapping->city ?: 'Tanpa kota' }}{{ $mapping->postal_code ? ' '.$mapping->postal_code : '' }} ({{ $mapping->dest_area_code }}{{ $mapping->receiver_area ? ' / '.$mapping->receiver_area : '' }})
                                            </option>
                                        @endforeach
                                    </select>
                                    @if($jntAreaMappings->isEmpty())
                                        <p class="mt-2 text-xs font-semibold text-amber-600">Mapping J&T belum tersedia. Import CSV mapping dari J&T terlebih dahulu di menu Pengiriman &gt; Mapping Area.</p>
                                    @else
                                        <p class="mt-2 text-xs font-medium text-slate-500">Sesuai dokumentasi J&T, kode order memakai destination_code + receiver_area, sedangkan cek ongkir memakai sendSiteCode + destAreaCode.</p>
                                    @endif
                                </div>
                                <button type="button" id="check-jnt-rate" class="app-btn-secondary w-full"><i class="fas fa-truck-fast"></i> Cek Ongkir</button>
                                <p id="jnt-rate-message" class="text-sm font-semibold text-slate-600"></p>
                                <div id="jnt-rate-results" class="space-y-2"></div>
                            </div>
                        </div>
                        @endfeature

                        <div class="rounded-2xl border border-slate-200 bg-white p-4 text-slate-900 shadow-sm dark:border-slate-700 dark:bg-slate-900 dark:text-white">
                            <div class="flex items-center gap-3">
                                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-600 text-sm font-extrabold text-white">4</span>
                                <div><h2 class="text-lg font-extrabold text-slate-900 dark:text-slate-100">Ringkasan Tagihan</h2><p class="text-sm font-medium text-slate-600 dark:text-slate-400">Diskon, PPN, dan total transaksi.</p></div>
                            </div>
                            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                                <div><label for="discount_percentage" class="app-label">Diskon (%)</label><input type="number" step="0.01" name="discount_percentage" id="discount_percentage" value="{{ old('discount_percentage', 0) }}" min="0" max="100" class="app-input mt-1" /></div>
                                <div><label for="discount" class="app-label">Diskon Nominal</label><input type="number" step="0.01" name="discount" id="discount" value="{{ old('discount', 0) }}" min="0" class="app-input mt-1" /></div>
                                <div><label for="tax_rate" class="app-label">PPN (%)</label><input type="number" step="0.01" name="tax_rate" id="tax_rate" value="{{ old('tax_rate', $defaultTaxRate) }}" min="0" max="100" class="app-input mt-1" /></div>
                            </div>
                            <div class="mt-4 rounded-2xl border border-slate-200 bg-slate-50 p-4 text-sm font-semibold text-slate-900 dark:border-slate-700 dark:bg-slate-800/70 dark:text-white">
                                <div class="flex items-center justify-between"><span class="text-slate-600 dark:text-slate-300">Subtotal / DPP</span><span id="tax_base_preview" class="text-slate-900 dark:text-white">Rp {{ number_format($defaultGrandTotal - $defaultTaxAmount, 0, ',', '.') }}</span></div>
                                <div class="mt-2 flex items-center justify-between"><span class="text-slate-600 dark:text-slate-300">PPN Keluaran</span><span id="tax_amount_preview" class="text-slate-900 dark:text-white">Rp {{ number_format($defaultTaxAmount, 0, ',', '.') }}</span></div>
                                <div class="mt-2 flex items-center justify-between"><span class="text-slate-600 dark:text-slate-300">Ongkos Kirim J&T</span><span id="shipping_cost_preview" class="text-slate-900 dark:text-white">Rp 0</span></div>
                                <div class="mt-3 flex items-center justify-between border-t border-slate-200 pt-3 text-lg font-extrabold text-blue-600 dark:border-slate-700 dark:text-blue-400"><span>Total Tagihan</span><span id="grand_total_preview">Rp {{ number_format($defaultGrandTotal, 0, ',', '.') }}</span></div>
                            </div>
                        </div>

                        <div class="rounded-2xl border border-slate-200 bg-white p-4 text-slate-900 shadow-sm dark:border-slate-700 dark:bg-slate-900 dark:text-white">
                            <div class="flex items-center gap-3">
                                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-600 text-sm font-extrabold text-white">5</span>
                                <h2 class="text-lg font-extrabold text-slate-900 dark:text-slate-100">Metode Pembayaran</h2>
                            </div>
                            <select id="payment_method" name="payment_method" class="app-select mt-4">
                                @foreach ($paymentMethods as $value => $label)
                                    <option value="{{ $value }}" @selected(old('payment_method') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="rounded-2xl border border-slate-200 bg-white p-4 text-slate-900 shadow-sm dark:border-slate-700 dark:bg-slate-900 dark:text-white">
                            <div class="flex items-center gap-3">
                                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-600 text-sm font-extrabold text-white">6</span>
                                <h2 class="text-lg font-extrabold text-slate-900 dark:text-slate-100">Jumlah Bayar</h2>
                            </div>
                            <input type="number" step="0.01" name="paid_amount" id="paid_amount" value="{{ old('paid_amount', $defaultGrandTotal) }}" min="0" class="app-input mt-4 text-lg font-extrabold" />
                            <button type="submit" class="app-btn-primary mt-4 w-full rounded-2xl py-4 text-base">Bayar</button>
                        </div>
                    </form>
                </aside>
            </div>
        @else
            @php
                $soldExportParams = array_filter([
                    'sold_search' => request('sold_search'),
                    'sold_date_from' => $soldProductDateFrom,
                    'sold_date_to' => $soldProductDateTo,
                    'sold_payment_method' => request('sold_payment_method'),
                ]);
            @endphp

            <div class="space-y-5">
                <div class="app-card p-4">
                    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                        <div>
                            <h2 class="text-xl font-extrabold text-slate-900 dark:text-slate-100">Laporan Barang Terjual</h2>
                            <p class="text-sm text-slate-600">Pantau produk terjual dari transaksi POS dan unduh ke PDF atau XLSX.</p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <a href="{{ route('pos.sold-products-report.pdf', $soldExportParams) }}" class="app-btn-danger"><i class="fas fa-file-pdf"></i>Export PDF</a>
                            <a href="{{ route('pos.sold-products-report.xlsx', $soldExportParams) }}" class="app-btn-secondary !border-emerald-200 !bg-emerald-50 !text-emerald-700"><i class="fas fa-file-excel"></i>Export XLSX</a>
                        </div>
                    </div>
                    <form method="GET" action="{{ route('pos.index') }}" class="mt-4 grid gap-3 lg:grid-cols-5">
                        <input type="hidden" name="tab" value="sold-products" />
                        <div class="lg:col-span-2"><label for="sold_search" class="app-label">Pencarian</label><input type="text" name="sold_search" id="sold_search" value="{{ request('sold_search') }}" placeholder="Barang, SKU, invoice, customer..." class="app-input mt-1" /></div>
                        <div><label for="sold_date_from" class="app-label">Dari Tanggal</label><input type="date" name="sold_date_from" id="sold_date_from" value="{{ $soldProductDateFrom }}" class="app-input mt-1" /></div>
                        <div><label for="sold_date_to" class="app-label">Sampai Tanggal</label><input type="date" name="sold_date_to" id="sold_date_to" value="{{ $soldProductDateTo }}" class="app-input mt-1" /></div>
                        <div><label for="sold_payment_method" class="app-label">Metode Bayar</label><select name="sold_payment_method" id="sold_payment_method" class="app-select mt-1"><option value="">Semua</option>@foreach ($paymentMethods as $key => $label)<option value="{{ $key }}" @selected(request('sold_payment_method') === $key)>{{ $label }}</option>@endforeach</select></div>
                        <div class="flex items-end gap-2 lg:col-span-5"><button type="submit" class="app-btn-primary">Terapkan Filter</button><a href="{{ route('pos.index', ['tab' => 'sold-products']) }}" class="app-btn-ghost">Reset</a></div>
                    </form>
                </div>

                <div class="grid gap-3 md:grid-cols-4">
                    <div class="app-stat-card"><p class="app-label">Total Qty Terjual</p><p class="mt-1 text-2xl font-extrabold text-slate-900 dark:text-slate-100">{{ number_format($soldProductSummary['quantity'], 0, ',', '.') }}</p></div>
                    <div class="app-stat-card"><p class="app-label">Total Penjualan</p><p class="mt-1 text-2xl font-extrabold text-slate-900 dark:text-slate-100">Rp {{ number_format($soldProductSummary['total'], 0, ',', '.') }}</p></div>
                    <div class="app-stat-card"><p class="app-label">Total HPP</p><p class="mt-1 text-2xl font-extrabold text-slate-900 dark:text-slate-100">Rp {{ number_format($soldProductSummary['hpp'], 0, ',', '.') }}</p></div>
                    <div class="app-stat-card"><p class="app-label">Estimasi Laba</p><p class="mt-1 text-2xl font-extrabold text-slate-900 dark:text-slate-100">Rp {{ number_format($soldProductSummary['profit'], 0, ',', '.') }}</p></div>
                </div>

                <div class="app-card overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="app-table">
                            <thead><tr><th>Tanggal</th><th>Invoice</th><th>Customer</th><th>Barang</th><th class="text-center">Qty</th><th class="text-right">Subtotal</th><th class="text-right">Estimasi Laba</th></tr></thead>
                            <tbody>
                                @forelse ($soldProductItems as $item)
                                    @php
                                        $hppTotal = (float) ($item->subtotal_hpp ?? ((float) ($item->hpp ?? 0) * (int) $item->quantity));
                                        $profit = (float) $item->total - $hppTotal;
                                    @endphp
                                    <tr>
                                        <td>{{ $item->transaction?->created_at?->format('d M Y H:i') ?? '-' }}</td>
                                        <td>@if ($item->transaction)<a href="{{ route('pos.receipt', $item->transaction) }}" class="font-bold text-blue-700 hover:underline">{{ $item->transaction->invoice_number }}</a><div class="text-xs font-medium text-slate-600">{{ $paymentMethods[$item->transaction->payment_method] ?? ucfirst($item->transaction->payment_method) }}</div>@else - @endif</td>
                                        <td>{{ $item->transaction?->customer?->name ?? 'Tanpa customer' }}</td>
                                        <td><span class="font-bold text-slate-900 dark:text-slate-100">{{ $item->productDisplayName('-') }}</span><div class="text-xs font-medium text-slate-600">{{ $item->productDisplaySku() }} • Rp {{ number_format((float) $item->price, 0, ',', '.') }}</div></td>
                                        <td class="text-center">{{ number_format((int) $item->quantity, 0, ',', '.') }}</td>
                                        <td class="text-right font-bold text-slate-900 dark:text-slate-100">Rp {{ number_format((float) $item->total, 0, ',', '.') }}</td>
                                        <td class="text-right font-bold text-slate-900 dark:text-slate-100">Rp {{ number_format($profit, 0, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="py-8 text-center font-medium text-slate-600">Belum ada barang yang terjual pada filter ini.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-700">{{ $soldProductItems->links() }}</div>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-5 rounded-2xl border border-slate-200 bg-white p-2 text-center shadow-sm lg:hidden dark:border-slate-700 dark:bg-slate-800">
            <div class="text-blue-600"><p class="text-lg"><i class="fas fa-store"></i></p><p class="text-xs font-bold">POS</p></div>
            <div class="text-slate-600"><p class="text-lg"><i class="fas fa-receipt"></i></p><p class="text-xs font-bold">Transaksi</p></div>
            <div class="text-slate-600"><p class="text-lg"><i class="fas fa-box"></i></p><p class="text-xs font-bold">Produk</p></div>
            <div class="text-slate-600"><p class="text-lg"><i class="fas fa-chart-line"></i></p><p class="text-xs font-bold">Laporan</p></div>
            <div class="text-slate-600"><p class="text-lg"><i class="fas fa-user"></i></p><p class="text-xs font-bold">Akun</p></div>
        </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const productSearchForm = document.querySelector('#product-search-form');
            const productSearchInput = document.querySelector('#product-search-input');

            if (productSearchForm && productSearchInput) {
                let searchTimeout;
                const currentSearchValue = productSearchInput.value;
                const productSearchFocusStorageKey = 'pos:restore-product-search-focus';
                const rememberProductSearchFocus = () => {
                    window.sessionStorage?.setItem(productSearchFocusStorageKey, '1');
                };

                if (window.sessionStorage?.getItem(productSearchFocusStorageKey) === '1') {
                    window.sessionStorage.removeItem(productSearchFocusStorageKey);
                    productSearchInput.focus({ preventScroll: true });
                    productSearchInput.setSelectionRange(productSearchInput.value.length, productSearchInput.value.length);
                }

                productSearchForm.addEventListener('submit', () => {
                    rememberProductSearchFocus();
                });

                productSearchInput.addEventListener('input', () => {
                    clearTimeout(searchTimeout);
                    searchTimeout = setTimeout(() => {
                        if (productSearchInput.value === currentSearchValue) {
                            return;
                        }
                        rememberProductSearchFocus();
                        productSearchForm.submit();
                    }, 250);
                });
            }

            const checkoutForm = document.querySelector('form[action="{{ route('pos.checkout') }}"]');
            if (!checkoutForm) return;

            const discountInput = checkoutForm.querySelector('#discount');
            const discountPercentageInput = checkoutForm.querySelector('#discount_percentage');
            const taxRateInput = checkoutForm.querySelector('#tax_rate');
            const paidAmountInput = checkoutForm.querySelector('#paid_amount');
            const paymentMethodSelect = checkoutForm.querySelector('#payment_method');
            const taxBasePreview = checkoutForm.querySelector('#tax_base_preview');
            const taxAmountPreview = checkoutForm.querySelector('#tax_amount_preview');
            const grandTotalPreview = checkoutForm.querySelector('#grand_total_preview');
            const shippingCostPreview = checkoutForm.querySelector('#shipping_cost_preview');
            const summaryCartCount = document.querySelector('#pos-summary-cart-count');
            const summarySubtotal = document.querySelector('#pos-summary-subtotal');
            const summaryDiscount = document.querySelector('#pos-summary-discount');
            const summaryTotal = document.querySelector('#pos-summary-total');
            let shippingCost = 0;
            const parseNumber = (value) => {
                if (typeof value === 'number') {
                    return Number.isFinite(value) ? value : 0;
                }

                const normalized = String(value ?? '')
                    .replace(/\s+/g, '')
                    .replace(',', '.')
                    .replace(/[^0-9.-]/g, '');
                const parsed = Number(normalized);

                return Number.isFinite(parsed) ? parsed : 0;
            };

            let subtotal = parseNumber(checkoutForm.dataset.subtotal || 0);

            const formatCurrency = (value) => `Rp ${new Intl.NumberFormat('id-ID').format(Math.round(value || 0))}`;

            const updatePaidAmount = (currentSubtotal = subtotal) => {
                if (!discountInput || !paidAmountInput) return;
                const safeSubtotal = Math.max(parseNumber(currentSubtotal), 0);
                const discountValue = parseNumber(discountInput.value || 0);
                const discountPercentage = Math.min(Math.max(parseNumber(discountPercentageInput?.value || 0), 0), 100);
                const percentageDiscount = safeSubtotal * (discountPercentage / 100);
                const normalizedDiscount = Math.min(Math.max(discountValue, 0) + percentageDiscount, safeSubtotal);
                const taxRate = Math.min(Math.max(parseNumber(taxRateInput?.value || 0), 0), 100);
                const taxBase = Math.max(safeSubtotal - normalizedDiscount, 0);
                const taxAmount = Math.max(taxBase * (taxRate / 100), 0);
                const grandTotal = taxBase + taxAmount + shippingCost;

                if (taxBasePreview) taxBasePreview.textContent = formatCurrency(taxBase);
                if (taxAmountPreview) taxAmountPreview.textContent = formatCurrency(taxAmount);
                if (shippingCostPreview) shippingCostPreview.textContent = formatCurrency(shippingCost);
                if (grandTotalPreview) grandTotalPreview.textContent = formatCurrency(grandTotal);
                if (summaryDiscount) summaryDiscount.textContent = formatCurrency(normalizedDiscount);
                if (summaryTotal) summaryTotal.textContent = formatCurrency(grandTotal);

                if ((paymentMethodSelect?.value || '') === 'debt') {
                    paidAmountInput.value = '0.00';
                    return;
                }

                paidAmountInput.value = grandTotal.toFixed(2);
            };



            const jntMappingSearch = checkoutForm.querySelector('#jnt_mapping_search');
            const jntMappingSelect = checkoutForm.querySelector('#jnt_mapping_id');
            if (jntMappingSearch && jntMappingSelect) {
                const filterJntMappings = () => {
                    const keyword = jntMappingSearch.value.trim().toLowerCase();
                    Array.from(jntMappingSelect.options).forEach((option) => {
                        if (!option.value) {
                            option.hidden = false;
                            return;
                        }

                        const searchValue = option.dataset.search || option.textContent.toLowerCase();
                        option.hidden = keyword.length > 0 && !searchValue.includes(keyword);
                    });

                    const selectedOption = jntMappingSelect.options[jntMappingSelect.selectedIndex];
                    if (selectedOption?.hidden) {
                        jntMappingSelect.value = '';
                    }
                };

                jntMappingSearch.addEventListener('input', filterJntMappings);
                jntMappingSearch.addEventListener('keydown', (event) => {
                    if (event.key === 'Enter') {
                        event.preventDefault();
                    }
                });
            }

            const jntFields = checkoutForm.querySelector('#jnt-shipping-fields');
            const rateButton = checkoutForm.querySelector('#check-jnt-rate');
            const rateMessage = checkoutForm.querySelector('#jnt-rate-message');
            const rateResults = checkoutForm.querySelector('#jnt-rate-results');
            const receiverNameInput = checkoutForm.querySelector('[name="receiver_name"]');
            const receiverPhoneInput = checkoutForm.querySelector('[name="receiver_phone"]');
            const receiverAddressInput = checkoutForm.querySelector('[name="receiver_address"]');

            const fillJntReceiverFromCustomer = (force = false) => {
                const customerSelect = checkoutForm.querySelector('#customer_id');
                const selectedOption = customerSelect?.selectedOptions?.[0];

                if (!selectedOption?.value) {
                    return;
                }

                const fieldMappings = [
                    [receiverNameInput, selectedOption.dataset.name || ''],
                    [receiverPhoneInput, selectedOption.dataset.phone || ''],
                    [receiverAddressInput, selectedOption.dataset.address || ''],
                ];

                fieldMappings.forEach(([field, value]) => {
                    if (!field || !value) {
                        return;
                    }

                    if (force || field.value.trim() === '') {
                        field.value = value;
                    }
                });
            };

            checkoutForm.querySelectorAll('input[name="delivery_method"]').forEach((radio) => radio.addEventListener('change', () => { if (jntFields) jntFields.classList.toggle('hidden', radio.value !== 'jnt' || !radio.checked); if (radio.value === 'jnt' && radio.checked) { fillJntReceiverFromCustomer(); } if (radio.value === 'pickup' && radio.checked) { shippingCost = 0; updatePaidAmount(); } }));
            rateButton?.addEventListener('click', async () => {
                rateMessage.textContent = 'Mengecek ongkir...'; rateResults.innerHTML = ''; shippingCost = 0; updatePaidAmount();
                const formData = new FormData(checkoutForm);
                try {
                    const response = await fetch('{{ route('pos.shipping.jnt.rates') }}', {method:'POST', headers:{'X-CSRF-TOKEN': '{{ csrf_token() }}','Accept':'application/json'}, body: formData});
                    const data = await response.json(); if (!response.ok) throw new Error(data.message || 'Gagal cek ongkir J&T');
                    checkoutForm.querySelector('#shipping_quote_id').value = data.id;
                    const services = data.services || [];
                    if (services.length === 0) {
                        rateMessage.textContent = 'Tidak ada layanan J&T tersedia untuk rute ini. Periksa product type aktif, mapping area, dan aktivasi layanan J&T.';
                        return;
                    }
                    rateMessage.textContent = 'Pilih layanan J&T:';
                    services.forEach((service) => {
                        const label = document.createElement('label'); label.className = 'block rounded-xl border p-3 text-sm font-bold';
                        label.innerHTML = `<input type="radio" name="jnt_service_radio" class="mr-2">${service.name}${service.product_type ? ' ('+service.product_type+')' : ''} - ${formatCurrency(service.cost)} ${service.etd ? ' • ETD '+service.etd : ''}`;
                        label.querySelector('input').addEventListener('change', () => { checkoutForm.querySelector('#shipping_service_id').value = service.id; shippingCost = parseNumber(service.cost); updatePaidAmount(); });
                        rateResults.appendChild(label);
                    });
                } catch (error) { rateMessage.textContent = error.message; }
            });

            discountInput?.addEventListener('input', () => updatePaidAmount());
            discountPercentageInput?.addEventListener('input', () => updatePaidAmount());
            taxRateInput?.addEventListener('input', () => updatePaidAmount());
            paymentMethodSelect?.addEventListener('change', () => updatePaidAmount());
            updatePaidAmount();

            const scanCustomerInput = document.querySelector('#scan-customer-id');
            const barcodeScanForm = document.querySelector('#barcode-scan-form');
            const barcodeScanInput = document.querySelector('#barcode-scan-input');
            const mobileScanButton = document.querySelector('#mobile-scan-barcode-btn');
            const mobileScanPanel = document.querySelector('#mobile-scan-barcode-panel');
            const mobileScanVideo = document.querySelector('#mobile-scan-video');
            const mobileScanMessage = document.querySelector('#mobile-scan-message');
            const mobileScanStopButton = document.querySelector('#mobile-scan-stop-btn');

            let mobileScanStream = null;
            let mobileScanIntervalId = null;
            let barcodeScanSubmitTimeout = null;
            const barcodeScanFocusStorageKey = 'pos:restore-barcode-scan-focus';
            const productSearchFocusStorageKey = 'pos:restore-product-search-focus';

            const focusBarcodeScanInput = () => {
                if (!barcodeScanInput) return;

                const activeElement = document.activeElement;
                const activeTagName = activeElement?.tagName?.toLowerCase();
                const isUserTypingElsewhere = activeElement
                    && activeElement !== document.body
                    && activeElement !== barcodeScanInput
                    && (
                        activeTagName === 'input'
                        || activeTagName === 'select'
                        || activeTagName === 'textarea'
                        || activeElement.isContentEditable
                    );

                if (isUserTypingElsewhere) {
                    return;
                }

                barcodeScanInput.focus({ preventScroll: true });
                barcodeScanInput.select();
            };

            if (
                barcodeScanInput
                && window.sessionStorage?.getItem(barcodeScanFocusStorageKey) === '1'
                && window.sessionStorage?.getItem(productSearchFocusStorageKey) !== '1'
            ) {
                window.sessionStorage.removeItem(barcodeScanFocusStorageKey);
                window.setTimeout(focusBarcodeScanInput, 0);
            }

            const isLikelyCompleteScanCode = (codeValue) => {
                if (codeValue.length < 8) {
                    return false;
                }

                return /\d/.test(codeValue);
            };

            const queueBarcodeAutoSubmit = () => {
                if (!barcodeScanInput || !barcodeScanForm) return;

                window.clearTimeout(barcodeScanSubmitTimeout);
                barcodeScanSubmitTimeout = window.setTimeout(() => {
                    const codeValue = barcodeScanInput.value.trim();

                    if (!isLikelyCompleteScanCode(codeValue)) {
                        return;
                    }

                    barcodeScanInput.value = codeValue;
                    barcodeScanForm.requestSubmit();
                }, 250);
            };

            const stopMobileScanner = () => {
                if (mobileScanIntervalId) {
                    window.clearInterval(mobileScanIntervalId);
                    mobileScanIntervalId = null;
                }

                if (mobileScanStream) {
                    mobileScanStream.getTracks().forEach((track) => track.stop());
                    mobileScanStream = null;
                }

                if (mobileScanVideo) {
                    mobileScanVideo.pause();
                    mobileScanVideo.srcObject = null;
                    mobileScanVideo.classList.add('hidden');
                }

                if (mobileScanStopButton) {
                    mobileScanStopButton.classList.add('hidden');
                }
            };

            const showMobileScanMessage = (message, isError = false) => {
                if (!mobileScanMessage) return;
                mobileScanMessage.textContent = message;
                mobileScanMessage.classList.toggle('text-red-600', isError);
                mobileScanMessage.classList.toggle('text-slate-600', !isError);
            };

            const submitBarcodeValue = (codeValue) => {
                if (!barcodeScanForm || !barcodeScanInput) return;
                barcodeScanInput.value = codeValue;
                stopMobileScanner();
                barcodeScanForm.requestSubmit();
            };

            if (barcodeScanInput) {
                barcodeScanForm?.addEventListener('submit', () => {
                    window.sessionStorage?.setItem(barcodeScanFocusStorageKey, '1');
                });

                barcodeScanInput.addEventListener('input', () => {
                    queueBarcodeAutoSubmit();
                });

                barcodeScanInput.addEventListener('keydown', (event) => {
                    if (event.key === 'Enter') {
                        event.preventDefault();
                        window.clearTimeout(barcodeScanSubmitTimeout);
                        barcodeScanForm?.requestSubmit();
                    }
                });
            }

            const startMobileScanner = async () => {
                if (!mobileScanPanel || !mobileScanVideo) return;

                mobileScanPanel.classList.remove('hidden');

                if (!navigator.mediaDevices?.getUserMedia || typeof window.BarcodeDetector === 'undefined') {
                    showMobileScanMessage('Perangkat/browser ini tidak mendukung kamera atau pemindai barcode.', true);
                    return;
                }

                try {
                    const barcodeDetector = new window.BarcodeDetector({ formats: ['code_128'] });

                    mobileScanStream = await navigator.mediaDevices.getUserMedia({
                        video: {
                            facingMode: { ideal: 'environment' },
                        },
                        audio: false,
                    });

                    mobileScanVideo.srcObject = mobileScanStream;
                    mobileScanVideo.classList.remove('hidden');
                    await mobileScanVideo.play();

                    mobileScanStopButton?.classList.remove('hidden');
                    showMobileScanMessage('Memindai barcode...');

                    mobileScanIntervalId = window.setInterval(async () => {
                        if (!mobileScanVideo.videoWidth || !mobileScanVideo.videoHeight) {
                            return;
                        }

                        try {
                            const detectedBarcodes = await barcodeDetector.detect(mobileScanVideo);
                            const firstBarcode = detectedBarcodes[0]?.rawValue?.trim();

                            if (firstBarcode) {
                                showMobileScanMessage('Barcode terdeteksi. Menambahkan produk...');
                                submitBarcodeValue(firstBarcode);
                            }
                        } catch (scanError) {
                            showMobileScanMessage('Gagal membaca barcode. Coba arahkan ulang kamera.', true);
                        }
                    }, 500);
                } catch (error) {
                    stopMobileScanner();
                    showMobileScanMessage('Tidak dapat membuka kamera. Pastikan izin kamera diberikan.', true);
                }
            };

            mobileScanButton?.addEventListener('click', () => {
                startMobileScanner();
            });

            mobileScanStopButton?.addEventListener('click', () => {
                stopMobileScanner();
                showMobileScanMessage('Pemindai ditutup.');
            });

            window.addEventListener('beforeunload', () => {
                stopMobileScanner();
            });

const customerSearchInput = checkoutForm.querySelector('#customer_search');
            const customerSelect = checkoutForm.querySelector('#customer_id');
            const newCustomerNameInput = checkoutForm.querySelector('#new_customer_name');
            const newCustomerPhoneInput = checkoutForm.querySelector('#new_customer_phone');
            const newCustomerEmailInput = checkoutForm.querySelector('#new_customer_email');
            const newCustomerAddressInput = checkoutForm.querySelector('#new_customer_address');

            if (customerSearchInput && customerSelect) {
                const isNewCustomerFormFilled = () => {
                    return newCustomerNameInput && newCustomerNameInput.value.trim().length > 0;
                };

                const updateProductPrices = async (customerId) => {
                    if (!customerId) {
                        // Reset to regular prices
                        document.querySelectorAll('.product-list-row').forEach(card => {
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
                                document.querySelectorAll('.product-list-row').forEach(card => {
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
                    if (scanCustomerInput) {
                        scanCustomerInput.value = customerId || '';
                    }

                    document.querySelectorAll('.pos-customer-id-input').forEach((input) => {
                        input.value = customerId || '';
                    });
                };

                const updateCartUi = (data) => {
                    const cartItemsContainer = document.querySelector('#pos-cart-items');
                    const cartCount = document.querySelector('#pos-cart-item-count');
                    const subtotalElement = document.querySelector('#pos-cart-subtotal');

                    if (!cartItemsContainer || !cartCount || !subtotalElement) {
                        return;
                    }

                    if (!Array.isArray(data.cartItems) || data.cartItems.length === 0) {
                        cartItemsContainer.innerHTML = '<div class="px-4 py-8 text-center text-sm text-slate-600">Keranjang masih kosong.</div>';
                        cartCount.textContent = '0 Item';
                        if (summaryCartCount) summaryCartCount.textContent = '0 item';
                        subtotalElement.textContent = 'Rp 0';
                        if (summarySubtotal) summarySubtotal.textContent = formatCurrency(0);
                        subtotal = 0;
                        checkoutForm.dataset.subtotal = subtotal;
                        updatePaidAmount(subtotal);
                        return;
                    }

                    cartItemsContainer.innerHTML = data.cartItems.map((item) => `
                        <div class="p-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-extrabold text-slate-900 dark:text-slate-100">${item.name}</p>
                                    <p class="text-xs font-medium text-slate-600">Rp ${formatCurrency(item.price)} x ${item.quantity}</p>
                                    <p class="text-sm font-extrabold text-blue-600">Rp ${formatCurrency(item.subtotal)}</p>
                                </div>
                                <form method="POST" action="${posCartUrl}/${item.product_id}" class="inline-block">
                                    <input type="hidden" name="_token" value="{{ csrf_token() }}" />
                                    <input type="hidden" name="_method" value="DELETE" />
                                    <button type="submit" class="app-btn-danger px-2.5 py-2 text-xs"><i class="fas fa-trash"></i></button>
                                </form>
                            </div>
                            <form method="POST" action="${posCartUrl}/${item.product_id}?_method=PATCH" class="mt-3 grid grid-cols-[72px_1fr_auto] gap-2">
                                <input type="hidden" name="_token" value="{{ csrf_token() }}" />
                                <input type="number" name="quantity" value="${item.quantity}" min="1" class="app-input text-center" />
                                <input type="number" name="price" value="${item.price}" min="0" step="0.01" class="app-input" />
                                <button type="submit" class="app-btn-ghost px-3"><i class="fas fa-rotate"></i></button>
                            </form>
                        </div>
                    `).join('');

                    cartCount.textContent = `${data.cartItems.length} Item`;
                    if (summaryCartCount) summaryCartCount.textContent = `${data.cartItems.length} item`;
                    subtotalElement.textContent = formatCurrency(data.subtotal);
                    if (summarySubtotal) summarySubtotal.textContent = formatCurrency(data.subtotal);
                    subtotal = parseNumber(data.subtotal || 0);
                    checkoutForm.dataset.subtotal = subtotal;
                    updatePaidAmount(subtotal);
                };

                const applySelectedCustomer = async () => {
                    const selectedValue = customerSelect.value;
                    updateAddFormCustomerId(selectedValue);
                    fillJntReceiverFromCustomer(true);

                    if (selectedValue) {
                        // Customer selected from dropdown - clear new customer fields
                        if (newCustomerNameInput) newCustomerNameInput.value = '';
                        if (newCustomerPhoneInput) newCustomerPhoneInput.value = '';
                        if (newCustomerEmailInput) newCustomerEmailInput.value = '';
                        if (newCustomerAddressInput) newCustomerAddressInput.value = '';
                    }

                    await updateProductPrices(selectedValue || null);
                };

                const filterCustomerOptions = async () => {
                    const keyword = customerSearchInput.value.trim().toLowerCase();

                    Array.from(customerSelect.options).forEach((option) => {
                        if (option.value === '') {
                            option.hidden = false;
                            return;
                        }
                        const searchValue = option.dataset.search || option.text.toLowerCase();
                        option.hidden = keyword.length > 0 && !searchValue.includes(keyword);
                    });

                    const selectedOption = customerSelect.options[customerSelect.selectedIndex];
                    const selectedStillVisible = selectedOption && !selectedOption.hidden;

                    if (!selectedStillVisible && !isNewCustomerFormFilled()) {
                        customerSelect.value = '';
                        await applySelectedCustomer();
                    }
                };

                // When customer is selected from dropdown, clear new customer form fields and update prices
                customerSelect.addEventListener('change', applySelectedCustomer);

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

                customerSearchInput.addEventListener('input', () => {
                    filterCustomerOptions();
                });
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
