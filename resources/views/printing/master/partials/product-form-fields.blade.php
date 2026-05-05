@php
    $isEdit = $product !== null;
    $oldKey = fn (string $name, $fallback = null) => old($name, $isEdit ? data_get($product, $name, $fallback) : $fallback);
    $calcMode = $oldKey('price_calculation_mode', 'qty');
    $selectedUnit = $oldKey('unit', 'pcs');
    $minimumOrder = $oldKey('minimum_order', 0);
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
                <div class="mt-1 flex gap-5" data-calc-mode-group>
                    <label class="inline-flex items-center gap-2 text-sm"><input type="radio" name="price_calculation_mode" value="qty" @checked($calcMode === 'qty')> Qty</label>
                    <label class="inline-flex items-center gap-2 text-sm"><input type="radio" name="price_calculation_mode" value="pxl" @checked($calcMode === 'pxl')> P x L</label>
                </div>
            </div>
        </div>

        <div class="{{ $calcMode === 'pxl' ? '' : 'hidden' }}" data-min-order-wrapper>
            <label class="mb-1 block text-sm font-semibold text-gray-700">Min Order</label>
            <div class="flex">
                <select class="rounded-l-lg border border-r-0 border-gray-300 bg-gray-50 px-3 text-sm text-gray-700" disabled>
                    <option>P x L</option>
                </select>
                <input
                    name="minimum_order"
                    type="number"
                    min="0"
                    value="{{ $minimumOrder }}"
                    class="w-full border-gray-300 text-sm"
                >
                <span class="inline-flex items-center rounded-r-lg border border-l-0 border-gray-300 bg-gray-50 px-3 text-sm text-gray-700" data-min-order-unit>
                    {{ in_array($selectedUnit, ['meter', 'm'], true) ? 'm²' : $selectedUnit }}
                </span>
            </div>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <div class="rounded-lg border border-gray-200 p-4">
                <p class="text-center text-sm font-semibold text-gray-700">== Harga Pelanggan Biasa ==</p>
                <div class="mt-3 grid grid-cols-2 gap-3">
                    <div class="{{ $calcMode === 'pxl' ? 'hidden' : '' }}" data-general-min-qty-wrapper>
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Min Qty</label>
                        <input name="general_min_qty" type="number" min="1" value="{{ $oldKey('general_min_qty', 1) }}" class="w-full rounded-lg border-gray-300 text-sm">
                    </div>
                    <div class="{{ $calcMode === 'pxl' ? 'col-span-2' : '' }}" data-general-price-wrapper>
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Harga Satuan</label>
                        <input name="base_price" type="number" step="0.01" min="0" value="{{ $oldKey('base_price', 0) }}" required class="w-full rounded-lg border-gray-300 text-sm">
                    </div>
                </div>
            </div>

            <div class="rounded-lg border border-gray-200 p-4">
                <p class="text-center text-sm font-semibold text-gray-700">== Harga Pedagang ==</p>
                <div class="mt-3 grid grid-cols-2 gap-3">
                    <div class="{{ $calcMode === 'pxl' ? 'hidden' : '' }}" data-reseller-min-qty-wrapper>
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Min Qty</label>
                        <input name="reseller_min_qty" type="number" min="1" value="{{ $oldKey('reseller_min_qty', 1) }}" class="w-full rounded-lg border-gray-300 text-sm">
                    </div>
                    <div class="{{ $calcMode === 'pxl' ? 'col-span-2' : '' }}" data-reseller-price-wrapper>
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Harga Default</label>
                        <input name="reseller_price" type="number" step="0.01" min="0" value="{{ $oldKey('reseller_price', 0) }}" class="w-full rounded-lg border-gray-300 text-sm">
                    </div>
                    <div class="col-span-2">
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Pedagang Besar</label>
                        <input name="reseller_besar_price" type="number" step="0.01" min="0" value="{{ $oldKey('reseller_besar_price', $oldKey('reseller_price', 0)) }}" class="w-full rounded-lg border-gray-300 text-sm">
                    </div>
                    <div class="col-span-2">
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Pedagang Kecil</label>
                        <input name="reseller_kecil_price" type="number" step="0.01" min="0" value="{{ $oldKey('reseller_kecil_price', $oldKey('reseller_price', 0)) }}" class="w-full rounded-lg border-gray-300 text-sm">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="space-y-4 lg:col-span-5">
        <div>
            <label class="mb-1 block text-sm font-semibold text-gray-700">Kategori <span class="text-red-500">*</span></label>
            <select name="category" required class="w-full rounded-lg border-gray-300 text-sm">
                <option value="">Pilih kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->name }}" @selected($oldKey('category') === $category->name)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <p class="mb-1 text-sm font-semibold text-gray-700">Sistem Produksi</p>
            @php($productionSystem = $oldKey('production_system', 'ps'))
            <div class="flex flex-wrap gap-4">
                <label class="inline-flex items-center gap-2 text-sm"><input type="radio" name="production_system" value="ps" @checked($productionSystem === 'ps')> Produksi Sendiri (PS)</label>
                <label class="inline-flex items-center gap-2 text-sm"><input type="radio" name="production_system" value="pl" @checked($productionSystem === 'pl')> Produksi Luar (PL)</label>
            </div>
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

<script>
    (() => {
        const calcModeRadios = document.querySelectorAll('[data-calc-mode-group] input[name="price_calculation_mode"]');
        const minOrderWrapper = document.querySelector('[data-min-order-wrapper]');
        const generalMinQtyWrapper = document.querySelector('[data-general-min-qty-wrapper]');
        const resellerMinQtyWrapper = document.querySelector('[data-reseller-min-qty-wrapper]');
        const generalPriceWrapper = document.querySelector('[data-general-price-wrapper]');
        const resellerPriceWrapper = document.querySelector('[data-reseller-price-wrapper]');
        const unitSelect = document.querySelector('select[name="unit"]');
        const unitLabel = document.querySelector('[data-min-order-unit]');

        if (!calcModeRadios.length || !minOrderWrapper) return;

        const syncLayout = () => {
            const mode = document.querySelector('input[name="price_calculation_mode"]:checked')?.value ?? 'qty';
            const isPxL = mode === 'pxl';

            minOrderWrapper.classList.toggle('hidden', !isPxL);
            generalMinQtyWrapper?.classList.toggle('hidden', isPxL);
            resellerMinQtyWrapper?.classList.toggle('hidden', isPxL);
            generalPriceWrapper?.classList.toggle('col-span-2', isPxL);
            resellerPriceWrapper?.classList.toggle('col-span-2', isPxL);
        };

        const syncUnitLabel = () => {
            const currentUnit = unitSelect?.value ?? 'pcs';
            unitLabel.textContent = (currentUnit === 'meter' || currentUnit === 'm') ? 'm²' : currentUnit;
        };

        calcModeRadios.forEach((radio) => radio.addEventListener('change', syncLayout));
        unitSelect?.addEventListener('change', syncUnitLabel);

        syncLayout();
        syncUnitLabel();
    })();
</script>
