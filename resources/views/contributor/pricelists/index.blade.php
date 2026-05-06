<x-app-layout title="Pricelist Produk Importir" header="Pricelist Produk Importir">
    <div class="space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-sm text-slate-500">Kelola daftar harga produk dari importir dengan cepat dan rapi.</p>
            <a href="{{ route('contributor.pricelists.create') }}" class="inline-flex items-center justify-center rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700">
                + Tambah Pricelist
            </a>
        </div>

        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                {{ session('success') }}
            </div>
        @endif

        <div class="overflow-x-auto rounded-2xl border border-slate-200">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-slate-600">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Importir</th>
                        <th class="px-4 py-3 font-semibold">Produk</th>
                        <th class="px-4 py-3 font-semibold">SKU</th>
                        <th class="px-4 py-3 font-semibold">Satuan</th>
                        <th class="px-4 py-3 font-semibold">Harga</th>
                        <th class="px-4 py-3 font-semibold">Catatan</th>
                        <th class="px-4 py-3 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($pricelists as $item)
                        <tr class="align-top">
                            <td class="px-4 py-3 font-medium text-slate-800">{{ $item->importer_name }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $item->product_name }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $item->sku ?: '-' }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $item->unit ?: '-' }}</td>
                            <td class="px-4 py-3 font-semibold text-slate-900">Rp {{ number_format($item->price,0,',','.') }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $item->notes ?: '-' }}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('contributor.pricelists.edit', $item) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Edit</a>
                                    <form action="{{ route('contributor.pricelists.destroy', $item) }}" method="POST" class="inline" onsubmit="return confirm('Hapus data ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-100">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-sm text-slate-500">Belum ada data pricelist.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>
            {{ $pricelists->links() }}
        </div>
    </div>
</x-app-layout>
