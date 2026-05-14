<x-app-layout title="Laporan Utang Piutang">
    <div class="space-y-6">
        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-gray-900">{{ ($settledOnly ?? false) ? 'Laporan Utang Piutang Lunas' : 'Laporan Utang Piutang' }}</h1>
                <p class="text-sm text-gray-600">{{ ($settledOnly ?? false) ? 'Daftar utang/piutang yang sudah dilunasi, dikelompokkan per unit.' : 'Ringkasan posisi utang pemasok dan piutang pelanggan per periode.' }}</p>
            </div>
            <form method="GET" class="w-full rounded-2xl border border-gray-200 bg-white p-3 shadow-sm md:w-auto md:min-w-[44rem]">
                <div class="grid gap-3 md:grid-cols-[10rem,minmax(0,1fr),auto] md:items-end">
                    <div>
                        <label for="period" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Periode</label>
                        <select id="period" name="period" data-period-selector class="w-full rounded-lg border-gray-300 text-sm">
                            <option value="day" @selected(($filters['period'] ?? 'month') === 'day')>Harian</option>
                            <option value="week" @selected(($filters['period'] ?? 'month') === 'week')>Mingguan</option>
                            <option value="month" @selected(($filters['period'] ?? 'month') === 'month')>Bulanan</option>
                            <option value="year" @selected(($filters['period'] ?? 'month') === 'year')>Tahunan</option>
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Tanggal Filter</label>
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2" data-period-inputs>
                            <input type="date" name="day" data-period-input="day" value="{{ $filters['day'] ?? now()->toDateString() }}" class="w-full rounded-lg border-gray-300 text-sm">
                            <input type="week" name="week" data-period-input="week" value="{{ $filters['week'] ?? now()->format('Y-\WW') }}" class="w-full rounded-lg border-gray-300 text-sm">
                            <input type="month" name="month" data-period-input="month" value="{{ $month }}" class="w-full rounded-lg border-gray-300 text-sm">
                            <input type="number" name="year" data-period-input="year" min="2000" max="2100" value="{{ $filters['year'] ?? now()->format('Y') }}" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Contoh: 2026">
                        </div>
                    </div>

                    <button class="h-10 rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white hover:bg-blue-700">Terapkan</button>
                </div>
            </form>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('finances.debt-report', $filters) }}" class="rounded-lg px-3 py-2 text-sm font-semibold {{ !($settledOnly ?? false) ? 'bg-blue-600 text-white' : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50' }}">Belum/Semua Hutang Piutang</a>
            <a href="{{ route('finances.debt-report.settled', $filters) }}" class="rounded-lg px-3 py-2 text-sm font-semibold {{ ($settledOnly ?? false) ? 'bg-blue-600 text-white' : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50' }}">Hutang Piutang Sudah Lunas</a>
        </div>



        @php
            $reportRoute = ($settledOnly ?? false) ? 'finances.debt-report.settled' : 'finances.debt-report';
            $customerTotalLabel = ($settledOnly ?? false) ? 'Total Pelunasan Piutang Pelanggan' : 'Total Piutang Pelanggan';
            $supplierTotalLabel = ($settledOnly ?? false) ? 'Total Pelunasan Utang Pemasok' : 'Total Utang Pemasok';
        @endphp

        <div class="flex flex-wrap gap-2">
            <a href="{{ route($reportRoute, array_merge($filters, ['module' => 'all'])) }}" class="rounded-lg px-3 py-2 text-sm font-semibold {{ $selectedModule === 'all' ? 'bg-blue-600 text-white' : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50' }}">Semua Unit</a>
            @foreach ($moduleMap as $moduleKey => $moduleLabel)
                <a href="{{ route($reportRoute, array_merge($filters, ['module' => $moduleKey])) }}" class="rounded-lg px-3 py-2 text-sm font-semibold {{ $selectedModule === $moduleKey ? 'bg-blue-600 text-white' : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50' }}">{{ $moduleLabel }}</a>
            @endforeach
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <div class="rounded-2xl border border-emerald-100 bg-emerald-50 p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">{{ $customerTotalLabel }}</p>
                <p class="mt-2 text-2xl font-bold text-emerald-900">Rp {{ number_format((float) (($settledOnly ?? false) ? abs($customerDebt) : $customerDebt), 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl border border-rose-100 bg-rose-50 p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-rose-700">{{ $supplierTotalLabel }}</p>
                <p class="mt-2 text-2xl font-bold text-rose-900">Rp {{ number_format((float) (($settledOnly ?? false) ? abs($supplierDebt) : $supplierDebt), 0, ',', '.') }}</p>
            </div>
        </div>

        @php
            $groupedEntries = $entries->getCollection()->groupBy('module_label');
            $moduleOrder = array_values($moduleMap);
        @endphp

        @foreach ($moduleOrder as $module)
            @continue(!isset($groupedEntries[$module]))
            <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
                <div class="border-b border-gray-100 bg-gray-50 px-4 py-3">
                    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                        <h2 class="text-sm font-semibold text-gray-800">{{ $module }}</h2>
                        <div class="flex flex-wrap items-center gap-2">
                            @php $moduleKey = array_search($module, $moduleMap, true); @endphp
                            <input type="text" placeholder="Cari nama/invoice..." data-search-table="{{ $moduleKey }}" class="rounded-lg border-gray-300 text-xs">
                            <select data-filter-type="{{ $moduleKey }}" class="rounded-lg border-gray-300 text-xs">
                                <option value="">Semua Jenis</option>
                                <option value="in">Piutang Pelanggan</option>
                                <option value="out">Utang Pemasok</option>
                            </select>
                            <a href="{{ route('finances.debt-report.export.csv', array_merge($filters, ['module' => $moduleKey])) }}" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Download CSV</a>
                            <a href="{{ route('finances.debt-report.export.xlsx', array_merge($filters, ['module' => $moduleKey])) }}" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Download XLSX</a>
                        </div>
                    </div>
                </div>
                <table class="min-w-full divide-y divide-gray-200 text-sm" data-module-table="{{ $moduleKey }}">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-4 py-3">{{ ($settledOnly ?? false) ? 'Tanggal Pelunasan' : 'Tanggal' }}</th>
                            <th class="px-4 py-3">{{ ($settledOnly ?? false) ? 'Jenis Pelunasan' : 'Jenis Transaksi' }}</th>
                            <th class="px-4 py-3">Nama</th>
                            <th class="px-4 py-3">Nomor Invoice</th>
                            <th class="px-4 py-3 text-right">{{ ($settledOnly ?? false) ? 'Nominal Pelunasan' : 'Nominal' }}</th>
                            <th class="px-4 py-3">Kontak</th>
                            <th class="px-4 py-3">{{ ($settledOnly ?? false) ? 'Waktu Pelunasan' : 'Lama Berhutang' }}</th>
                            <th class="px-4 py-3 text-center">{{ ($settledOnly ?? false) ? 'Status' : 'Penagihan' }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($groupedEntries[$module] as $entry)
                            @php $referenceNumber = $entry->reference_number ?? '-'; $transactionTypeLabel = $entry->debt_direction === 'in' ? 'Piutang Pelanggan' : 'Utang Pemasok'; @endphp
                            <tr data-row-type="{{ $entry->debt_direction }}" data-row-search="{{ strtolower(($entry->party_name ?? '').' '.$referenceNumber) }}">
                                <td class="px-4 py-3 text-gray-700">{{ optional($entry->display_recorded_at ?? $entry->recorded_at)->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $entry->debt_direction === 'in' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                        {{ ($settledOnly ?? false) ? 'Pelunasan '.$transactionTypeLabel : $transactionTypeLabel }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-gray-700">{{ $entry->party_name ?: '-' }}</td>
                                <td class="px-4 py-3 text-gray-700">{{ $referenceNumber }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-gray-900">Rp {{ number_format((float) (($settledOnly ?? false) ? abs((float) $entry->nominal) : (float) $entry->nominal), 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-gray-600">{{ $entry->party_phone ?: '-' }}</td>
                                <td class="px-4 py-3 text-gray-700">{{ $entry->recorded_at ? $entry->recorded_at->copy()->startOfDay()->diffInDays(now()->startOfDay()).' hari' : '-' }}</td>
                                <td class="px-4 py-3 text-center">
                                    @php
                                        $cleanPhone = preg_replace('/\D+/', '', (string) ($entry->party_phone ?? ''));
                                        if (str_starts_with($cleanPhone, '0')) {
                                            $cleanPhone = '62'.substr($cleanPhone, 1);
                                        } elseif ($cleanPhone !== '' && !str_starts_with($cleanPhone, '62')) {
                                            $cleanPhone = '62'.$cleanPhone;
                                        }

                                        $canCollectDebt = $module !== 'Hutang Piutang Pembelian'
                                            && $entry->debt_direction === 'in'
                                            && $cleanPhone !== '';

                                        $collectionMessage = rawurlencode('Halo '.($entry->party_name ?: 'Bapak/Ibu').', kami mengingatkan tagihan dengan nomor referensi '.$referenceNumber.' sebesar Rp '.number_format((float) (($settledOnly ?? false) ? abs((float) $entry->nominal) : (float) $entry->nominal), 0, ',', '.').'. Mohon konfirmasi pembayarannya. Terima kasih.');
                                    @endphp

                                    @if (($settledOnly ?? false))
                                        <span class="text-xs font-semibold text-emerald-700">Lunas</span>
                                    @elseif ($canCollectDebt)
                                        <a href="https://wa.me/{{ $cleanPhone }}?text={{ $collectionMessage }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center rounded-lg border border-amber-300 bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700 hover:bg-amber-100">
                                            Tagih
                                        </a>
                                    @else
                                        <span class="text-xs text-gray-400">-</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endforeach

        @if ($entries->count() === 0)
            <div class="rounded-2xl border border-gray-200 bg-white px-4 py-8 text-center text-gray-500">Tidak ada data utang/piutang pada periode ini.</div>
        @endif

        {{ $entries->links() }}
    </div>
    <script>
        
        const periodSelector = document.querySelector('[data-period-selector]');
        const periodInputs = document.querySelectorAll('[data-period-input]');

        const syncPeriodInput = () => {
            const activePeriod = periodSelector?.value || 'month';

            periodInputs.forEach((input) => {
                const isActive = input.dataset.periodInput === activePeriod;
                input.classList.toggle('hidden', !isActive);
                input.toggleAttribute('disabled', !isActive);
            });
        };

        periodSelector?.addEventListener('change', syncPeriodInput);
        syncPeriodInput();

        document.querySelectorAll('[data-module-table]').forEach((table) => {
            const moduleKey = table.dataset.moduleTable;
            const searchInput = document.querySelector(`[data-search-table="${moduleKey}"]`);
            const typeFilter = document.querySelector(`[data-filter-type="${moduleKey}"]`);
            const rows = Array.from(table.querySelectorAll('tbody tr'));
            const applyFilter = () => {
                const query = (searchInput?.value || '').toLowerCase().trim();
                const type = typeFilter?.value || '';
                rows.forEach((row) => {
                    const hitSearch = !query || row.dataset.rowSearch.includes(query);
                    const hitType = !type || row.dataset.rowType === type;
                    row.style.display = hitSearch && hitType ? '' : 'none';
                });
            };
            searchInput?.addEventListener('input', applyFilter);
            typeFilter?.addEventListener('change', applyFilter);
        });
    </script>
</x-app-layout>
