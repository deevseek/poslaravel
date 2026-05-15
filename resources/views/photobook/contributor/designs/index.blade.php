@extends('layouts.desainer')
@section('page-title', 'Desain Saya')
@section('content')
@php
$statusBadge = fn($status) => match($status){
    'approved' => 'bg-emerald-100 text-emerald-700',
    'rejected' => 'bg-rose-100 text-rose-700',
    'review' => 'bg-amber-100 text-amber-700',
    'submitted' => 'bg-blue-100 text-blue-700',
    'draft' => 'bg-slate-100 text-slate-700',
    default => 'bg-slate-200 text-slate-700',
};
@endphp
<div class="flex flex-wrap items-center justify-between gap-3">
    <div><h1 class="text-2xl font-bold">Desain Saya</h1><p class="text-sm text-slate-500">Kelola dan pantau performa desain Anda.</p></div>
    <a href="{{ route('desainer.designs.create') }}" class="rounded-xl bg-blue-600 text-white px-4 py-2">Upload Desain Baru</a>
</div>
<form method="GET" class="mt-4 rounded-2xl border border-slate-200 bg-white p-4 grid md:grid-cols-3 gap-3">
    <input name="search" value="{{ request('search') }}" class="rounded-xl border-slate-200" placeholder="Search desain...">
    <select name="status" class="rounded-xl border-slate-200">
        <option value="">Semua status</option>
        @foreach(['draft','submitted','review','approved','rejected','inactive'] as $st)
            <option value="{{ $st }}" @selected(request('status')===$st)>{{ ucfirst($st) }}</option>
        @endforeach
    </select>
    <button class="rounded-xl bg-slate-900 text-white px-4">Filter</button>
</form>

<div class="mt-5 grid sm:grid-cols-2 xl:grid-cols-3 gap-4">
@forelse($designs as $d)
    <article class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div class="aspect-[16/9] bg-slate-100">@if($d->thumbnail)<img src="{{ asset(str_replace('public/','storage/',$d->thumbnail)) }}" class="h-full w-full object-cover">@endif</div>
        <div class="p-4 space-y-2">
            <div class="flex justify-between gap-2"><h3 class="font-semibold line-clamp-1">{{ $d->title }}</h3><span class="rounded-full px-2.5 py-1 text-xs {{ $statusBadge($d->status) }}">{{ $d->status }}</span></div>
            <p class="text-sm text-slate-600">{{ $d->category }} • {{ $d->theme }}</p>
            <p class="text-xs text-slate-500">{{ $d->total_pages }} halaman • Upload {{ $d->created_at?->format('d M Y') }}</p>
            <div class="pt-2 flex gap-2">
                <a href="{{ route('desainer.designs.edit',$d->id) }}" class="flex-1 rounded-lg border border-slate-200 px-3 py-2 text-center text-sm">Detail/Edit</a>
                @if(in_array($d->status,['draft','rejected']))
                <a href="{{ route('desainer.designs.edit',$d->id) }}" class="flex-1 rounded-lg bg-blue-600 text-white px-3 py-2 text-center text-sm">Submit Review</a>
                @endif
            </div>
        </div>
    </article>
@empty
    <div class="sm:col-span-2 xl:col-span-3 rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center">
        <p class="font-semibold">Belum ada desain</p><p class="text-sm text-slate-500">Mulai dengan upload desain pertama Anda.</p>
    </div>
@endforelse
</div>
<div class="mt-5">{{ $designs->links() }}</div>
@endsection
