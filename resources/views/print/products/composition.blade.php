<x-app-layout title="Product Composition">
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Product Composition (BOM)</h1>
            <p class="text-sm text-slate-500">Kelola komponen penyusun setiap produk percetakan.</p>
        </div>

        @if (session('success'))
            <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
        @endif

        @foreach($products as $product)
            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="mb-4 flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900">{{ $product->name }}</h2>
                        <p class="text-xs text-slate-500">{{ $product->category }}</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('print.products.components.store', $product) }}" class="mb-4 grid grid-cols-1 gap-3 md:grid-cols-6">
                    @csrf
                    <input name="component_name" placeholder="Nama komponen" class="rounded-lg border-slate-300 text-sm md:col-span-2" required>
                    <select name="component_type" class="rounded-lg border-slate-300 text-sm" required>
                        @foreach($componentTypes as $type)
                            <option value="{{ $type }}">{{ ucfirst($type) }}</option>
                        @endforeach
                    </select>
                    <select name="material_id" class="rounded-lg border-slate-300 text-sm">
                        <option value="">-- Material (opsional) --</option>
                        @foreach($materials as $material)
                            <option value="{{ $material->id }}">{{ $material->name }}</option>
                        @endforeach
                    </select>
                    <input name="quantity" type="number" min="0.0001" step="0.0001" value="1" class="rounded-lg border-slate-300 text-sm" required>
                    <input name="cost" type="number" min="0" step="0.01" placeholder="Biaya/unit" class="rounded-lg border-slate-300 text-sm">
                    <div class="md:col-span-6">
                        <button class="rounded-lg bg-blue-600 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-700">Tambah Komponen</button>
                    </div>
                </form>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="border-b border-slate-200 text-left text-xs uppercase tracking-wide text-slate-500">
                                <th class="py-2">Komponen</th>
                                <th class="py-2">Tipe</th>
                                <th class="py-2">Material</th>
                                <th class="py-2">Qty</th>
                                <th class="py-2">Cost</th>
                                <th class="py-2">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($product->components as $component)
                                <tr class="border-b border-slate-100">
                                    <td class="py-2">{{ $component->component_name }}</td>
                                    <td class="py-2">{{ ucfirst($component->component_type) }}</td>
                                    <td class="py-2">{{ $component->material?->name ?? '-' }}</td>
                                    <td class="py-2">{{ number_format((float) $component->quantity, 2) }}</td>
                                    <td class="py-2">Rp {{ number_format((float) $component->cost, 0, ',', '.') }}</td>
                                    <td class="py-2">
                                        <form method="POST" action="{{ route('print.products.components.destroy', $component) }}" onsubmit="return confirm('Hapus komponen ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="rounded-lg border border-red-200 px-2 py-1 text-xs font-semibold text-red-700 hover:bg-red-50">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-4 text-center text-slate-500">Belum ada komponen BOM.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endforeach
    </div>
</x-app-layout>
