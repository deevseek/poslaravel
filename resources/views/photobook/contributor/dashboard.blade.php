@extends('layouts.desainer')
@section('page-title', auth('photobook_contributor')->user()?->isAdminDesainer() ? 'Dashboard Admin Desainer' : 'Dashboard Desainer')
@section('page-subtitle', auth('photobook_contributor')->user()?->isAdminDesainer() ? 'Kelola contributor, review desain album, dan pantau komisi.' : 'Upload desain album Anda dan pantau status review.')
@section('content')
@php($user=auth('photobook_contributor')->user())
@php($isAdmin=$user->isAdminDesainer())
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
@foreach(($isAdmin?['👥|Total Contributor|total_contributor','✅|Contributor Aktif|active_contributor','🎨|Total Desain|total','🕒|Menunggu Review|review','👍|Approved|approved','👎|Rejected|rejected','💰|Komisi Pending|commission_pending','🏦|Komisi Dibayar|commission_paid']:['🎨|Total Desain Saya|total','📝|Draft|draft','🕒|Menunggu Review|review','👍|Approved|approved','👎|Rejected|rejected','⏳|Komisi Pending|commission_pending','🏦|Komisi Dibayar|commission_paid']) as $item)
@php([$icon,$label,$key]=explode('|',$item))
<div class="card stat"><p>{{ $icon }} {{ $label }}</p><p class="text-3xl font-bold mt-2">{{ is_numeric($stats[$key]??0) ? number_format($stats[$key]??0,0,',','.') : ($stats[$key]??0) }}</p><p class="text-xs text-slate-500 mt-1">Update real-time portal desainer</p></div>
@endforeach
</div>

<div class="grid lg:grid-cols-3 gap-4 mt-6">
<div class="card p-5"><h3 class="font-semibold mb-3">{{ $isAdmin ? 'Desain Menunggu Review' : 'Desain Terbaru Saya' }}</h3>
@if($recentDesigns->count())<div class="space-y-3">@foreach($recentDesigns->take(5) as $d)<div class="flex items-center justify-between border-b pb-2"><div><p class="font-medium">{{ $d->title }}</p><p class="text-xs text-slate-500">{{ $isAdmin ? ($d->contributor?->name ?? '-') : 'Desain Anda' }} • {{ $d->created_at?->format('d M Y') }}</p></div><span class="badge badge-{{ $d->status }}">{{ ucfirst($d->status) }}</span></div>@endforeach</div>@else<div class="empty-state">Belum ada desain menunggu review.</div>@endif
</div>
@if($isAdmin)<div class="card p-5"><h3 class="font-semibold mb-3">Contributor Terbaru</h3>@php($latestContrib=\App\Models\PhotobookContributor::latest()->limit(5)->get())<div class="space-y-2">@foreach($latestContrib as $c)<div class="flex justify-between items-center border-b pb-2"><div><p class="font-medium">{{ $c->name }}</p><p class="text-xs text-slate-500">{{ $c->email }}</p></div><span class="badge {{ $c->status==='active' ? 'badge-approved' : 'badge-draft' }}">{{ $c->status }}</span></div>@endforeach</div></div>@endif<div class="card p-5"><h3 class="font-semibold mb-3">Alur Kerja Desain</h3><div class="grid grid-cols-1 sm:grid-cols-2 gap-3">@foreach(['Upload Desain','Submit Review','Review Admin','Approved / Rejected','Siap Dipakai Customer'] as $step)<div class="rounded-xl border border-slate-200 p-3 text-sm">✔ {{ $step }}</div>@endforeach</div></div>
</div>
@endsection
