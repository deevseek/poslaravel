<x-app-layout title="Material Percetakan">
    <div class="space-y-6">
        <div>
            <h1 class="flex items-center gap-2 text-2xl font-semibold text-slate-900">
                <i data-lucide="package-search" class="h-6 w-6 text-blue-600"></i>
                Material Management
            </h1>
            <p class="text-sm text-slate-500">Kelola material percetakan agar lebih cepat dipahami dan mudah dipakai operator.</p>
        </div>

        @if (session('success'))
            <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">
                <p class="font-semibold">Data belum valid:</p>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-4 flex items-center gap-2 text-lg font-semibold text-slate-900">
                <i data-lucide="plus-circle" class="h-5 w-5 text-blue-600"></i>
                SECTION 1 · Tambah Material
            </h2>

            <form action="{{ route('print.materials.store') }}" method="POST" class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                @csrf

                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Nama Material</label>
                    <input name="name" value="{{ old('name') }}" placeholder="Contoh: Flexi China" class="w-full rounded-xl border-slate-300 text-sm" required>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Jenis Material</label>
                    <input name="material_type" value="{{ old('material_type') }}" placeholder="Contoh: Banner Outdoor" class="w-full rounded-xl border-slate-300 text-sm" required>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Lebar Roll (cm)</label>
                    <input name="width_cm" type="number" step="0.01" value="{{ old('width_cm') }}" placeholder="Contoh: 280" class="w-full rounded-xl border-slate-300 text-sm">
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Panjang Roll (meter)</label>
                    <input name="length_meter" type="number" step="0.01" value="{{ old('length_meter') }}" placeholder="Contoh: 50" class="w-full rounded-xl border-slate-300 text-sm">
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Stok Roll</label>
                    <input name="stock_qty" type="number" step="0.01" value="{{ old('stock_qty') }}" placeholder="Contoh: 12" class="w-full rounded-xl border-slate-300 text-sm" required>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Harga per Roll</label>
                    <input name="cost_per_unit" type="number" step="0.01" value="{{ old('cost_per_unit') }}" placeholder="Contoh: 1250000" class="w-full rounded-xl border-slate-300 text-sm" required>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Minimum Stock</label>
                    <input name="minimum_stock" type="number" step="0.01" value="{{ old('minimum_stock', 10) }}" placeholder="Contoh: 5" class="w-full rounded-xl border-slate-300 text-sm">
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Supplier</label>
                    <select name="supplier_id" class="w-full rounded-xl border-slate-300 text-sm">
                        <option value="">Pilih supplier</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" @selected((string) old('supplier_id') === (string) $supplier->id)>{{ $supplier->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Satuan Stok</label>
                    <select name="unit" class="w-full rounded-xl border-slate-300 text-sm">
                        <option value="roll" @selected(old('unit', 'roll') === 'roll')>roll</option>
                        <option value="meter" @selected(old('unit') === 'meter')>meter</option>
                        <option value="lembar" @selected(old('unit') === 'lembar')>lembar</option>
                    </select>
                </div>

                <div class="md:col-span-2 xl:col-span-3">
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Deskripsi Material</label>
                    <textarea name="description" rows="2" placeholder="Flexi China untuk printing banner outdoor." class="w-full rounded-xl border-slate-300 text-sm">{{ old('description') }}</textarea>
                </div>

                <div class="flex items-end">
                    <button class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                        <i data-lucide="save" class="h-4 w-4"></i>
                        Simpan Material
                    </button>
                </div>
            </form>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="mb-4 flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                <h2 class="flex items-center gap-2 text-lg font-semibold text-slate-900">
                    <i data-lucide="table" class="h-5 w-5 text-blue-600"></i>
                    SECTION 2 · Daftar Material
                </h2>

                <form method="GET" action="{{ route('print.materials.index') }}" class="grid grid-cols-1 gap-2 md:grid-cols-3">
                    <div class="relative md:col-span-2">
                        <i data-lucide="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        <input
                            type="search"
                            name="search"
                            value="{{ $search ?? '' }}"
                            placeholder="Search material"
                            class="w-full rounded-xl border-slate-300 pl-10 text-sm"
                        >
                    </div>

                    <div class="flex gap-2">
                        <select name="material_type" class="w-full rounded-xl border-slate-300 text-sm">
                            <option value="">Semua jenis material</option>
                            @foreach ($materialTypes as $type)
                                <option value="{{ $type }}" @selected(($materialType ?? '') === $type)>{{ $type }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="rounded-xl border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100">Filter</button>
                    </div>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 text-left text-xs uppercase tracking-wide text-slate-500">
                            <th class="py-2 pr-3">Material</th>
                            <th class="py-2 pr-3">Jenis</th>
                            <th class="py-2 pr-3">Lebar Roll</th>
                            <th class="py-2 pr-3">Stok</th>
                            <th class="py-2 pr-3">Harga</th>
                            <th class="py-2 pr-3">Status</th>
                            <th class="py-2">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($materials as $item)
                            <tr class="align-top">
                                <td class="py-3 pr-3">
                                    <p class="font-semibold text-slate-800">{{ $item->name }}</p>
                                    @if($item->ui_description)
                                        <p class="mt-1 text-xs text-slate-500">{{ $item->ui_description }}</p>
                                    @endif
                                    <p class="mt-1 text-xs text-slate-400">
                                        Supplier: {{ $item->supplier?->name ?? '-' }} · Panjang: {{ $item->ui_length_meter ? number_format((float) $item->ui_length_meter, 2) . ' meter' : '-' }}
                                    </p>
                                </td>
                                <td class="py-3 pr-3">{{ $item->material_type }}</td>
                                <td class="py-3 pr-3">{{ $item->width_cm ? number_format((float) $item->width_cm, 2) . ' cm' : '-' }}</td>
                                <td class="py-3 pr-3">{{ number_format((float) $item->stock_qty, 2) }} {{ $item->unit }}</td>
                                <td class="py-3 pr-3">Rp {{ number_format((float) $item->cost_per_unit, 0, ',', '.') }}</td>
                                <td class="py-3 pr-3">
                                    @if($item->ui_is_low_stock)
                                        <span class="rounded-full bg-red-100 px-2 py-1 text-xs font-semibold text-red-700">LOW STOCK</span>
                                    @else
                                        <span class="rounded-full bg-emerald-100 px-2 py-1 text-xs font-semibold text-emerald-700">AMAN</span>
                                    @endif
                                    <p class="mt-1 text-[11px] text-slate-400">Min: {{ number_format((float) $item->ui_minimum_stock, 2) }}</p>
                                </td>
                                <td class="py-3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <button type="button" class="inline-flex items-center gap-1 rounded-lg border border-blue-200 px-2 py-1 text-xs font-semibold text-blue-700 hover:bg-blue-50" onclick="toggleEditForm({{ $item->id }})">
                                            <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                            Edit
                                        </button>

                                        <form action="{{ route('print.materials.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus material ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="inline-flex items-center gap-1 rounded-lg border border-red-200 px-2 py-1 text-xs font-semibold text-red-700 hover:bg-red-50">
                                                <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                                                Delete
                                            </button>
                                        </form>

                                        <button type="button" class="inline-flex items-center gap-1 rounded-lg border border-emerald-200 px-2 py-1 text-xs font-semibold text-emerald-700 hover:bg-emerald-50" onclick="toggleStockForm({{ $item->id }})">
                                            <i data-lucide="plus" class="h-3.5 w-3.5"></i>
                                            Tambah Stok
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <tr id="edit-row-{{ $item->id }}" class="hidden bg-slate-50">
                                <td colspan="7" class="p-3">
                                    <form action="{{ route('print.materials.update', $item) }}" method="POST" class="grid grid-cols-1 gap-2 md:grid-cols-3">
                                        @csrf
                                        @method('PUT')
                                        <input name="name" value="{{ $item->name }}" placeholder="Nama Material" class="rounded-lg border-slate-300 text-xs" required>
                                        <input name="material_type" value="{{ $item->material_type }}" placeholder="Jenis" class="rounded-lg border-slate-300 text-xs" required>
                                        <input name="width_cm" type="number" step="0.01" value="{{ (float) $item->width_cm }}" placeholder="Lebar (cm)" class="rounded-lg border-slate-300 text-xs">
                                        <input name="length_meter" type="number" step="0.01" value="{{ $item->ui_length_meter ? (float) $item->ui_length_meter : '' }}" placeholder="Panjang (meter)" class="rounded-lg border-slate-300 text-xs">
                                        <input name="stock_qty" type="number" step="0.01" value="{{ (float) $item->stock_qty }}" placeholder="Stok" class="rounded-lg border-slate-300 text-xs" required>
                                        <input name="cost_per_unit" type="number" step="0.01" value="{{ (float) $item->cost_per_unit }}" placeholder="Harga" class="rounded-lg border-slate-300 text-xs" required>
                                        <input name="minimum_stock" type="number" step="0.01" value="{{ (float) $item->ui_minimum_stock }}" placeholder="Minimum stock" class="rounded-lg border-slate-300 text-xs">
                                        <select name="supplier_id" class="rounded-lg border-slate-300 text-xs">
                                            <option value="">Supplier</option>
                                            @foreach ($suppliers as $supplier)
                                                <option value="{{ $supplier->id }}" @selected((string) $item->supplier_id === (string) $supplier->id)>{{ $supplier->name }}</option>
                                            @endforeach
                                        </select>
                                        <select name="unit" class="rounded-lg border-slate-300 text-xs">
                                            <option value="roll" @selected($item->unit === 'roll')>roll</option>
                                            <option value="meter" @selected($item->unit === 'meter')>meter</option>
                                            <option value="lembar" @selected($item->unit === 'lembar')>lembar</option>
                                        </select>
                                        <textarea name="description" rows="2" class="rounded-lg border-slate-300 text-xs md:col-span-2" placeholder="Deskripsi material">{{ $item->ui_description }}</textarea>
                                        <button class="rounded-lg bg-blue-600 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-700">Update</button>
                                    </form>
                                </td>
                            </tr>

                            <tr id="stock-row-{{ $item->id }}" class="hidden bg-emerald-50/40">
                                <td colspan="7" class="p-3">
                                    <form action="{{ route('print.materials.stock.add', $item) }}" method="POST" class="flex flex-wrap items-center gap-2">
                                        @csrf
                                        <input name="stock_addition" type="number" step="0.01" min="0.01" placeholder="Jumlah stok tambahan" class="rounded-lg border-slate-300 text-xs" required>
                                        <button class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-3 py-2 text-xs font-semibold text-white hover:bg-emerald-700">
                                            <i data-lucide="plus" class="h-3.5 w-3.5"></i>
                                            Simpan Tambahan
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-5 text-center text-slate-500">Belum ada material percetakan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">{{ $materials->links() }}</div>
        </section>
    </div>
</x-app-layout>

<script src="https://unpkg.com/lucide@latest"></script>
<script>
    lucide.createIcons();

    function toggleEditForm(id) {
        document.getElementById(`edit-row-${id}`)?.classList.toggle('hidden');
    }

    function toggleStockForm(id) {
        document.getElementById(`stock-row-${id}`)?.classList.toggle('hidden');
    }
</script>
