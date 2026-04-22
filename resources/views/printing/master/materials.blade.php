<x-app-layout title="Master Bahan">
    <h1 class="mb-4 text-2xl font-semibold">Master Bahan Percetakan</h1>
    <div class="grid gap-4 lg:grid-cols-2">
        <div class="rounded-xl border bg-white p-4">
            <form action="{{ route('printing.materials.store') }}" method="POST" class="space-y-2">@csrf
                <input name="name" placeholder="Nama bahan" class="w-full rounded border-gray-300 text-sm" required>
                <input name="grammage" placeholder="Gramasi" class="w-full rounded border-gray-300 text-sm">
                <input name="material_type" placeholder="Jenis" class="w-full rounded border-gray-300 text-sm">
                <div class="grid grid-cols-2 gap-2"><input name="stock_qty" type="number" step="0.01" min="0" placeholder="Stok" class="rounded border-gray-300 text-sm"><input name="cost_per_unit" type="number" step="0.01" min="0" placeholder="Biaya/unit" class="rounded border-gray-300 text-sm"></div>
                <button class="rounded bg-blue-600 px-3 py-2 text-sm font-semibold text-white">Simpan</button>
            </form>
        </div>
        <div class="rounded-xl border bg-white p-4 space-y-3">
            @foreach($materials as $material)
                <form action="{{ route('printing.materials.update', $material) }}" method="POST" class="grid grid-cols-12 gap-2 border rounded-lg p-2 text-sm">@csrf @method('PUT')
                    <input name="name" value="{{ $material->name }}" class="col-span-4 rounded border-gray-300 text-sm" required>
                    <input name="grammage" value="{{ $material->grammage }}" class="col-span-2 rounded border-gray-300 text-sm">
                    <input name="material_type" value="{{ $material->material_type }}" class="col-span-2 rounded border-gray-300 text-sm">
                    <input name="stock_qty" value="{{ $material->stock_qty }}" class="col-span-2 rounded border-gray-300 text-sm">
                    <input name="cost_per_unit" value="{{ $material->cost_per_unit }}" class="col-span-1 rounded border-gray-300 text-sm">
                    <button class="col-span-1 text-blue-600">U</button>
                </form>
                <form action="{{ route('printing.materials.destroy', $material) }}" method="POST" class="-mt-2 text-right text-sm">@csrf @method('DELETE')<button class="text-red-600">Hapus</button></form>
            @endforeach
            <div>{{ $materials->links() }}</div>
        </div>
    </div>
</x-app-layout>
