@extends('layouts.desainer')
@section('page-title','Role Desainer')
@section('content')<div class="grid md:grid-cols-2 gap-4">@foreach($roles as $role)<div class="bg-white p-4 rounded"><h3 class="font-semibold">{{ $role['name'] }}</h3><ul class="list-disc pl-5">@foreach($role['permissions'] as $p)<li>{{ $p }}</li>@endforeach</ul></div>@endforeach</div>@endsection
