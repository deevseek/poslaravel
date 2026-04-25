<x-app-layout title="Daftar Supplier">
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-semibold text-gray-900 sm:text-2xl">Suppliers</h1>
            <p class="text-sm text-gray-600 sm:text-base">Kelola pemasok barang dan layanan.</p>
        </div>
        @permission('supplier.manage')
            <a href="{{ route('suppliers.create') }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700 sm:w-auto">
                ➕
                <span>Tambah Supplier</span>
            </a>
        @endpermission
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    <form action="{{ route('suppliers.index') }}" method="GET" class="mb-4">
        <div class="flex flex-wrap items-center gap-3">
            <div class="w-full sm:w-80">
                <label for="supplier-search" class="sr-only">Cari supplier</label>
                <input
                    id="supplier-search"
                    name="search"
                    type="text"
                    value="{{ $search }}"
                    placeholder="Cari nama, kontak, email, telepon, atau alamat"
                    class="w-full rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                />
            </div>
            <button type="submit" class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-gray-800">
                Cari
            </button>
            @if ($search)
                <a href="{{ route('suppliers.index') }}" class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-50">
                    Reset
                </a>
            @endif
        </div>
    </form>

    <div class="space-y-3 sm:hidden">
        @forelse ($suppliers as $supplier)
            <article class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-semibold text-gray-900">{{ $supplier->name }}</h3>
                        <p class="text-xs text-gray-500">{{ $supplier->contact_person ?? '-' }}</p>
                    </div>
                    @permission('supplier.manage')
                        <a href="{{ route('suppliers.show', $supplier) }}" class="rounded-md border border-gray-200 px-2 py-1 text-[11px] font-semibold text-gray-600">
                            ⋮
                        </a>
                    @endpermission
                </div>

                <div class="mt-2 space-y-1 text-xs text-gray-600">
                    <p>{{ $supplier->email ?? '-' }}</p>
                    <x-wa-link :phone="$supplier->phone" class="text-gray-600" />
                </div>

                @permission('supplier.manage')
                    <div class="mt-3 flex items-center gap-2">
                        <a href="{{ route('suppliers.show', $supplier) }}" class="rounded-lg border border-gray-200 px-3 py-1 text-xs font-semibold text-gray-700">Detail</a>
                        <a href="{{ route('suppliers.edit', $supplier) }}" class="rounded-lg border border-blue-200 px-3 py-1 text-xs font-semibold text-blue-700">Edit</a>
                        <form action="{{ route('suppliers.destroy', $supplier) }}" method="POST" data-confirm="Hapus supplier ini?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-lg border border-red-200 px-3 py-1 text-xs font-semibold text-red-700">Hapus</button>
                        </form>
                    </div>
                @endpermission
            </article>
        @empty
            <div class="rounded-lg border border-gray-200 bg-white px-4 py-6 text-center text-sm text-gray-500 shadow-sm">
                Belum ada data supplier.
            </div>
        @endforelse
    </div>

    <div class="hidden overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm sm:block">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Nama</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Kontak</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Email</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Telepon</th>
                    @permission('supplier.manage')
                        <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Aksi</th>
                    @endpermission
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white">
                @forelse ($suppliers as $supplier)
                    <tr>
                        <td class="px-6 py-4 text-sm font-medium text-gray-900">{{ $supplier->name }}</td>
                        <td class="px-6 py-4 text-sm text-gray-600">{{ $supplier->contact_person ?? '-' }}</td>
                        <td class="px-6 py-4 text-sm text-gray-600">{{ $supplier->email ?? '-' }}</td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            <x-wa-link :phone="$supplier->phone" class="text-gray-600 hover:text-gray-800" />
                        </td>
                        @permission('supplier.manage')
                            <td class="px-6 py-4 text-sm text-gray-600">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('suppliers.show', $supplier) }}" class="rounded-lg border border-gray-200 px-3 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-50">Detail</a>
                                    <a href="{{ route('suppliers.print', $supplier) }}" class="rounded-lg border border-emerald-200 px-3 py-1 text-xs font-semibold text-emerald-700 hover:bg-emerald-50">Cetak</a>
                                    <a href="{{ route('suppliers.edit', $supplier) }}" class="rounded-lg border border-blue-200 px-3 py-1 text-xs font-semibold text-blue-700 hover:bg-blue-50">Edit</a>
                                    <form action="{{ route('suppliers.destroy', $supplier) }}" method="POST" data-confirm="Hapus supplier ini?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-red-200 px-3 py-1 text-xs font-semibold text-red-700 hover:bg-red-50">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        @endpermission
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-4 text-center text-sm text-gray-500">Belum ada data supplier.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $suppliers->links() }}
    </div>
</x-app-layout>
