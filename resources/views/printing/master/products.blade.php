<x-app-layout title="Master Produk / Layanan Percetakan">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Master Produk / Layanan</h1>
            <p class="text-sm text-gray-600">Kelola katalog layanan percetakan agar konsisten dengan modul lain.</p>
        </div>
        <a href="{{ route('printing.dashboard') }}" class="inline-flex items-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Kembali ke Dashboard</a>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('success') }}</div>
    @endif

    <div class="grid gap-6 lg:grid-cols-12">
        <div class="lg:col-span-4">
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <h2 class="text-base font-semibold text-gray-900">Tambah Produk / Layanan</h2>
                <form action="{{ route('printing.products.store') }}" method="POST" class="mt-4 space-y-3">
                    @csrf
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Nama</label>
                        <input name="name" placeholder="Contoh: Cetak Banner" class="w-full rounded-lg border-gray-300 text-sm" required>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Kategori</label>
                        <input name="category" placeholder="Contoh: Digital Printing" class="w-full rounded-lg border-gray-300 text-sm" required>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Satuan</label>
                            <input name="unit" placeholder="pcs / meter" class="w-full rounded-lg border-gray-300 text-sm">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Harga Dasar</label>
                            <input name="base_price" type="number" step="0.01" min="0" placeholder="0" class="w-full rounded-lg border-gray-300 text-sm" required>
                        </div>
                    </div>
                    <button class="w-full rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Simpan Produk</button>
                </form>
            </div>
        </div>

        <div class="lg:col-span-8">
            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="border-b border-gray-100 px-5 py-4">
                    <h2 class="text-base font-semibold text-gray-900">Daftar Produk / Layanan</h2>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Nama</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Kategori</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Satuan</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">Harga Dasar</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @forelse($products as $product)
                                <tr>
                                    <td class="px-4 py-3 text-gray-800">
                                        <input form="product-update-{{ $product->id }}" name="name" value="{{ $product->name }}" class="w-full rounded-lg border-gray-300 text-sm" required>
                                    </td>
                                    <td class="px-4 py-3 text-gray-700">
                                        <input form="product-update-{{ $product->id }}" name="category" value="{{ $product->category }}" class="w-full rounded-lg border-gray-300 text-sm" required>
                                    </td>
                                    <td class="px-4 py-3 text-gray-700">
                                        <input form="product-update-{{ $product->id }}" name="unit" value="{{ $product->unit }}" class="w-full rounded-lg border-gray-300 text-sm">
                                    </td>
                                    <td class="px-4 py-3 text-right text-gray-700">
                                        <input form="product-update-{{ $product->id }}" name="base_price" type="number" step="0.01" value="{{ $product->base_price }}" class="w-32 rounded-lg border-gray-300 text-sm" required>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex justify-end gap-2">
                                            <form id="product-update-{{ $product->id }}" action="{{ route('printing.products.update', $product) }}" method="POST" class="inline">@csrf @method('PUT')
                                                <button class="rounded-lg border border-blue-200 px-3 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-50">Update</button>
                                            </form>
                                            <form action="{{ route('printing.products.destroy', $product) }}" method="POST" class="inline" onsubmit="return confirm('Hapus produk ini?')">@csrf @method('DELETE')
                                                <button class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-50">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-sm text-gray-500">Belum ada produk/layanan percetakan.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-gray-100 px-5 py-3">
                    {{ $products->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
