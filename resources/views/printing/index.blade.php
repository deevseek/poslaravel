<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
            <div>
                <h2 class="text-xl font-semibold text-gray-900">Modul Percetakan Indonesia</h2>
                <p class="text-sm text-gray-500">Kelola produk cetak, bahan, profil tinta, HPP, progres produksi, hingga profit order.</p>
            </div>
            <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">End-to-End</span>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('success') }}</div>
            @endif

            <div class="grid gap-4 md:grid-cols-4">
                <div class="rounded-xl border bg-white p-4 shadow-sm">
                    <p class="text-xs uppercase tracking-wide text-gray-500">Total Order</p>
                    <p class="mt-2 text-2xl font-bold text-gray-900">{{ number_format($summary['total_order']) }}</p>
                </div>
                <div class="rounded-xl border bg-white p-4 shadow-sm">
                    <p class="text-xs uppercase tracking-wide text-gray-500">Sedang Diproses</p>
                    <p class="mt-2 text-2xl font-bold text-amber-600">{{ number_format($summary['proses_order']) }}</p>
                </div>
                <div class="rounded-xl border bg-white p-4 shadow-sm">
                    <p class="text-xs uppercase tracking-wide text-gray-500">Order Selesai</p>
                    <p class="mt-2 text-2xl font-bold text-emerald-600">{{ number_format($summary['order_selesai']) }}</p>
                </div>
                <div class="rounded-xl border bg-white p-4 shadow-sm">
                    <p class="text-xs uppercase tracking-wide text-gray-500">Nilai Penjualan</p>
                    <p class="mt-2 text-2xl font-bold text-blue-700">Rp {{ number_format($summary['nilai_penjualan'], 0, ',', '.') }}</p>
                </div>
            </div>

            <div class="grid gap-6 xl:grid-cols-3">
                <div class="rounded-xl border bg-white p-5 shadow-sm">
                    <h3 class="font-semibold text-gray-900">Tambah Produk Cetak</h3>
                    <form action="{{ route('printing.products.store') }}" method="POST" class="mt-4 space-y-3">
                        @csrf
                        <input name="name" required placeholder="Contoh: Banner Flexi" class="w-full rounded-lg border-gray-300 text-sm" />
                        <input name="category" required placeholder="Kategori: Outdoor / Offset / Digital" class="w-full rounded-lg border-gray-300 text-sm" />
                        <input name="material_type" placeholder="Jenis bahan default" class="w-full rounded-lg border-gray-300 text-sm" />
                        <input name="ink_type" placeholder="Jenis tinta default" class="w-full rounded-lg border-gray-300 text-sm" />
                        <div class="grid grid-cols-2 gap-2">
                            <input name="base_price" type="number" min="0" step="0.01" required placeholder="Base price" class="w-full rounded-lg border-gray-300 text-sm" />
                            <input name="minimum_order" type="number" min="1" value="1" required placeholder="Min order" class="w-full rounded-lg border-gray-300 text-sm" />
                        </div>
                        <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white">Simpan Produk</button>
                    </form>
                </div>

                <div class="rounded-xl border bg-white p-5 shadow-sm">
                    <h3 class="font-semibold text-gray-900">Tambah Material</h3>
                    <form action="{{ route('printing.materials.store') }}" method="POST" class="mt-4 space-y-3">
                        @csrf
                        <input name="name" required placeholder="Nama material" class="w-full rounded-lg border-gray-300 text-sm" />
                        <input name="material_type" required placeholder="Jenis material" class="w-full rounded-lg border-gray-300 text-sm" />
                        <div class="grid grid-cols-2 gap-2">
                            <input name="width_cm" type="number" step="0.01" min="0" placeholder="Lebar (cm)" class="w-full rounded-lg border-gray-300 text-sm" />
                            <input name="length_cm" type="number" step="0.01" min="0" placeholder="Panjang (cm)" class="w-full rounded-lg border-gray-300 text-sm" />
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <input name="stock_qty" type="number" step="0.01" min="0" required placeholder="Stok" class="w-full rounded-lg border-gray-300 text-sm" />
                            <select name="unit" class="w-full rounded-lg border-gray-300 text-sm">
                                <option value="meter">meter</option>
                                <option value="lembar">lembar</option>
                                <option value="roll">roll</option>
                            </select>
                        </div>
                        <input name="cost_per_unit" type="number" min="0" step="0.01" required placeholder="Biaya / unit" class="w-full rounded-lg border-gray-300 text-sm" />
                        <select name="supplier_id" class="w-full rounded-lg border-gray-300 text-sm">
                            <option value="">-- Pilih supplier --</option>
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                            @endforeach
                        </select>
                        <button class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white">Simpan Material</button>
                    </form>
                </div>

                <div class="rounded-xl border bg-white p-5 shadow-sm">
                    <h3 class="font-semibold text-gray-900">Tambah Profil Tinta</h3>
                    <form action="{{ route('printing.ink-profiles.store') }}" method="POST" class="mt-4 space-y-3">
                        @csrf
                        <input name="printer_type" required placeholder="Tipe printer" class="w-full rounded-lg border-gray-300 text-sm" />
                        <input name="ink_type" required placeholder="Jenis tinta" class="w-full rounded-lg border-gray-300 text-sm" />
                        <input name="ink_ml_per_m2" type="number" min="0.0001" step="0.0001" required placeholder="Konsumsi ml/m²" class="w-full rounded-lg border-gray-300 text-sm" />
                        <input name="cost_per_ml" type="number" min="0" step="0.01" required placeholder="Biaya per ml" class="w-full rounded-lg border-gray-300 text-sm" />
                        <button class="rounded-lg bg-purple-600 px-4 py-2 text-sm font-semibold text-white">Simpan Profil</button>
                    </form>
                </div>
            </div>

            <div class="rounded-xl border bg-white p-5 shadow-sm">
                <h3 class="font-semibold text-gray-900">Buat Order Percetakan</h3>
                <form action="{{ route('printing.orders.store') }}" method="POST" class="mt-4 grid gap-3 md:grid-cols-4">
                    @csrf
                    <select name="customer_id" class="w-full rounded-lg border-gray-300 text-sm md:col-span-2">
                        <option value="">-- Customer Umum --</option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                        @endforeach
                    </select>
                    <select name="product_id" required class="w-full rounded-lg border-gray-300 text-sm">
                        <option value="">-- Produk Cetak --</option>
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}">{{ $product->name }}</option>
                        @endforeach
                    </select>
                    <select name="status" class="w-full rounded-lg border-gray-300 text-sm">
                        @foreach ($statuses as $statusItem)
                            <option value="{{ $statusItem }}">{{ strtoupper($statusItem) }}</option>
                        @endforeach
                    </select>

                    <input name="width" type="number" min="0.01" step="0.01" required placeholder="Lebar" class="w-full rounded-lg border-gray-300 text-sm" />
                    <input name="height" type="number" min="0.01" step="0.01" required placeholder="Tinggi" class="w-full rounded-lg border-gray-300 text-sm" />
                    <select name="unit" class="w-full rounded-lg border-gray-300 text-sm">
                        <option value="cm">cm</option>
                        <option value="mm">mm</option>
                        <option value="m">m</option>
                    </select>
                    <input name="qty" type="number" min="1" required placeholder="Qty" class="w-full rounded-lg border-gray-300 text-sm" />

                    <select name="material_id" class="w-full rounded-lg border-gray-300 text-sm">
                        <option value="">-- Material --</option>
                        @foreach ($materials as $material)
                            <option value="{{ $material->id }}">{{ $material->name }}</option>
                        @endforeach
                    </select>
                    <select name="ink_profile_id" class="w-full rounded-lg border-gray-300 text-sm">
                        <option value="">-- Profil tinta --</option>
                        @foreach ($inkProfiles as $ink)
                            <option value="{{ $ink->id }}">{{ $ink->printer_type }} - {{ $ink->ink_type }}</option>
                        @endforeach
                    </select>
                    <input name="finishing_cost" type="number" min="0" step="0.01" placeholder="Biaya finishing" class="w-full rounded-lg border-gray-300 text-sm" />
                    <input name="operator_cost" type="number" min="0" step="0.01" placeholder="Biaya operator" class="w-full rounded-lg border-gray-300 text-sm" />
                    <input name="inventory_cost" type="number" min="0" step="0.01" placeholder="Biaya inventory" class="w-full rounded-lg border-gray-300 text-sm" />
                    <input name="markup_percentage" type="number" min="0" step="0.01" value="35" placeholder="Markup %" class="w-full rounded-lg border-gray-300 text-sm" />
                    <input name="selling_price" type="number" min="0" step="0.01" placeholder="Harga jual manual (opsional)" class="w-full rounded-lg border-gray-300 text-sm md:col-span-2" />
                    <input name="items_per_sheet" type="number" min="1" placeholder="Isi per lembar (opsional)" class="w-full rounded-lg border-gray-300 text-sm" />

                    <div class="md:col-span-4">
                        <button class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-semibold text-white">Simpan Order</button>
                    </div>
                </form>
            </div>

            <div class="rounded-xl border bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h3 class="font-semibold text-gray-900">Daftar Order</h3>
                    <form method="GET" action="{{ route('printing.index') }}" class="flex flex-wrap items-center gap-2">
                        <input name="search" value="{{ $search }}" placeholder="Cari nomor/customer/produk" class="rounded-lg border-gray-300 text-sm" />
                        <select name="status" class="rounded-lg border-gray-300 text-sm">
                            <option value="">Semua status</option>
                            @foreach ($statuses as $statusItem)
                                <option value="{{ $statusItem }}" @selected($status === $statusItem)>{{ strtoupper($statusItem) }}</option>
                            @endforeach
                        </select>
                        <button class="rounded-lg bg-gray-100 px-3 py-2 text-sm font-semibold text-gray-700">Filter</button>
                    </form>
                </div>

                <div class="mt-4 overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-500">No. Order</th>
                                <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-500">Customer</th>
                                <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-500">Produk</th>
                                <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-500">Status</th>
                                <th class="px-4 py-2 text-right text-xs font-semibold uppercase text-gray-500">HPP</th>
                                <th class="px-4 py-2 text-right text-xs font-semibold uppercase text-gray-500">Harga Jual</th>
                                <th class="px-4 py-2 text-right text-xs font-semibold uppercase text-gray-500">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($orders as $order)
                                <tr>
                                    <td class="px-4 py-3 text-sm font-semibold text-gray-900">{{ $order->order_number }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-600">{{ $order->customer?->name ?? 'Umum' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-600">{{ $order->product?->name }}</td>
                                    <td class="px-4 py-3 text-sm"><span class="rounded-full bg-gray-100 px-2 py-1 text-xs font-semibold text-gray-700">{{ strtoupper($order->status) }}</span></td>
                                    <td class="px-4 py-3 text-right text-sm text-gray-600">Rp {{ number_format($order->production_cost, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-right text-sm text-gray-900 font-semibold">Rp {{ number_format($order->selling_price, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-right text-sm">
                                        <a href="{{ route('printing.show', $order) }}" class="rounded-lg border border-blue-200 px-3 py-1 text-xs font-semibold text-blue-700 hover:bg-blue-50">Detail</a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="px-4 py-6 text-center text-sm text-gray-500">Belum ada order percetakan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $orders->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
