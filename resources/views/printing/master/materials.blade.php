<x-app-layout title="Master Bahan Percetakan">
    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-gray-900">Master Bahan Percetakan</h1>
        <p class="text-sm text-gray-600">Atur data bahan untuk kebutuhan estimasi dan produksi.</p>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('success') }}</div>
    @endif

    <div class="grid gap-6 lg:grid-cols-12">
        <div class="lg:col-span-4">
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <h2 class="text-base font-semibold text-gray-900">Tambah Bahan</h2>
                <form action="{{ route('printing.materials.store') }}" method="POST" class="mt-4 space-y-3">
                    @csrf
                    <input name="name" placeholder="Nama bahan" class="w-full rounded-lg border-gray-300 text-sm" required>
                    <div class="grid grid-cols-2 gap-3">
                        <input name="grammage" placeholder="Gramasi" class="w-full rounded-lg border-gray-300 text-sm">
                        <input name="material_type" placeholder="Jenis bahan" class="w-full rounded-lg border-gray-300 text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <input name="stock_qty" type="number" step="0.01" min="0" placeholder="Stok" class="w-full rounded-lg border-gray-300 text-sm">
                        <input name="cost_per_unit" type="number" step="0.01" min="0" placeholder="Biaya/unit" class="w-full rounded-lg border-gray-300 text-sm">
                    </div>
                    <button class="w-full rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Simpan Bahan</button>
                </form>
            </div>
        </div>

        <div class="lg:col-span-8">
            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Bahan</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Spesifikasi</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">Stok</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">Biaya/Unit</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @forelse($materials as $material)
                                <tr>
                                    <td class="px-4 py-3"><input form="material-update-{{ $material->id }}" name="name" value="{{ $material->name }}" class="w-full rounded-lg border-gray-300 text-sm" required></td>
                                    <td class="px-4 py-3">
                                        <div class="grid gap-2 sm:grid-cols-2">
                                            <input form="material-update-{{ $material->id }}" name="grammage" value="{{ $material->grammage }}" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Gramasi">
                                            <input form="material-update-{{ $material->id }}" name="material_type" value="{{ $material->material_type }}" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Jenis">
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-right"><input form="material-update-{{ $material->id }}" name="stock_qty" value="{{ $material->stock_qty }}" class="w-24 rounded-lg border-gray-300 text-sm"></td>
                                    <td class="px-4 py-3 text-right"><input form="material-update-{{ $material->id }}" name="cost_per_unit" value="{{ $material->cost_per_unit }}" class="w-28 rounded-lg border-gray-300 text-sm"></td>
                                    <td class="px-4 py-3">
                                        <div class="flex justify-end gap-2">
                                            <form id="material-update-{{ $material->id }}" action="{{ route('printing.materials.update', $material) }}" method="POST">@csrf @method('PUT')
                                                <button class="rounded-lg border border-blue-200 px-3 py-1.5 text-xs font-semibold text-blue-700">Update</button>
                                            </form>
                                            <form action="{{ route('printing.materials.destroy', $material) }}" method="POST" onsubmit="return confirm('Hapus bahan ini?')">@csrf @method('DELETE')
                                                <button class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-700">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-4 py-8 text-center text-sm text-gray-500">Belum ada data bahan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-gray-100 px-5 py-3">{{ $materials->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
