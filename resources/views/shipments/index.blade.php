<x-app-layout title="Pengiriman">
<div class="space-y-6">
<h1 class="text-2xl font-semibold text-gray-900">Pengiriman</h1>
<div class="grid gap-3 md:grid-cols-6">
@foreach(['total'=>'Total pengiriman','pending'=>'Pending billing','pickup'=>'Menunggu pickup','transit'=>'Dalam pengiriman','delivered'=>'Terkirim','problem'=>'Gagal/problem'] as $key=>$label)
<div class="rounded-lg bg-white p-4 shadow"><p class="text-xs text-gray-500">{{ $label }}</p><p class="text-2xl font-bold">{{ $stats[$key] ?? 0 }}</p></div>
@endforeach
</div>
<form class="grid gap-3 rounded-lg bg-white p-4 shadow md:grid-cols-4"><input name="search" value="{{ request('search') }}" class="rounded border-gray-300" placeholder="Invoice/resi/customer"><select name="status" class="rounded border-gray-300"><option value="">Semua status</option>@foreach(['pending_billing','billing_failed','billing_created','waiting_pickup','in_transit','delivered','problem','returned','cancelled'] as $st)<option value="{{ $st }}" @selected(request('status')===$st)>{{ $st }}</option>@endforeach</select><button class="rounded bg-blue-600 px-4 py-2 text-white">Filter</button><a href="{{ route('jnt-area-mappings.index') }}" class="rounded border px-4 py-2 text-center">Mapping Area</a></form>
<div class="overflow-x-auto rounded-lg bg-white shadow"><table class="min-w-full text-sm"><thead><tr class="bg-gray-50 text-left"><th class="p-3">Invoice</th><th>Customer</th><th>Penerima</th><th>Layanan</th><th>Ongkir</th><th>Resi</th><th>Status</th><th>Tanggal</th><th>Aksi</th></tr></thead><tbody>@forelse($shipments as $shipment)<tr class="border-t"><td class="p-3 font-bold">{{ $shipment->transaction?->invoice_number }}</td><td>{{ $shipment->transaction?->customer?->name ?? '-' }}</td><td>{{ $shipment->receiver_name }}</td><td>{{ $shipment->service_name }}</td><td>Rp {{ number_format((float)$shipment->shipping_cost,0,',','.') }}</td><td>{{ $shipment->awb_no ?? '-' }}</td><td>{{ $shipment->status }}</td><td>{{ $shipment->created_at?->format('d M Y H:i') }}</td><td class="space-x-1"><a class="text-blue-700" href="{{ route('shipments.show',$shipment) }}">Detail</a><a class="text-blue-700" href="{{ route('shipments.label',$shipment) }}">Label</a></td></tr>@empty<tr><td colspan="9" class="p-6 text-center">Belum ada pengiriman.</td></tr>@endforelse</tbody></table></div>{{ $shipments->links() }}
</div>
</x-app-layout>
