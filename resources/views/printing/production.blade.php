<x-app-layout title="Produksi Percetakan">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Produksi Percetakan</h1>
            <p class="text-sm text-gray-600">Kelola alur status produksi untuk setiap pesanan.</p>
        </div>
    </div>

    <form method="GET" class="mb-4 grid gap-3 sm:grid-cols-[240px_auto] sm:items-end">
        <div>
            <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Status Produksi</label>
            <select name="status" class="w-full rounded-lg border-gray-300 text-sm">
                <option value="">Semua status</option>
                @foreach($statuses as $st)
                    <option value="{{ $st }}" @selected($status===$st)>{{ strtoupper($st) }}</option>
                @endforeach
            </select>
        </div>
        <button class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-semibold text-white">Filter</button>
    </form>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Order</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Pelanggan</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Status Saat Ini</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Update Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    @forelse($orders as $order)
                        <tr>
                            <td class="px-4 py-3 font-semibold text-gray-900">{{ $order->code }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $order->customer?->name ?? 'Umum' }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold uppercase text-amber-700">{{ $order->production_status }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <form method="POST" action="{{ route('printing.orders.status',$order) }}" class="flex flex-wrap items-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <select name="production_status" class="rounded-lg border-gray-300 text-xs">
                                        @foreach($statuses as $st)
                                            <option value="{{ $st }}" @selected($order->production_status===$st)>{{ strtoupper($st) }}</option>
                                        @endforeach
                                    </select>
                                    <button class="rounded-lg border border-blue-200 px-3 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-50">Simpan</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-8 text-center text-sm text-gray-500">Belum ada order produksi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-gray-100 px-5 py-3">{{ $orders->links() }}</div>
    </div>
</x-app-layout>
