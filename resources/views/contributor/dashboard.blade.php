<x-app-layout title="Dashboard Contributor" header="Dashboard Contributor">
    <div class="space-y-5">
        <p class="text-sm text-slate-500">Modul khusus contributor untuk memantau Pricelist Gateway (gabungan upload semua user).</p>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <p class="text-sm text-slate-500">Total Pricelist</p>
                <p class="mt-1 text-2xl font-bold text-slate-900">{{ number_format($totalPricelists, 0, ',', '.') }}</p>
            </div>
            <a href="{{ route('contributor.pricelists.index') }}" class="rounded-2xl border border-blue-200 bg-blue-50 p-5 transition hover:bg-blue-100">
                <p class="text-sm text-blue-700">Pricelist Gateway</p>
                <p class="mt-1 text-lg font-semibold text-blue-900">Kelola Pricelist Bersama</p>
            </a>
        
            <a href="{{ route('contributor.users.index') }}" class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 transition hover:bg-emerald-100">
                <p class="text-sm text-emerald-700">Modul User</p>
                <p class="mt-1 text-lg font-semibold text-emerald-900">Kelola User</p>
            </a>
            <a href="{{ route('contributor.roles.index') }}" class="rounded-2xl border border-indigo-200 bg-indigo-50 p-5 transition hover:bg-indigo-100">
                <p class="text-sm text-indigo-700">Modul Role</p>
                <p class="mt-1 text-lg font-semibold text-indigo-900">Kelola Role</p>
            </a>

        </div>

        <div class="rounded-2xl border border-slate-200 overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-slate-600">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Importir</th>
                        <th class="px-4 py-3 font-semibold">Produk</th>
                        <th class="px-4 py-3 font-semibold">Harga</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($latestPricelists as $item)
                        <tr>
                            <td class="px-4 py-3">{{ $item->importer_name }}</td>
                            <td class="px-4 py-3">{{ $item->product_name }}</td>
                            <td class="px-4 py-3 font-semibold">Rp {{ number_format($item->price,0,',','.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-4 py-8 text-center text-slate-500">Belum ada data pricelist.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
