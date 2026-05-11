<x-app-layout title="Laporan Utang Piutang">
    <div class="space-y-6">
        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-gray-900">Laporan Utang Piutang</h1>
                <p class="text-sm text-gray-600">Ringkasan posisi utang pemasok dan piutang pelanggan per periode.</p>
            </div>
            <form method="GET" class="flex items-center gap-2">
                <input type="month" name="month" value="{{ $month }}" class="rounded-lg border-gray-300 text-sm">
                <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Filter</button>
            </form>
        </div>



        <div class="flex flex-wrap gap-2">
            <a href="{{ route('finances.debt-report', ['month' => $month]) }}" class="rounded-lg px-3 py-2 text-sm font-semibold {{ $selectedModule === 'all' ? 'bg-blue-600 text-white' : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50' }}">Semua Unit</a>
            @foreach ($moduleMap as $moduleKey => $moduleLabel)
                <a href="{{ route('finances.debt-report', ['month' => $month, 'module' => $moduleKey]) }}" class="rounded-lg px-3 py-2 text-sm font-semibold {{ $selectedModule === $moduleKey ? 'bg-blue-600 text-white' : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50' }}">{{ $moduleLabel }}</a>
            @endforeach
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <div class="rounded-2xl border border-emerald-100 bg-emerald-50 p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Total Piutang Pelanggan</p>
                <p class="mt-2 text-2xl font-bold text-emerald-900">Rp {{ number_format($customerDebt, 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl border border-rose-100 bg-rose-50 p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-rose-700">Total Utang Pemasok</p>
                <p class="mt-2 text-2xl font-bold text-rose-900">Rp {{ number_format($supplierDebt, 0, ',', '.') }}</p>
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
                    <h2 class="text-sm font-semibold text-gray-800">{{ $module }}</h2>
                </div>
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3">Jenis Transaksi</th>
                            <th class="px-4 py-3">Nama</th>
                            <th class="px-4 py-3">Nomor Invoice</th>
                            <th class="px-4 py-3 text-right">Nominal</th>
                            <th class="px-4 py-3">Nomor WhatsApp</th>
                            <th class="px-4 py-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($groupedEntries[$module] as $entry)
                            @php
                                $phoneRaw = (string) ($entry->party_phone ?? '');
                                $phoneDigits = preg_replace('/\D+/', '', $phoneRaw);
                                if (str_starts_with($phoneDigits, '0')) {
                                    $phoneDigits = '62' . substr($phoneDigits, 1);
                                }
                                $debtType = strtolower($entry->debt_direction === 'in' ? 'piutang' : 'utang');
                                $transactionTypeLabel = $entry->debt_direction === 'in' ? 'Piutang Pelanggan' : 'Utang Pemasok';
                                $debtSubject = $entry->debt_subject ?? 'transaksi';
                                $referenceNumber = $entry->reference_number ?? '-';
                                $nominal = number_format((float) $entry->nominal, 0, ',', '.');
                                $waMessage = rawurlencode(
                                    'Yth. ' . ($entry->party_name ?: 'Bapak/Ibu') . ",\n" .
                                    'Berikut kami sampaikan pengingat terkait ' . $debtType . ' untuk ' . $debtSubject . ".\n" .
                                    'Nomor referensi: ' . $referenceNumber . "\n" .
                                    'Nominal: Rp ' . $nominal . ".\n\n" .
                                    'Terima kasih atas perhatian Anda.'
                                );
                                $waLink = $phoneDigits ? 'https://wa.me/' . $phoneDigits . '?text=' . $waMessage : null;
                            @endphp
                            <tr>
                                <td class="px-4 py-3 text-gray-700">{{ optional($entry->recorded_at)->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $entry->debt_direction === 'in' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                        {{ $transactionTypeLabel }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-gray-700">{{ $entry->party_name ?: '-' }}</td>
                                <td class="px-4 py-3 text-gray-700">{{ $referenceNumber }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-gray-900">Rp {{ number_format((float) $entry->nominal, 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-gray-600">{{ $entry->party_phone ?: '-' }}</td>
                                <td class="px-4 py-3">
                                    @if ($waLink)
                                        <a href="{{ $waLink }}" target="_blank" rel="noopener" class="inline-flex items-center rounded-lg bg-green-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-green-700">
                                            Kirim Pengingat WA
                                        </a>
                                    @else
                                        <span class="text-xs text-gray-400">Nomor WhatsApp tidak tersedia</span>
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
</x-app-layout>
