<x-app-layout title="Edit Pesanan Percetakan">
    <div class="mb-6 flex items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Edit Pesanan {{ $order->code ?? $order->order_number }}</h1>
            <p class="text-sm text-gray-500">Perbarui data utama pesanan percetakan dari satu halaman yang lebih sederhana.</p>
        </div>
        <a href="{{ route('printing.show', $order) }}" class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-700">Kembali ke Detail</a>
    </div>

    <form action="{{ route('printing.orders.update', $order) }}" method="POST" class="space-y-5 rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        @csrf
        @method('PUT')

        @include('printing.orders._form', [
            'order' => $order,
            'products' => $products,
            'materials' => $materials,
            'sizes' => $sizes,
            'finishings' => $finishings,
            'customers' => $customers,
            'statuses' => $statuses,
        ])

        <div class="flex justify-end">
            <button type="submit" class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700">Update Pesanan</button>
        </div>
    </form>
</x-app-layout>
