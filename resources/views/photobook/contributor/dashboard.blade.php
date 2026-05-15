@extends('layouts.desainer')
@section('page-title','Dashboard')
@section('content')
@php($user=auth('photobook_contributor')->user())
@if($user->isAdminDesainer())
<div class="grid grid-cols-2 md:grid-cols-4 gap-3">@foreach(['total_contributor'=>'Total Contributor','active_contributor'=>'Contributor Aktif','total'=>'Total Desain','review'=>'Menunggu Review','approved'=>'Approved','rejected'=>'Rejected','commission_pending'=>'Komisi Pending','commission_paid'=>'Komisi Dibayar'] as $k=>$l)<div class="bg-white rounded p-3"><div class="text-xs">{{ $l }}</div><div class="text-xl font-bold">{{ $stats[$k] ?? 0 }}</div></div>@endforeach</div>
@else
<div class="grid grid-cols-2 md:grid-cols-4 gap-3">@foreach(['total'=>'Total Desain','draft'=>'Draft','review'=>'Menunggu Review','approved'=>'Approved','rejected'=>'Rejected','commission_total'=>'Total Komisi','commission_pending'=>'Pending','commission_paid'=>'Dibayar'] as $k=>$l)<div class="bg-white rounded p-3"><div class="text-xs">{{ $l }}</div><div class="text-xl font-bold">{{ $stats[$k] ?? 0 }}</div></div>@endforeach</div>
@endif
@endsection
