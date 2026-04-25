<x-app-layout title="Daftar Kategori">
    <div class="mb-6 flex items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Kategori</h1>
            <p class="text-gray-600">Kelola kategori produk untuk memudahkan pengelompokan.</p>
        </div>
        <a href="{{ route('categories.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-3 py-2 text-xs font-semibold text-white shadow hover:bg-blue-700 sm:px-4 sm:text-sm">
            ➕
            <span>Tambah Kategori</span>
        </a>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    @if (session('csv_success'))
        <div class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('csv_success') }}
        </div>
    @endif

    @if (session('csv_errors'))
        <div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">
            <p class="font-semibold">Beberapa baris gagal diimpor:</p>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                @foreach (session('csv_errors') as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="mb-6 rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
        <div class="mb-3 flex items-center justify-between">
            <div>
                <h2 class="text-sm font-semibold text-gray-900">Upload CSV/XLSX Kategori</h2>
                <p class="mt-1 text-xs text-gray-500">Format kolom: <span class="font-semibold">name</span>, <span class="font-semibold">description</span> (opsional).</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ asset('Template_Kategori.csv') }}" download class="inline-flex items-center gap-1 rounded-lg border border-green-600 px-3 py-2 text-xs font-semibold text-green-600 hover:bg-green-50">
                    📥 CSV
                </a>
                <a href="{{ asset('Template_Kategori.xlsx') }}" download class="inline-flex items-center gap-1 rounded-lg border border-green-600 px-3 py-2 text-xs font-semibold text-green-600 hover:bg-green-50">
                    📥 XLSX
                </a>
            </div>
        </div>
        <form action="{{ route('categories.import') }}" method="POST" enctype="multipart/form-data" class="mt-3 flex flex-wrap items-center gap-3">
            @csrf
            <input type="file" name="csv" accept=".csv,.xlsx,.xls,text/csv" required class="w-full max-w-xs rounded-lg border border-gray-300 text-sm text-gray-700 file:mr-3 file:rounded-lg file:border-0 file:bg-gray-100 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-gray-700 hover:file:bg-gray-200" />
            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700">Upload File</button>
        </form>
    </div>

    <div class="mb-4 flex items-center gap-2 md:hidden">
        <div class="relative flex-1">
            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-gray-400">🔍</span>
            <input type="text" value="" placeholder="Cari kategori..." class="w-full rounded-lg border border-gray-300 py-2 pl-9 pr-3 text-sm text-gray-700 shadow-sm focus:border-blue-500 focus:ring-blue-500" />
        </div>
        <button type="button" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-gray-300 text-sm text-gray-500" aria-label="Filter kategori">
            ⏷
        </button>
    </div>

    <div class="space-y-2.5 md:hidden">
        @forelse ($categories as $category)
            <div class="rounded-xl border border-gray-200 bg-white px-3 py-2.5 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-gray-900">{{ $category->name }}</p>
                        <p class="mt-0.5 text-xs text-gray-500">{{ $category->description ?? 'Kategori tanpa deskripsi.' }}</p>
                    </div>
                    <a href="{{ route('categories.show', $category) }}" class="text-xs font-semibold text-gray-400">›</a>
                </div>
                <div class="mt-2 flex items-center justify-end gap-1.5">
                    <a href="{{ route('categories.show', $category) }}" class="inline-flex h-7 w-7 items-center justify-center rounded-md border border-gray-200 text-xs text-gray-600" aria-label="Detail kategori">👁️</a>
                    <a href="{{ route('categories.edit', $category) }}" class="inline-flex h-7 w-7 items-center justify-center rounded-md border border-blue-200 text-xs text-blue-600" aria-label="Edit kategori">✏️</a>
                    <form action="{{ route('categories.destroy', $category) }}" method="POST" data-confirm="Hapus kategori ini?">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="inline-flex h-7 w-7 items-center justify-center rounded-md border border-red-200 text-xs text-red-600" aria-label="Hapus kategori">🗑️</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="rounded-xl border border-dashed border-gray-300 bg-white p-6 text-center text-sm text-gray-500">
                Belum ada data kategori.
            </div>
        @endforelse
    </div>

    <div class="hidden overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm md:block">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Nama</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Deskripsi</th>
                    <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white">
                @forelse ($categories as $category)
                    <tr>
                        <td class="px-6 py-4 text-sm font-medium text-gray-900">{{ $category->name }}</td>
                        <td class="px-6 py-4 text-sm text-gray-600">{{ $category->description ?? '-' }}</td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route('categories.show', $category) }}" class="rounded-lg border border-gray-200 px-3 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-50">Detail</a>
                                <a href="{{ route('categories.edit', $category) }}" class="rounded-lg border border-blue-200 px-3 py-1 text-xs font-semibold text-blue-700 hover:bg-blue-50">Edit</a>
                                <form action="{{ route('categories.destroy', $category) }}" method="POST" data-confirm="Hapus kategori ini?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg border border-red-200 px-3 py-1 text-xs font-semibold text-red-700 hover:bg-red-50">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="px-6 py-4 text-center text-sm text-gray-500">Belum ada data kategori.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $categories->links() }}
    </div>
</x-app-layout>
