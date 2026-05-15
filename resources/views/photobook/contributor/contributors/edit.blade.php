@extends('layouts.desainer')
@section('page-title','Edit Contributor')
@section('content')<form method="POST" action="{{ route('desainer.contributors.update',$c->id) }}" class="bg-white p-4 rounded">@method('PUT')@include('photobook.contributor.contributors._form')</form>
<form method="POST" action="{{ route('desainer.contributors.reset-password',$c->id) }}" class="bg-white p-4 rounded mt-3">@csrf<input type="password" name="password" placeholder="Password baru" class="border rounded px-3 py-2"><input type="password" name="password_confirmation" placeholder="Konfirmasi" class="border rounded px-3 py-2"><button class="bg-slate-800 text-white rounded px-4 py-2">Reset Password</button></form>
@endsection
