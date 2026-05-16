@extends('layouts.app')
@section('content')<div class="bg-white p-4 rounded-xl border"><h1 class="font-bold text-lg">{{ $product->name }}</h1><p>{{ $product->category }} | {{ $product->size }}</p><a class="text-blue-600" href="{{ route('photobook.products.edit',$product) }}">Edit</a></div>@include('photobook.products._designs-section')@endsection
