@extends('layouts.app')
@section('content')<div class="bg-white p-4 rounded-xl border"><h1 class="font-bold text-lg mb-4">Edit Produk PhotoBook</h1><form method="POST" action="{{ route('photobook.products.update',$product) }}">@php($method='PUT')@include('photobook.products._form')</form></div>@include('photobook.products._designs-section')</div>@endsection
