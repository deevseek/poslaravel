<x-app-layout title="Daftar Produk">
    <div class="mb-6 flex items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Produk</h1>
            <p class="text-sm text-gray-600 sm:text-base">Kelola data produk dan stok tersedia.</p>
        </div>
        @can('inventory.create')
            <a href="{{ route('products.create') }}" class="hidden items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700 sm:inline-flex">
                ➕
                <span>Tambah Produk</span>
            </a>
        @endcan
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    @if (session('csv_success'))
        <div class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('csv_success') }}
        </div>
    @endif

    @if (session('csv_errors'))
        <div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">
            <p class="font-semibold">Beberapa baris gagal diimpor:</p>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                @foreach (session('csv_errors') as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @can('inventory.create')
        <div class="mb-4 rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
            <div class="mb-3 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-sm font-semibold text-gray-900">Upload CSV/XLSX Produk</h2>
                    <p class="mt-1 text-xs text-gray-500">
                        Format kolom: <span class="font-semibold">name</span>, <span class="font-semibold">category</span>, <span class="font-semibold">stock</span>,
                        <span class="font-semibold">pricing_mode</span>, <span class="font-semibold">price</span>, <span class="font-semibold">cost_price</span>,
                        <span class="font-semibold">margin_percentage</span>, <span class="font-semibold">sku</span>, <span class="font-semibold">warranty_days</span>, <span class="font-semibold">description</span>.
                    </p>
                </div>
                <div class="flex gap-2">
                    <a href="{{ asset('Template_Produk.csv') }}" download class="inline-flex items-center gap-1 rounded-lg border border-green-600 px-3 py-2 text-xs font-semibold text-green-600 hover:bg-green-50">
                        📥 CSV
                    </a>
                    <a href="{{ asset('Template_Produk.xlsx') }}" download class="inline-flex items-center gap-1 rounded-lg border border-green-600 px-3 py-2 text-xs font-semibold text-green-600 hover:bg-green-50">
                        📥 XLSX
                    </a>
                </div>
            </div>
            <form action="{{ route('products.import') }}" method="POST" enctype="multipart/form-data" class="mt-3 flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
                @csrf
                <input type="file" name="csv" accept=".csv,.xlsx,.xls,text/csv" required class="w-full rounded-lg border border-gray-300 text-sm text-gray-700 file:mr-3 file:rounded-lg file:border-0 file:bg-gray-100 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-gray-700 hover:file:bg-gray-200 sm:max-w-xs" />
                <button type="submit" class="w-full rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700 sm:w-auto">Upload File</button>
            </form>
        </div>
    @endcan

    <div class="mb-4 rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">
        <p>ℹ️ HPP dihitung menggunakan metode rata-rata tertimbang dari pembelian supplier.</p>
        <p class="mt-1 text-xs text-blue-700">Harga otomatis dihitung dari HPP menggunakan margin persentase.</p>
    </div>

    <form action="{{ route('products.index') }}" method="GET" class="mb-4 flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
        <input
            type="text"
            name="search"
            value="{{ request('search') }}"
            placeholder="Cari nama, SKU, atau serial number..."
            class="w-full rounded-lg border border-gray-300 text-sm text-gray-700 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:max-w-xs"
        />
        <select name="stock_scope" class="w-full rounded-lg border border-gray-300 text-sm text-gray-700 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:w-auto">
            <option value="">Semua Stok</option>
            <option value="out_of_stock" @selected(($stockScope ?? request('stock_scope')) === 'out_of_stock')>Stok Habis</option>
        </select>
        <select name="refund_scope" class="w-full rounded-lg border border-gray-300 text-sm text-gray-700 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:w-auto">
            <option value="">Semua Produk</option>
            <option value="warranty_refund" @selected(($refundScope ?? request('refund_scope')) === 'warranty_refund')>Ada Refund Garansi</option>
        </select>
        <button type="submit" class="w-full rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700 sm:w-auto">
            Cari
        </button>
        @if (request('search') || request('stock_scope') || request('refund_scope'))
            <a href="{{ route('products.index') }}" class="text-sm font-semibold text-gray-600 hover:text-gray-800">Reset</a>
        @endif
    </form>

    <div class="space-y-2.5 md:hidden">
        @forelse ($products as $product)
            <div class="rounded-xl border border-gray-200 bg-white px-3 py-2.5 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-gray-900">{{ $product->name }}</p>
                        <p class="text-[11px] text-gray-500">{{ $product->sku ?: '-' }}</p>
                    </div>
                    @if ($product->pricing_mode === \App\Models\Product::PRICING_MODE_PERCENTAGE)
                        <span class="inline-flex shrink-0 items-center rounded-full bg-green-100 px-2 py-0.5 text-[10px] font-semibold text-green-700">Persentase</span>
                    @else
                        <span class="inline-flex shrink-0 items-center rounded-full bg-blue-100 px-2 py-0.5 text-[10px] font-semibold text-blue-700">Manual</span>
                    @endif
                </div>
                <div class="mt-2 grid grid-cols-3 gap-1.5 text-[11px]">
                    <div class="rounded-lg bg-gray-50 px-2 py-1">
                        <p class="text-[10px] uppercase text-gray-500">Harga</p>
                        <p class="font-semibold text-gray-700">
                            Rp {{ number_format($product->price, 0, ',', '.') }}
                        </p>
                    </div>
                    <div class="rounded-lg bg-gray-50 px-2 py-1">
                        <p class="text-[10px] uppercase text-gray-500">Stok</p>
                        <p class="font-semibold text-gray-700">{{ $product->stock }}</p>
                    </div>
                    <div class="rounded-lg bg-gray-50 px-2 py-1">
                        <p class="text-[10px] uppercase text-gray-500">HPP</p>
                        <p class="font-semibold text-gray-700">
                            @if (!is_null($product->cost_price) && $product->cost_price > 0)
                                Rp {{ number_format($product->cost_price, 0, ',', '.') }}
                            @else
                                Belum ada
                            @endif
                        </p>
                    </div>
                </div>
                <div class="mt-2 flex items-center justify-between gap-2">
                    <p class="truncate text-[11px] text-gray-500">{{ $product->category?->name ?? '-' }}</p>
                    <div class="flex items-center gap-1.5">
                    @can('inventory.view')
                        <a href="{{ route('products.show', $product) }}" class="inline-flex h-7 w-7 items-center justify-center rounded-md border border-gray-200 text-xs text-gray-700" aria-label="Detail produk">👁️</a>
                    @endcan
                    @can('inventory.update')
                        <a href="{{ route('products.edit', $product) }}" class="inline-flex h-7 w-7 items-center justify-center rounded-md border border-blue-200 text-xs text-blue-700" aria-label="Edit produk">✏️</a>
                    @endcan
                    @can('inventory.delete')
                        <form action="{{ route('products.destroy', $product) }}" method="POST" data-confirm="Hapus produk ini?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex h-7 w-7 items-center justify-center rounded-md border border-red-200 text-xs text-red-700" aria-label="Hapus produk">🗑️</button>
                        </form>
                    @endcan
                    </div>
                </div>
            </div>
        @empty
            <div class="rounded-xl border border-dashed border-gray-300 bg-white p-6 text-center text-sm text-gray-500">
                Belum ada data produk.
            </div>
        @endforelse
    </div>

    <div class="hidden rounded-lg border border-gray-200 bg-white shadow-sm md:block">
        <div class="overflow-x-auto">
            <table class="min-w-[1500px] divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="sticky left-0 z-20 min-w-56 bg-gray-50 px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500 shadow-[1px_0_0_0_rgba(229,231,235,1)]">Nama</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">SKU</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Kategori</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        HPP (Rata-rata)
                        <span class="text-gray-400" title="HPP dihitung menggunakan metode rata-rata pembelian">ⓘ</span>
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Harga</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Keuntungan</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Harga Pedagang Kecil</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Keuntungan Pedagang Kecil</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Harga Pedagang Besar</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Keuntungan Pedagang Besar</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Mode Harga</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Stok</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Refund Garansi</th>
                    <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white">
                @forelse ($products as $product)
                    <tr>
                        <td class="sticky left-0 z-10 min-w-56 bg-white px-6 py-4 text-sm font-medium text-gray-900 shadow-[1px_0_0_0_rgba(229,231,235,1)]">{{ $product->name }}</td>
                        <td class="px-6 py-4 text-sm text-gray-600">{{ $product->sku }}</td>
                        <td class="px-6 py-4 text-sm text-gray-600">{{ $product->category?->name ?? '-' }}</td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            @if (!is_null($product->cost_price) && $product->cost_price > 0)
                                Rp {{ number_format($product->cost_price, 0, ',', '.') }}
                            @else
                                <span class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-500">
                                    Belum ada HPP
                                </span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            <p>Rp {{ number_format($product->price, 0, ',', '.') }}</p>
                            @if ($product->pricing_mode === \App\Models\Product::PRICING_MODE_PERCENTAGE && !is_null($product->margin_percentage))
                                <p class="text-xs text-gray-500">Margin: {{ number_format($product->margin_percentage, 2) }}%</p>
                            @else
                                <p class="text-xs text-gray-500">Harga manual</p>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            @if (!is_null($product->cost_price) && $product->cost_price > 0)
                                @php
                                    $profit = (float) $product->price - (float) $product->cost_price;
                                    $profitPercentage = $product->cost_price > 0 ? ($profit / (float) $product->cost_price) * 100 : null;
                                @endphp
                                <p class="{{ $profit >= 0 ? 'text-green-700' : 'text-red-700' }} font-semibold">
                                    Rp {{ number_format($profit, 0, ',', '.') }}
                                </p>
                                @if (!is_null($profitPercentage))
                                    <p class="text-xs text-gray-500">{{ number_format($profitPercentage, 2) }}%</p>
                                @endif
                            @else
                                <span class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-500">
                                    HPP belum ada
                                </span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            @php
                                $retailProfit = !is_null($product->cost_price) ? (float) ($product->retail_price ?? 0) - (float) $product->cost_price : null;
                            @endphp
                            <p>Rp {{ number_format($product->retail_price ?? 0, 0, ',', '.') }}</p>
                            @if ($product->retail_pricing_mode === \App\Models\Product::PRICING_MODE_PERCENTAGE && !is_null($product->retail_margin_percentage))
                                <p class="text-xs text-gray-500">Margin: {{ number_format($product->retail_margin_percentage, 2) }}%</p>
                            @else
                                <p class="text-xs text-gray-500">Manual</p>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            @if (!is_null($retailProfit))
                                <p class="{{ $retailProfit >= 0 ? 'text-green-700' : 'text-red-700' }} font-semibold">
                                    Rp {{ number_format($retailProfit, 0, ',', '.') }}
                                </p>
                            @else
                                <span class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-500">
                                    HPP belum ada
                                </span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            @php
                                $wholesaleProfit = !is_null($product->cost_price) ? (float) ($product->wholesale_price ?? 0) - (float) $product->cost_price : null;
                            @endphp
                            <p>Rp {{ number_format($product->wholesale_price ?? 0, 0, ',', '.') }}</p>
                            @if ($product->wholesale_pricing_mode === \App\Models\Product::PRICING_MODE_PERCENTAGE && !is_null($product->wholesale_margin_percentage))
                                <p class="text-xs text-gray-500">Margin: {{ number_format($product->wholesale_margin_percentage, 2) }}%</p>
                            @else
                                <p class="text-xs text-gray-500">Manual</p>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            @if (!is_null($wholesaleProfit))
                                <p class="{{ $wholesaleProfit >= 0 ? 'text-green-700' : 'text-red-700' }} font-semibold">
                                    Rp {{ number_format($wholesaleProfit, 0, ',', '.') }}
                                </p>
                            @else
                                <span class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-500">
                                    HPP belum ada
                                </span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            @if ($product->pricing_mode === \App\Models\Product::PRICING_MODE_PERCENTAGE)
                                <span class="inline-flex items-center rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">Persentase</span>
                            @else
                                <span class="inline-flex items-center rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-700">Manual</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">{{ $product->stock }}</td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            @if (($product->warranty_refund_service_count ?? 0) > 0)
                                <span class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-700">{{ (int) $product->warranty_refund_service_count }} service / {{ (int) ($product->warranty_refund_quantity ?? 0) }} qty</span>
                            @else
                                <span class="text-xs text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            <div class="flex items-center justify-end gap-2">
                                @can('inventory.view')
                                    <a href="{{ route('products.show', $product) }}" class="rounded-lg border border-gray-200 px-3 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-50">Detail</a>
                                @endcan
                                @can('inventory.update')
                                    <a href="{{ route('products.edit', $product) }}" class="rounded-lg border border-blue-200 px-3 py-1 text-xs font-semibold text-blue-700 hover:bg-blue-50">Edit</a>
                                @endcan
                                @can('inventory.delete')
                                    <form action="{{ route('products.destroy', $product) }}" method="POST" data-confirm="Hapus produk ini?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-red-200 px-3 py-1 text-xs font-semibold text-red-700 hover:bg-red-50">Hapus</button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="14" class="px-6 py-4 text-center text-sm text-gray-500">Belum ada data produk.</td>
                    </tr>
                @endforelse
            </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">
        {{ $products->links() }}
    </div>

    @can('inventory.create')
        <a href="{{ route('products.create') }}" class="fixed bottom-20 right-4 z-30 inline-flex items-center gap-2 rounded-full bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-lg shadow-blue-300 sm:hidden">
            <span class="text-base leading-none">+</span>
            <span>Tambah Produk</span>
        </a>
    @endcan
</x-app-layout>
