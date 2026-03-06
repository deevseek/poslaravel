<x-app-layout title="Dashboard Percetakan">
    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="flex items-center gap-2 text-2xl font-semibold text-slate-900"><i data-lucide="layout-dashboard" class="h-6 w-6 text-blue-600"></i>Dashboard Percetakan</h1>
                <p class="text-sm text-slate-500">Ringkasan operasional modul Profesional Servis.</p>
            </div>
            <a href="{{ route('print.orders.index') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">+ Order Baru</a>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-5">
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs uppercase tracking-wide text-slate-500">Orders Today</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ $orderToday }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs uppercase tracking-wide text-slate-500">Orders In Production</p>
                <p class="mt-2 text-2xl font-bold text-amber-600">{{ $orderProcess }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs uppercase tracking-wide text-slate-500">Orders Completed</p>
                <p class="mt-2 text-2xl font-bold text-emerald-600">{{ $orderDone }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs uppercase tracking-wide text-slate-500">Today's Revenue</p>
                <p class="mt-2 text-xl font-bold text-slate-900">Rp {{ number_format($todayRevenue, 0, ',', '.') }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs uppercase tracking-wide text-slate-500">Estimated Profit</p>
                <p class="mt-2 text-xl font-bold text-violet-600">Rp {{ number_format($estimatedProfit, 0, ',', '.') }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-lg font-semibold text-slate-900">Material Low Stock</h2>
                    <a href="{{ route('print.materials.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700">Kelola Material</a>
                </div>
                <div class="space-y-2">
                    @forelse($lowMaterials as $material)
                        <div class="flex items-center justify-between rounded-lg bg-red-50 px-3 py-2">
                            <div>
                                <p class="text-sm font-medium text-slate-800">{{ $material->name }}</p>
                                <p class="text-xs text-slate-500">{{ $material->material_type }}</p>
                            </div>
                            <span class="rounded-full bg-red-100 px-2 py-1 text-xs font-semibold text-red-700">
                                {{ $material->stock_qty }} {{ $material->unit }}
                            </span>
                        </div>
                    @empty
                        <p class="rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-700">Semua material dalam stok aman.</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-lg font-semibold text-slate-900">Recent Orders</h2>
                    <a href="{{ route('print.orders.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700">Lihat Semua</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="border-b border-slate-200 text-left text-xs uppercase tracking-wide text-slate-500">
                                <th class="pb-2">Order</th>
                                <th class="pb-2">Customer</th>
                                <th class="pb-2">Product</th>
                                <th class="pb-2 text-right">Harga</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($recentOrders as $order)
                                <tr>
                                    <td class="py-2 font-medium text-slate-800">{{ $order->order_number }}</td>
                                    <td class="py-2">{{ $order->customer?->name ?? 'Umum' }}</td>
                                    <td class="py-2">{{ $order->product?->name ?? '-' }}</td>
                                    <td class="py-2 text-right">Rp {{ number_format((float) $order->selling_price, 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-3 text-center text-slate-500">Belum ada order.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
<script src="https://unpkg.com/lucide@latest"></script>
<script>lucide.createIcons();</script>
