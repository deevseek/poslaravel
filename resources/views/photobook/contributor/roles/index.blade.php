@extends('layouts.desainer')
@section('page-title','Role Desainer')
@section('page-subtitle','Role digunakan untuk membatasi akses menu dan data pada Portal Desainer.')
@section('content')
<div class="grid md:grid-cols-2 gap-4">
@foreach($roles as $role)
<div class="card p-5"><div class="flex justify-between items-start"><div><p class="text-2xl">{{ $role['slug']==='admin_desainer' ? '🛡️' : '🎨' }}</p><h3 class="text-lg font-semibold mt-1">{{ $role['name'] }}</h3><p class="text-sm text-slate-500">{{ $role['slug']==='admin_desainer' ? 'Mengelola seluruh operasi portal desainer.' : 'Berfokus pada upload dan pengelolaan desain sendiri.' }}</p></div><span class="badge bg-blue-100 text-blue-700">{{ count($role['permissions']) }} Permissions</span></div>
<ul class="mt-4 space-y-2 text-sm">@foreach($role['permissions'] as $p)<li>✅ {{ $p }}</li>@endforeach</ul></div>
@endforeach
</div>
@endsection
