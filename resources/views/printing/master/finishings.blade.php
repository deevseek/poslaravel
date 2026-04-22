<x-app-layout title="Master Finishing Percetakan">
    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-gray-900">Master Finishing Percetakan</h1>
        <p class="text-sm text-gray-600">Kelola opsi finishing dan harga tambahan untuk setiap order.</p>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('success') }}</div>
    @endif

    <div class="grid gap-6 lg:grid-cols-12">
        <div class="lg:col-span-4">
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <h2 class="text-base font-semibold text-gray-900">Tambah Finishing</h2>
                <form action="{{ route('printing.finishings.store') }}" method="POST" class="mt-4 space-y-3">
                    @csrf
                    <input name="name" placeholder="Nama finishing" class="w-full rounded-lg border-gray-300 text-sm" required>
                    <input name="extra_price" type="number" min="0" step="0.01" placeholder="Harga tambahan" class="w-full rounded-lg border-gray-300 text-sm">
                    <button class="w-full rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Simpan Finishing</button>
                </form>
            </div>
        </div>

        <div class="lg:col-span-8">
            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Finishing</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">Harga Tambahan</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @forelse($finishings as $finishing)
                                <tr>
                                    <td class="px-4 py-3"><input form="finishing-update-{{ $finishing->id }}" name="name" value="{{ $finishing->name }}" class="w-full rounded-lg border-gray-300 text-sm"></td>
                                    <td class="px-4 py-3 text-right"><input form="finishing-update-{{ $finishing->id }}" name="extra_price" value="{{ $finishing->extra_price }}" type="number" step="0.01" min="0" class="w-36 rounded-lg border-gray-300 text-sm"></td>
                                    <td class="px-4 py-3">
                                        <div class="flex justify-end gap-2">
                                            <form id="finishing-update-{{ $finishing->id }}" action="{{ route('printing.finishings.update', $finishing) }}" method="POST">@csrf @method('PUT')
                                                <button class="rounded-lg border border-blue-200 px-3 py-1.5 text-xs font-semibold text-blue-700">Update</button>
                                            </form>
                                            <form action="{{ route('printing.finishings.destroy', $finishing) }}" method="POST" onsubmit="return confirm('Hapus finishing ini?')">@csrf @method('DELETE')
                                                <button class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-700">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="px-4 py-8 text-center text-sm text-gray-500">Belum ada data finishing.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-gray-100 px-5 py-3">{{ $finishings->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
