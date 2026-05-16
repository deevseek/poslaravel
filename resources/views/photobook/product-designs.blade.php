@extends('layouts.app')
@section('content')
<div class="space-y-4">
<h1 class="text-xl font-bold">Desain PhotoBook - {{ $product->name }}</h1>
<p>Ukuran: {{ $product->size }} · Default halaman: {{ $product->default_pages }}</p>
<form method="GET" class="grid md:grid-cols-5 gap-2">
    <input name="search" value="{{ request('search') }}" placeholder="Cari judul desain" class="border rounded px-3 py-2 md:col-span-2">
    <input name="category" value="{{ request('category') }}" placeholder="Kategori" class="border rounded px-3 py-2">
    <input name="theme" value="{{ request('theme') }}" placeholder="Tema" class="border rounded px-3 py-2">
    <input name="size" value="{{ request('size',$product->size) }}" placeholder="Ukuran" class="border rounded px-3 py-2">
    <select name="contributor_id" class="border rounded px-3 py-2">
        <option value="">Semua Contributor</option>
        @foreach($contributors as $contributor)
            <option value="{{ $contributor->id }}" @selected((string)request('contributor_id')===(string)$contributor->id)>{{ $contributor->name }}</option>
        @endforeach
    </select>
    <div><button class="bg-blue-600 text-white px-3 py-2 rounded">Filter</button></div>
</form>
<form method="POST" action="{{ route('photobook.products.designs.sync',$product->id) }}">@csrf
<div class="grid md:grid-cols-2 lg:grid-cols-3 gap-3">
@forelse($designs as $d)
<label class="border rounded-xl p-3 flex gap-3"><input type="checkbox" name="design_ids[]" value="{{ $d->id }}" @checked($linkedDesigns->has($d->id))><div>@if($d->thumbnail_url)<img src="{{ $d->thumbnail_url }}" class="w-20 h-20 rounded object-cover">@endif</div><div><div class="font-semibold">{{ $d->title }}</div><div class="text-xs">{{ $d->contributor?->name }} · {{ $d->category }} · {{ $d->theme }}</div><div class="text-xs">{{ $d->size }} · {{ $d->total_pages }} halaman</div></div></label>
@empty
<div class="col-span-3 p-4 border rounded">Belum ada desain approved aktif.</div>
@endforelse
</div>
<div class="mt-3"><button class="bg-emerald-600 text-white px-4 py-2 rounded">Tambahkan Desain</button></div>
</form>
{{ $designs->links() }}
</div>
@endsection
