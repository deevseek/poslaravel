<x-app-layout title="Master Produk / Layanan Percetakan">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Master Produk / Layanan</h1>
            <p class="text-sm text-gray-600">Form create/edit disusun seperti layout produk percetakan pada screenshot.</p>
        </div>
        <a href="{{ route('printing.index') }}" class="inline-flex items-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Kembali ke Dashboard</a>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('success') }}</div>
    @endif

    <div class="space-y-6">
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <h2 class="text-base font-semibold text-gray-900">Create Produk / Layanan</h2>
            <form action="{{ route('printing.products.store') }}" method="POST" class="mt-4 space-y-4">
                @csrf

                @include('printing.master.partials.product-form-fields', [
                    'product' => null,
                    'formIdPrefix' => 'create',
                    'submitText' => 'Simpan Produk',
                    'method' => 'POST',
                ])
            </form>
        </div>

        <div class="space-y-4">
            @forelse($products as $product)
                <details class="rounded-xl border border-gray-200 bg-white shadow-sm" @if(request('edit') == $product->id) open @endif>
                    <summary class="cursor-pointer list-none px-5 py-4">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="text-sm font-semibold text-gray-900">{{ $product->name }}</p>
                                <p class="text-xs text-gray-500">{{ $product->category }} • {{ $product->unit ?: 'tanpa satuan' }} • Rp {{ number_format((float) $product->base_price, 0, ',', '.') }}</p>
                            </div>
                            <span class="rounded border border-blue-200 bg-blue-50 px-2 py-1 text-xs font-semibold text-blue-700">Edit</span>
                        </div>
                    </summary>
                    <div class="border-t border-gray-100 px-5 py-4">
                        <form action="{{ route('printing.products.update', $product) }}" method="POST" class="space-y-4">
                            @csrf
                            @method('PUT')

                            @include('printing.master.partials.product-form-fields', [
                                'product' => $product,
                                'formIdPrefix' => 'edit-'.$product->id,
                                'submitText' => 'Simpan Perubahan',
                                'method' => 'PUT',
                            ])
                        </form>

                        <form action="{{ route('printing.products.destroy', $product) }}" method="POST" class="mt-3" onsubmit="return confirm('Hapus produk ini?')">
                            @csrf
                            @method('DELETE')
                            <button class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-50">Hapus Produk</button>
                        </form>
                    </div>
                </details>
            @empty
                <div class="rounded-xl border border-dashed border-gray-300 bg-white px-4 py-8 text-center text-sm text-gray-500">Belum ada produk/layanan percetakan.</div>
            @endforelse
        </div>

        <div class="border-t border-gray-100 px-1 py-3">
            {{ $products->links() }}
        </div>
    </div>
</x-app-layout>
