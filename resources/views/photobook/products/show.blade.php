@extends('layouts.app')
@section('content')
<div class="bg-white p-4 rounded-xl border">
  <div class="flex items-start gap-4">
    <div class="relative w-[72px] h-[72px]">
      @if($product->thumbnail_url)
      <img src="{{ $product->thumbnail_url }}" class="photobook-thumb" onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');">
      @endif
      <div class="photobook-thumb-fallback {{ $product->thumbnail_url ? 'hidden' : '' }}"><span class="text-base">🖼️</span><span class="text-[10px]">No Image</span></div>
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
.photobook-thumb{width:72px;height:72px;object-fit:cover;border-radius:12px;border:1px solid #E5E7EB;background:#F3F4F6;display:block}
.photobook-thumb-fallback{width:72px;height:72px;border-radius:12px;border:1px dashed #D1D5DB;background:#F3F4F6;color:#6B7280;display:flex;align-items:center;justify-content:center;flex-direction:column;gap:2px}
</style>
@endsection
