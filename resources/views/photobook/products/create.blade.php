@extends('layouts.app')
@section('content')<div class="bg-white p-4 rounded-xl border"><h1 class="font-bold text-lg mb-4">Tambah Produk PhotoBook</h1><form method="POST" action="{{ route('photobook.products.store') }}">@include('photobook.products._form', ['selectedDesign' => $selectedDesign ?? null])</form></div>@endsection
