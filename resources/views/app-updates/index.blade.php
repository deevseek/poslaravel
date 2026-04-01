<x-app-layout title="Update Aplikasi">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Update Aplikasi</h1>
            <p class="text-gray-600">Kelola informasi update aplikasi untuk tampil di landing page pusat.</p>
        </div>
        <a href="{{ route('app-updates.create') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Tambah Update</a>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('success') }}</div>
    @endif

    <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Versi</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Judul</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Tanggal</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Status</th>
                    <th class="px-6 py-3 text-right text-xs font-semibold uppercase text-gray-500">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white">
                @forelse ($updates as $update)
                    <tr>
                        <td class="px-6 py-4 text-sm text-gray-700">{{ $update->version }}</td>
                        <td class="px-6 py-4 text-sm font-semibold text-gray-900">{{ $update->title }}</td>
                        <td class="px-6 py-4 text-sm text-gray-700">{{ $update->released_at?->format('d M Y') ?? '-' }}</td>
                        <td class="px-6 py-4 text-sm">
                            @if ($update->is_published)
                                <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">Tampil</span>
                            @else
                                <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-700">Draft</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-right text-sm">
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route('app-updates.show', $update) }}" class="rounded border border-slate-200 px-3 py-1 text-xs font-semibold text-slate-700">Lihat</a>
                                <a href="{{ route('app-updates.edit', $update) }}" class="rounded border border-blue-200 px-3 py-1 text-xs font-semibold text-blue-700">Edit</a>
                                <form action="{{ route('app-updates.destroy', $update) }}" method="POST" onsubmit="return confirm('Hapus update ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded border border-red-200 px-3 py-1 text-xs font-semibold text-red-700">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-6 py-4 text-center text-sm text-gray-500">Belum ada data update aplikasi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $updates->links() }}</div>
</x-app-layout>
