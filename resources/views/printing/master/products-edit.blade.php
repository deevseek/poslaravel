<x-app-layout title="Edit Produk / Layanan Percetakan">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Edit Produk / Layanan</h1>
            <p class="text-sm text-gray-600">Perbarui data produk/layanan percetakan.</p>
        </div>
        <a href="{{ route('printing.master.products.index') }}" class="inline-flex items-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Kembali ke Daftar</a>
    </div>

    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <form action="{{ route('printing.products.update', $product) }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')

            @include('printing.master.partials.product-form-fields', [
                'product' => $product,
                'categories' => $categories,
                'formIdPrefix' => 'edit-'.$product->id,
                'submitText' => 'Simpan Perubahan',
                'method' => 'PUT',
            ])
        </form>
    </div>
</x-app-layout>
