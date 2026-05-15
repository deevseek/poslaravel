@extends('layouts.desainer')
@section('page-title', $design->id ? 'Edit Desain' : 'Upload Desain')
@section('page-subtitle','Lengkapi informasi desain dalam 4 langkah agar cepat direview admin.')
@section('content')
<div class="max-w-7xl mx-auto grid lg:grid-cols-3 gap-5">
    <div class="mb-4"><h1 class="text-2xl font-bold">{{ $design->id ? 'Edit Desain' : 'Upload Desain Baru' }}</h1><p class="text-slate-500 text-sm">Lengkapi data desain secara detail untuk mempermudah proses review.</p></div>
    <form method="POST" enctype="multipart/form-data" action="{{ $design->id ? route('desainer.designs.update',$design->id) : route('desainer.designs.store') }}" class="space-y-5 lg:col-span-2">@csrf @if($design->id) @method('PUT') @endif

        <section class="rounded-2xl border border-slate-200 bg-white p-5 space-y-4 shadow-sm">
            <h3 class="font-semibold">Informasi Desain</h3>
            <div class="grid md:grid-cols-2 gap-3">
                <input class="rounded-xl border-slate-200" name="title" placeholder="Judul desain" value="{{ old('title',$design->title) }}" required>
                <input class="rounded-xl border-slate-200" name="theme" placeholder="Tema" value="{{ old('theme',$design->theme) }}" required>
                <input class="rounded-xl border-slate-200" name="category" placeholder="Kategori" value="{{ old('category',$design->category) }}" required>
                <input class="rounded-xl border-slate-200" name="size" placeholder="Ukuran" value="{{ old('size',$design->size) }}" required>
                <input type="number" min="1" class="rounded-xl border-slate-200" name="total_pages" placeholder="Jumlah halaman" value="{{ old('total_pages',$design->total_pages) }}" required>
                <input class="rounded-xl border-slate-200" name="cover_type" placeholder="Jenis cover" value="{{ old('cover_type',$design->cover_type) }}">
                <input class="rounded-xl border-slate-200" name="paper_type" placeholder="Jenis kertas" value="{{ old('paper_type',$design->paper_type) }}">
            </div>
            <textarea class="rounded-xl border-slate-200 w-full" rows="4" name="description" placeholder="Catatan / deskripsi desain">{{ old('description',$design->description) }}</textarea>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 space-y-4 shadow-sm">
            <h3 class="font-semibold">Upload File</h3>
            <div class="grid md:grid-cols-3 gap-3 text-sm">
                <label class="rounded-xl border-2 border-dashed border-slate-300 p-4 bg-slate-50">Thumbnail <input type="file" name="thumbnail" class="mt-2 block w-full text-xs"><p class="text-xs text-slate-500 mt-1">JPG/PNG/WEBP max 4MB</p></label>
                <label class="rounded-xl border-2 border-dashed border-slate-300 p-4 bg-slate-50">File Preview <input type="file" name="preview_file" class="mt-2 block w-full text-xs"><p class="text-xs text-slate-500 mt-1">PDF/JPG/PNG/ZIP max 20MB</p></label>
                <label class="rounded-xl border-2 border-dashed border-slate-300 p-4 bg-slate-50">File Source <input type="file" name="source_file" class="mt-2 block w-full text-xs"><p class="text-xs text-slate-500 mt-1">PSD/AI/CDR/PDF/ZIP max 50MB</p></label>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="font-semibold mb-3">Komisi / Harga</h3>
            <div class="grid md:grid-cols-3 gap-3">
                <input type="number" min="0" step="0.01" class="rounded-xl border-slate-200" name="price" placeholder="Harga desain" value="{{ old('price',$design->price) }}">
                <select name="commission_type" class="rounded-xl border-slate-200"><option value="">Tipe komisi</option><option value="fixed" @selected(old('commission_type',$design->commission_type)==='fixed')>Fixed</option><option value="percentage" @selected(old('commission_type',$design->commission_type)==='percentage')>Percentage</option></select>
                <input type="number" min="0" step="0.01" class="rounded-xl border-slate-200" name="commission_value" placeholder="Nilai komisi" value="{{ old('commission_value',$design->commission_value) }}">
            </div>
        </section>

        <div class="flex flex-wrap gap-3">
            <button class="rounded-xl bg-slate-800 text-white px-5 py-2.5">Simpan Draft</button>
            <button name="submit_review" value="1" class="rounded-xl bg-blue-600 text-white px-5 py-2.5">Simpan & Submit Review</button>
        </div>
    </form><aside class="card p-5 h-fit"><h3 class="font-semibold mb-3">Ringkasan Draft</h3><div class="space-y-2 text-sm"><p><b>Judul:</b> {{ old('title',$design->title) ?: '-' }}</p><p><b>Kategori:</b> {{ old('category',$design->category) ?: '-' }}</p><p><b>Tema:</b> {{ old('theme',$design->theme) ?: '-' }}</p><p><b>Jumlah halaman:</b> {{ old('total_pages',$design->total_pages) ?: '-' }}</p><p><b>Status:</b> <span class="badge badge-draft">Draft</span></p></div><div class="mt-4 text-xs text-slate-500">Tips: gunakan thumbnail menarik dan pastikan file source tidak corrupt.</div></aside>
</div>
@endsection
