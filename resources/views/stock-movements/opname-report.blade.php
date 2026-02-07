<x-app-layout title="Laporan Stock Opname">
    <div class="flex items-start justify-between mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Laporan Stock Opname</h1>
            <p class="text-gray-600">Dokumen resmi rekonsiliasi stok fisik dan sistem.</p>
        </div>
        <div class="text-right space-y-2">
            <div class="text-sm text-gray-500">Nomor Dokumen</div>
            <div class="text-lg font-semibold text-gray-900">{{ $stockOpname->document_number ?? 'DRAFT' }}</div>
            @if ($stockOpname->status === 'final')
                <a href="{{ route('stock-movements.opname.print', $stockOpname) }}" target="_blank"
                    class="inline-flex items-center justify-center rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50">
                    Cetak PDF
                </a>
            @endif
        </div>
    </div>

    <div class="mb-6 flex flex-wrap gap-3 border-b border-gray-200">
        <a href="{{ route('stock-movements.index') }}"
            class="border-b-2 px-4 py-2 text-sm font-semibold border-transparent text-gray-600 hover:text-gray-900">
            Riwayat Pergerakan
        </a>
        <a href="{{ route('stock-movements.opname') }}"
            class="border-b-2 px-4 py-2 text-sm font-semibold border-blue-600 text-blue-600">
            Stock Opname
        </a>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-semibold text-gray-900">Ringkasan Opname</h2>
            <div class="mt-4 grid gap-4 md:grid-cols-2 text-sm text-gray-700">
                <div>
                    <div class="text-xs uppercase text-gray-500">Tanggal Opname</div>
                    <div class="font-semibold text-gray-900">{{ $stockOpname->counted_at->format('d M Y') }}</div>
                </div>
                <div>
                    <div class="text-xs uppercase text-gray-500">Petugas</div>
                    <div class="font-semibold text-gray-900">{{ $stockOpname->user?->name ?? 'Tidak diketahui' }}</div>
                </div>
                <div>
                    <div class="text-xs uppercase text-gray-500">Total Produk</div>
                    <div class="font-semibold text-gray-900">{{ $stockOpname->total_products ?: $stockOpname->items->count() }}</div>
                </div>
                <div>
                    <div class="text-xs uppercase text-gray-500">Status</div>
                    <div class="font-semibold text-gray-900">{{ $stockOpname->status === 'final' ? 'Final' : 'Draft' }}</div>
                </div>
                <div>
                    <div class="text-xs uppercase text-gray-500">Total Selisih Masuk</div>
                    <div class="font-semibold text-green-700">{{ $stockOpname->total_in }}</div>
                </div>
                <div>
                    <div class="text-xs uppercase text-gray-500">Total Selisih Keluar</div>
                    <div class="font-semibold text-red-700">{{ $stockOpname->total_out }}</div>
                </div>
                <div>
                    <div class="text-xs uppercase text-gray-500">Nilai Selisih</div>
                    <div class="font-semibold text-gray-900">Rp {{ number_format($stockOpname->total_value, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>

        <div class="lg:col-span-1 rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-semibold text-gray-900">Audit Log</h2>
            <div class="mt-4 space-y-3 text-sm text-gray-700">
                @forelse ($stockOpname->logs as $log)
                    <div class="rounded-lg border border-gray-100 p-3">
                        <div class="text-xs text-gray-500">{{ $log->created_at->format('d M Y H:i') }}</div>
                        <div class="font-semibold text-gray-900">{{ $log->description }}</div>
                        <div class="text-xs text-gray-500">{{ $log->user?->name ?? 'Sistem' }}</div>
                    </div>
                @empty
                    <div class="rounded-lg border border-dashed border-gray-200 p-3 text-center text-xs text-gray-500">
                        Belum ada aktivitas.
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="mt-6 rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Detail Produk</h2>
        <div class="overflow-hidden rounded-lg border border-gray-100">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Produk</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Stok Sistem</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Stok Fisik</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Selisih</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Status</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Nilai Selisih</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    @foreach ($stockOpname->items as $item)
                        <tr>
                            <td class="px-4 py-3 font-semibold text-gray-900">{{ $item->product->name }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $item->system_stock }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $item->physical_stock }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $item->difference }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold uppercase
                                    {{ $item->status === 'sesuai' ? 'bg-green-100 text-green-700' : ($item->status === 'lebih' ? 'bg-blue-100 text-blue-700' : 'bg-red-100 text-red-700') }}">
                                    {{ ucfirst($item->status) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-gray-700">
                                Rp {{ number_format(abs($item->difference) * $item->cost_price, 0, ',', '.') }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
