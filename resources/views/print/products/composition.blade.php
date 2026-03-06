<x-app-layout title="Product Composition">
    @php
        $selectedProductId = (int) request('product_id', old('product_id', $products->first()?->id));
        $selectedProduct = $products->firstWhere('id', $selectedProductId);
        $selectedType = old('component_type', $componentTypes[0] ?? 'printing');

        $isEditing = false;
        $editingComponent = null;

        if ($selectedProduct) {
            $editComponentId = (int) request('edit_component', old('edit_component'));
            $editingComponent = $selectedProduct->components->firstWhere('id', $editComponentId);
            $isEditing = (bool) $editingComponent;
        }

        $formatCost = static fn ($value): string => 'Rp ' . number_format((float) $value, 0, ',', '.');
    @endphp

    <div class="space-y-6">
        <div>
            <h1 class="flex items-center gap-2 text-2xl font-semibold text-slate-900">
                <i data-lucide="spline" class="h-6 w-6 text-blue-600"></i>
                Product Composition (BOM)
            </h1>
            <p class="text-sm text-slate-500">Pilih produk terlebih dahulu, lalu atur komposisi komponen agar operator lebih mudah bekerja.</p>
        </div>

        @if (session('success'))
            <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
        @endif

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
            <aside class="xl:col-span-4">
                <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="mb-4">
                        <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Daftar Produk Percetakan</h2>
                    </div>

                    <form method="GET" action="{{ route('print.products.composition') }}" class="mb-4">
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Search Produk</label>
                        <div class="relative">
                            <i data-lucide="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                            <input
                                type="search"
                                name="search"
                                value="{{ request('search') }}"
                                placeholder="Cari nama / kategori produk"
                                class="w-full rounded-xl border-slate-300 py-2 pl-9 pr-3 text-sm"
                            >
                        </div>
                    </form>

                    <div class="max-h-[65vh] space-y-2 overflow-y-auto pr-1">
                        @forelse ($products as $product)
                            @php $isSelected = $selectedProductId === $product->id; @endphp
                            <a
                                href="{{ route('print.products.composition', array_filter(['product_id' => $product->id, 'search' => request('search')])) }}"
                                class="block rounded-xl border px-3 py-3 transition {{ $isSelected ? 'border-blue-500 bg-blue-50 ring-1 ring-blue-200' : 'border-slate-200 hover:border-slate-300 hover:bg-slate-50' }}"
                            >
                                <p class="text-sm font-semibold {{ $isSelected ? 'text-blue-700' : 'text-slate-800' }}">{{ $product->name }}</p>
                                <p class="text-xs text-slate-500">Kategori: {{ $product->category }}</p>
                            </a>
                        @empty
                            <div class="rounded-xl border border-dashed border-slate-300 px-3 py-4 text-center text-sm text-slate-500">
                                Produk tidak ditemukan.
                            </div>
                        @endforelse
                    </div>
                </section>
            </aside>

            <main class="xl:col-span-8">
                <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    @if (! $selectedProduct)
                        <div class="rounded-xl border border-dashed border-slate-300 px-4 py-10 text-center text-sm text-slate-500">
                            Pilih produk pada panel kiri untuk mengatur komposisi BOM.
                        </div>
                    @else
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3">
                            <div>
                                <h2 class="text-lg font-semibold text-slate-900">Komposisi Produk: {{ $selectedProduct->name }}</h2>
                                <p class="text-xs text-slate-500">Kategori {{ $selectedProduct->category }}</p>
                            </div>
                            <span class="inline-flex items-center gap-1 rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">
                                <i data-lucide="boxes" class="h-3.5 w-3.5"></i>
                                {{ $selectedProduct->components->count() }} komponen
                            </span>
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                            <h3 class="mb-3 flex items-center gap-2 text-sm font-semibold text-slate-800">
                                <i data-lucide="plus-circle" class="h-4 w-4 text-blue-600"></i>
                                {{ $isEditing ? 'Edit Komponen' : 'Tambah Komponen' }}
                            </h3>

                            <form method="POST" action="{{ $isEditing ? route('print.products.components.update', $editingComponent) : route('print.products.components.store', $selectedProduct) }}" class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-3">
                                @csrf
                                @if($isEditing)
                                    @method('PUT')
                                    <input type="hidden" name="edit_component" value="{{ $editingComponent->id }}">
                                @endif
                                <input type="hidden" name="product_id" value="{{ $selectedProduct->id }}">
                                <input type="hidden" name="search" value="{{ request('search') }}">

                                <div class="xl:col-span-2">
                                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Nama Komponen</label>
                                    <input name="component_name" value="{{ old('component_name', $editingComponent?->component_name) }}" placeholder="Contoh: Cetak Banner" class="w-full rounded-xl border-slate-300 text-sm" required>
                                </div>

                                <div>
                                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Tipe Komponen</label>
                                    <select name="component_type" class="w-full rounded-xl border-slate-300 text-sm" required>
                                        @foreach($componentTypes as $type)
                                            @php
                                                $selectedCurrent = old('component_type', $editingComponent?->component_type ?? $selectedType) === $type;
                                            @endphp
                                            <option value="{{ $type }}" @selected($selectedCurrent)>{{ ucfirst($type) }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Material (opsional)</label>
                                    <select name="material_id" class="w-full rounded-xl border-slate-300 text-sm">
                                        <option value="">-- Pilih material --</option>
                                        @foreach($materials as $material)
                                            <option value="{{ $material->id }}" @selected((string) old('material_id', $editingComponent?->material_id) === (string) $material->id)>
                                                {{ $material->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Qty</label>
                                    <input name="quantity" type="number" min="0.0001" step="0.0001" value="{{ old('quantity', $editingComponent?->quantity ?? 1) }}" class="w-full rounded-xl border-slate-300 text-sm" required>
                                </div>

                                <div>
                                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Cost per unit</label>
                                    <input name="cost" type="number" min="0" step="0.01" value="{{ old('cost', $editingComponent?->cost) }}" placeholder="Contoh: 15000" class="w-full rounded-xl border-slate-300 text-sm">
                                </div>

                                <div class="md:col-span-2 xl:col-span-3 flex flex-wrap items-center gap-2">
                                    <button class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700">
                                        <i data-lucide="save" class="h-4 w-4"></i>
                                        {{ $isEditing ? 'Simpan Perubahan' : 'Tambah Komponen' }}
                                    </button>
                                    @if($isEditing)
                                        <a href="{{ route('print.products.composition', array_filter(['product_id' => $selectedProduct->id, 'search' => request('search')])) }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                                            Batal Edit
                                        </a>
                                    @endif
                                </div>
                            </form>
                        </div>

                        <div class="space-y-3">
                            <h3 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Struktur Komponen</h3>
                            @forelse($selectedProduct->components as $component)
                                <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                                    <div class="flex flex-wrap items-start justify-between gap-2">
                                        <div>
                                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Produk</p>
                                            <p class="font-semibold text-slate-900">{{ $selectedProduct->name }}</p>
                                            <p class="mt-2 text-sm text-slate-700">└ {{ $component->component_name }}</p>
                                        </div>
                                        <span class="rounded-full bg-slate-100 px-2 py-1 text-xs font-semibold text-slate-600">{{ ucfirst($component->component_type) }}</span>
                                    </div>

                                    <div class="mt-3 grid grid-cols-1 gap-2 text-xs text-slate-600 md:grid-cols-3">
                                        <p>Material: <span class="font-semibold text-slate-800">{{ $component->material?->name ?? '-' }}</span></p>
                                        <p>Qty: <span class="font-semibold text-slate-800">{{ number_format((float) $component->quantity, 2) }}</span></p>
                                        <p>Cost: <span class="font-semibold text-slate-800">{{ $formatCost($component->cost) }}</span></p>
                                    </div>

                                    <div class="mt-3 flex flex-wrap items-center gap-2">
                                        <a href="{{ route('print.products.composition', array_filter(['product_id' => $selectedProduct->id, 'edit_component' => $component->id, 'search' => request('search')])) }}" class="inline-flex items-center gap-1 rounded-lg border border-blue-200 px-3 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-50">
                                            <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                            Edit
                                        </a>
                                        <form method="POST" action="{{ route('print.products.components.destroy', $component) }}" onsubmit="return confirm('Hapus komponen ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="inline-flex items-center gap-1 rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-50">
                                                <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </article>
                            @empty
                                <div class="rounded-xl border border-dashed border-slate-300 px-4 py-8 text-center text-sm text-slate-500">
                                    Belum ada komponen BOM untuk produk ini.
                                </div>
                            @endforelse
                        </div>
                    @endif
                </section>
            </main>
        </div>
    </div>

    <script src="https://unpkg.com/lucide@latest"></script>
    <script>
        lucide.createIcons();
    </script>
</x-app-layout>
