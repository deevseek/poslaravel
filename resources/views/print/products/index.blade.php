<x-app-layout title="Produk Percetakan">
    <div class="space-y-6">
        <div class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
            <div>
                <h1 class="flex items-center gap-2 text-2xl font-semibold text-slate-900">
                    <i data-lucide="package" class="h-6 w-6 text-blue-600"></i>
                    Produk Percetakan
                </h1>
                <p class="text-sm text-slate-500">Kelola produk percetakan agar input operator lebih cepat dan jelas.</p>
                <a href="{{ route('print.products.composition') }}" class="mt-2 inline-flex items-center gap-2 rounded-lg border border-blue-200 px-3 py-1 text-xs font-semibold text-blue-700 hover:bg-blue-50">
                    <i data-lucide="spline" class="h-4 w-4"></i>
                    Buka Product Composition
                </a>
            </div>
            <a href="{{ asset('Template_Produk_Percetakan.csv') }}" download class="inline-flex items-center gap-2 rounded-xl border border-emerald-600 px-4 py-2 text-xs font-semibold text-emerald-600 hover:bg-emerald-50">
                <i data-lucide="download" class="h-4 w-4"></i>
                Download Template CSV
            </a>
        </div>

        @if (session('success'))
            <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>
        @endif

        @if (session('csv_success'))
            <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('csv_success') }}</div>
        @endif

        @if (session('csv_errors'))
            <div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">
                <p class="font-semibold">Beberapa baris gagal diimpor:</p>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    @foreach (session('csv_errors') as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-4 flex items-center gap-2 text-lg font-semibold text-slate-900">
                <i data-lucide="plus-circle" class="h-5 w-5 text-blue-600"></i>
                SECTION 1 · Tambah Produk Percetakan
            </h2>

            <form action="{{ route('print.products.store') }}" method="POST" class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                @csrf

                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Nama Produk</label>
                    <input name="name" placeholder="Contoh: Spanduk Outdoor" class="w-full rounded-xl border-slate-300 text-sm" required>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Kategori Produk</label>
                    <input name="category" placeholder="Contoh: Spanduk" class="w-full rounded-xl border-slate-300 text-sm" required>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Material</label>
                    <input name="material_type" placeholder="Contoh: flexi china" class="w-full rounded-xl border-slate-300 text-sm">
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Jenis Tinta</label>
                    <input name="ink_type" placeholder="Contoh: eco solvent" class="w-full rounded-xl border-slate-300 text-sm">
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Harga per m2</label>
                    <input name="base_price" type="number" step="0.01" placeholder="Contoh: 45000" class="w-full rounded-xl border-slate-300 text-sm" required>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Minimum Order</label>
                    <input name="minimum_order" type="number" min="1" value="1" class="w-full rounded-xl border-slate-300 text-sm" required>
                </div>

                <div class="md:col-span-2 xl:col-span-3">
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Deskripsi Produk</label>
                    <textarea name="description" rows="2" placeholder="Spanduk outdoor flexi china untuk printing eco solvent." class="w-full rounded-xl border-slate-300 text-sm"></textarea>
                </div>


                <div class="md:col-span-2 xl:col-span-3">
                    <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-slate-500">Komponen Awal (BOM)</label>
                    <div class="space-y-2">
                        @for($i = 0; $i < 3; $i++)
                            <div class="grid grid-cols-1 gap-2 md:grid-cols-5">
                                <input name="components[{{ $i }}][component_name]" placeholder="Nama komponen" class="rounded-lg border-slate-300 text-xs md:col-span-2">
                                <select name="components[{{ $i }}][component_type]" class="rounded-lg border-slate-300 text-xs">
                                    <option value="">Tipe</option>
                                    <option value="printing">Printing</option>
                                    <option value="material">Material</option>
                                    <option value="finishing">Finishing</option>
                                    <option value="inventory">Inventory</option>
                                </select>
                                <select name="components[{{ $i }}][material_id]" class="rounded-lg border-slate-300 text-xs">
                                    <option value="">Material Master</option>
                                    @foreach(($materials ?? collect()) as $material)
                                        <option value="{{ $material->id }}">{{ $material->name }}</option>
                                    @endforeach
                                </select>
                                <div class="grid grid-cols-2 gap-2">
                                    <input name="components[{{ $i }}][quantity]" type="number" step="0.0001" min="0" placeholder="Qty" class="rounded-lg border-slate-300 text-xs">
                                    <input name="components[{{ $i }}][cost]" type="number" step="0.01" min="0" placeholder="Cost" class="rounded-lg border-slate-300 text-xs">
                                </div>
                            </div>
                        @endfor
                    </div>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Status</label>
                    <select name="is_active" class="w-full rounded-xl border-slate-300 text-sm">
                        <option value="1">Aktif</option>
                        <option value="0">Nonaktif</option>
                    </select>
                </div>

                <div class="flex items-end">
                    <button class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                        <i data-lucide="save" class="h-4 w-4"></i>
                        Simpan Produk
                    </button>
                </div>
            </form>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="mb-4 flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                <h2 class="flex items-center gap-2 text-lg font-semibold text-slate-900">
                    <i data-lucide="table" class="h-5 w-5 text-blue-600"></i>
                    SECTION 2 · Daftar Produk Percetakan
                </h2>

                <form method="GET" action="{{ route('print.products.index') }}" class="grid grid-cols-1 gap-2 md:grid-cols-3">
                    <div class="md:col-span-2">
                        <input type="text" name="search" value="{{ $search }}" placeholder="Search produk..." class="w-full rounded-xl border-slate-300 text-sm">
                    </div>
                    <div>
                        <select name="category" class="w-full rounded-xl border-slate-300 text-sm">
                            <option value="">Semua Kategori</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat }}" @selected($category === $cat)>{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-3 flex gap-2">
                        <button class="inline-flex items-center gap-2 rounded-xl border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                            <i data-lucide="search" class="h-4 w-4"></i>
                            Terapkan Filter
                        </button>
                        <a href="{{ route('print.products.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Reset</a>
                    </div>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 text-left text-xs uppercase tracking-wide text-slate-500">
                            <th class="py-2">Produk</th>
                            <th class="py-2">Kategori</th>
                            <th class="py-2">Material</th>
                            <th class="py-2">Tinta</th>
                            <th class="py-2">Harga</th>
                            <th class="py-2">Status</th>
                            <th class="py-2">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($products as $item)
                            <tr>
                                <td class="py-3">
                                    <p class="font-medium text-slate-800">{{ $item->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $item->ui_description }}</p>
                                </td>
                                <td class="py-3">{{ $item->category }}</td>
                                <td class="py-3">{{ $item->material_type ?: '-' }}</td>
                                <td class="py-3">{{ $item->ink_type ?: '-' }}</td>
                                <td class="py-3">Rp {{ number_format((float) $item->base_price, 0, ',', '.') }}</td>
                                <td class="py-3">
                                    @if($item->is_active)
                                        <span class="rounded-full bg-emerald-100 px-2 py-1 text-xs font-semibold text-emerald-700">Aktif</span>
                                    @else
                                        <span class="rounded-full bg-slate-100 px-2 py-1 text-xs font-semibold text-slate-600">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="py-3">
                                    <div class="flex items-center gap-2">
                                        <button type="button" class="inline-flex items-center gap-1 rounded-lg border border-blue-200 px-2 py-1 text-xs font-semibold text-blue-700 hover:bg-blue-50" onclick="toggleEditForm({{ $item->id }})">
                                            <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                            Edit
                                        </button>
                                        <form action="{{ route('print.products.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus produk ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="inline-flex items-center gap-1 rounded-lg border border-red-200 px-2 py-1 text-xs font-semibold text-red-700 hover:bg-red-50">
                                                <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <tr id="edit-row-{{ $item->id }}" class="hidden bg-slate-50">
                                <td colspan="7" class="p-3">
                                    <form action="{{ route('print.products.update', $item) }}" method="POST" class="grid grid-cols-1 gap-2 md:grid-cols-4">
                                        @csrf
                                        @method('PUT')
                                        <input name="name" value="{{ $item->name }}" class="rounded-lg border-slate-300 text-xs" required>
                                        <input name="category" value="{{ $item->category }}" class="rounded-lg border-slate-300 text-xs" required>
                                        <input name="material_type" value="{{ $item->material_type }}" placeholder="Material" class="rounded-lg border-slate-300 text-xs">
                                        <input name="ink_type" value="{{ $item->ink_type }}" placeholder="Tinta" class="rounded-lg border-slate-300 text-xs">
                                        <input name="base_price" type="number" step="0.01" value="{{ (float) $item->base_price }}" class="rounded-lg border-slate-300 text-xs" required>
                                        <input name="minimum_order" type="number" min="1" value="{{ $item->minimum_order }}" class="rounded-lg border-slate-300 text-xs" required>
                                        <select name="is_active" class="rounded-lg border-slate-300 text-xs">
                                            <option value="1" @selected($item->is_active)>Aktif</option>
                                            <option value="0" @selected(!$item->is_active)>Nonaktif</option>
                                        </select>
                                        <button class="rounded-lg bg-blue-600 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-700">Update</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-5 text-center text-slate-500">Belum ada produk percetakan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $products->links() }}</div>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-slate-900">Upload CSV/XLSX Produk Percetakan</h2>
            <p class="mt-1 text-xs text-slate-500">
                Diletakkan di bagian bawah agar tidak mengganggu form utama.
                Format kolom: <span class="font-semibold">name</span>, <span class="font-semibold">category</span>,
                <span class="font-semibold">material_type</span>, <span class="font-semibold">ink_type</span>,
                <span class="font-semibold">base_price</span>, <span class="font-semibold">minimum_order</span>,
                <span class="font-semibold">is_active</span>.
            </p>
            <form action="{{ route('print.products.import') }}" method="POST" enctype="multipart/form-data" class="mt-3 flex flex-wrap items-center gap-3">
                @csrf
                <input type="file" name="csv" accept=".csv,.xlsx,.xls,text/csv" required class="w-full max-w-xs rounded-xl border border-slate-300 text-sm text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-slate-700 hover:file:bg-slate-200" />
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700">
                    <i data-lucide="upload" class="h-4 w-4"></i>
                    Upload File
                </button>
            </form>
        </section>
    </div>
</x-app-layout>

<script src="https://unpkg.com/lucide@latest"></script>
<script>
    lucide.createIcons();

    function toggleEditForm(id) {
        document.getElementById(`edit-row-${id}`)?.classList.toggle('hidden');
    }
</script>
