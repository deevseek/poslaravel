<x-app-layout title="Master Produk / Layanan Percetakan">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Master Produk / Layanan</h1>
            <p class="text-sm text-gray-600">Daftar produk/layanan percetakan dengan tampilan tabel seperti referensi screenshot.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('printing.master.products.create') }}" class="inline-flex items-center rounded-lg bg-blue-600 px-3 py-2 text-sm font-semibold text-white hover:bg-blue-700">+ Tambah Produk</a>
            <a href="{{ route('printing.index') }}" class="inline-flex items-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Kembali ke Dashboard</a>
        </div>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('success') }}</div>
    @endif

    <form method="GET" action="{{ route('printing.master.products.index') }}" class="mb-4 flex flex-wrap items-end gap-3 rounded-xl border border-gray-200 bg-white p-4">
        <div class="min-w-[240px]">
            <label for="category" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Kategori</label>
            <select id="category" name="category" class="w-full rounded-lg border-gray-300 text-sm">
                <option value="">Semua kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->name }}" @selected($selectedCategory === $category->name)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Filter</button>
            <a href="{{ route('printing.master.products.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Reset</a>
        </div>
    </form>

    <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
        <table class="min-w-full border-collapse text-sm">
            <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-600">
                <tr>
                    <th class="w-14 border-b border-gray-200 px-3 py-3 text-left">No</th>
                    <th class="border-b border-gray-200 px-3 py-3 text-left">Kode</th>
                    <th class="border-b border-gray-200 px-3 py-3 text-left">Nama Produk</th>
                    <th class="border-b border-gray-200 px-3 py-3 text-left">Keterangan</th>
                    <th class="border-b border-gray-200 px-3 py-3 text-right">HPP</th>
                    <th class="border-b border-gray-200 px-3 py-3 text-right">Harga Pelanggan Biasa</th>
                    <th class="border-b border-gray-200 px-3 py-3 text-right">Pedagang Besar</th>
                    <th class="border-b border-gray-200 px-3 py-3 text-right">Pedagang Kecil</th>
                    <th class="border-b border-gray-200 px-3 py-3 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 text-gray-700">
                @forelse($products as $index => $product)
                    <tr class="hover:bg-gray-50/80">
                        <td class="px-3 py-3 align-top text-xs text-gray-500">{{ $products->firstItem() + $index }}.</td>
                        <td class="px-3 py-3 align-top font-medium text-gray-800">{{ $product->product_code ?: '-' }}</td>
                        <td class="px-3 py-3 align-top">
                            <p class="font-semibold text-gray-900">{{ $product->name }}</p>
                            <p class="text-xs text-gray-500">{{ $product->category ?: '-' }}</p>
                        </td>
                        <td class="px-3 py-3 align-top text-xs leading-5 text-gray-600">
                            <p>Hitung : {{ strtoupper($product->price_calculation_mode ?? 'qty') }}</p>
                            <p>Produksi : {{ ($product->production_system ?? 'ps') === 'pl' ? 'Luar (PL)' : 'Sendiri (PS)' }}</p>
                            <p>Satuan : {{ $product->unit ?: '-' }}</p>
                        </td>
                        <td class="px-3 py-3 align-top text-right">Rp {{ number_format((float) ($product->hpp_value ?? 0), 0, ',', '.') }}</td>
                        <td class="px-3 py-3 align-top text-right">
                            <p>{{ (int) ($product->general_min_qty ?? 1) }}+</p>
                            <p class="font-semibold text-gray-900">Rp {{ number_format((float) ($product->base_price ?? 0), 0, ',', '.') }}</p>
                        </td>
                        <td class="px-3 py-3 align-top text-right">
                            <p>{{ (int) ($product->reseller_min_qty ?? 1) }}+</p>
                            <p class="font-semibold text-gray-900">Rp {{ number_format((float) ($product->reseller_besar_price ?? $product->reseller_price ?? 0), 0, ',', '.') }}</p>
                        </td>
                        <td class="px-3 py-3 align-top text-right">
                            <p>{{ (int) ($product->reseller_min_qty ?? 1) }}+</p>
                            <p class="font-semibold text-gray-900">Rp {{ number_format((float) ($product->reseller_kecil_price ?? $product->reseller_price ?? 0), 0, ',', '.') }}</p>
                        </td>
                        <td class="px-3 py-3 align-top">
                            <div class="flex items-center justify-center gap-1.5">
                                <a href="{{ route('printing.master.products.edit', $product) }}" class="inline-flex h-8 w-8 items-center justify-center rounded bg-emerald-500 text-white hover:bg-emerald-600" title="Edit">✎</a>
                                <form action="{{ route('printing.products.destroy', $product) }}" method="POST" onsubmit="return confirm('Hapus produk ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex h-8 w-8 items-center justify-center rounded bg-red-500 text-white hover:bg-red-600" title="Hapus">🗑</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-4 py-10 text-center text-sm text-gray-500">Belum ada produk/layanan percetakan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="border-t border-gray-100 px-1 py-3">
        {{ $products->links() }}
    </div>
</x-app-layout>
