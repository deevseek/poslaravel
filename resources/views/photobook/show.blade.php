@extends('layouts.app')
@section('content')
<div class="space-y-4"><h1 class="text-xl font-bold">Detail Pesanan {{ $order->order_number }}</h1>
<div class="grid md:grid-cols-3 gap-4"><div class="md:col-span-2 space-y-4">
<div class="bg-white border rounded-xl p-4"><h3 class="font-semibold mb-2">Informasi Order</h3><div class="grid md:grid-cols-2 gap-2 text-sm"><div>Customer: {{ $order->customer_name }}</div><div>Email: {{ $order->customer_email }}</div><div>No HP: {{ $order->customer_phone }}</div><div>Produk: {{ $order->product?->name }}</div><div>Desain: {{ $order->contributorDesign?->title }}</div><div>Contributor: {{ $order->contributor?->name }}</div><div>Halaman: {{ $order->page_count ?? $order->pages }}</div><div>Qty: {{ $order->print_quantity ?? $order->quantity }}</div></div></div>
<div class="bg-white border rounded-xl p-4"><h3 class="font-semibold mb-2">Preview Desain</h3>@if($order->contributorDesign?->thumbnail_url)<img src="{{ $order->contributorDesign->thumbnail_url }}" class="w-48 rounded">@else<div class="text-slate-500 text-sm">Thumbnail tidak tersedia.</div>@endif</div>
</div>
<div class="space-y-4"><div class="bg-white border rounded-xl p-4 text-sm"><h3 class="font-semibold mb-2">Ringkasan Biaya</h3><div>Total: Rp{{ number_format($order->total_amount ?? $order->total_price,0,',','.') }}</div><div>Ongkir: Rp{{ number_format($order->shipping_cost ?? 0,0,',','.') }}</div></div><div class="bg-white border rounded-xl p-4 text-sm"><h3 class="font-semibold mb-2">Status</h3><div>Payment: {{$order->payment_status}}</div><div>Produksi: {{$order->production_status}}</div><div>Pengiriman: {{$order->shipping_status}}</div><div>Order: {{$order->order_status}}</div></div></div></div></div>
@endsection
