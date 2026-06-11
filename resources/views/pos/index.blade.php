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

    <div class="mb-5 flex flex-wrap gap-2 rounded-2xl bg-white p-2 shadow-sm">
        <a href="{{ route('pos.index') }}" class="rounded-xl px-4 py-2 text-sm font-semibold {{ $activeTab === 'pos' ? 'bg-blue-600 text-white shadow' : 'text-gray-600 hover:bg-gray-100' }}">Transaksi POS</a>
        <a href="{{ route('pos.index', ['tab' => 'sold-products']) }}" class="rounded-xl px-4 py-2 text-sm font-semibold {{ $activeTab === 'sold-products' ? 'bg-blue-600 text-white shadow' : 'text-gray-600 hover:bg-gray-100' }}">Laporan Barang Terjual</a>
    </div>

    @if ($activeTab === 'pos')
    <div class="grid grid-cols-1 gap-4 lg:gap-6 lg:grid-cols-3">
        <div class="space-y-4 lg:col-span-2 lg:space-y-6">
            <form method="POST" action="{{ route('pos.cart.scan') }}" class="flex items-center gap-2 rounded-2xl bg-white p-2 shadow-sm" id="barcode-scan-form">
                @csrf
                <input type="hidden" name="customer_id" id="scan-customer-id" value="{{ old('customer_id', $selectedCustomerId) }}" />
                <div class="relative flex-1">
                    <input type="text" name="code" value="" placeholder="Scan barcode / ketik SKU lalu Enter" class="w-full rounded-xl border-gray-200 bg-slate-50 shadow-sm focus:border-blue-500 focus:ring-blue-500" id="barcode-scan-input" autocomplete="off" />
                </div>
                <button type="button" id="mobile-scan-barcode-btn" class="inline-flex items-center rounded-xl bg-blue-600 px-3 py-2 text-xs font-semibold text-white shadow hover:bg-blue-700 lg:hidden">
                    Scan Barcode
                </button>
            </form>

            <div id="mobile-scan-barcode-panel" class="hidden rounded-2xl border border-blue-100 bg-white p-3 shadow-sm lg:hidden">
                <p class="text-xs font-medium text-slate-700">Arahkan kamera ke barcode produk.</p>
                <video id="mobile-scan-video" class="mt-2 hidden w-full rounded-xl bg-black" playsinline muted></video>
                <p id="mobile-scan-message" class="mt-2 text-xs text-slate-500"></p>
                <button type="button" id="mobile-scan-stop-btn" class="mt-3 hidden rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700">Tutup Kamera</button>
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
                            <input type="hidden" name="customer_id" class="pos-customer-id-input" value="{{ old('customer_id', $selectedCustomerId) }}" />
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
                                    @php
                                        $remainingDebt = max((float) $transaction->total - (float) $transaction->paid_amount, 0);
                                    @endphp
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
                                data-search="{{ strtolower($customer->name.' '.($customer->email ?? '').' '.($customer->phone ?? '').' '.($customer->category ?? '')) }}"
                                @selected(old('customer_id', $selectedCustomerId) == $customer->id)
                            >
                                {{ $customer->name }} - {{ $customer->phone ?? '-' }} @if($customer->category) ({{ $customer->category }}) @endif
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
            <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
                <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <h2 class="text-xl font-semibold text-gray-900">Laporan Barang yang Sudah Dijual</h2>
                        <p class="text-sm text-gray-500">Pantau produk terjual dari transaksi POS dan unduh ke PDF atau XLSX.</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('pos.sold-products-report.pdf', $soldExportParams) }}" class="inline-flex items-center gap-2 rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-red-700">Download PDF</a>
                        <a href="{{ route('pos.sold-products-report.xlsx', $soldExportParams) }}" class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-emerald-700">Download XLSX</a>
                    </div>
                </div>

                <form method="GET" action="{{ route('pos.index') }}" class="mt-4 grid gap-3 lg:grid-cols-5">
                    <input type="hidden" name="tab" value="sold-products" />
                    <div class="lg:col-span-2">
                        <label for="sold_search" class="text-xs font-semibold uppercase text-gray-500">Pencarian</label>
                        <input type="text" name="sold_search" id="sold_search" value="{{ request('sold_search') }}" placeholder="Barang, SKU, invoice, customer..." class="mt-1 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                    </div>
                    <div>
                        <label for="sold_date_from" class="text-xs font-semibold uppercase text-gray-500">Dari Tanggal</label>
                        <input type="date" name="sold_date_from" id="sold_date_from" value="{{ $soldProductDateFrom }}" class="mt-1 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                    </div>
                    <div>
                        <label for="sold_date_to" class="text-xs font-semibold uppercase text-gray-500">Sampai Tanggal</label>
                        <input type="date" name="sold_date_to" id="sold_date_to" value="{{ $soldProductDateTo }}" class="mt-1 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                    </div>
                    <div>
                        <label for="sold_payment_method" class="text-xs font-semibold uppercase text-gray-500">Metode Bayar</label>
                        <select name="sold_payment_method" id="sold_payment_method" class="mt-1 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            <option value="">Semua</option>
                            @foreach ($paymentMethods as $key => $label)
                                <option value="{{ $key }}" @selected(request('sold_payment_method') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-end gap-2 lg:col-span-5">
                        <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700">Terapkan Filter</button>
                        <a href="{{ route('pos.index', ['tab' => 'sold-products']) }}" class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50">Reset</a>
                    </div>
                </form>
            </div>

            <div class="grid gap-3 md:grid-cols-4">
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                    <p class="text-xs font-semibold uppercase text-gray-500">Total Qty Terjual</p>
                    <p class="mt-1 text-2xl font-bold text-gray-900">{{ number_format($soldProductSummary['quantity'], 0, ',', '.') }}</p>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                    <p class="text-xs font-semibold uppercase text-gray-500">Total Penjualan</p>
                    <p class="mt-1 text-2xl font-bold text-gray-900">Rp {{ number_format($soldProductSummary['total'], 0, ',', '.') }}</p>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                    <p class="text-xs font-semibold uppercase text-gray-500">Total HPP</p>
                    <p class="mt-1 text-2xl font-bold text-gray-900">Rp {{ number_format($soldProductSummary['hpp'], 0, ',', '.') }}</p>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                    <p class="text-xs font-semibold uppercase text-gray-500">Estimasi Laba</p>
                    <p class="mt-1 text-2xl font-bold text-gray-900">Rp {{ number_format($soldProductSummary['profit'], 0, ',', '.') }}</p>
                </div>
            </div>

            <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Tanggal</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Invoice</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Customer</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Barang</th>
                                <th class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wider text-gray-500">Qty</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Subtotal</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Estimasi Laba</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @forelse ($soldProductItems as $item)
                                @php
                                    $hppTotal = (float) ($item->subtotal_hpp ?? ((float) ($item->hpp ?? 0) * (int) $item->quantity));
                                    $profit = (float) $item->total - $hppTotal;
                                @endphp
                                <tr>
                                    <td class="px-4 py-3 text-sm text-gray-600">{{ $item->transaction?->created_at?->format('d M Y H:i') ?? '-' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-600">
                                        @if ($item->transaction)
                                            <a href="{{ route('pos.receipt', $item->transaction) }}" class="font-semibold text-blue-700 hover:underline">{{ $item->transaction->invoice_number }}</a>
                                            <div class="text-xs text-gray-500">{{ $paymentMethods[$item->transaction->payment_method] ?? ucfirst($item->transaction->payment_method) }}</div>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-600">{{ $item->transaction?->customer?->name ?? 'Tanpa customer' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-600">
                                        <div class="font-semibold text-gray-900">{{ $item->productDisplayName('-') }}</div>
                                        <div class="text-xs text-gray-500">SKU: {{ $item->productDisplaySku() }} • Rp {{ number_format((float) $item->price, 0, ',', '.') }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-center text-sm text-gray-600">{{ number_format((int) $item->quantity, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-right text-sm font-semibold text-gray-900">Rp {{ number_format((float) $item->total, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-right text-sm font-semibold text-gray-900">Rp {{ number_format($profit, 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-6 py-6 text-center text-sm text-gray-500">Belum ada barang yang terjual pada filter ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-gray-100 px-4 py-3">
                    {{ $soldProductItems->links() }}
                </div>
            </div>
        </div>
    @endif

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
            const taxRateInput = checkoutForm.querySelector('#tax_rate');
            const paidAmountInput = checkoutForm.querySelector('#paid_amount');
            const paymentMethodSelect = checkoutForm.querySelector('#payment_method');
            const taxBasePreview = checkoutForm.querySelector('#tax_base_preview');
            const taxAmountPreview = checkoutForm.querySelector('#tax_amount_preview');
            const grandTotalPreview = checkoutForm.querySelector('#grand_total_preview');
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
                const normalizedDiscount = Math.min(Math.max(discountValue, 0), safeSubtotal);
                const taxRate = Math.min(Math.max(parseNumber(taxRateInput?.value || 0), 0), 100);
                const taxBase = Math.max(safeSubtotal - normalizedDiscount, 0);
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

            discountInput?.addEventListener('input', () => updatePaidAmount());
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
                mobileScanMessage.classList.toggle('text-slate-500', !isError);
            };

            const submitBarcodeValue = (codeValue) => {
                if (!barcodeScanForm || !barcodeScanInput) return;
                barcodeScanInput.value = codeValue;
                stopMobileScanner();
                barcodeScanForm.requestSubmit();
            };

            if (barcodeScanInput) {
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
                    subtotal = parseNumber(data.subtotal || 0);
                    checkoutForm.dataset.subtotal = subtotal;
                    updatePaidAmount(subtotal);
                };

                const applySelectedCustomer = async () => {
                    const selectedValue = customerSelect.value;
                    updateAddFormCustomerId(selectedValue);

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
