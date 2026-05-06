@csrf
<label>Nama Importir</label>
<input type="text" name="importer_name" value="{{ old('importer_name', $pricelist->importer_name ?? '') }}" required>
<label>Nama Produk</label>
<input type="text" name="product_name" value="{{ old('product_name', $pricelist->product_name ?? '') }}" required>
<label>SKU</label>
<input type="text" name="sku" value="{{ old('sku', $pricelist->sku ?? '') }}">
<label>Satuan</label>
<input type="text" name="unit" value="{{ old('unit', $pricelist->unit ?? '') }}">
<label>Harga</label>
<input type="number" step="0.01" name="price" value="{{ old('price', $pricelist->price ?? '') }}" required>
<label>Catatan</label>
<textarea name="notes">{{ old('notes', $pricelist->notes ?? '') }}</textarea>
<button type="submit">Simpan</button>
