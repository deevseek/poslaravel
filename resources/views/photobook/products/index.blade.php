@extends('layouts.app')
@section('content')
@if ($errors->has('delete'))
<div class="mb-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
    {{ $errors->first('delete') }}
</div>
@endif

@if($products->count()===0)
<div class="bg-white border rounded-xl p-8 text-center"><h2 class="text-xl font-semibold">Belum ada Produk PhotoBook</h2><p class="text-slate-500 mt-2">Buat produk PhotoBook khusus agar desain contributor yang sudah approved bisa dikaitkan dan muncul di aplikasi customer.</p><a href="{{ route('photobook.products.create') }}" class="inline-block mt-4 rounded-xl bg-blue-600 text-white px-4 py-2">Tambah Produk PhotoBook</a></div>
@else
<div class="mb-3"><a href="{{ route('photobook.products.create') }}" class="rounded bg-blue-600 text-white px-3 py-2">Tambah Produk PhotoBook</a></div>
<div class="bg-white border rounded-xl overflow-auto"><table class="w-full text-sm"><thead><tr class="bg-slate-50"><th class="p-2">Thumbnail</th><th class="p-2">Nama</th><th>Kategori</th><th>Ukuran</th><th>Harga Dasar</th><th>Default Halaman</th><th>Harga Tambahan Halaman</th><th>Total Desain</th><th>Desain Aktif</th><th>Status</th><th>Aksi</th></tr></thead><tbody>@foreach($products as $p)<tr class="border-t"><td class="p-2">@if($p->thumbnail_url)<img src="{{ $p->thumbnail_url }}" class="photobook-main-thumbnail" alt="Thumbnail {{ $p->name }}" loading="lazy">@else<div class="photobook-thumbnail-fallback"><span class="text-base">🖼️</span><span class="text-[10px]">No Image</span></div>@endif</td><td class="p-2">{{$p->name}}</td><td>{{$p->category??'-'}}</td><td>{{$p->size}}</td><td>Rp{{number_format($p->base_price,0,',','.')}}</td><td>{{$p->default_pages}}</td><td>Rp{{number_format($p->additional_page_price,0,',','.')}}</td><td>{{ $p->total_designs_count ?? 0 }}</td><td>{{ $p->active_designs_count ?? 0 }}</td><td>{{$p->is_active?'Aktif':'Nonaktif'}}</td><td>
    <a class="text-blue-600" href="{{ route('photobook.products.show',$p) }}">Detail</a> |
    <a class="text-amber-600" href="{{ route('photobook.products.edit',$p) }}">Edit</a> |
    <form action="{{ route('photobook.products.destroy', $p) }}" method="POST" class="inline" onsubmit="return confirm('Yakin ingin menghapus produk ini?')">
        @csrf
        @method('DELETE')
        <button type="submit" class="text-red-600 hover:underline">Delete</button>
    </form>
</td></tr>@endforeach</tbody></table></div>
@endif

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
