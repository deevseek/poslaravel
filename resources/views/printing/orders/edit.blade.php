<x-app-layout title="Edit Pesanan Percetakan">
    @php($item = $order->items->first())
    @php
        $productMeta = $products->mapWithKeys(fn ($product) => [
            $product->id => [
                'name' => $product->name,
                'mode' => $product->price_calculation_mode ?? 'qty',
                'minimum_order' => (float) ($product->minimum_order ?? 0),
                'general_min_qty' => (float) ($product->general_min_qty ?? 1),
                'unit' => $product->unit ?? 'pcs',
            ],
        ]);
        $selectedProduct = $item?->product_id ? $products->firstWhere('id', $item->product_id) : null;
    @endphp
    <div class="mb-6 flex items-center justify-between">
        <h1 class="text-2xl font-semibold">Edit Pesanan {{ $order->code ?? $order->order_number }}</h1>
        <a href="{{ route('printing.show', $order) }}" class="rounded-lg border px-3 py-2 text-sm">Kembali ke Detail</a>
    </div>

    <div class="rounded-xl border bg-white p-5">
        <form action="{{ route('printing.orders.update', $order) }}" method="POST" class="space-y-4">
            @csrf @method('PUT')
            <div class="grid gap-3 md:grid-cols-2">
                <select name="customer_id" class="rounded-lg border-gray-300 text-sm"><option value="">-- Pelanggan --</option>@foreach($customers as $customer)<option value="{{ $customer->id }}" @selected($order->customer_id===$customer->id)>{{ $customer->name }}</option>@endforeach</select>
                <select name="production_status" class="rounded-lg border-gray-300 text-sm">@foreach($statuses as $st)<option value="{{ $st }}" @selected($order->production_status===$st)>{{ strtoupper($st) }}</option>@endforeach</select>
                <input type="date" name="order_date" value="{{ optional($order->order_date)->toDateString() }}" class="rounded-lg border-gray-300 text-sm" required>
                <input type="date" name="deadline" value="{{ optional($order->deadline)->toDateString() }}" class="rounded-lg border-gray-300 text-sm">
                <input name="discount" type="number" step="0.01" min="0" placeholder="Diskon" value="{{ $order->discount }}" class="rounded-lg border-gray-300 text-sm">
                <input name="shipping_cost" type="number" step="0.01" min="0" placeholder="Ongkir" value="{{ $order->shipping_cost }}" class="rounded-lg border-gray-300 text-sm">
                <textarea name="notes" class="rounded-lg border-gray-300 text-sm md:col-span-2" placeholder="Catatan">{{ $order->notes }}</textarea>
            </div>
            <div class="rounded-lg bg-gray-50 p-4">
                <p class="mb-3 font-semibold">Item Pesanan</p>
                <div class="grid gap-2 md:grid-cols-3">
                    <select name="items[0][product_id]" id="edit_product_id" class="rounded-lg border-gray-300 text-sm"><option value="">-- Produk/Layanan --</option>@foreach($products as $product)<option value="{{ $product->id }}" @selected($item?->product_id===$product->id)>{{ $product->name }}</option>@endforeach</select>
                    <select name="items[0][material_id]" class="rounded-lg border-gray-300 text-sm"><option value="">-- Bahan --</option>@foreach($materials as $material)<option value="{{ $material->id }}" @selected($item?->material_id===$material->id)>{{ $material->name }}</option>@endforeach</select>
                    <select name="items[0][size_id]" class="rounded-lg border-gray-300 text-sm"><option value="">-- Ukuran --</option>@foreach($sizes as $size)<option value="{{ $size->id }}" @selected($item?->size_id===$size->id)>{{ $size->name }}</option>@endforeach</select>
                    <select name="items[0][finishing_id]" class="rounded-lg border-gray-300 text-sm"><option value="">-- Finishing --</option>@foreach($finishings as $finishing)<option value="{{ $finishing->id }}" @selected($item?->finishing_id===$finishing->id)>{{ $finishing->name }}</option>@endforeach</select>
                    <div>
                        <input name="items[0][qty]" id="edit_qty" type="number" min="0.01" step="0.01" value="{{ $item?->qty ?? 1 }}" class="w-full rounded-lg border-gray-300 text-sm" required>
                        <p class="mt-1 text-xs text-gray-500" id="edit-qty-helper">Min Order: {{ $selectedProduct?->general_min_qty ?? 1 }} {{ $selectedProduct?->unit ?? 'pcs' }}</p>
                    </div>
                    <input name="items[0][price]" type="number" min="0" step="0.01" value="{{ $item?->price ?? 0 }}" class="rounded-lg border-gray-300 text-sm" required>
                    <div id="edit-pxl-dimension-wrapper" class="{{ ($selectedProduct?->price_calculation_mode ?? 'qty') === 'pxl' ? '' : 'hidden' }} md:col-span-3">
                        <label class="mb-2 block text-sm font-medium text-gray-700">Dimensi (P x L)</label>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="number" min="0" step="0.01" id="edit_dimension_p" class="rounded-lg border-gray-300 text-sm" placeholder="Panjang">
                            <input type="number" min="0" step="0.01" id="edit_dimension_l" class="rounded-lg border-gray-300 text-sm" placeholder="Lebar">
                        </div>
                        <p class="mt-1 text-xs text-gray-500">Qty otomatis = Panjang × Lebar.</p>
                    </div>
                    <textarea name="items[0][notes]" class="rounded-lg border-gray-300 text-sm md:col-span-3" placeholder="Catatan item">{{ $item?->notes }}</textarea>
                </div>
            </div>
            <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white">Update Pesanan</button>
        </form>
    </div>
    <script>
        (() => {
            const productMeta = @json($productMeta);
            const productSelect = document.getElementById('edit_product_id');
            const qtyInput = document.getElementById('edit_qty');
            const qtyHelper = document.getElementById('edit-qty-helper');
            const pxlDimensionWrapper = document.getElementById('edit-pxl-dimension-wrapper');
            const dimensionP = document.getElementById('edit_dimension_p');
            const dimensionL = document.getElementById('edit_dimension_l');

            if (!productSelect || !qtyInput || !qtyHelper || !pxlDimensionWrapper) return;

            const updateQtyMode = () => {
                const meta = productMeta[productSelect.value] ?? null;
                const isPxL = meta?.mode === 'pxl';
                const defaultMin = isPxL ? Number(meta?.minimum_order || 0) : Number(meta?.general_min_qty || 1);
                const minQty = Math.max(defaultMin, 0.01);
                const unit = (meta?.unit === 'meter' || meta?.unit === 'm') ? 'm²' : (meta?.unit || 'pcs');

                qtyInput.min = minQty;
                qtyInput.step = isPxL ? '0.01' : '1';
                qtyInput.readOnly = isPxL;
                pxlDimensionWrapper.classList.toggle('hidden', !isPxL);
                qtyHelper.textContent = `Min Order: ${minQty} ${unit}`;
            };

            const syncQtyFromDimension = () => {
                if (pxlDimensionWrapper.classList.contains('hidden')) return;
                const p = Number(dimensionP.value || 0);
                const l = Number(dimensionL.value || 0);
                const area = p > 0 && l > 0 ? Number((p * l).toFixed(4)) : 0;
                qtyInput.value = area > 0 ? area : '';
            };

            productSelect.addEventListener('change', updateQtyMode);
            dimensionP?.addEventListener('input', syncQtyFromDimension);
            dimensionL?.addEventListener('input', syncQtyFromDimension);

            updateQtyMode();
        })();
    </script>
</x-app-layout>
