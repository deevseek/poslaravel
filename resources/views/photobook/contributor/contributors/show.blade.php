@extends('layouts.desainer')
@section('page-title','Detail Contributor')
@section('content')<div class="bg-white p-4 rounded"><p>{{ $c->name }} ({{ $c->email }})</p><p>Role: {{ $c->role }}</p><p>Status: {{ $c->status }}</p></div>@endsection
