@extends('layouts.desainer')
@section('page-title','Tambah Contributor')
@section('content')<form method="POST" action="{{ route('desainer.contributors.store') }}" class="bg-white p-4 rounded">@include('photobook.contributor.contributors._form')</form>@endsection
