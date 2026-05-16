@extends('layouts.app')
@section('content')
<div class="space-y-4">
<h1 class="text-xl font-bold">PhotoBook Dashboard</h1>
<div class="grid md:grid-cols-5 gap-3">@foreach([
['Order Hari Ini',$stats['todayOrders']],['Order Bulan Ini',$stats['monthOrders']],['Menunggu Pembayaran',$stats['waitingPayment']],['Sudah Dibayar',$stats['paid']],['Menunggu Diterima',$stats['waitingAcceptance']],['Dalam Produksi',$stats['inProduction']],['Siap Dikirim',$stats['readyToShip']],['Sedang Dikirim',$stats['inShipping']],['Selesai',$stats['completed']],['Omzet','Rp'.number_format($stats['omzet'],0,',','.')]
] as [$t,$v])<div class="bg-white rounded-xl border shadow-sm p-4"><div class="text-xs text-slate-500">{{$t}}</div><div class="text-xl font-bold">{{$v}}</div></div>@endforeach</div>
<div class="grid md:grid-cols-3 gap-4">
<div class="bg-white rounded-xl border p-4"><h3 class="font-semibold mb-2">Order Paid Menunggu Diterima</h3>@forelse($newPaidOrders as $o)<div class="text-sm border-b py-1">{{$o->order_number}} - {{$o->customer_name}}</div>@empty<div class="text-slate-500 text-sm">Tidak ada data.</div>@endforelse</div>
<div class="bg-white rounded-xl border p-4"><h3 class="font-semibold mb-2">Produksi Aktif</h3>@forelse($activeProductions as $o)<div class="text-sm border-b py-1">{{$o->order_number}} · {{$o->production_status}}</div>@empty<div class="text-slate-500 text-sm">Tidak ada data.</div>@endforelse</div>
<div class="bg-white rounded-xl border p-4"><h3 class="font-semibold mb-2">Pengiriman Aktif</h3>@forelse($activeShippings as $o)<div class="text-sm border-b py-1">{{$o->order_number}} · {{$o->shipping_status}}</div>@empty<div class="text-slate-500 text-sm">Tidak ada data.</div>@endforelse</div>
</div>
<div class="grid md:grid-cols-2 gap-4">
<div class="bg-white rounded-xl border p-4"><h3 class="font-semibold">Order 7 Hari Terakhir</h3>@foreach($chart as $c)<div class="flex justify-between text-sm py-1"><span>{{$c['label']}}</span><span>{{$c['count']}}</span></div>@endforeach</div>
<div class="bg-white rounded-xl border p-4"><h3 class="font-semibold">Desain Terbanyak Dipakai</h3>@forelse($topDesigns as $d)<div class="flex justify-between text-sm py-1"><span>{{$d->title}}</span><span>{{$d->earnings_count}}</span></div>@empty<div class="text-slate-500 text-sm">Belum ada pemakaian desain.</div>@endforelse</div>
</div></div>
@endsection
