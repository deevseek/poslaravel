@extends('layouts.app')
@section('content')
<div class="space-y-4"><h1 class="text-xl font-bold">Produk PhotoBook</h1>
@if($products->count()===0)
<div class="bg-white border rounded-2xl p-10 text-center">
    <div class="text-4xl mb-2">📚</div>
    <h2 class="text-lg font-semibold">Belum ada Produk PhotoBook</h2>
    <p class="text-slate-600 mt-1">Buat produk PhotoBook terlebih dahulu agar desain contributor yang sudah approved bisa dikaitkan dan muncul di aplikasi customer.</p>
    <a href="{{ route('products.create') }}" class="inline-block mt-4 rounded-xl bg-blue-600 text-white px-4 py-2">Tambah Produk PhotoBook</a>
</div>
@else
<div class="bg-white border rounded-xl overflow-auto"><table class="w-full text-sm"><thead><tr class="bg-slate-50"><th class="p-2">Nama</th><th>Ukuran</th><th>Harga Dasar</th><th>Default Halaman</th><th>Total Desain</th><th>Desain Aktif</th><th>Status</th><th>Aksi</th></tr></thead><tbody>@foreach($products as $p)<tr class="border-t"><td class="p-2">{{$p->name}}</td><td>{{$p->size}}</td><td>Rp{{number_format($p->base_price,0,',','.')}}</td><td>{{$p->default_pages}}</td><td>{{ $p->total_designs_count ?? 0 }} desain</td><td>{{ $p->active_designs_count ?? 0 }} aktif</td><td>{{$p->is_active?'Aktif':'Nonaktif'}}</td><td><a class="text-blue-600" href="{{ route('photobook.products.designs',$p->id) }}">Kelola Desain</a></td></tr>@endforeach</tbody></table></div>
{{ $products->links() }}
@endif
</div>
@endsection
