<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-2">
            <div>
                <h2 class="text-xl font-semibold text-gray-900">Percetakan</h2>
                <p class="text-sm text-gray-500">Dashboard, pesanan, master data, dan integrasi keuangan percetakan.</p>
            </div>
            <a href="{{ route('printing.reports') }}" class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-semibold text-white">Laporan</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
            @if (session('success'))<div class="rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('success') }}</div>@endif

            <div class="grid gap-4 md:grid-cols-5">
                <div class="rounded-xl border bg-white p-4"><p class="text-xs text-gray-500">Order Hari Ini</p><p class="text-2xl font-bold">{{ $summary['order_hari_ini'] }}</p></div>
                <div class="rounded-xl border bg-white p-4"><p class="text-xs text-gray-500">Order Diproses</p><p class="text-2xl font-bold">{{ $summary['order_diproses'] }}</p></div>
                <div class="rounded-xl border bg-white p-4"><p class="text-xs text-gray-500">Order Selesai</p><p class="text-2xl font-bold">{{ $summary['order_selesai'] }}</p></div>
                <div class="rounded-xl border bg-white p-4"><p class="text-xs text-gray-500">Belum Lunas</p><p class="text-2xl font-bold">{{ $summary['order_belum_lunas'] }}</p></div>
                <div class="rounded-xl border bg-white p-4"><p class="text-xs text-gray-500">Omzet</p><p class="text-2xl font-bold">Rp {{ number_format($summary['omzet'],0,',','.') }}</p></div>
            </div>

            <div class="grid gap-6 lg:grid-cols-2" id="pesanan">
                <div class="rounded-xl border bg-white p-5 shadow-sm">
                    <h3 class="font-semibold">Buat Pesanan Percetakan</h3>
                    <form action="{{ route('printing.orders.store') }}" method="POST" class="mt-4 space-y-3">
                        @csrf
                        <div class="grid grid-cols-2 gap-2">
                            <input type="date" name="order_date" value="{{ now()->toDateString() }}" class="rounded-lg border-gray-300 text-sm" required>
                            <input type="date" name="deadline" class="rounded-lg border-gray-300 text-sm">
                        </div>
                        <select name="customer_id" class="w-full rounded-lg border-gray-300 text-sm"><option value="">-- Pilih Pelanggan --</option>@foreach($customers as $customer)<option value="{{ $customer->id }}">{{ $customer->name }}</option>@endforeach</select>
                        <textarea name="notes" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Catatan order"></textarea>
                        <div class="grid grid-cols-2 gap-2">
                            <input name="discount" type="number" step="0.01" min="0" placeholder="Diskon" class="rounded-lg border-gray-300 text-sm">
                            <input name="shipping_cost" type="number" step="0.01" min="0" placeholder="Ongkir" class="rounded-lg border-gray-300 text-sm">
                        </div>
                        <input name="dp_amount" type="number" step="0.01" min="0" placeholder="DP" class="w-full rounded-lg border-gray-300 text-sm">
                        <div class="rounded-lg bg-gray-50 p-3 text-sm space-y-2">
                            <p class="font-semibold">Item Pesanan</p>
                            <select name="items[0][product_id]" class="w-full rounded-lg border-gray-300 text-sm"><option value="">-- Layanan --</option>@foreach($products as $product)<option value="{{ $product->id }}">{{ $product->name }}</option>@endforeach</select>
                            <div class="grid grid-cols-2 gap-2">
                                <input name="items[0][qty]" type="number" min="0.01" step="0.01" placeholder="Qty" class="rounded-lg border-gray-300 text-sm" required>
                                <input name="items[0][price]" type="number" min="0" step="0.01" placeholder="Harga" class="rounded-lg border-gray-300 text-sm" required>
                            </div>
                            <input name="items[0][notes]" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Catatan item">
                        </div>
                        <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white">Simpan Pesanan</button>
                    </form>
                </div>

                <div class="space-y-4">
                    <div class="rounded-xl border bg-white p-5 shadow-sm">
                        <h3 class="font-semibold">Master Data</h3>
                        <div class="mt-3 grid gap-3 md:grid-cols-2">
                            <form action="{{ route('printing.products.store') }}" method="POST" class="space-y-2">@csrf<input name="name" placeholder="Nama layanan" class="w-full rounded-lg border-gray-300 text-sm" required><input name="category" placeholder="Kategori" class="w-full rounded-lg border-gray-300 text-sm" required><input name="unit" placeholder="Satuan" class="w-full rounded-lg border-gray-300 text-sm"><input name="base_price" type="number" step="0.01" min="0" placeholder="Harga dasar" class="w-full rounded-lg border-gray-300 text-sm" required><button class="rounded bg-gray-900 px-3 py-1.5 text-xs font-semibold text-white">Tambah Layanan</button></form>
                            <form action="{{ route('printing.materials.store') }}" method="POST" class="space-y-2">@csrf<input name="name" placeholder="Nama bahan" class="w-full rounded-lg border-gray-300 text-sm" required><input name="grammage" placeholder="Gramasi" class="w-full rounded-lg border-gray-300 text-sm"><input name="extra_price" type="number" step="0.01" min="0" placeholder="Harga tambahan" class="w-full rounded-lg border-gray-300 text-sm"><button class="rounded bg-gray-900 px-3 py-1.5 text-xs font-semibold text-white">Tambah Bahan</button></form>
                        </div>
                    </div>
                    <div class="rounded-xl border bg-white p-5 shadow-sm">
                        <h3 class="font-semibold">Pesanan Terbaru</h3>
                        <ul class="mt-3 space-y-2 text-sm">
                            @foreach($latestOrders as $latest)
                                <li class="flex items-center justify-between border-b pb-2"><span>{{ $latest->code ?? $latest->order_number }} - {{ $latest->customer?->name ?? 'Umum' }}</span><a class="text-blue-600" href="{{ route('printing.show',$latest) }}">Detail</a></li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>

            <div class="rounded-xl border bg-white p-5 shadow-sm">
                <div class="flex justify-between gap-2 mb-4">
                    <h3 class="font-semibold">Daftar Pesanan</h3>
                    <form method="GET" class="flex gap-2"><input name="search" value="{{ $search }}" placeholder="Cari" class="rounded-lg border-gray-300 text-sm"><select name="status" class="rounded-lg border-gray-300 text-sm"><option value="">Semua status</option>@foreach($statuses as $st)<option value="{{ $st }}" @selected($status===$st)>{{ $st }}</option>@endforeach</select><button class="rounded-lg bg-gray-100 px-3 text-sm">Filter</button></form>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm"><thead><tr class="text-left text-gray-500"><th class="py-2">Kode</th><th>Pelanggan</th><th>Status Produksi</th><th>Status Bayar</th><th class="text-right">Total</th><th class="text-right">Sisa</th><th class="text-right">Aksi</th></tr></thead><tbody>
                        @forelse($orders as $order)
                            <tr class="border-t"><td class="py-2">{{ $order->code ?? $order->order_number }}</td><td>{{ $order->customer?->name ?? 'Umum' }}</td><td>{{ $order->production_status }}</td><td>{{ $order->payment_status }}</td><td class="text-right">Rp {{ number_format($order->total ?? $order->selling_price,0,',','.') }}</td><td class="text-right">Rp {{ number_format($order->remaining_amount,0,',','.') }}</td><td class="text-right"><a href="{{ route('printing.show',$order) }}" class="text-blue-600">Detail</a></td></tr>
                        @empty
                            <tr><td colspan="7" class="py-4 text-center text-gray-500">Belum ada order.</td></tr>
                        @endforelse
                    </tbody></table>
                </div>
                <div class="mt-4">{{ $orders->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
