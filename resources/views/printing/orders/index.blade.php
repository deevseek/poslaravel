<x-app-layout title="Pesanan Percetakan">
    <div class="mb-6 flex items-center justify-between">
        <h1 class="text-2xl font-semibold">Daftar Pesanan Percetakan</h1>
        <a href="{{ route('printing.orders.create') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white">Tambah Pesanan</a>
    </div>

    <form method="GET" class="mb-4 grid gap-2 md:grid-cols-4">
        <input name="search" value="{{ $search }}" placeholder="Cari kode / pelanggan" class="rounded-lg border-gray-300 text-sm">
        <select name="status" class="rounded-lg border-gray-300 text-sm"><option value="">Semua status produksi</option>@foreach($statuses as $st)<option value="{{ $st }}" @selected($status===$st)>{{ strtoupper($st) }}</option>@endforeach</select>
        <select name="payment_status" class="rounded-lg border-gray-300 text-sm"><option value="">Semua status bayar</option>@foreach($paymentStatuses as $st)<option value="{{ $st }}" @selected($paymentStatus===$st)>{{ strtoupper($st) }}</option>@endforeach</select>
        <button class="rounded-lg bg-gray-900 py-2 text-sm font-semibold text-white">Filter</button>
    </form>

    <div class="rounded-xl border bg-white p-5">
        <table class="min-w-full text-sm"><thead><tr class="text-left text-gray-500"><th class="py-2">Kode</th><th>Pelanggan</th><th>Status Produksi</th><th>Status Bayar</th><th class="text-right">Total</th><th class="text-right">Aksi</th></tr></thead><tbody>
            @forelse($orders as $order)
                <tr class="border-t"><td class="py-2">{{ $order->code ?? $order->order_number }}</td><td>{{ $order->customer?->name ?? 'Umum' }}</td><td>{{ $order->production_status }}</td><td>{{ $order->payment_status }}</td><td class="text-right">Rp {{ number_format($order->total ?? $order->selling_price,0,',','.') }}</td><td class="text-right space-x-2"><a class="text-blue-600" href="{{ route('printing.show',$order) }}">Detail</a><a class="text-amber-600" href="{{ route('printing.orders.edit',$order) }}">Edit</a><a class="text-gray-700" href="{{ route('printing.orders.invoice',$order) }}" target="_blank">Print</a></td></tr>
            @empty
                <tr><td colspan="6" class="py-4 text-center text-gray-500">Belum ada order.</td></tr>
            @endforelse
        </tbody></table>
        <div class="mt-4">{{ $orders->links() }}</div>
    </div>
</x-app-layout>
