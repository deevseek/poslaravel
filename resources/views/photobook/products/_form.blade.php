@csrf
@if(isset($method)) @method($method) @endif
<div class="grid md:grid-cols-2 gap-4">
<input name="name" value="{{ old('name',$product->name) }}" placeholder="Nama produk PhotoBook" class="border rounded p-2" required>
<input name="category" value="{{ old('category',$product->category) }}" placeholder="Kategori" class="border rounded p-2">
<input name="size" value="{{ old('size',$product->size) }}" placeholder="Ukuran album" class="border rounded p-2" required>
<input name="base_price" type="number" step="0.01" value="{{ old('base_price',$product->base_price) }}" placeholder="Harga dasar cetak" class="border rounded p-2" required>
<input name="default_pages" type="number" value="{{ old('default_pages',$product->default_pages ?? 20) }}" placeholder="Default halaman" class="border rounded p-2" required>
<input name="additional_page_price" type="number" step="0.01" value="{{ old('additional_page_price',$product->additional_page_price) }}" placeholder="Harga tambahan per halaman" class="border rounded p-2" required>
<input name="cover_type" value="{{ old('cover_type',$product->cover_type) }}" placeholder="Jenis cover" class="border rounded p-2">
<input name="paper_type" value="{{ old('paper_type',$product->paper_type) }}" placeholder="Jenis kertas" class="border rounded p-2">
<input name="production_estimate_days" type="number" value="{{ old('production_estimate_days',$product->production_estimate_days) }}" placeholder="Estimasi hari" class="border rounded p-2">
<input name="sort_order" type="number" value="{{ old('sort_order',$product->sort_order ?? 0) }}" placeholder="Sort order" class="border rounded p-2">
</div>
<textarea name="description" placeholder="Deskripsi" class="border rounded p-2 w-full mt-4">{{ old('description',$product->description) }}</textarea>
<input name="image" value="{{ old('image',$product->image) }}" placeholder="Gambar produk" class="border rounded p-2 w-full mt-4">
<label class="inline-flex items-center mt-4 gap-2"><input type="checkbox" name="is_active" value="1" @checked(old('is_active',$product->is_active ?? true))> Aktif</label>
<button class="mt-4 bg-blue-600 text-white rounded px-4 py-2">Simpan Produk PhotoBook</button>
