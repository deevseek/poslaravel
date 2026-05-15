@extends('layouts.desainer')
@section('page-title', $isAdmin ? 'Semua Desain Contributor' : 'Desain Saya')
@section('page-subtitle', $isAdmin ? 'Review, approve, dan kelola desain yang dikirim contributor.' : 'Kelola desain album yang Anda upload.')
@section('content')
<form class="card p-4 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-6 gap-3 mb-4">
<input name="search" value="{{ request('search') }}" placeholder="Cari desain" class="rounded-xl border-slate-200">
<select name="status" class="rounded-xl border-slate-200"><option value="">Semua Status</option>@foreach(['draft','submitted','review','approved','rejected'] as $s)<option value="{{ $s }}" @selected(request('status')===$s)>{{ ucfirst($s) }}</option>@endforeach</select>
@if($isAdmin)<select name="contributor_id" class="rounded-xl border-slate-200"><option value="">Semua Contributor</option>@foreach($contributors as $c)<option value="{{ $c->id }}" @selected(request('contributor_id')==$c->id)>{{ $c->name }}</option>@endforeach</select>@endif
<input name="category" value="{{ request('category') }}" placeholder="Kategori" class="rounded-xl border-slate-200">
<button class="rounded-xl bg-blue-600 text-white px-4">Filter</button><a href="{{ route('desainer.designs.index') }}" class="rounded-xl border border-slate-200 px-4 py-2 text-center">Reset</a>
</form>

<div class="card overflow-hidden">
@if($designs->count())
<div class="overflow-auto"><table class="w-full text-sm"><thead class="bg-slate-50"><tr><th class="p-3 text-left">Thumbnail</th><th class="p-3 text-left">Judul</th>@if($isAdmin)<th class="p-3 text-left">Contributor</th>@endif<th class="p-3 text-left">Kategori</th><th class="p-3 text-left">Tema</th><th class="p-3 text-left">Hal</th><th class="p-3 text-left">Status</th><th class="p-3 text-left">Upload</th><th class="p-3 text-left">Aksi</th></tr></thead><tbody>
@foreach($designs as $d)<tr class="border-t"><td class="p-3">@if($d->thumbnail)<img src="{{ asset('storage/'.str_replace('public/','',$d->thumbnail)) }}" class="w-14 h-14 object-cover rounded-lg">@else<div class="w-14 h-14 bg-slate-100 rounded-lg"></div>@endif</td><td class="p-3 font-medium">{{ $d->title }}</td>@if($isAdmin)<td class="p-3">{{ $d->contributor?->name ?? '-' }}</td>@endif<td class="p-3">{{ $d->category }}</td><td class="p-3">{{ $d->theme }}</td><td class="p-3">{{ $d->total_pages }}</td><td class="p-3"><span class="badge badge-{{ $d->status }}">{{ ucfirst($d->status) }}</span></td><td class="p-3">{{ $d->created_at?->format('d M Y') }}</td><td class="p-3"><a class="text-blue-600" href="{{ route('desainer.designs.edit',$d->id) }}">Edit</a></td></tr>
@endforeach</tbody></table></div>
@else
<div class="empty-state"><div class="text-4xl mb-2">🗂️</div><h3 class="font-semibold text-slate-700">Belum ada desain</h3><p>{{ $isAdmin ? 'Belum ada desain dari contributor.' : 'Upload desain pertama Anda untuk mulai berkontribusi.' }}</p><a href="{{ $isAdmin ? route('desainer.contributors.index') : route('desainer.designs.create') }}" class="inline-block mt-3 rounded-xl bg-blue-600 text-white px-4 py-2">{{ $isAdmin ? 'Tambah Contributor' : 'Upload Desain Baru' }}</a></div>
@endif
</div>
<div class="mt-4">{{ $designs->links() }}</div>
@endsection
