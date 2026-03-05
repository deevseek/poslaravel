<x-app-layout title="Material Percetakan">
    <h1 class="mb-4 text-2xl font-semibold">Bahan & Material Percetakan</h1>

    @if (session('csv_success'))
        <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('csv_success') }}
        </div>
    @endif

    @if (session('csv_errors'))
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-inside list-disc space-y-1">
                @foreach (session('csv_errors') as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="mb-4 rounded-lg bg-white p-4 shadow">
        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('print.materials.template', ['format' => 'csv']) }}" class="inline-flex items-center gap-1 rounded-lg border border-green-600 px-3 py-2 text-xs font-semibold text-green-600 hover:bg-green-50">
                Download Template CSV
            </a>
            <a href="{{ route('print.materials.template', ['format' => 'xlsx']) }}" class="inline-flex items-center gap-1 rounded-lg border border-green-600 px-3 py-2 text-xs font-semibold text-green-600 hover:bg-green-50">
                Download Template XLSX
            </a>
        </div>

        <form action="{{ route('print.materials.import') }}" method="POST" enctype="multipart/form-data" class="mt-3 flex flex-wrap items-center gap-3">
            @csrf
            <input type="file" name="csv" accept=".csv,.xlsx,.xls,text/csv" required class="w-full max-w-xs rounded-lg border border-gray-300 text-sm text-gray-700 file:mr-3 file:rounded-lg file:border-0 file:bg-gray-100 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-gray-700 hover:file:bg-gray-200" />
            <button type="submit" class="rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700">Import CSV/XLSX</button>
        </form>
    </div>

    <form action="{{ route('print.materials.store') }}" method="POST" class="mb-4 grid grid-cols-1 gap-3 rounded-lg bg-white p-4 shadow md:grid-cols-3">
        @csrf
        <input name="name" placeholder="Nama" class="rounded border-gray-300" required>
        <input name="material_type" placeholder="Jenis Material" class="rounded border-gray-300" required>
        <input name="width_cm" type="number" step="0.01" placeholder="Lebar (cm)" class="rounded border-gray-300">
        <input name="length_cm" type="number" step="0.01" placeholder="Panjang (cm)" class="rounded border-gray-300">
        <input name="stock_qty" type="number" step="0.01" placeholder="Stok" class="rounded border-gray-300" required>
        <select name="unit" class="rounded border-gray-300"><option>meter</option><option>lembar</option><option>roll</option></select>
        <input name="cost_per_unit" type="number" step="0.01" placeholder="Biaya per unit" class="rounded border-gray-300" required>
        <select name="supplier_id" class="rounded border-gray-300"><option value="">Supplier</option>@foreach($suppliers as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select>
        <select name="inventory_product_id" class="rounded border-gray-300"><option value="">Link Inventory Product</option>@foreach($inventoryProducts as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select>
        <button class="rounded bg-blue-600 px-4 py-2 text-white">Simpan</button>
    </form>
    <div class="rounded-lg bg-white p-4 shadow">
        <table class="min-w-full text-sm">
            <tr><th class="text-left">Nama</th><th>Tipe</th><th>Stok</th><th>Unit</th><th>Supplier</th></tr>
            @foreach($materials as $item)
                <tr><td>{{ $item->name }}</td><td>{{ $item->material_type }}</td><td>{{ $item->stock_qty }}</td><td>{{ $item->unit }}</td><td>{{ $item->supplier?->name ?? '-' }}</td></tr>
            @endforeach
        </table>
        <div class="mt-3">{{ $materials->links() }}</div>
    </div>
</x-app-layout>
