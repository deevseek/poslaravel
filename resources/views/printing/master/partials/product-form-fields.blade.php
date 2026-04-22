@php
    $isEdit = $product !== null;
    $oldKey = fn (string $name, $fallback = null) => old($name, $isEdit ? data_get($product, $name, $fallback) : $fallback);
@endphp

<div class="grid gap-4 lg:grid-cols-12">
    <div class="space-y-4 lg:col-span-7">
        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-semibold text-gray-700">Kode</label>
                <input name="product_code" value="{{ $oldKey('product_code') }}" placeholder="ABTXB60" class="w-full rounded-lg border-gray-300 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-sm font-semibold text-gray-700">Nama Produk <span class="text-red-500">*</span></label>
                <input name="name" value="{{ $oldKey('name') }}" required placeholder="Nama produk/layanan" class="w-full rounded-lg border-gray-300 text-sm">
            </div>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-semibold text-gray-700">Ukuran Produk</label>
                <input name="product_size" value="{{ $oldKey('product_size') }}" placeholder="60 x 160 cm" class="w-full rounded-lg border-gray-300 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-sm font-semibold text-gray-700">Satuan <span class="text-red-500">*</span></label>
                <select name="unit" required class="w-full rounded-lg border-gray-300 text-sm">
                    @php($unitValue = $oldKey('unit', 'pcs'))
                    @foreach(['pcs' => 'pcs', 'meter' => 'meter', 'lembar' => 'lembar', 'set' => 'set'] as $value => $label)
                        <option value="{{ $value }}" @selected($unitValue === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-semibold text-gray-700">Nilai HPP</label>
                <input name="hpp_value" type="number" min="0" step="0.01" value="{{ $oldKey('hpp_value', 0) }}" class="w-full rounded-lg border-gray-300 text-sm" placeholder="0">
            </div>
            <div>
                <label class="mb-1 block text-sm font-semibold text-gray-700">Perhitungan Harga <span class="text-red-500">*</span></label>
                @php($calcMode = $oldKey('price_calculation_mode', 'qty'))
                <div class="mt-1 flex gap-5">
                    <label class="inline-flex items-center gap-2 text-sm"><input type="radio" name="price_calculation_mode" value="qty" @checked($calcMode === 'qty')> Qty</label>
                    <label class="inline-flex items-center gap-2 text-sm"><input type="radio" name="price_calculation_mode" value="pxl" @checked($calcMode === 'pxl')> P x L</label>
                </div>
            </div>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <div class="rounded-lg border border-gray-200 p-4">
                <p class="text-center text-sm font-semibold text-gray-700">== Harga Umum ==</p>
                <div class="mt-3 grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Min Qty</label>
                        <input name="general_min_qty" type="number" min="1" value="{{ $oldKey('general_min_qty', 1) }}" class="w-full rounded-lg border-gray-300 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Harga Satuan</label>
                        <input name="base_price" type="number" step="0.01" min="0" value="{{ $oldKey('base_price', 0) }}" required class="w-full rounded-lg border-gray-300 text-sm">
                    </div>
                </div>
            </div>

            <div class="rounded-lg border border-gray-200 p-4">
                <p class="text-center text-sm font-semibold text-gray-700">== Harga Reseller ==</p>
                <div class="mt-3 grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Min Qty</label>
                        <input name="reseller_min_qty" type="number" min="1" value="{{ $oldKey('reseller_min_qty', 1) }}" class="w-full rounded-lg border-gray-300 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Harga Satuan</label>
                        <input name="reseller_price" type="number" step="0.01" min="0" value="{{ $oldKey('reseller_price', 0) }}" class="w-full rounded-lg border-gray-300 text-sm">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="space-y-4 lg:col-span-5">
        <div>
            <label class="mb-1 block text-sm font-semibold text-gray-700">Kategori <span class="text-red-500">*</span></label>
            <input name="category" value="{{ $oldKey('category') }}" required placeholder="Digital Printing" class="w-full rounded-lg border-gray-300 text-sm">
        </div>

        <div>
            <p class="mb-1 text-sm font-semibold text-gray-700">Sistem Produksi</p>
            @php($productionSystem = $oldKey('production_system', 'ps'))
            <div class="flex flex-wrap gap-4">
                <label class="inline-flex items-center gap-2 text-sm"><input type="radio" name="production_system" value="ps" @checked($productionSystem === 'ps')> Produksi Sendiri (PS)</label>
                <label class="inline-flex items-center gap-2 text-sm"><input type="radio" name="production_system" value="pl" @checked($productionSystem === 'pl')> Produksi Luar (PL)</label>
            </div>
        </div>

        <div class="rounded-lg border border-dashed border-gray-300 bg-gray-50 p-4 text-sm text-gray-600">
            <p class="font-semibold text-gray-700">Hubungkan Stok</p>
            <p class="mt-1 italic">[!] Tidak ada stok bahan yang terhubung.</p>
            <button type="button" class="mt-3 w-full rounded border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700">⊕ Tambah Bahan</button>
        </div>

        <div>
            <label class="mb-1 block text-sm font-semibold text-gray-700">Deskripsi</label>
            <textarea name="description" rows="4" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Catatan tambahan produk/layanan...">{{ $oldKey('description') }}</textarea>
        </div>

        <label class="inline-flex items-center gap-2 text-sm font-medium text-gray-700">
            <input type="checkbox" name="is_active" value="1" @checked((bool) $oldKey('is_active', true))>
            Produk aktif
        </label>
    </div>
</div>

<div class="border-t border-gray-100 pt-4">
    <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">{{ $submitText }}</button>
</div>
