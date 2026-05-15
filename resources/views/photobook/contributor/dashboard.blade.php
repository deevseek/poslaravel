@extends('layouts.desainer')
@section('page-title', 'Dashboard Desainer')
@section('content')
@php
$statusBadge = fn($status) => match($status){
    'approved' => 'bg-emerald-100 text-emerald-700',
    'rejected' => 'bg-rose-100 text-rose-700',
    'review','submitted' => 'bg-amber-100 text-amber-700',
    'draft' => 'bg-slate-100 text-slate-700',
    default => 'bg-blue-100 text-blue-700',
};
@endphp
<section class="rounded-2xl bg-gradient-to-r from-slate-900 to-blue-700 text-white p-6 shadow-sm">
    <h1 class="text-2xl font-bold">Dashboard Desainer</h1>
    <p class="mt-1 text-blue-100">Kelola desain album Photo Book Anda dan pantau status review.</p>
    <a href="{{ route('desainer.designs.create') }}" class="mt-4 inline-flex rounded-xl bg-white text-blue-700 px-4 py-2 font-medium">Upload Desain Baru</a>
</section>

<section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
@foreach([
['Total Desain',$stats['total'] ?? 0,'🧩','bg-blue-50 text-blue-700'],
['Draft',$stats['draft'] ?? 0,'📝','bg-slate-100 text-slate-700'],
['Menunggu Review',$stats['review'] ?? 0,'⏳','bg-amber-100 text-amber-700'],
['Approved',$stats['approved'] ?? 0,'✅','bg-emerald-100 text-emerald-700'],
['Rejected',$stats['rejected'] ?? 0,'⛔','bg-rose-100 text-rose-700'],
['Total Komisi','Rp '.number_format($stats['commission_total'] ?? 0,0,',','.'),'💰','bg-indigo-100 text-indigo-700'],
['Komisi Pending','Rp '.number_format($stats['commission_pending'] ?? 0,0,',','.'),'💸','bg-violet-100 text-violet-700'],
['Komisi Dibayar','Rp '.number_format($stats['commission_paid'] ?? 0,0,',','.'),'🏦','bg-cyan-100 text-cyan-700'],
] as [$label,$value,$icon,$tone])
<div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
    <div class="flex items-start justify-between">
        <div><p class="text-xs text-slate-500">{{ $label }}</p><p class="text-2xl font-bold mt-1">{{ $value }}</p></div>
        <span class="rounded-xl px-3 py-2 text-lg {{ $tone }}">{{ $icon }}</span>
    </div>
</div>
@endforeach
</section>

<section class="grid lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200"><h3 class="font-semibold">Desain Terbaru</h3></div>
        @if($recentDesigns->isEmpty())
            <div class="p-10 text-center">
                <div class="text-4xl mb-2">🗂️</div><p class="font-semibold">Belum ada desain</p>
                <p class="text-sm text-slate-500 mb-4">Upload desain album pertama Anda untuk mulai berkontribusi.</p>
                <a href="{{ route('desainer.designs.create') }}" class="inline-flex rounded-lg bg-blue-600 px-4 py-2 text-sm text-white">Upload Desain</a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-slate-600"><tr><th class="px-4 py-3 text-left">Thumbnail</th><th class="px-4 py-3 text-left">Judul</th><th class="px-4 py-3">Kategori</th><th class="px-4 py-3">Tema</th><th class="px-4 py-3">Halaman</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Tanggal</th><th class="px-4 py-3">Aksi</th></tr></thead>
                    <tbody>
                    @foreach($recentDesigns as $d)
                        <tr class="border-t"><td class="px-4 py-3">@if($d->thumbnail)<img src="{{ asset(str_replace('public/','storage/',$d->thumbnail)) }}" class="h-12 w-12 rounded-lg object-cover">@else<div class="h-12 w-12 rounded-lg bg-slate-100"></div>@endif</td><td class="px-4 py-3 font-medium">{{ $d->title }}</td><td class="px-4 py-3 text-center">{{ $d->category }}</td><td class="px-4 py-3 text-center">{{ $d->theme }}</td><td class="px-4 py-3 text-center">{{ $d->total_pages }}</td><td class="px-4 py-3 text-center"><span class="px-2.5 py-1 rounded-full text-xs font-medium {{ $statusBadge($d->status) }}">{{ $d->status }}</span></td><td class="px-4 py-3 text-center">{{ $d->created_at?->format('d M Y') }}</td><td class="px-4 py-3 text-center"><a href="{{ route('desainer.designs.edit',$d->id) }}" class="text-blue-600">Edit</a></td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm p-5">
        <h3 class="font-semibold mb-4">Status Review</h3>
        <ol class="space-y-3 text-sm">
            <li class="flex gap-3"><span class="h-7 w-7 rounded-full bg-slate-200 flex items-center justify-center">1</span><div><p class="font-medium">Draft</p><p class="text-slate-500">Simpan data desain awal.</p></div></li>
            <li class="flex gap-3"><span class="h-7 w-7 rounded-full bg-blue-200 text-blue-800 flex items-center justify-center">2</span><div><p class="font-medium">Submit Review</p><p class="text-slate-500">Kirim desain untuk diverifikasi.</p></div></li>
            <li class="flex gap-3"><span class="h-7 w-7 rounded-full bg-amber-200 text-amber-800 flex items-center justify-center">3</span><div><p class="font-medium">Ditinjau Admin</p><p class="text-slate-500">Admin memeriksa kualitas dan kelengkapan.</p></div></li>
            <li class="flex gap-3"><span class="h-7 w-7 rounded-full bg-emerald-200 text-emerald-800 flex items-center justify-center">4</span><div><p class="font-medium">Approved / Rejected</p><p class="text-slate-500">Perbaiki jika ditolak atau langsung tayang jika disetujui.</p></div></li>
        </ol>
    </div>
</section>
@endsection
