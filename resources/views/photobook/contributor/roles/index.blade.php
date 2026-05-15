@extends('layouts.desainer')
@section('page-title','Role Desainer')
@section('page-subtitle','Role digunakan untuk membatasi menu, aksi, dan data yang bisa diakses user di Portal Desainer.')
@section('content')
<div class="card p-4 mb-4 bg-blue-50 text-blue-700">Role digunakan untuk membatasi menu, aksi, dan data yang bisa diakses user di Portal Desainer.</div>
<div class="grid md:grid-cols-2 gap-4">@foreach($roles as $role)<div class="card p-5"><h3 class="text-lg font-semibold">{{ $role['name'] }}</h3><p class="text-sm text-slate-500 mt-1">{{ $role['slug']==='admin_desainer' ? 'Role untuk mengelola contributor, desain, review, komisi, dan kategori.' : 'Role untuk desainer yang mengupload template album Photo Book.' }}</p><div class="mt-4 space-y-2 text-sm">@foreach($role['permissions'] as $p)<div class="rounded-lg bg-slate-50 border border-slate-200 px-3 py-2">✅ {{ $p }}</div>@endforeach</div></div>@endforeach</div>
@endsection
