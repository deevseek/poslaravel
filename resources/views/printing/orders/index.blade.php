<x-app-layout title="Pesanan Percetakan">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold">Daftar Pesanan Percetakan</h1>
            <p class="text-sm text-gray-500">Pantau alur dari order masuk, proses produksi, hingga serah/kirim ke pelanggan.</p>
        </div>
        <a href="{{ route('printing.orders.create') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white">Tambah Pesanan</a>
    </div>

    <div class="mb-5 grid gap-3 md:grid-cols-4">
        <div class="rounded-xl border bg-white p-4">
            <p class="text-xs uppercase tracking-wide text-gray-500">Total Order (Filter)</p>
            <p class="mt-1 text-2xl font-semibold text-gray-900">{{ $summary['total'] }}</p>
        </div>
        <div class="rounded-xl border bg-white p-4">
            <p class="text-xs uppercase tracking-wide text-gray-500">Belum Lunas</p>
            <p class="mt-1 text-2xl font-semibold text-amber-600">{{ $summary['belum_lunas'] }}</p>
        </div>
        <div class="rounded-xl border bg-white p-4">
            <p class="text-xs uppercase tracking-wide text-gray-500">Dalam Produksi</p>
            <p class="mt-1 text-2xl font-semibold text-blue-600">{{ $summary['dalam_produksi'] }}</p>
        </div>
        <div class="rounded-xl border bg-white p-4">
            <p class="text-xs uppercase tracking-wide text-gray-500">Siap Diserahkan</p>
            <p class="mt-1 text-2xl font-semibold text-emerald-600">{{ $summary['siap_serah'] }}</p>
        </div>
    </div>

    <form method="GET" class="mb-4 grid gap-2 rounded-xl border bg-white p-3 md:grid-cols-5">
        <input name="search" value="{{ $search }}" placeholder="Cari kode / pelanggan" class="rounded-lg border-gray-300 text-sm">
        <select name="status" class="rounded-lg border-gray-300 text-sm">
            <option value="">Semua status produksi</option>
            @foreach($statuses as $st)
                <option value="{{ $st }}" @selected($status===$st)>{{ $statusLabels[$st] ?? strtoupper($st) }}</option>
            @endforeach
        </select>
        <select name="payment_status" class="rounded-lg border-gray-300 text-sm">
            <option value="">Semua status pembayaran</option>
            @foreach($paymentStatuses as $st)
                <option value="{{ $st }}" @selected($paymentStatus===$st)>{{ $paymentStatusLabels[$st] ?? strtoupper($st) }}</option>
            @endforeach
        </select>
        <button class="rounded-lg bg-gray-900 py-2 text-sm font-semibold text-white">Terapkan Filter</button>
        <a href="{{ route('printing.orders.index') }}" class="inline-flex items-center justify-center rounded-lg border py-2 text-sm font-semibold text-gray-700">Reset</a>
    </form>

    <div class="overflow-hidden rounded-xl border bg-white">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-left text-gray-500">
                    <tr>
                        <th class="px-4 py-3">Kode & Tanggal</th>
                        <th class="px-4 py-3">Pelanggan</th>
                        <th class="px-4 py-3">Alur Produksi</th>
                        <th class="px-4 py-3">Pembayaran</th>
                        <th class="px-4 py-3 text-right">Nilai Order</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                        <tr class="border-t align-top">
                            <td class="px-4 py-3">
                                <p class="font-semibold text-gray-900">{{ $order->code ?? $order->order_number }}</p>
                                <p class="text-xs text-gray-500">Order: {{ optional($order->order_date)->format('d M Y') ?? '-' }}</p>
                                <p class="text-xs text-gray-500">Deadline: {{ optional($order->deadline)->format('d M Y') ?? '-' }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-medium text-gray-800">{{ $order->customer?->name ?? 'Pelanggan Umum' }}</p>
                                <p class="text-xs text-gray-500">{{ $deliveryStatusLabels[$order->delivery_status] ?? strtoupper($order->delivery_status ?? '-') }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <span class="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700">
                                    {{ $statusLabels[$order->production_status] ?? strtoupper($order->production_status ?? '-') }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700">
                                    {{ $paymentStatusLabels[$order->payment_status] ?? strtoupper($order->payment_status ?? '-') }}
                                </span>
                                <p class="mt-1 text-xs text-gray-500">
                                    Sisa: Rp {{ number_format((float) $order->remaining_amount,0,',','.') }}
                                </p>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <p class="font-semibold text-gray-900">Rp {{ number_format((float) ($order->total ?? $order->selling_price),0,',','.') }}</p>
                                <p class="text-xs text-gray-500">Dibayar: Rp {{ number_format((float) $order->paid_amount,0,',','.') }}</p>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="space-x-2">
                                    <a class="font-semibold text-blue-600 hover:underline" href="{{ route('printing.show',$order) }}">Detail</a>
                                    <a class="font-semibold text-amber-600 hover:underline" href="{{ route('printing.orders.edit',$order) }}">Edit</a>
                                    <a class="font-semibold text-gray-700 hover:underline" href="{{ route('printing.orders.invoice',$order) }}" target="_blank">Invoice</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-6 text-center text-gray-500">Belum ada order.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t px-4 py-3">{{ $orders->links() }}</div>
    </div>
</x-app-layout>
