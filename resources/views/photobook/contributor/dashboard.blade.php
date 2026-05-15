@extends('layouts.desainer')
@section('content')
<div class="p-6"><h1 class="text-2xl font-bold mb-4">Dashboard Desainer</h1><div class="grid grid-cols-2 md:grid-cols-5 gap-3 mb-5">@foreach($stats as $k=>$v)<div class="border p-3 rounded"><div class="text-xs">{{ ucfirst($k) }}</div><div class="text-xl font-bold">{{ $v }}</div></div>@endforeach</div><table class="w-full text-sm"><tr><th>Judul</th><th>Status</th><th>Tanggal</th></tr>@foreach($recentDesigns as $d)<tr><td>{{ $d->title }}</td><td>{{ $d->status }}</td><td>{{ $d->created_at }}</td></tr>@endforeach</table></div>
@endsection
