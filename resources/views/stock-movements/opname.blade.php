<x-app-layout title="Stock Opname">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Pergerakan Stok</h1>
            <p class="text-gray-600">Lakukan stock opname dan rekonsiliasi stok sistem.</p>
        </div>
    </div>

    <div class="mb-6 flex flex-wrap gap-3 border-b border-gray-200">
        <a href="{{ route('stock-movements.index') }}"
            class="border-b-2 px-4 py-2 text-sm font-semibold {{ request()->routeIs('stock-movements.index') ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-600 hover:text-gray-900' }}">
            Riwayat Pergerakan
        </a>
        <a href="{{ route('stock-movements.opname') }}"
            class="border-b-2 px-4 py-2 text-sm font-semibold {{ request()->routeIs('stock-movements.opname*') ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-600 hover:text-gray-900' }}">
            Stock Opname
        </a>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Input Stock Opname</h2>
                    <p class="text-sm text-gray-600">Masukkan stok fisik untuk menyimpan draft stock opname.</p>
                </div>
            </div>

            <form action="{{ route('stock-movements.opname.store') }}" method="POST" class="mt-4 space-y-4">
                @csrf
                <div class="overflow-hidden rounded-lg border border-gray-100">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Produk</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Stok Sistem</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Stok Fisik</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Selisih</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @foreach ($products as $product)
                                <tr data-stock-row data-system="{{ $product->stock }}">
                                    <td class="px-4 py-3 font-semibold text-gray-900">{{ $product->name }}</td>
                                    <td class="px-4 py-3 text-gray-700">{{ $product->stock }}</td>
                                    <td class="px-4 py-3">
                                        <input type="number"
                                            name="physical_stock[{{ $product->id }}]"
                                            min="0"
                                            required
                                            value="{{ old("physical_stock.{$product->id}", $product->stock) }}"
                                            class="w-24 rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                            data-physical-input>
                                    </td>
                                    <td class="px-4 py-3 text-gray-700" data-difference>0</td>
                                    <td class="px-4 py-3">
                                        <span data-status class="rounded-full bg-green-100 px-2 py-0.5 text-[11px] font-semibold uppercase text-green-700">Sesuai</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="flex items-center justify-end">
                    <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700">
                        Simpan Draft
                    </button>
                </div>
            </form>
        </div>

        <div class="lg:col-span-1 rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-semibold text-gray-900">Riwayat Stock Opname</h2>
            <p class="text-sm text-gray-600 mb-4">Pantau draft dan laporan stock opname.</p>

            <div class="space-y-4">
                @forelse ($stockOpnames as $opname)
                    <div class="rounded-lg border border-gray-100 p-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-semibold text-gray-900">
                                    {{ $opname->document_number ?? 'DRAFT' }}
                                </p>
                                <p class="text-xs text-gray-500">
                                    {{ $opname->counted_at->format('d M Y') }} • {{ $opname->user?->name ?? 'Tidak diketahui' }}
                                </p>
                            </div>
                            <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold uppercase {{ $opname->status === 'final' ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700' }}">
                                {{ $opname->status === 'final' ? 'Final' : 'Draft' }}
                            </span>
                        </div>
                        <div class="mt-3 text-xs text-gray-600">
                            <div>Total Produk: {{ $opname->total_products ?: $opname->items_count }}</div>
                            <div>Selisih Masuk: {{ $opname->total_in }}</div>
                            <div>Selisih Keluar: {{ $opname->total_out }}</div>
                        </div>
                        <div class="mt-3 flex flex-wrap gap-2">
                            @if ($opname->status === 'final')
                                <a href="{{ route('stock-movements.opname.report', $opname) }}"
                                    class="rounded-lg bg-slate-800 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-900">
                                    Lihat Laporan
                                </a>
                            @else
                                <form action="{{ route('stock-movements.opname.finalize', $opname) }}" method="POST"
                                    onsubmit="return confirm('Finalisasi stock opname ini? Stok akan disesuaikan.');">
                                    @csrf
                                    <button type="submit"
                                        class="rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-700">
                                        Finalisasi
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="rounded-lg border border-dashed border-gray-200 p-4 text-center text-sm text-gray-500">
                        Belum ada stock opname.
                    </div>
                @endforelse
            </div>

            <div class="mt-4">
                {{ $stockOpnames->links() }}
            </div>
        </div>
    </div>

    <script>
        const rows = document.querySelectorAll('[data-stock-row]');
        rows.forEach((row) => {
            const systemStock = parseInt(row.dataset.system, 10);
            const input = row.querySelector('[data-physical-input]');
            const diffCell = row.querySelector('[data-difference]');
            const statusBadge = row.querySelector('[data-status]');

            const updateRow = () => {
                const physical = parseInt(input.value || '0', 10);
                const diff = physical - systemStock;
                diffCell.textContent = diff;

                if (diff === 0) {
                    statusBadge.textContent = 'Sesuai';
                    statusBadge.className = 'rounded-full bg-green-100 px-2 py-0.5 text-[11px] font-semibold uppercase text-green-700';
                } else if (diff > 0) {
                    statusBadge.textContent = 'Lebih';
                    statusBadge.className = 'rounded-full bg-blue-100 px-2 py-0.5 text-[11px] font-semibold uppercase text-blue-700';
                } else {
                    statusBadge.textContent = 'Kurang';
                    statusBadge.className = 'rounded-full bg-red-100 px-2 py-0.5 text-[11px] font-semibold uppercase text-red-700';
                }
            };

            input.addEventListener('input', updateRow);
            updateRow();
        });
    </script>
</x-app-layout>
