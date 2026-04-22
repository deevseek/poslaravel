<x-app-layout title="Detail Order Percetakan">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">{{ $order->order_number }}</h1>
            <p class="text-sm text-gray-500">{{ $order->product?->name }} • Customer: {{ $order->customer?->name ?? 'Umum' }}</p>
        </div>
        <a href="{{ route('printing.index') }}" class="rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Kembali</a>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('success') }}</div>
    @endif

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <div class="rounded-xl border bg-white p-5 shadow-sm">
                <h3 class="font-semibold text-gray-900">Ringkasan Biaya</h3>
                <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
                    <div><dt class="text-gray-500">Total Area</dt><dd class="font-semibold text-gray-900">{{ number_format($order->total_area, 4) }} m²</dd></div>
                    <div><dt class="text-gray-500">Pemakaian Material</dt><dd class="font-semibold text-gray-900">{{ number_format($order->total_material_usage, 4) }}</dd></div>
                    <div><dt class="text-gray-500">Estimasi Tinta</dt><dd class="font-semibold text-gray-900">{{ number_format($order->estimated_ink_usage, 4) }} ml</dd></div>
                    <div><dt class="text-gray-500">Biaya Material</dt><dd class="font-semibold text-gray-900">Rp {{ number_format($order->material_cost, 0, ',', '.') }}</dd></div>
                    <div><dt class="text-gray-500">Biaya Tinta</dt><dd class="font-semibold text-gray-900">Rp {{ number_format($order->ink_cost, 0, ',', '.') }}</dd></div>
                    <div><dt class="text-gray-500">Biaya Finishing</dt><dd class="font-semibold text-gray-900">Rp {{ number_format($order->finishing_cost, 0, ',', '.') }}</dd></div>
                    <div><dt class="text-gray-500">Biaya Inventory</dt><dd class="font-semibold text-gray-900">Rp {{ number_format($order->inventory_cost, 0, ',', '.') }}</dd></div>
                    <div><dt class="text-gray-500">HPP Produksi</dt><dd class="font-semibold text-red-700">Rp {{ number_format($order->production_cost, 0, ',', '.') }}</dd></div>
                    <div><dt class="text-gray-500">Harga Jual</dt><dd class="font-semibold text-blue-700">Rp {{ number_format($order->selling_price, 0, ',', '.') }}</dd></div>
                    <div><dt class="text-gray-500">Profit</dt><dd class="font-semibold text-emerald-700">Rp {{ number_format($order->profit, 0, ',', '.') }}</dd></div>
                </dl>
            </div>

            <div class="rounded-xl border bg-white p-5 shadow-sm">
                <h3 class="font-semibold text-gray-900">Komponen Produksi</h3>
                <form action="{{ route('printing.orders.components.store', $order) }}" method="POST" class="mt-4 grid gap-2 md:grid-cols-5">
                    @csrf
                    <input name="component_name" required placeholder="Nama komponen" class="rounded-lg border-gray-300 text-sm md:col-span-2" />
                    <select name="component_type" class="rounded-lg border-gray-300 text-sm">
                        <option value="printing">printing</option>
                        <option value="material">material</option>
                        <option value="finishing">finishing</option>
                        <option value="inventory">inventory</option>
                    </select>
                    <input name="quantity" type="number" min="0.0001" step="0.0001" required placeholder="Qty" class="rounded-lg border-gray-300 text-sm" />
                    <input name="unit_cost" type="number" min="0" step="0.01" required placeholder="Unit cost" class="rounded-lg border-gray-300 text-sm" />
                    <select name="material_id" class="rounded-lg border-gray-300 text-sm md:col-span-2">
                        <option value="">-- Material terkait (opsional) --</option>
                        @foreach ($materials as $material)
                            <option value="{{ $material->id }}">{{ $material->name }}</option>
                        @endforeach
                    </select>
                    <div class="md:col-span-3">
                        <button class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-semibold text-white">Tambah Komponen</button>
                    </div>
                </form>

                <div class="mt-4 overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Komponen</th>
                                <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Tipe</th>
                                <th class="px-3 py-2 text-right text-xs font-semibold uppercase text-gray-500">Qty</th>
                                <th class="px-3 py-2 text-right text-xs font-semibold uppercase text-gray-500">Unit Cost</th>
                                <th class="px-3 py-2 text-right text-xs font-semibold uppercase text-gray-500">Total</th>
                                <th class="px-3 py-2"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($order->components as $component)
                                <tr>
                                    <td class="px-3 py-2 text-sm text-gray-700">{{ $component->component_name }}</td>
                                    <td class="px-3 py-2 text-sm text-gray-600">{{ $component->component_type }}</td>
                                    <td class="px-3 py-2 text-right text-sm text-gray-600">{{ number_format($component->quantity, 4) }}</td>
                                    <td class="px-3 py-2 text-right text-sm text-gray-600">Rp {{ number_format($component->unit_cost, 0, ',', '.') }}</td>
                                    <td class="px-3 py-2 text-right text-sm font-semibold text-gray-900">Rp {{ number_format($component->total_cost, 0, ',', '.') }}</td>
                                    <td class="px-3 py-2 text-right">
                                        <form action="{{ route('printing.orders.components.destroy', [$order, $component]) }}" method="POST" onsubmit="return confirm('Hapus komponen ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="rounded border border-red-200 px-2 py-1 text-xs font-semibold text-red-700">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-3 py-4 text-center text-sm text-gray-500">Belum ada komponen tambahan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <div class="rounded-xl border bg-white p-5 shadow-sm">
                <h3 class="font-semibold text-gray-900">Status Produksi</h3>
                <form action="{{ route('printing.orders.status', $order) }}" method="POST" class="mt-4 space-y-3">
                    @csrf
                    @method('PATCH')
                    <select name="status" class="w-full rounded-lg border-gray-300 text-sm">
                        @foreach ($statuses as $status)
                            <option value="{{ $status }}" @selected($order->status === $status)>{{ strtoupper($status) }}</option>
                        @endforeach
                    </select>
                    <button class="w-full rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white">Update Status</button>
                </form>
            </div>

            <div class="rounded-xl border bg-white p-5 shadow-sm text-sm text-gray-700">
                <h3 class="font-semibold text-gray-900">Spesifikasi</h3>
                <ul class="mt-3 space-y-2">
                    <li>Ukuran: {{ number_format($order->width, 2) }} x {{ number_format($order->height, 2) }} {{ $order->unit }}</li>
                    <li>Qty: {{ number_format($order->qty) }}</li>
                    <li>Material: {{ $order->material?->name ?? '-' }}</li>
                    <li>Tinta: {{ $order->inkProfile?->printer_type }} {{ $order->inkProfile?->ink_type ? '(' . $order->inkProfile?->ink_type . ')' : '' }}</li>
                    <li>Items / Lembar: {{ $order->items_per_sheet ?? '-' }}</li>
                </ul>
            </div>
        </div>
    </div>
</x-app-layout>
