<aside class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm lg:sticky lg:top-6 h-fit" id="draft-summary">
  <h3 class="font-semibold text-slate-900 mb-3">Ringkasan Draft</h3>
  <img id="thumbPreview" src="" alt="Thumbnail" class="hidden w-full h-40 object-cover rounded-xl mb-3 border border-slate-200">
  <div class="space-y-2 text-sm">
    <p><b>Judul:</b> <span data-summary="title">{{ old('title',$design->title) ?: '-' }}</span></p>
    <p><b>Kategori:</b> <span data-summary="category">{{ old('category',$design->category) ?: '-' }}</span></p>
    <p><b>Tema:</b> <span data-summary="theme">{{ old('theme',$design->theme) ?: '-' }}</span></p>
    <p><b>Ukuran:</b> <span data-summary="size">{{ old('size',$design->size) ?: '-' }}</span></p>
    <p><b>Jumlah halaman:</b> <span data-summary="total_pages">{{ old('total_pages',$design->total_pages) ?: '-' }}</span></p>
    <p><b>Status:</b> <span class="inline-flex rounded-full bg-amber-100 text-amber-800 px-2 py-0.5 text-xs font-semibold">Draft</span></p>
  </div>
  <div class="mt-4 border-t pt-3">
    <p class="text-xs font-semibold text-slate-600 mb-2">Kelengkapan data</p>
    <ul class="space-y-1 text-xs" id="completionList"></ul>
  </div>
  <p class="mt-4 text-xs text-slate-500">Tips: Gunakan thumbnail yang menarik dan pastikan file source tidak corrupt.</p>
</aside>
