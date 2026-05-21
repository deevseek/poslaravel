@csrf
@if(isset($method)) @method($method) @endif
@php($selectedDesignId = old('contributor_design_id', $selectedDesign->id ?? null))
@php($mode = old('source_mode', $selectedDesignId ? 'design' : 'design'))

<div class="space-y-5">
  <div class="border rounded-xl p-4">
    <h3 class="font-semibold mb-3">1. Pilih Sumber Produk</h3>
    <label class="mr-4"><input type="radio" name="source_mode" value="design" @checked($mode==='design')> Buat dari Desain Contributor</label>
    <label><input type="radio" name="source_mode" value="manual" @checked($mode==='manual')> Buat Produk Manual</label>
  </div>

  <div class="border rounded-xl p-4">
    <h3 class="font-semibold mb-3">2. Pilih Desain Contributor</h3>
    <select name="contributor_design_id" id="contributor_design_id" class="border rounded p-2 w-full">
      <option value="">Pilih desain approved aktif</option>
      @foreach($availableDesigns as $design)
      <option value="{{ $design->id }}" data-size="{{ $design->size }}" data-pages="{{ $design->total_pages }}" data-category="{{ $design->category }}" data-description="{{ $design->description }}" data-title="{{ $design->title }}" data-thumbnail="{{ $design->thumbnail_url }}" data-thumbnail-path="{{ $design->thumbnail }}" data-linked="{{ $design->products_count > 0 ? 1 : 0 }}" @selected((int)$selectedDesignId===(int)$design->id)>
        {{ $design->title }} | {{ $design->contributor?->name }} | {{ $design->category }} | {{ $design->theme }} | {{ $design->size }} | {{ $design->total_pages }} hlm
      </option>
      @endforeach
    </select>
    <p class="text-xs text-slate-500 mt-2">Menampilkan semua desain approved + ready + aktif. Desain yang sudah pernah terhubung tetap bisa dipilih.</p>
  </div>

  <div id="selected-design-preview" class="border rounded-xl p-4 hidden"></div>

  <div class="border rounded-xl p-4">
    <h3 class="font-semibold mb-3">3. Data Produk PhotoBook</h3>
    <div class="grid md:grid-cols-2 gap-4">
      <input name="name" id="name" value="{{ old('name',$product->name) }}" placeholder="Nama produk PhotoBook" class="border rounded p-2" required>
      <input name="category" id="category" value="{{ old('category',$product->category) }}" placeholder="Kategori" class="border rounded p-2">
      <input name="size" id="size" value="{{ old('size',$product->size) }}" placeholder="Ukuran album" class="border rounded p-2" required>
      <input name="default_pages" id="default_pages" type="number" value="{{ old('default_pages',$product->default_pages ?? 20) }}" placeholder="Default halaman" class="border rounded p-2" required>
    </div>
    <textarea name="description" id="description" placeholder="Deskripsi" class="border rounded p-2 w-full mt-4">{{ old('description',$product->description) }}</textarea>
    <input name="image" id="image" value="{{ old('image',$product->image) }}" placeholder="Gambar produk" class="border rounded p-2 w-full mt-4">
  </div>

  <div class="border rounded-xl p-4">
    <h3 class="font-semibold mb-3">4. Harga & Produksi</h3>
    <div class="grid md:grid-cols-2 gap-4">
      <input name="base_price" type="number" step="0.01" value="{{ old('base_price',$product->base_price) }}" placeholder="Harga dasar cetak" class="border rounded p-2" required>
      <input name="additional_page_price" type="number" step="0.01" value="{{ old('additional_page_price',$product->additional_page_price) }}" placeholder="Harga tambahan per halaman" class="border rounded p-2" required>
      <input name="cover_type" value="{{ old('cover_type',$product->cover_type) }}" placeholder="Jenis cover" class="border rounded p-2">
      <input name="paper_type" value="{{ old('paper_type',$product->paper_type) }}" placeholder="Jenis kertas" class="border rounded p-2">
      <input name="production_estimate_days" type="number" value="{{ old('production_estimate_days',$product->production_estimate_days) }}" placeholder="Estimasi hari" class="border rounded p-2">
    </div>
    <label class="inline-flex items-center mt-4 gap-2"><input type="checkbox" name="is_active" value="1" @checked(old('is_active',$product->is_active ?? true))> Aktif</label>
  </div>

  <button class="mt-2 bg-blue-600 text-white rounded px-4 py-2">Simpan Produk PhotoBook</button>
</div>

<script>
document.addEventListener('DOMContentLoaded',()=>{
 const select=document.getElementById('contributor_design_id');
 const preview=document.getElementById('selected-design-preview');
 const f=(id)=>document.getElementById(id);
 function render(){
  const o=select.options[select.selectedIndex];
  if(!o||!o.value){ preview.classList.add('hidden'); return; }
  preview.classList.remove('hidden');
  const linkedBadge = o.dataset.linked === '1' ? '<span class="inline-block text-xs px-2 py-0.5 rounded bg-amber-100 text-amber-800">Sudah terhubung</span>' : '';
  preview.innerHTML=`<h3 class="font-semibold mb-3">5. Desain yang Terhubung</h3><div class="flex gap-3"><img src="${o.dataset.thumbnail||''}" class="w-20 h-20 object-cover rounded border"/><div class="text-sm"><div class="font-semibold">${o.dataset.title} ${linkedBadge}</div><div>Kategori: ${o.dataset.category||'-'}</div><div>Ukuran: ${o.dataset.size}</div><div>Halaman: ${o.dataset.pages}</div></div></div>`;
  f('name').value=`PhotoBook ${(o.dataset.title||'').trim()} ${o.dataset.size}`.trim();
  f('category').value=o.dataset.category||'';
  f('size').value=o.dataset.size||f('size').value;
  f('default_pages').value=o.dataset.pages||f('default_pages').value;
  f('description').value=o.dataset.description||'';
  f('image').value=o.dataset.thumbnailPath||'';
 }
 select.addEventListener('change',render); render();
});
</script>
