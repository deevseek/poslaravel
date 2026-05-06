<x-app-layout title="Share Pricelist" header="Share Pricelist">
    <div class="space-y-6">
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <h2 class="text-base font-semibold text-slate-900">Pilih User Upload</h2>
            <p class="mt-1 text-sm text-slate-500">Klik nama user untuk melihat daftar pricelist yang pernah di-upload user tersebut.</p>

            <div class="mt-4 flex flex-wrap gap-2">
                <a href="{{ route('contributor.pricelists.share') }}"
                    class="rounded-lg border px-3 py-1.5 text-sm font-semibold {{ $selectedUserId === '' ? 'border-blue-300 bg-blue-50 text-blue-700' : 'border-slate-300 text-slate-700 hover:bg-slate-50' }}">
                    Semua User
                </a>
                @foreach($users as $user)
                    <a href="{{ route('contributor.pricelists.share', ['user_id' => $user->id]) }}"
                        class="rounded-lg border px-3 py-1.5 text-sm font-semibold {{ $selectedUserId === (string) $user->id ? 'border-blue-300 bg-blue-50 text-blue-700' : 'border-slate-300 text-slate-700 hover:bg-slate-50' }}">
                        {{ $user->name }}
                        <span class="ml-1 text-xs text-slate-500">({{ $user->uploaded_pricelists_count }})</span>
                    </a>
                @endforeach
            </div>
        </div>

        <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-left">Tanggal Upload</th>
                        <th class="px-4 py-3 text-left">Uploader</th>
                        <th class="px-4 py-3 text-left">Merk</th>
                        <th class="px-4 py-3 text-left">Type</th>
                        <th class="px-4 py-3 text-left">Detail</th>
                        <th class="px-4 py-3 text-right">Harga</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($pricelists as $item)
                        <tr>
                            <td class="px-4 py-3 text-slate-700">{{ optional($item->created_at)->format('d M Y H:i') }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $item->uploader?->name ?? '-' }}</td>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $item->importer_name }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $item->product_name }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $item->notes ?? '-' }}</td>
                            <td class="px-4 py-3 text-right font-semibold text-slate-900">{{ number_format((float) $item->price, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-sm text-slate-600">Belum ada data untuk filter user ini.</td>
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
