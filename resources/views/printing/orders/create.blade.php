<x-app-layout title="Buat Pesanan Percetakan">
    <div class="mb-6 flex items-center justify-between">
        <h1 class="text-2xl font-semibold">Tambah Pesanan Percetakan</h1>
        <a href="{{ route('printing.orders.index') }}" class="rounded-lg border px-3 py-2 text-sm">Kembali</a>
    </div>

    <div class="rounded-xl border bg-white p-5">
        <form action="{{ route('printing.orders.store') }}" method="POST" class="space-y-4">
            @csrf
            <div class="grid gap-3 md:grid-cols-2">
                <select name="customer_id" class="rounded-lg border-gray-300 text-sm"><option value="">-- Pelanggan --</option>@foreach($customers as $customer)<option value="{{ $customer->id }}">{{ $customer->name }}</option>@endforeach</select>
                <select name="production_status" class="rounded-lg border-gray-300 text-sm">@foreach($statuses as $st)<option value="{{ $st }}" @selected($st==='menunggu')>{{ strtoupper($st) }}</option>@endforeach</select>
                <input type="date" name="order_date" value="{{ now()->toDateString() }}" class="rounded-lg border-gray-300 text-sm" required>
                <input type="date" name="deadline" class="rounded-lg border-gray-300 text-sm">
                <input name="discount" type="number" step="0.01" min="0" placeholder="Diskon" class="rounded-lg border-gray-300 text-sm">
                <input name="shipping_cost" type="number" step="0.01" min="0" placeholder="Ongkir" class="rounded-lg border-gray-300 text-sm">
                <input name="dp_amount" type="number" step="0.01" min="0" placeholder="DP" class="rounded-lg border-gray-300 text-sm">
                <textarea name="notes" class="rounded-lg border-gray-300 text-sm" placeholder="Catatan"></textarea>
            </div>

            <div class="rounded-lg bg-gray-50 p-4">
                <p class="mb-3 font-semibold">Item Pesanan</p>
                <div class="grid gap-2 md:grid-cols-3">
                    <select name="items[0][product_id]" class="rounded-lg border-gray-300 text-sm"><option value="">-- Produk/Layanan --</option>@foreach($products as $product)<option value="{{ $product->id }}">{{ $product->name }}</option>@endforeach</select>
                    <select name="items[0][material_id]" class="rounded-lg border-gray-300 text-sm"><option value="">-- Bahan --</option>@foreach($materials as $material)<option value="{{ $material->id }}">{{ $material->name }}</option>@endforeach</select>
                    <select name="items[0][size_id]" class="rounded-lg border-gray-300 text-sm"><option value="">-- Ukuran --</option>@foreach($sizes as $size)<option value="{{ $size->id }}">{{ $size->name }}</option>@endforeach</select>
                    <select name="items[0][finishing_id]" class="rounded-lg border-gray-300 text-sm"><option value="">-- Finishing --</option>@foreach($finishings as $finishing)<option value="{{ $finishing->id }}">{{ $finishing->name }}</option>@endforeach</select>
                    <input name="items[0][qty]" type="number" min="0.01" step="0.01" placeholder="Qty" class="rounded-lg border-gray-300 text-sm" required>
                    <input name="items[0][price]" type="number" min="0" step="0.01" placeholder="Harga" class="rounded-lg border-gray-300 text-sm" required>
                    <textarea name="items[0][notes]" class="rounded-lg border-gray-300 text-sm md:col-span-3" placeholder="Catatan item"></textarea>
                </div>
            </div>

            <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white">Simpan Pesanan</button>
        </form>
    </div>
</x-app-layout>
