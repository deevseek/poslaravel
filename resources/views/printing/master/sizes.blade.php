<x-app-layout title="Master Ukuran Percetakan">
    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-gray-900">Master Ukuran Percetakan</h1>
        <p class="text-sm text-gray-600">Gunakan ukuran standar untuk mempercepat input order.</p>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('success') }}</div>
    @endif

    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <h2 class="text-base font-semibold text-gray-900">Tambah Ukuran</h2>
        <form action="{{ route('printing.sizes.store') }}" method="POST" class="mt-4 grid gap-3 md:grid-cols-5">
            @csrf
            <input name="name" placeholder="Nama ukuran" class="rounded-lg border-gray-300 text-sm" required>
            <input name="width" type="number" step="0.01" placeholder="Lebar" class="rounded-lg border-gray-300 text-sm">
            <input name="height" type="number" step="0.01" placeholder="Tinggi" class="rounded-lg border-gray-300 text-sm">
            <input name="unit" placeholder="Unit" value="cm" class="rounded-lg border-gray-300 text-sm">
            <button class="rounded-lg bg-blue-600 px-3 py-2 text-sm font-semibold text-white hover:bg-blue-700">Simpan</button>
        </form>
    </div>

    <div class="mt-6 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Nama Ukuran</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Dimensi</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    @forelse($sizes as $size)
                        <tr>
                            <td class="px-4 py-3"><input form="size-update-{{ $size->id }}" name="name" value="{{ $size->name }}" class="w-full rounded-lg border-gray-300 text-sm" required></td>
                            <td class="px-4 py-3">
                                <div class="grid grid-cols-3 gap-2">
                                    <input form="size-update-{{ $size->id }}" name="width" value="{{ $size->width }}" type="number" step="0.01" class="rounded-lg border-gray-300 text-sm" placeholder="Lebar">
                                    <input form="size-update-{{ $size->id }}" name="height" value="{{ $size->height }}" type="number" step="0.01" class="rounded-lg border-gray-300 text-sm" placeholder="Tinggi">
                                    <input form="size-update-{{ $size->id }}" name="unit" value="{{ $size->unit }}" class="rounded-lg border-gray-300 text-sm" placeholder="Unit">
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-2">
                                    <form id="size-update-{{ $size->id }}" action="{{ route('printing.sizes.update', $size) }}" method="POST">@csrf @method('PUT')
                                        <button class="rounded-lg border border-blue-200 px-3 py-1.5 text-xs font-semibold text-blue-700">Update</button>
                                    </form>
                                    <form action="{{ route('printing.sizes.destroy', $size) }}" method="POST" onsubmit="return confirm('Hapus ukuran ini?')">@csrf @method('DELETE')
                                        <button class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-700">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-4 py-8 text-center text-sm text-gray-500">Belum ada ukuran tersimpan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-gray-100 px-5 py-3">{{ $sizes->links() }}</div>
    </div>
</x-app-layout>
