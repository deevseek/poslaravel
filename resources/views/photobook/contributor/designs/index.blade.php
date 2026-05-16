@extends('layouts.desainer')
@section('page-title', $isAdmin ? 'Semua Desain Contributor' : 'Desain Saya')
@section('page-subtitle', $isAdmin ? 'Review dan kelola template PhotoBook dari contributor.' : 'Kelola template PhotoBook yang Anda upload.')
@section('content')
<style>
.design-thumbnail,
.design-thumbnail-fallback {
    width: 72px;
    height: 72px;
    border-radius: 12px;
    border: 1px solid #E5E7EB;
    background: #F3F4F6;
}
.design-thumbnail {
    object-fit: cover;
    display: block;
}
.design-thumbnail-fallback {
    border-style: dashed;
}
.design-thumb-cell {
    min-height: 84px;
}
</style>
<form class="card p-5 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-6 gap-3 mb-5">
<input name="search" value="{{ request('search') }}" placeholder="Cari desain" class="rounded-xl border-slate-200 xl:col-span-2">
<select name="status" class="rounded-xl border-slate-200"><option value="">Semua status</option>@foreach(['draft','submitted','review','approved','rejected'] as $s)<option value="{{ $s }}" @selected(request('status')===$s)>{{ ucfirst($s) }}</option>@endforeach</select>
@if($isAdmin)<select name="contributor_id" class="rounded-xl border-slate-200"><option value="">Semua contributor</option>@foreach($contributors as $c)<option value="{{ $c->id }}" @selected(request('contributor_id')==$c->id)>{{ $c->name }}</option>@endforeach</select>@endif
<input name="category" value="{{ request('category') }}" placeholder="Kategori" class="rounded-xl border-slate-200">
<button class="rounded-xl bg-blue-600 text-white px-4">Filter</button><a href="{{ route('desainer.designs.index') }}" class="rounded-xl border border-slate-200 px-4 py-2 text-center">Reset</a>
</form>
<div class="card overflow-hidden">@if($designs->count())<div class="overflow-auto"><table class="w-full text-sm"><thead class="bg-slate-50"><tr><th class="p-3 text-left">Thumbnail</th><th class="p-3 text-left">Judul Desain</th>@if($isAdmin)<th class="p-3 text-left">Contributor</th>@endif<th class="p-3 text-left">Kategori</th><th class="p-3 text-left">Tema</th><th class="p-3 text-left">Ukuran</th><th class="p-3 text-left">Halaman</th><th class="p-3 text-left">File IDML</th><th class="p-3 text-left">Status</th><th class="p-3 text-left">Aktif</th><th class="p-3 text-left">Tanggal Upload</th><th class="p-3 text-left">Aksi</th></tr></thead><tbody>@foreach($designs as $d)<tr class="border-t hover:bg-slate-50/70 align-middle"><td class="p-3"><div class="design-thumb-cell flex items-center">@if($d->thumbnail_url)<img src="{{ $d->thumbnail_url }}" alt="Thumbnail {{ $d->title }}" class="design-thumbnail" loading="lazy" onerror="this.classList.add('hidden');this.nextElementSibling.classList.remove('hidden');"><div class="design-thumbnail-fallback hidden text-slate-500 flex flex-col items-center justify-center text-[11px]"><span class="text-base leading-none">🖼️</span><span>No Image</span></div>@else<div class="design-thumbnail-fallback text-slate-500 flex flex-col items-center justify-center text-[11px]"><span class="text-base leading-none">🖼️</span><span>No Image</span></div>@endif</div></td><td class="p-3 font-medium">{{ $d->title }}</td>@if($isAdmin)<td class="p-3">{{ $d->contributor?->name ?? '-' }}</td>@endif<td class="p-3">{{ $d->category }}</td><td class="p-3">{{ $d->theme }}</td><td class="p-3">{{ $d->size }}</td><td class="p-3">{{ $d->total_pages }}</td><td class="p-3">@if($d->idml_file)<span class='badge bg-emerald-100 text-emerald-700'>IDML tersedia</span>@else<span class='badge bg-slate-200 text-slate-700'>Belum ada IDML</span>@endif</td><td class="p-3"><span class="badge badge-{{ $d->status }}">{{ ucfirst($d->status) }}</span></td><td class="p-3"><span class="badge {{ $d->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-700' }}">{{ $d->is_active ? 'Aktif' : 'Nonaktif' }}</span></td><td class="p-3">{{ $d->created_at?->format('d M Y') }}</td><td class="p-3"><div class="flex flex-wrap gap-2"><a class="inline-flex items-center rounded-lg bg-blue-50 text-blue-700 px-2.5 py-1 text-xs font-medium" href="{{ route('desainer.designs.edit',$d->id) }}">Detail</a><a class="inline-flex items-center rounded-lg border border-slate-200 text-slate-700 px-2.5 py-1 text-xs" href="{{ route('desainer.designs.edit',$d->id) }}">Edit</a>@if(in_array($d->status,['draft','rejected'],true))<a class="inline-flex items-center rounded-lg bg-emerald-50 text-emerald-700 px-2.5 py-1 text-xs" href="{{ route('desainer.designs.edit',$d->id) }}">Submit Review</a>@endif</div></td></tr>@endforeach</tbody></table></div>@else
<div class="empty-state"><div class="text-4xl mb-2">🗂️</div><h3 class="font-semibold text-slate-700">Belum ada desain</h3><p>{{ $isAdmin ? 'Belum ada desain dari contributor.' : 'Upload desain pertama Anda untuk mulai berkontribusi.' }}</p><a href="{{ $isAdmin ? route('desainer.contributors.index') : route('desainer.designs.create') }}" class="inline-block mt-3 rounded-xl bg-blue-600 text-white px-4 py-2">{{ $isAdmin ? 'Tambah Contributor' : 'Upload Desain Baru' }}</a></div>@endif</div>
<div class="mt-4">{{ $designs->links() }}</div>
@endsection
