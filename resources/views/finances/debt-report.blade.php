<x-app-layout title="Laporan Hutang Piutang">
    <div class="space-y-6">
        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-gray-900">Laporan Hutang Piutang</h1>
                <p class="text-sm text-gray-600">Ringkasan hutang supplier dan piutang customer per periode.</p>
            </div>
            <form method="GET" class="flex items-center gap-2">
                <input type="month" name="month" value="{{ $month }}" class="rounded-lg border-gray-300 text-sm">
                <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Filter</button>
            </form>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <div class="rounded-2xl border border-emerald-100 bg-emerald-50 p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Total Piutang Customer</p>
                <p class="mt-2 text-2xl font-bold text-emerald-900">Rp {{ number_format($customerDebt, 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl border border-rose-100 bg-rose-50 p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-rose-700">Total Hutang Supplier</p>
                <p class="mt-2 text-2xl font-bold text-rose-900">Rp {{ number_format($supplierDebt, 0, ',', '.') }}</p>
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                    <tr>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Arah</th>
                        <th class="px-4 py-3">Catatan</th>
                        <th class="px-4 py-3 text-right">Nominal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($entries as $entry)
                        <tr>
                            <td class="px-4 py-3 text-gray-700">{{ optional($entry->recorded_at)->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $entry->debt_direction === 'in' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                    {{ $entry->debt_direction === 'in' ? 'Piutang' : 'Hutang' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-gray-600">{{ $entry->note ?: '-' }}</td>
                            <td class="px-4 py-3 text-right font-semibold text-gray-900">Rp {{ number_format((float) $entry->nominal, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-8 text-center text-gray-500">Tidak ada data hutang/piutang pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $entries->links() }}
    </div>
</x-app-layout>
