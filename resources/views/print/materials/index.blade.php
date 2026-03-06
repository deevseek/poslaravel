<x-app-layout title="Material Percetakan">
    <div class="space-y-5">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Material Management</h1>
            <p class="text-sm text-slate-500">Pantau stok bahan percetakan dan biaya produksi.</p>
        </div>

        <form action="{{ route('print.materials.store') }}" method="POST" class="grid grid-cols-1 gap-3 rounded-xl border border-slate-200 bg-white p-5 shadow-sm md:grid-cols-3">
            @csrf
            <input name="name" placeholder="Material Name" class="rounded-lg border-slate-300 text-sm" required>
            <input name="material_type" placeholder="Type" class="rounded-lg border-slate-300 text-sm" required>
            <input name="width_cm" type="number" step="0.01" placeholder="Width (cm)" class="rounded-lg border-slate-300 text-sm">
            <input name="stock_qty" type="number" step="0.01" placeholder="Stock" class="rounded-lg border-slate-300 text-sm" required>
            <select name="unit" class="rounded-lg border-slate-300 text-sm"><option>meter</option><option>lembar</option><option>roll</option></select>
            <input name="cost_per_unit" type="number" step="0.01" placeholder="Cost" class="rounded-lg border-slate-300 text-sm" required>
            <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 md:col-span-3">Simpan Material</button>
        </form>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 text-left text-xs uppercase tracking-wide text-slate-500">
                            <th class="py-2">Material Name</th>
                            <th class="py-2">Type</th>
                            <th class="py-2">Width</th>
                            <th class="py-2">Stock</th>
                            <th class="py-2">Unit</th>
                            <th class="py-2">Cost</th>
                            <th class="py-2">Indicator</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($materials as $item)
                            @php $isLow = (float) $item->stock_qty < 10; @endphp
                            <tr>
                                <td class="py-2 font-medium text-slate-800">{{ $item->name }}</td>
                                <td class="py-2">{{ $item->material_type }}</td>
                                <td class="py-2">{{ $item->width_cm ? number_format((float)$item->width_cm, 0) . ' cm' : '-' }}</td>
                                <td class="py-2">{{ number_format((float)$item->stock_qty, 2) }}</td>
                                <td class="py-2">{{ $item->unit }}</td>
                                <td class="py-2">Rp {{ number_format((float) $item->cost_per_unit, 0, ',', '.') }}</td>
                                <td class="py-2">
                                    @if($isLow)
                                        <span class="rounded-full bg-red-100 px-2 py-1 text-xs font-semibold text-red-700">LOW STOCK</span>
                                    @else
                                        <span class="rounded-full bg-emerald-100 px-2 py-1 text-xs font-semibold text-emerald-700">AMAN</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="py-4 text-center text-slate-500">Belum ada material.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $materials->links() }}</div>
        </div>
    </div>
</x-app-layout>
