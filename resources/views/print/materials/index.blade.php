<x-app-layout title="Material Print">
    <h1 class="mb-4 text-2xl font-semibold">Material / Bahan Print</h1>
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
