<x-app-layout title="Official Partner">
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Official Partner</h1>
            <p class="text-gray-600">Kelola tenant yang ditampilkan sebagai partner resmi di landing page.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('tenants.index') }}" class="inline-flex items-center justify-center rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                Kembali ke Tenant
            </a>
            <a href="{{ route('tenants.official-partners.create') }}" class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700">
                Tambah Partner
            </a>
        </div>
    </div>

    <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Logo</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Partner</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Tenant</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Status</th>
                    <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white">
                @forelse ($partners as $partner)
                    <tr>
                        <td class="px-6 py-4">
                            @if ($partner->official_partner_logo_path)
                                <img src="{{ Storage::disk('public')->url($partner->official_partner_logo_path) }}" alt="Logo {{ $partner->official_partner_name ?: $partner->name }}" class="h-12 w-20 rounded border border-gray-100 bg-white object-contain p-1">
                            @else
                                <div class="flex h-12 w-20 items-center justify-center rounded border border-dashed border-gray-300 bg-gray-50 text-xs text-gray-400">No logo</div>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            <div class="font-semibold text-gray-900">{{ $partner->official_partner_name ?: '-' }}</div>
                            <div class="text-xs text-gray-500">Akan tampil jika tenant aktif, nama partner terisi, dan logo tersedia.</div>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-700">
                            <div class="font-medium">{{ $partner->name }}</div>
                            <div class="text-xs text-gray-500">{{ $partner->subdomain }}.{{ config('app.domain', 'contoh.com') }}</div>
                        </td>
                        <td class="px-6 py-4">
                            <span class="inline-flex rounded-full px-2 py-1 text-xs font-semibold {{ $partner->status === 'active' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' }}">
                                {{ $partner->status === 'active' ? 'Aktif' : 'Ditangguhkan' }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex justify-end gap-3">
                                <a href="{{ route('tenants.official-partners.edit', $partner) }}" class="text-sm font-semibold text-blue-600 hover:text-blue-900">Edit</a>
                                <form action="{{ route('tenants.official-partners.destroy', $partner) }}" method="POST" data-confirm="Hapus official partner ini dari landing page?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-sm font-semibold text-red-600 hover:text-red-900">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-12 text-center text-sm text-gray-500">
                            Belum ada official partner. Klik tombol Tambah Partner untuk membuat data partner baru.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $partners->links() }}
    </div>
</x-app-layout>
