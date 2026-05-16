@extends('layouts.app')
@section('content')
@php
  $badge = fn($s)=> match($s){
    'pending'=>'bg-yellow-100 text-yellow-700','paid'=>'bg-green-100 text-green-700','failed','cancelled'=>'bg-red-100 text-red-700','expired'=>'bg-gray-100 text-gray-700',
    'waiting_acceptance'=>'bg-yellow-100 text-yellow-700','accepted','design_checked'=>'bg-blue-100 text-blue-700','printing'=>'bg-purple-100 text-purple-700','finishing'=>'bg-cyan-100 text-cyan-700','ready_to_ship'=>'bg-green-100 text-green-700','completed'=>'bg-emerald-100 text-emerald-700',
    'waiting'=>'bg-gray-100 text-gray-700','created','picked_up','on_process'=>'bg-blue-100 text-blue-700','pickup_waiting'=>'bg-yellow-100 text-yellow-700','delivered'=>'bg-green-100 text-green-700','returned'=>'bg-red-100 text-red-700',default=>'bg-slate-100 text-slate-700'};
@endphp
<div class="space-y-4">
<h1 class="text-xl font-bold">PhotoBook · List Pesanan</h1>
<form class="bg-white rounded-xl shadow-sm border p-4 grid grid-cols-1 md:grid-cols-4 gap-3">
<input name="search" value="{{ request('search') }}" placeholder="Cari order/customer/no HP" class="rounded-lg border px-3 py-2">
<select name="payment_status" class="rounded-lg border px-3 py-2"><option value="">Payment</option>@foreach(['pending','paid','failed','expired','cancelled'] as $s)<option @selected(request('payment_status')===$s)>{{$s}}</option>@endforeach</select>
<select name="production_status" class="rounded-lg border px-3 py-2"><option value="">Produksi</option>@foreach(['waiting_acceptance','accepted','design_checked','printing','finishing','ready_to_ship','completed','cancelled'] as $s)<option @selected(request('production_status')===$s)>{{$s}}</option>@endforeach</select>
<select name="shipping_status" class="rounded-lg border px-3 py-2"><option value="">Pengiriman</option>@foreach(['waiting','created','pickup_waiting','picked_up','on_process','delivered','failed','returned'] as $s)<option @selected(request('shipping_status')===$s)>{{$s}}</option>@endforeach</select>
<div class="flex gap-2"><input type="date" name="date_from" value="{{ request('date_from') }}" class="rounded-lg border px-3 py-2 w-full"><input type="date" name="date_to" value="{{ request('date_to') }}" class="rounded-lg border px-3 py-2 w-full"></div>
<select name="photobook_product_id" class="rounded-lg border px-3 py-2"><option value="">Produk</option>@foreach($products as $p)<option value="{{ $p->id }}" @selected(request('photobook_product_id')==$p->id)>{{ $p->name }}</option>@endforeach</select>
<button class="bg-blue-600 text-white rounded-lg px-4 py-2">Filter</button>
</form>
<div class="bg-white rounded-xl border shadow-sm overflow-auto"><table class="w-full text-sm"><thead class="bg-slate-50"><tr><th class="p-2">Order</th><th>Customer</th><th>Produk</th><th>Desain</th><th>Hal</th><th>Qty</th><th>Total</th><th>Payment</th><th>Produksi</th><th>Ship</th><th>Tgl</th><th>Aksi</th></tr></thead><tbody>@forelse($orders as $o)<tr class="border-t"><td class="p-2 font-semibold">{{ $o->order_number }}</td><td>{{ $o->customer_name ?? $o->customer?->name }}<div class="text-xs text-slate-500">{{ $o->customer_phone }}</div></td><td>{{ $o->product?->name }}</td><td>{{ $o->contributorDesign?->title ?? '-' }}</td><td>{{ $o->page_count ?? $o->pages }}</td><td>{{ $o->print_quantity ?? $o->quantity }}</td><td>Rp{{ number_format($o->total_amount ?? $o->total_price,0,',','.') }}</td><td><span class="px-2 py-1 rounded-full text-xs {{ $badge($o->payment_status) }}">{{ $o->payment_status }}</span></td><td><span class="px-2 py-1 rounded-full text-xs {{ $badge($o->production_status) }}">{{ $o->production_status }}</span></td><td><span class="px-2 py-1 rounded-full text-xs {{ $badge($o->shipping_status) }}">{{ $o->shipping_status ?? 'waiting' }}</span></td><td>{{ $o->created_at?->format('d/m/Y') }}</td><td><a href="{{ route('photobook.orders.show',$o->id) }}" class="text-blue-600">Detail</a></td></tr>@empty<tr><td colspan="12" class="p-6 text-center text-slate-500">Belum ada data order.</td></tr>@endforelse</tbody></table></div>{{ $orders->links() }}
</div>
@endsection
