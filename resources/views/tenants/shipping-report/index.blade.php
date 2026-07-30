<x-app-layout title="Laporan Pengiriman Tenant">
    @php
        $formatRupiah = fn ($value) => 'Rp ' . number_format((float) ($value ?? 0), 0, ',', '.');
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-gray-900">Laporan Pengiriman Tenant</h1>
                <p class="mt-1 max-w-3xl text-gray-600">Rekap pengiriman POS seluruh tenant/subdomain dengan format laporan rapi seperti modul laporan keuangan.</p>
            </div>
            <form method="GET" action="{{ route('tenants.shipping-report.index') }}" class="w-full rounded-xl border border-gray-200 bg-white p-4 shadow-sm xl:w-auto">
                <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-6 xl:items-end">
                    <div>
                        <label class="text-sm font-medium text-gray-700">Tenant</label>
                        <select name="tenant_id" class="mt-1 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            <option value="">Semua tenant</option>
                            @foreach($tenantOptions as $tenant)
                                <option value="{{ $tenant->id }}" @selected(($filters['tenant_id'] ?? '') == $tenant->id)>{{ $tenant->name }} ({{ $tenant->subdomain }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-700">Status</label>
                        <select name="status" class="mt-1 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            <option value="">Semua status</option>
                            @foreach(['draft','pending_billing','waiting_pickup','awaiting_dropoff','picked_up','in_transit','delivered','problem','returned','cancelled'] as $status)
                                <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ ucwords(str_replace('_',' ', $status)) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-700">Dari</label>
                        <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="mt-1 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-700">Sampai</label>
                        <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="mt-1 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-700">Pencarian</label>
                        <input type="text" name="search" value="{{ $filters['search'] }}" placeholder="Resi / invoice / penerima" class="mt-1 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700">Filter</button>
                        <a href="{{ route('tenants.shipping-report.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-center text-sm font-semibold text-gray-600 hover:bg-gray-50">Reset</a>
                    </div>
                </div>
                <div class="mt-3 flex flex-wrap gap-2 xl:justify-end">
                    <a href="{{ route('tenants.shipping-report.pdf', request()->query()) }}" class="rounded-lg border border-red-600 px-4 py-2 text-sm font-semibold text-red-600 hover:bg-red-50">📋 PDF</a>
                    <a href="{{ route('tenants.shipping-report.xlsx', request()->query()) }}" class="rounded-lg border border-green-600 px-4 py-2 text-sm font-semibold text-green-600 hover:bg-green-50">📊 XLSX</a>
                </div>
            </form>
        </div>

        @if (session('success'))
            <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('success') }}</div>
        @endif

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <div class="border-l-4 border-blue-700 bg-blue-50 px-4 py-3">
                <h2 class="text-sm font-bold uppercase tracking-wide text-blue-900">Ringkasan Laporan Pengiriman</h2>
                <p class="mt-1 text-xs text-blue-800">Periode {{ \Illuminate\Support\Carbon::parse($filters['date_from'])->format('d M Y') }} s/d {{ \Illuminate\Support\Carbon::parse($filters['date_to'])->format('d M Y') }}</p>
            </div>
            <dl class="mt-4 grid gap-4 md:grid-cols-4">
                <div class="rounded-lg border border-gray-200 bg-white p-4">
                    <dt class="text-xs font-bold uppercase text-gray-500">Total Pengiriman</dt>
                    <dd class="mt-2 text-2xl font-semibold text-gray-900">{{ number_format($summary['total_shipments']) }}</dd>
                </div>
                <div class="rounded-lg border border-gray-200 bg-white p-4">
                    <dt class="text-xs font-bold uppercase text-gray-500">Total Biaya Kirim</dt>
                    <dd class="mt-2 text-2xl font-semibold text-blue-700">{{ $formatRupiah($summary['total_cost']) }}</dd>
                </div>
                <div class="rounded-lg border border-gray-200 bg-white p-4">
                    <dt class="text-xs font-bold uppercase text-gray-500">Tenant Mengirim</dt>
                    <dd class="mt-2 text-2xl font-semibold text-gray-900">{{ number_format($summary['tenant_count']) }}</dd>
                </div>
                <div class="rounded-lg border border-gray-200 bg-white p-4">
                    <dt class="text-xs font-bold uppercase text-gray-500">Terkirim / Delivered</dt>
                    <dd class="mt-2 text-2xl font-semibold text-green-700">{{ number_format($summary['delivered_count']) }}</dd>
                </div>
            </dl>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="border-b border-gray-200 px-6 py-4">
                <h2 class="text-lg font-semibold text-gray-900">Detail Pengiriman</h2>
                <p class="mt-1 text-sm text-gray-500">Detail tenant, subdomain, invoice POS, nomor resi, paket layanan, biaya, waktu pengiriman, dan tracking terakhir.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-bold uppercase tracking-wider text-gray-500">Tenant / Subdomain</th>
                            <th class="px-4 py-3 text-left text-xs font-bold uppercase tracking-wider text-gray-500">Transaksi</th>
                            <th class="px-4 py-3 text-left text-xs font-bold uppercase tracking-wider text-gray-500">Paket Pengiriman</th>
                            <th class="px-4 py-3 text-right text-xs font-bold uppercase tracking-wider text-gray-500">Biaya</th>
                            <th class="px-4 py-3 text-left text-xs font-bold uppercase tracking-wider text-gray-500">Waktu</th>
                            <th class="px-4 py-3 text-left text-xs font-bold uppercase tracking-wider text-gray-500">Status</th>
                            <th class="px-4 py-3 text-right text-xs font-bold uppercase tracking-wider text-gray-500">Tracking</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        @forelse($rows as $row)
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-gray-900">{{ $row['tenant_name'] }}</div>
                                    <a class="text-xs font-medium text-blue-700 hover:underline" href="{{ $row['tenant_url'] }}" target="_blank">{{ $row['subdomain'] }}</a>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-mono text-gray-800">{{ $row['awb_no'] }}</div>
                                    <div class="mt-1 text-xs text-gray-500">Invoice: {{ $row['invoice_number'] }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-gray-900">{{ $row['package_label'] }}</div>
                                    <div class="mt-1 text-xs text-gray-500">{{ strtoupper($row['provider']) }} • {{ $row['weight_kg'] }} kg • {{ $row['receiver_name'] }}</div>
                                </td>
                                <td class="px-4 py-3 text-right font-semibold text-gray-900">{{ $formatRupiah($row['shipping_cost']) }}</td>
                                <td class="px-4 py-3 text-gray-600">{{ $row['sent_at_label'] }}</td>
                                <td class="px-4 py-3"><span class="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700">{{ $row['status_label'] }}</span></td>
                                <td class="px-4 py-3 text-right">
                                    <form method="POST" action="{{ route('tenants.shipping-report.track', [$row['tenant_id'], $row['shipment_id']]) }}">
                                        @csrf
                                        <button class="rounded-lg bg-gray-900 px-3 py-2 text-xs font-semibold text-white hover:bg-gray-700">Track Barang</button>
                                        <p class="mt-1 text-[11px] text-gray-500">{{ $row['last_tracked_at_label'] }}</p>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-10 text-center text-sm font-medium text-gray-500">Belum ada data pengiriman pada filter ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
