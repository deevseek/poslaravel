<x-app-layout title="Laporan Pengiriman Tenant">
    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8 space-y-6">
        <div class="overflow-hidden rounded-3xl bg-gradient-to-br from-blue-700 via-indigo-700 to-slate-900 p-8 text-white shadow-xl">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <p class="text-sm font-semibold uppercase tracking-[0.25em] text-blue-100">Central Shipping Intelligence</p>
                    <h1 class="mt-3 text-3xl font-extrabold tracking-tight">Laporan Pengiriman Tenant / Subdomain</h1>
                    <p class="mt-2 max-w-3xl text-sm text-blue-100">Pantau tenant yang membuat pengiriman melalui POS, paket ekspedisi yang dipakai, biaya, waktu pengiriman, dan status tracking terbaru.</p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('tenants.shipping-report.pdf', request()->query()) }}" class="rounded-xl bg-white/95 px-4 py-2 text-sm font-bold text-blue-700 shadow hover:bg-white">Download PDF</a>
                    <a href="{{ route('tenants.shipping-report.xlsx', request()->query()) }}" class="rounded-xl bg-emerald-400 px-4 py-2 text-sm font-bold text-emerald-950 shadow hover:bg-emerald-300">Download XLSX</a>
                </div>
            </div>
        </div>

        @if (session('success'))
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-semibold text-emerald-700">{{ session('success') }}</div>
        @endif

        <div class="grid gap-4 md:grid-cols-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-xs font-bold uppercase text-slate-500">Total Pengiriman</p><p class="mt-2 text-3xl font-extrabold text-slate-900">{{ number_format($summary['total_shipments']) }}</p></div>
            <div class="rounded-2xl border border-blue-100 bg-blue-50 p-5 shadow-sm"><p class="text-xs font-bold uppercase text-blue-600">Total Biaya</p><p class="mt-2 text-2xl font-extrabold text-blue-900">Rp {{ number_format($summary['total_cost'], 0, ',', '.') }}</p></div>
            <div class="rounded-2xl border border-indigo-100 bg-indigo-50 p-5 shadow-sm"><p class="text-xs font-bold uppercase text-indigo-600">Tenant Aktif Kirim</p><p class="mt-2 text-3xl font-extrabold text-indigo-900">{{ number_format($summary['tenant_count']) }}</p></div>
            <div class="rounded-2xl border border-emerald-100 bg-emerald-50 p-5 shadow-sm"><p class="text-xs font-bold uppercase text-emerald-600">Delivered</p><p class="mt-2 text-3xl font-extrabold text-emerald-900">{{ number_format($summary['delivered_count']) }}</p></div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <form method="GET" action="{{ route('tenants.shipping-report.index') }}" class="grid gap-4 md:grid-cols-6 md:items-end">
                <div><label class="text-xs font-bold uppercase text-slate-500">Tenant</label><select name="tenant_id" class="mt-2 w-full rounded-xl border-slate-300 text-sm"><option value="">Semua</option>@foreach($tenantOptions as $tenant)<option value="{{ $tenant->id }}" @selected(($filters['tenant_id'] ?? '') == $tenant->id)>{{ $tenant->name }} ({{ $tenant->subdomain }})</option>@endforeach</select></div>
                <div><label class="text-xs font-bold uppercase text-slate-500">Status</label><select name="status" class="mt-2 w-full rounded-xl border-slate-300 text-sm"><option value="">Semua</option>@foreach(['draft','pending_billing','waiting_pickup','picked_up','in_transit','delivered','problem','returned','cancelled'] as $status)<option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ ucwords(str_replace('_',' ', $status)) }}</option>@endforeach</select></div>
                <div><label class="text-xs font-bold uppercase text-slate-500">Dari</label><input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="mt-2 w-full rounded-xl border-slate-300 text-sm"></div>
                <div><label class="text-xs font-bold uppercase text-slate-500">Sampai</label><input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="mt-2 w-full rounded-xl border-slate-300 text-sm"></div>
                <div><label class="text-xs font-bold uppercase text-slate-500">Cari</label><input type="text" name="search" value="{{ $filters['search'] }}" placeholder="Resi / invoice / penerima" class="mt-2 w-full rounded-xl border-slate-300 text-sm"></div>
                <div class="flex gap-2"><button class="flex-1 rounded-xl bg-slate-900 px-4 py-2 text-sm font-bold text-white">Filter</button><a href="{{ route('tenants.shipping-report.index') }}" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-bold text-slate-700">Reset</a></div>
            </form>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-900 text-white"><tr>@foreach(['Tenant','Subdomain','Invoice','Resi','Paket','Biaya','Waktu','Status','Tracking'] as $heading)<th class="px-4 py-3 text-left text-xs font-bold uppercase tracking-wider">{{ $heading }}</th>@endforeach</tr></thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse($rows as $row)
                            <tr class="hover:bg-blue-50/50">
                                <td class="px-4 py-3 font-bold text-slate-900">{{ $row['tenant_name'] }}</td>
                                <td class="px-4 py-3"><a class="font-semibold text-blue-700 hover:underline" href="{{ $row['tenant_url'] }}" target="_blank">{{ $row['subdomain'] }}</a></td>
                                <td class="px-4 py-3 text-slate-600">{{ $row['invoice_number'] }}</td>
                                <td class="px-4 py-3 font-mono text-slate-800">{{ $row['awb_no'] }}</td>
                                <td class="px-4 py-3"><p class="font-semibold text-slate-900">{{ $row['package_label'] }}</p><p class="text-xs text-slate-500">{{ strtoupper($row['provider']) }} • {{ $row['weight_kg'] }} kg</p></td>
                                <td class="px-4 py-3 font-bold text-slate-900">Rp {{ number_format($row['shipping_cost'], 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $row['sent_at_label'] }}</td>
                                <td class="px-4 py-3"><span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-700">{{ $row['status_label'] }}</span></td>
                                <td class="px-4 py-3"><form method="POST" action="{{ route('tenants.shipping-report.track', [$row['tenant_id'], $row['shipment_id']]) }}">@csrf<button class="rounded-lg bg-blue-600 px-3 py-2 text-xs font-bold text-white hover:bg-blue-700">Track Barang</button><p class="mt-1 text-[11px] text-slate-500">{{ $row['last_tracked_at_label'] }}</p></form></td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="px-4 py-10 text-center font-semibold text-slate-500">Belum ada data pengiriman pada filter ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
