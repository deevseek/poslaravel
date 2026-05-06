@csrf

@if($errors->any())
    <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
        {{ $errors->first() }}
    </div>
@endif

<div class="grid gap-4 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label for="importer_name" class="mb-1 block text-sm font-medium text-slate-700">Nama Importir</label>
        <input id="importer_name" type="text" name="importer_name" value="{{ old('importer_name', $pricelist->importer_name ?? '') }}" required class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
    </div>

    <div class="sm:col-span-2">
        <label for="product_name" class="mb-1 block text-sm font-medium text-slate-700">Nama Produk</label>
        <input id="product_name" type="text" name="product_name" value="{{ old('product_name', $pricelist->product_name ?? '') }}" required class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
    </div>

    <div>
        <label for="sku" class="mb-1 block text-sm font-medium text-slate-700">SKU</label>
        <input id="sku" type="text" name="sku" value="{{ old('sku', $pricelist->sku ?? '') }}" class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
    </div>

    <div>
        <label for="unit" class="mb-1 block text-sm font-medium text-slate-700">Satuan</label>
        <input id="unit" type="text" name="unit" value="{{ old('unit', $pricelist->unit ?? '') }}" class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
    </div>

    <div class="sm:col-span-2">
        <label for="price" class="mb-1 block text-sm font-medium text-slate-700">Harga</label>
        <input id="price" type="number" step="0.01" name="price" value="{{ old('price', $pricelist->price ?? '') }}" required class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
    </div>

    <div class="sm:col-span-2">
        <label for="notes" class="mb-1 block text-sm font-medium text-slate-700">Catatan</label>
        <textarea id="notes" name="notes" rows="4" class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">{{ old('notes', $pricelist->notes ?? '') }}</textarea>
    </div>
</div>

<button type="submit" class="inline-flex items-center justify-center rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700">
    Simpan
</button>
