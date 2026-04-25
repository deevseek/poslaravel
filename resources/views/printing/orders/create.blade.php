<x-app-layout title="Buat Pesanan Percetakan">
    <div class="mb-6 flex items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Buat Pesanan Percetakan</h1>
            <p class="text-sm text-gray-500">Modul pesanan dibuat ulang dengan form yang lebih ringkas dan fokus ke data inti transaksi.</p>
        </div>
        <a href="{{ route('printing.orders.index') }}" class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-700">Kembali ke Daftar</a>
    </div>

    <form action="{{ route('printing.orders.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5 rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        @csrf

        @include('printing.orders._form', [
            'order' => null,
            'products' => $products,
            'materials' => $materials,
            'sizes' => $sizes,
            'finishings' => $finishings,
            'customers' => $customers,
            'statuses' => $statuses,
        ])

        <div>
            <label class="mb-1 block text-sm font-medium text-gray-700">File Desain (Opsional)</label>
            <input type="file" name="design_file" accept=".pdf,.cdr,.ai,.eps,.psd,.jpg,.jpeg,.png" class="w-full rounded-lg border-gray-300 text-sm">
            <p class="mt-1 text-xs text-gray-500">Maksimal 20MB.</p>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700">Simpan Pesanan</button>
        </div>
    </form>
</x-app-layout>
