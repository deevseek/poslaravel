<x-app-layout title="Tambah Produk / Layanan Percetakan">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Tambah Produk / Layanan</h1>
            <p class="text-sm text-gray-600">Halaman terpisah untuk create produk/layanan percetakan.</p>
        </div>
        <a href="{{ route('printing.master.products.index') }}" class="inline-flex items-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Kembali ke Daftar</a>
    </div>

    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <form action="{{ route('printing.products.store') }}" method="POST" class="space-y-4">
            @csrf

            @include('printing.master.partials.product-form-fields', [
                'product' => null,
                'categories' => $categories,
                'formIdPrefix' => 'create',
                'submitText' => 'Simpan Produk',
                'method' => 'POST',
            ])
        </form>
    </div>
</x-app-layout>
