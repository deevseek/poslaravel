@extends('layouts.app')
@section('content')
<div class="space-y-4"><h1 class="text-xl font-bold">Laporan PhotoBook</h1><div class="grid md:grid-cols-2 gap-3"><div class="bg-white rounded-xl border p-4">Total Paid Order: {{$summary['paid']}}</div><div class="bg-white rounded-xl border p-4">Revenue: Rp{{number_format($summary['revenue'],0,',','.')}}</div></div></div>
@endsection
