<x-app-layout title="Nota / Invoice Percetakan">
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-2xl font-semibold">Nota / Invoice Percetakan</h1>
        <form method="GET"><input name="search" value="{{ $search }}" placeholder="Cari order" class="rounded border-gray-300 text-sm"></form>
    </div>
    <div class="rounded-xl border bg-white p-4 overflow-x-auto">
        <table class="min-w-full text-sm"><thead><tr><th class="text-left">Order</th><th>Pelanggan</th><th>Tanggal</th><th class="text-right">Aksi</th></tr></thead><tbody>
            @foreach($orders as $order)
                <tr class="border-t"><td class="py-2">{{ $order->code ?? $order->order_number }}</td><td>{{ $order->customer?->name ?? 'Umum' }}</td><td>{{ optional($order->order_date)->format('d/m/Y') }}</td><td class="text-right space-x-3"><a href="{{ route('printing.orders.receipt',$order) }}" class="text-gray-700" target="_blank">Preview Nota</a><a href="{{ route('printing.orders.invoice',$order) }}" class="text-blue-600" target="_blank">Preview Invoice</a></td></tr>
            @endforeach
        </tbody></table>
        <div class="mt-3">{{ $orders->links() }}</div>
    </div>
</x-app-layout>
