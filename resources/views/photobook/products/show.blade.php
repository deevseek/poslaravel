@extends('layouts.app')
@section('content')
<div class="bg-white p-4 rounded-xl border">
  <div class="flex items-start gap-4">
    <div>
      @if($product->thumbnail_url)
      <img src="{{ $product->thumbnail_url }}" class="photobook-main-thumbnail" alt="Thumbnail {{ $product->name }}">
      @else
      <div class="photobook-thumbnail-fallback"><span class="text-base">🖼️</span><span class="text-[10px]">No Image</span></div>
      @endif
    </div>
    <div>
      <h1 class="font-bold text-lg">{{ $product->name }}</h1>
      <p>{{ $product->category }} | {{ $product->size }}</p>
      @if(empty($product->image) && $product->activeDesigns->first())
      <p class="text-xs text-slate-500 mt-1">Thumbnail menggunakan desain contributor: {{ $product->activeDesigns->first()->title }}</p>
      @endif
      <a class="text-blue-600" href="{{ route('photobook.products.edit',$product) }}">Edit</a>
    </div>
  </div>
</div>
@include('photobook.products._designs-section')
<style>
.photobook-main-thumbnail {
    width: 72px;
    height: 72px;
    object-fit: cover;
    border-radius: 14px;
    border: 1px solid #E5E7EB;
    background: #F3F4F6;
    display: block;
}

.photobook-thumbnail-fallback {
    width: 72px;
    height: 72px;
    border-radius: 14px;
    border: 1px dashed #CBD5E1;
    background: #F8FAFC;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-direction: column;
    font-size: 11px;
    color: #64748B;
}
</style>
@endsection
