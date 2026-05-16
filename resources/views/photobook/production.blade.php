@extends('layouts.app')
@section('content')
<div class="space-y-4"><h1 class="text-xl font-bold">Produksi PhotoBook</h1><div class="grid md:grid-cols-5 gap-3">@foreach(['accepted','design_checked','printing','finishing','ready_to_ship'] as $status)<div class="bg-white border rounded-xl p-3"><h3 class="font-semibold text-sm mb-2">{{ str_replace('_',' ',ucfirst($status)) }}</h3>@php($items=$orders->where('production_status',$status))@forelse($items as $o)<div class="border rounded-lg p-2 mb-2 text-xs"><div class="font-semibold">{{ $o->order_number }}</div><div>{{ $o->customer_name }}</div><div>{{ $o->product?->name }}</div></div>@empty<div class="text-xs text-slate-500">Kosong</div>@endforelse</div>@endforeach</div>{{ $orders->links() }}</div>
@endsection
