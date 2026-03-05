<x-app-layout title="Master Produk Print">
    <div class="mb-4 flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
        <h1 class="text-2xl font-semibold">Print Product Master</h1>
        <a href="{{ asset('Template_Produk_Percetakan.csv') }}" download class="inline-flex items-center gap-1 rounded-lg border border-green-600 px-3 py-2 text-xs font-semibold text-green-600 hover:bg-green-50">
            Download Template Produk Percetakan (CSV)
        </a>
    </div>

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

    <div class="mb-4 rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
        <h2 class="text-sm font-semibold text-gray-900">Upload CSV/XLSX Produk Percetakan</h2>
        <p class="mt-1 text-xs text-gray-500">
            Format kolom: <span class="font-semibold">name</span>, <span class="font-semibold">category</span>,
            <span class="font-semibold">material_type</span>, <span class="font-semibold">ink_type</span>,
            <span class="font-semibold">base_price</span>, <span class="font-semibold">minimum_order</span>,
            <span class="font-semibold">is_active</span>.
        </p>
        <form action="{{ route('print.products.import') }}" method="POST" enctype="multipart/form-data" class="mt-3 flex flex-wrap items-center gap-3">
            @csrf
            <input type="file" name="csv" accept=".csv,.xlsx,.xls,text/csv" required class="w-full max-w-xs rounded-lg border border-gray-300 text-sm text-gray-700 file:mr-3 file:rounded-lg file:border-0 file:bg-gray-100 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-gray-700 hover:file:bg-gray-200" />
            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700">Upload File</button>
        </form>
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
