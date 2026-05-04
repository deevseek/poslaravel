<x-app-layout title="Tanda Terima / Invoice Percetakan">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Tanda Terima / Invoice Percetakan</h1>
            <p class="text-sm text-gray-600">Akses cepat untuk preview/cetak invoice berdasarkan catatan pembayaran order.</p>
        </div>
        <form method="GET" class="w-full sm:w-auto">
            <input name="search" value="{{ $search }}" placeholder="Cari kode order / pelanggan" class="w-full rounded-lg border-gray-300 text-sm sm:w-72">
        </form>
    </div>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Order</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Pelanggan</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Tanggal</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    @forelse($orders as $order)
                        <tr>
                            <td class="px-4 py-3 font-semibold text-gray-900">{{ $order->code ?? $order->order_number }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $order->customer?->name ?? 'Umum' }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ optional($order->order_date)->format('d/m/Y') }}</td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('printing.orders.receipt',$order) }}" class="rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50" target="_blank">Preview Tanda Terima</a>
                                    <a href="{{ route('printing.orders.invoice',$order) }}" class="rounded-lg border border-blue-200 px-3 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-50" target="_blank">Preview Invoice</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-8 text-center text-sm text-gray-500">Belum ada order untuk dicetak.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-gray-100 px-5 py-3">{{ $orders->links() }}</div>
    </div>
</x-app-layout>
