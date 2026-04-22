<x-app-layout title="Master Produk / Layanan">
    <h1 class="mb-4 text-2xl font-semibold">Master Produk / Layanan Percetakan</h1>
    <div class="grid gap-4 lg:grid-cols-2">
        <div class="rounded-xl border bg-white p-4">
            <h3 class="font-semibold">Tambah Produk</h3>
            <form action="{{ route('printing.products.store') }}" method="POST" class="mt-3 space-y-2">@csrf
                <input name="name" placeholder="Nama" class="w-full rounded border-gray-300 text-sm" required>
                <input name="category" placeholder="Kategori" class="w-full rounded border-gray-300 text-sm" required>
                <div class="grid grid-cols-2 gap-2"><input name="unit" placeholder="Satuan" class="rounded border-gray-300 text-sm"><input name="base_price" type="number" step="0.01" min="0" placeholder="Harga dasar" class="rounded border-gray-300 text-sm" required></div>
                <button class="rounded bg-blue-600 px-3 py-2 text-sm font-semibold text-white">Simpan</button>
            </form>
        </div>
        <div class="rounded-xl border bg-white p-4 space-y-3">
            @foreach($products as $product)
                <div class="border rounded-lg p-2">
                    <form action="{{ route('printing.products.update', $product) }}" method="POST" class="grid grid-cols-12 gap-2 items-center text-sm">@csrf @method('PUT')
                        <input name="name" value="{{ $product->name }}" class="col-span-4 rounded border-gray-300 text-sm" required>
                        <input name="category" value="{{ $product->category }}" class="col-span-3 rounded border-gray-300 text-sm" required>
                        <input name="base_price" value="{{ $product->base_price }}" type="number" step="0.01" class="col-span-2 rounded border-gray-300 text-sm" required>
                        <input name="unit" value="{{ $product->unit }}" class="col-span-2 rounded border-gray-300 text-sm">
                        <button class="col-span-1 text-blue-600">Update</button>
                    </form>
                    <form action="{{ route('printing.products.destroy', $product) }}" method="POST" class="mt-1 text-right text-sm">@csrf @method('DELETE')<button class="text-red-600">Hapus</button></form>
                </div>
            @endforeach
            <div>{{ $products->links() }}</div>
        </div>
    </div>
</x-app-layout>
