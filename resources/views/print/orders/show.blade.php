<x-app-layout title="Detail Order Percetakan">
    <div class="space-y-6">
        <div class="flex items-start justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-slate-900">Detail Order {{ $order->order_number }}</h1>
                <p class="text-sm text-slate-500">Informasi lengkap produksi dan biaya.</p>
            </div>
            <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $statusClasses[$order->status] ?? 'bg-slate-100 text-slate-700' }}">{{ $order->status }}</span>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">Customer Info</h2>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">Nama</dt><dd class="font-medium">{{ $order->customer?->name ?? 'Customer Umum' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Order Number</dt><dd class="font-medium">{{ $order->order_number }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Tanggal</dt><dd class="font-medium">{{ $order->created_at?->format('d M Y H:i') }}</dd></div>
                </dl>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">Product Info</h2>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">Product</dt><dd class="font-medium">{{ $order->product?->name ?? '-' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Size</dt><dd class="font-medium">{{ $order->width }} x {{ $order->height }} {{ $order->unit }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Qty</dt><dd class="font-medium">{{ $order->qty }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Material</dt><dd class="font-medium">{{ $order->material?->name ?? '-' }}</dd></div>
                </dl>
            </div>
        </div>


        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">Komponen Produksi</h2>
            <ul class="space-y-2 text-sm">
                @forelse($order->components as $component)
                    <li class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2">
                        <span>{{ $component->component_name }} <span class="text-xs text-slate-500">({{ $component->component_type }})</span></span>
                        <span class="font-medium">{{ number_format((float) $component->quantity, 2) }}</span>
                    </li>
                @empty
                    <li class="text-slate-500">Tidak ada komponen tersimpan.</li>
                @endforelse
            </ul>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">Calculation</h2>
            <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                <div class="rounded-lg bg-slate-50 p-3"><p class="text-xs text-slate-500">Area</p><p class="font-semibold">{{ number_format((float) $order->total_area, 2) }} m²</p></div>
                <div class="rounded-lg bg-slate-50 p-3"><p class="text-xs text-slate-500">Material Usage</p><p class="font-semibold">{{ number_format((float) $order->total_material_usage, 2) }}</p></div>
                <div class="rounded-lg bg-slate-50 p-3"><p class="text-xs text-slate-500">Ink Usage</p><p class="font-semibold">{{ number_format((float) $order->estimated_ink_usage, 2) }} ml</p></div>
                <div class="rounded-lg bg-slate-50 p-3"><p class="text-xs text-slate-500">Profit</p><p class="font-semibold text-emerald-700">Rp {{ number_format((float) $order->profit, 0, ',', '.') }}</p></div>
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">Cost Breakdown</h2>
            <div class="space-y-2 text-sm">
                <div class="flex justify-between"><span>Material Cost</span><span>Rp {{ number_format((float) $order->material_cost, 0, ',', '.') }}</span></div>
                <div class="flex justify-between"><span>Ink Cost</span><span>Rp {{ number_format((float) $order->ink_cost, 0, ',', '.') }}</span></div>
                <div class="flex justify-between"><span>Inventory Cost</span><span>Rp {{ number_format((float) $order->inventory_cost, 0, ',', '.') }}</span></div>
                <div class="flex justify-between"><span>Operator Cost</span><span>Rp {{ number_format((float) $order->operator_cost, 0, ',', '.') }}</span></div>
                <div class="flex justify-between"><span>Finishing Cost</span><span>Rp {{ number_format((float) $order->finishing_cost, 0, ',', '.') }}</span></div>
                <div class="flex justify-between border-t border-slate-200 pt-2 font-semibold"><span>Total Cost</span><span>Rp {{ number_format((float) $order->production_cost, 0, ',', '.') }}</span></div>
                <div class="flex justify-between font-semibold text-emerald-700"><span>Profit</span><span>Rp {{ number_format((float) $order->profit, 0, ',', '.') }}</span></div>
            </div>
        </div>
    </div>
</x-app-layout>
