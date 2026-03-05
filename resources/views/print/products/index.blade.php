<x-app-layout title="Master Produk Print">
    <div class="mb-4 flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
        <h1 class="text-2xl font-semibold">Print Product Master</h1>
        <a href="{{ asset('Template_Produk_Percetakan.csv') }}" download class="inline-flex items-center gap-1 rounded-lg border border-green-600 px-3 py-2 text-xs font-semibold text-green-600 hover:bg-green-50">
            Download Template Produk Percetakan (CSV)
        </a>
    </div>
    <form action="{{ route('print.products.store') }}" method="POST" class="mb-4 grid grid-cols-1 gap-3 rounded-lg bg-white p-4 shadow md:grid-cols-3">
        @csrf
        <input name="name" placeholder="Nama" class="rounded border-gray-300" required>
        <input name="category" placeholder="Kategori" class="rounded border-gray-300" required>
        <input name="material_type" placeholder="Tipe Material" class="rounded border-gray-300">
        <input name="ink_type" placeholder="Tipe Tinta" class="rounded border-gray-300">
        <input name="base_price" type="number" step="0.01" placeholder="Base Price" class="rounded border-gray-300" required>
        <input name="minimum_order" type="number" min="1" value="1" class="rounded border-gray-300" required>
        <button class="rounded bg-blue-600 px-4 py-2 text-white">Simpan</button>
    </form>
    <div class="rounded-lg bg-white p-4 shadow">
        <table class="min-w-full text-sm">
            <tr><th class="text-left">Nama</th><th>Kategori</th><th>Base Price</th><th>Status</th></tr>
            @foreach($products as $item)
                <tr><td>{{ $item->name }}</td><td>{{ $item->category }}</td><td>{{ $item->base_price }}</td><td>{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</td></tr>
            @endforeach
        </table>
        <div class="mt-3">{{ $products->links() }}</div>
    </div>
</x-app-layout>
