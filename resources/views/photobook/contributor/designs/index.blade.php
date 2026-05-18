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
<select name="status" class="rounded-xl border-slate-200"><option value="">Semua status</option>@foreach(['draft','submitted','review','approved','rejected','inactive'] as $s)<option value="{{ $s }}" @selected(request('status')===$s)>{{ ucfirst($s) }}</option>@endforeach</select>
@if($isAdmin)<select name="contributor_id" class="rounded-xl border-slate-200"><option value="">Semua contributor</option>@foreach($contributors as $c)<option value="{{ $c->id }}" @selected(request('contributor_id')==$c->id)>{{ $c->name }}</option>@endforeach</select>@endif
<input name="category" value="{{ request('category') }}" placeholder="Kategori" class="rounded-xl border-slate-200">
<button class="rounded-xl bg-blue-600 text-white px-4">Filter</button><a href="{{ route('desainer.designs.index') }}" class="rounded-xl border border-slate-200 px-4 py-2 text-center">Reset</a>
</form>
@if($isAdmin)<div class="mb-4 flex flex-wrap gap-2">
<a href="{{ route('desainer.designs.index', array_merge(request()->except('page'), ['tab' => null])) }}" class="px-3 py-1.5 rounded-lg text-sm {{ request('tab') ? 'bg-slate-100 text-slate-700' : 'bg-slate-900 text-white' }}">Semua Desain</a>
<a href="{{ route('desainer.designs.index', array_merge(request()->except('page'), ['tab' => 'review'])) }}" class="px-3 py-1.5 rounded-lg text-sm {{ request('tab')==='review' ? 'bg-blue-600 text-white' : 'bg-blue-50 text-blue-700' }}">Menunggu Review</a>
<a href="{{ route('desainer.designs.index', array_merge(request()->except('page'), ['tab' => 'approved'])) }}" class="px-3 py-1.5 rounded-lg text-sm {{ request('tab')==='approved' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-700' }}">Approved</a>
<a href="{{ route('desainer.designs.index', array_merge(request()->except('page'), ['tab' => 'rejected'])) }}" class="px-3 py-1.5 rounded-lg text-sm {{ request('tab')==='rejected' ? 'bg-red-600 text-white' : 'bg-red-50 text-red-700' }}">Rejected</a>
</div>@endif
<div class="card overflow-hidden">
@if($designs->count())
    <div class="overflow-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50">
                <tr>
                    <th class="p-3 text-left">Thumbnail</th>
                    <th class="p-3 text-left">Judul Desain</th>
                    @if($isAdmin)<th class="p-3 text-left">Contributor</th>@endif
                    <th class="p-3 text-left">Kategori</th>
                    <th class="p-3 text-left">Tema</th>
                    <th class="p-3 text-left">Ukuran</th>
                    <th class="p-3 text-left">Halaman</th>
                    <th class="p-3 text-left">File IDML</th><th class="p-3 text-left">Package</th>
                    <th class="p-3 text-left">Status</th>
                    <th class="p-3 text-left">Aktif</th>
                    <th class="p-3 text-left">Tanggal Upload</th>
                    <th class="p-3 text-left">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($designs as $d)
                    <tr class="border-t hover:bg-slate-50/70 align-middle">
                        <td class="p-3">
                            <div class="design-thumb-cell flex items-center">
                                @if($d->thumbnail_url)
                                    <img src="{{ $d->thumbnail_url }}" alt="Thumbnail {{ $d->title }}" class="design-thumbnail" loading="lazy" onerror="this.classList.add('hidden');this.nextElementSibling.classList.remove('hidden');">
                                    <div class="design-thumbnail-fallback hidden text-slate-500 flex flex-col items-center justify-center text-[11px]"><span class="text-base leading-none">🖼️</span><span>No Image</span></div>
                                @else
                                    <div class="design-thumbnail-fallback text-slate-500 flex flex-col items-center justify-center text-[11px]"><span class="text-base leading-none">🖼️</span><span>No Image</span></div>
                                @endif
                            </div>
                        </td>
                        <td class="p-3 font-medium">{{ $d->title }}</td>
                        @if($isAdmin)<td class="p-3">{{ $d->contributor?->name ?? '-' }}</td>@endif
                        <td class="p-3">{{ $d->category }}</td>
                        <td class="p-3">{{ $d->theme }}</td>
                        <td class="p-3">{{ $d->size }}</td>
                        <td class="p-3">{{ $d->total_pages }}</td>
                        <td class="p-3">
                            @if($d->idml_file)
                                <span class='badge bg-emerald-100 text-emerald-700'>IDML tersedia</span>
                            @else
                                <span class='badge bg-slate-200 text-slate-700'>Belum ada IDML</span>
                            @endif
                        </td>
                        <td class="p-3">
                            <span class='badge {{ ['none'=>'bg-slate-200 text-slate-700','uploaded'=>'bg-blue-100 text-blue-700','extracted'=>'bg-emerald-100 text-emerald-700','invalid'=>'bg-red-100 text-red-700'][$d->package_status ?? 'none'] ?? 'bg-slate-200 text-slate-700' }}'>Package {{ $d->package_status ?? 'none' }}</span>
                        </td>
                        <td class="p-3">
                            <span class="badge {{ ['draft'=>'bg-slate-200 text-slate-700','submitted'=>'bg-blue-100 text-blue-700','review'=>'bg-amber-100 text-amber-700','approved'=>'bg-emerald-100 text-emerald-700','rejected'=>'bg-red-100 text-red-700','inactive'=>'bg-slate-700 text-white'][$d->status] ?? 'bg-slate-100 text-slate-700' }}">{{ ucfirst($d->status) }}</span>
                            @if($d->status==='rejected' && $d->rejection_reason)
                                <p class="text-xs text-red-600 mt-1">Alasan ditolak: {{ $d->rejection_reason }}</p>
                            @endif
                        </td>
                        <td class="p-3"><span class="badge {{ $d->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-700' }}">{{ $d->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td class="p-3">{{ $d->created_at?->format('d M Y') }}</td>
                        <td class="p-3">
                            <div class="flex flex-wrap gap-2">
                                <a class="inline-flex items-center rounded-lg bg-blue-50 text-blue-700 px-2.5 py-1 text-xs font-medium" href="{{ route('desainer.designs.edit',$d->id) }}">Detail</a>
                                <a class="inline-flex items-center rounded-lg border border-slate-200 text-slate-700 px-2.5 py-1 text-xs" href="{{ route('desainer.designs.edit',$d->id) }}">Edit</a>
                                @if(!$isAdmin && in_array($d->status,['draft','rejected'],true))
                                    <a class="inline-flex items-center rounded-lg bg-emerald-50 text-emerald-700 px-2.5 py-1 text-xs" href="{{ route('desainer.designs.edit',$d->id) }}">Submit Review</a>
                                @endif
                                @if($isAdmin && in_array($d->status,['submitted','review'],true))
                                    <form method='POST' action='{{ route('desainer.designs.mark-review',$d->id) }}'>@csrf<button class='inline-flex items-center rounded-lg bg-blue-50 text-blue-700 px-2.5 py-1 text-xs'>Review</button></form>
                                    <button type='button' data-modal-approve='{{ $d->id }}' class='inline-flex items-center rounded-lg bg-emerald-600 text-white px-2.5 py-1 text-xs'>Approve</button>
                                    <button type='button' data-modal-reject='{{ $d->id }}' class='inline-flex items-center rounded-lg bg-red-600 text-white px-2.5 py-1 text-xs'>Reject</button>
                                @endif
                                @if($isAdmin && $d->status==='approved')
                                    <form method='POST' action='{{ route('desainer.designs.toggle-active',$d->id) }}'>@csrf<button class='inline-flex items-center rounded-lg border border-slate-200 text-slate-700 px-2.5 py-1 text-xs'>Nonaktifkan</button></form>
                                    @if($d->idml_file_url)
                                        <a href='{{ $d->idml_file_url }}' class='inline-flex items-center rounded-lg bg-slate-900 text-white px-2.5 py-1 text-xs'>Download IDML</a>
                                    @endif
                                @endif

                                <form method='POST' action='{{ route('desainer.designs.destroy',$d->id) }}' onsubmit="return confirm('Yakin ingin menghapus desain ini?');">@csrf @method('DELETE')<button class='inline-flex items-center rounded-lg bg-red-50 text-red-700 px-2.5 py-1 text-xs'>Delete</button></form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@else
    <div class="empty-state"><div class="text-4xl mb-2">🗂️</div><h3 class="font-semibold text-slate-700">Belum ada desain</h3><p>{{ $isAdmin ? 'Belum ada desain dari contributor.' : 'Upload desain pertama Anda untuk mulai berkontribusi.' }}</p><a href="{{ $isAdmin ? route('desainer.contributors.index') : route('desainer.designs.create') }}" class="inline-block mt-3 rounded-xl bg-blue-600 text-white px-4 py-2">{{ $isAdmin ? 'Tambah Contributor' : 'Upload Desain Baru' }}</a></div>
@endif
</div>
<div class="mt-4">{{ $designs->links() }}</div>
@endsection

@if($isAdmin)
@foreach($designs as $d)
<div id="approve-modal-{{ $d->id }}" class="hidden fixed inset-0 bg-black/50 z-50 items-center justify-center"><div class="bg-white p-5 rounded-xl max-w-md w-full"><h3 class="font-semibold text-lg">Approve Desain?</h3><p class="text-sm text-slate-600 mt-2">Desain yang disetujui akan aktif dan muncul di aplikasi customer PhotoBook.</p><div class="mt-4 flex justify-end gap-2"><button type="button" data-close-modal class="px-3 py-2 border rounded-lg">Batal</button><form method="POST" action="{{ route('desainer.designs.approve',$d->id) }}">@csrf<button class="px-3 py-2 rounded-lg bg-emerald-600 text-white">Approve Desain</button></form></div></div></div>
<div id="reject-modal-{{ $d->id }}" class="hidden fixed inset-0 bg-black/50 z-50 items-center justify-center"><div class="bg-white p-5 rounded-xl max-w-md w-full"><h3 class="font-semibold text-lg">Tolak Desain?</h3><p class="text-sm text-slate-600 mt-2">Berikan alasan penolakan agar contributor bisa memperbaiki desain.</p><form method="POST" action="{{ route('desainer.designs.reject',$d->id) }}" class="mt-3">@csrf<textarea name="rejection_reason" class="w-full rounded-lg border-slate-300" rows="4" required minlength="5"></textarea>@error('rejection_reason')<p class="text-xs text-red-600">{{ $message }}</p>@enderror<div class="mt-4 flex justify-end gap-2"><button type="button" data-close-modal class="px-3 py-2 border rounded-lg">Batal</button><button class="px-3 py-2 rounded-lg bg-red-600 text-white">Tolak Desain</button></div></form></div></div>
@endforeach
<script>document.querySelectorAll('[data-modal-approve]').forEach(b=>b.onclick=()=>{let m=document.getElementById('approve-modal-'+b.dataset.modalApprove);m.classList.remove('hidden');m.classList.add('flex');});document.querySelectorAll('[data-modal-reject]').forEach(b=>b.onclick=()=>{let m=document.getElementById('reject-modal-'+b.dataset.modalReject);m.classList.remove('hidden');m.classList.add('flex');});document.querySelectorAll('[data-close-modal]').forEach(b=>b.onclick=()=>{const m=b.closest('.fixed');m.classList.add('hidden');m.classList.remove('flex');});</script>
@endif
