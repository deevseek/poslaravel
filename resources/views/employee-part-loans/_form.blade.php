@php
    $items = old('items', $loan->items?->map(fn($item) => $item->only(['product_id','qty','cost_price','charge_price','note']))->toArray() ?: [['product_id'=>'','qty'=>1,'cost_price'=>0,'charge_price'=>0,'note'=>'']]);
@endphp
<div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm space-y-4">
    <div class="grid gap-4 md:grid-cols-2">
        <div><label class="block text-sm font-semibold text-gray-700">Karyawan</label><select name="employee_id" required class="mt-1 w-full rounded-lg border-gray-300"><option value="">Pilih karyawan</option>@foreach($employees as $employee)<option value="{{ $employee->id }}" @selected(old('employee_id', $loan->employee_id)==$employee->id)>{{ $employee->name }}{{ $employee->position ? ' - '.$employee->position : '' }}</option>@endforeach</select>@error('employee_id')<p class="text-sm text-red-600">{{ $message }}</p>@enderror</div>
        <div><label class="block text-sm font-semibold text-gray-700">Tanggal Pengajuan</label><input type="date" name="request_date" value="{{ old('request_date', optional($loan->request_date)->toDateString() ?? now()->toDateString()) }}" required class="mt-1 w-full rounded-lg border-gray-300">@error('request_date')<p class="text-sm text-red-600">{{ $message }}</p>@enderror</div>
        <div><label class="block text-sm font-semibold text-gray-700">Tipe Cicilan</label><select name="installment_type" required class="mt-1 w-full rounded-lg border-gray-300"><option value="payroll_deduction" @selected(old('installment_type', $loan->installment_type)==='payroll_deduction')>Potong Payroll</option><option value="manual" @selected(old('installment_type', $loan->installment_type)==='manual')>Manual</option></select></div>
        <div><label class="block text-sm font-semibold text-gray-700">Nominal Cicilan</label><input type="number" min="0" step="0.01" name="installment_amount" value="{{ old('installment_amount', $loan->installment_amount) }}" class="mt-1 w-full rounded-lg border-gray-300"><p class="mt-1 text-xs text-gray-500">Wajib lebih dari 0 untuk potong payroll.</p>@error('installment_amount')<p class="text-sm text-red-600">{{ $message }}</p>@enderror</div>
    </div>
    <div><label class="block text-sm font-semibold text-gray-700">Tujuan/Keperluan</label><textarea name="purpose" rows="2" class="mt-1 w-full rounded-lg border-gray-300">{{ old('purpose', $loan->purpose) }}</textarea></div>
    <div><label class="block text-sm font-semibold text-gray-700">Catatan</label><textarea name="note" rows="2" class="mt-1 w-full rounded-lg border-gray-300">{{ old('note', $loan->note) }}</textarea></div>
</div>
<div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
    <div class="flex items-center justify-between"><h2 class="text-lg font-semibold">Item Sparepart</h2><button type="button" id="add-item" class="rounded-lg bg-blue-600 px-3 py-2 text-sm font-semibold text-white">Tambah Item</button></div>
    @error('items')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
    <div class="mt-4 overflow-x-auto"><table class="min-w-full text-sm"><thead class="bg-gray-50"><tr><th class="p-2 text-left">Produk</th><th class="p-2">Qty</th><th class="p-2">Harga Modal</th><th class="p-2">Harga Tagih</th><th class="p-2">Subtotal</th><th class="p-2">Catatan</th><th></th></tr></thead><tbody id="items-body">
        @foreach($items as $i => $item)
        <tr class="item-row border-t">
            <td class="p-2"><select name="items[{{ $i }}][product_id]" class="product-select w-56 rounded-lg border-gray-300" required><option value="">Pilih produk</option>@foreach($products as $product)<option value="{{ $product->id }}" data-cost="{{ $product->avg_cost ?: $product->cost_price }}" data-price="{{ $product->price ?: $product->cost_price }}" @selected(($item['product_id'] ?? '') == $product->id)>{{ $product->name }} (Stok: {{ $product->stock }})</option>@endforeach</select></td>
            <td class="p-2"><input type="number" min="1" name="items[{{ $i }}][qty]" value="{{ $item['qty'] ?? 1 }}" class="qty w-24 rounded-lg border-gray-300" required></td>
            <td class="p-2"><input type="number" min="0" step="0.01" name="items[{{ $i }}][cost_price]" value="{{ $item['cost_price'] ?? 0 }}" class="cost w-32 rounded-lg border-gray-300"></td>
            <td class="p-2"><input type="number" min="0" step="0.01" name="items[{{ $i }}][charge_price]" value="{{ $item['charge_price'] ?? 0 }}" class="charge w-32 rounded-lg border-gray-300" required></td>
            <td class="p-2 subtotal whitespace-nowrap">Rp 0</td>
            <td class="p-2"><input name="items[{{ $i }}][note]" value="{{ $item['note'] ?? '' }}" class="w-44 rounded-lg border-gray-300"></td>
            <td class="p-2"><button type="button" class="remove-item text-red-600">Hapus</button></td>
        </tr>
        @endforeach
    </tbody></table></div>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const body = document.getElementById('items-body');
    const format = new Intl.NumberFormat('id-ID', {style:'currency', currency:'IDR'});
    function recalc(row){ const qty=Number(row.querySelector('.qty').value||0); const charge=Number(row.querySelector('.charge').value||0); row.querySelector('.subtotal').textContent=format.format(qty*charge); }
    function reindex(){ body.querySelectorAll('tr').forEach((row,i)=> row.querySelectorAll('[name]').forEach(el => el.name = el.name.replace(/items\[\d+\]/, `items[${i}]`))); }
    body.addEventListener('change', e => { if(e.target.classList.contains('product-select')){ const opt=e.target.selectedOptions[0]; const row=e.target.closest('tr'); if(opt){ row.querySelector('.cost').value=opt.dataset.cost||0; row.querySelector('.charge').value=opt.dataset.price||0; } recalc(row); } });
    body.addEventListener('input', e => { if(e.target.classList.contains('qty')||e.target.classList.contains('charge')) recalc(e.target.closest('tr')); });
    body.addEventListener('click', e => { if(e.target.classList.contains('remove-item') && body.children.length>1){ e.target.closest('tr').remove(); reindex(); } });
    document.getElementById('add-item').addEventListener('click', () => { const clone=body.querySelector('tr').cloneNode(true); clone.querySelectorAll('input').forEach(i => i.value = i.classList.contains('qty') ? 1 : ''); clone.querySelector('select').value=''; body.appendChild(clone); reindex(); recalc(clone); });
    body.querySelectorAll('tr').forEach(recalc);
});
</script>
