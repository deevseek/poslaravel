# Implementasi Cascade Delete untuk Produk

## Deskripsi
Ketika produk dihapus dari sistem (baik melalui UI atau import), semua data terkait akan otomatis terhapus:
- **Stock Movements**: Semua pergerakan stok produk
- **Finance Records**: Semua catatan aset keuangan produk

## Perubahan yang Dilakukan

### 1. Product Model (`app/Models/Product.php`)
Menambahkan relationship dan event handler untuk cascade delete:

```php
// Relationship baru
public function finances()
{
    return $this->hasMany(Finance::class, 'reference_id')
        ->where('reference_type', 'Product');
}

// Event handler untuk cascade delete
protected static function booted(): void
{
    static::deleting(function (Product $product) {
        // Hapus semua stock movements terkait
        StockMovement::where('product_id', $product->id)->delete();

        // Hapus semua finance records terkait
        Finance::where('reference_type', 'Product')
            ->where('reference_id', $product->id)
            ->delete();
    });
}
```

**Penjelasan:**
- Event `deleting` dipicu sebelum produk dihapus
- Secara otomatis menghapus semua StockMovement terkait
- Secara otomatis menghapus semua Finance records dengan reference_type='Product' dan reference_id=product_id

### 2. ProductController (`app/Http/Controllers/ProductController.php`)
Memperbaiki method `destroy()` dengan:
- Error handling yang lebih baik
- Feedback yang informatif tentang data yang dihapus
- Log untuk tracking

```php
public function destroy(Product $product): RedirectResponse
{
    try {
        $productName = $product->name;
        
        // Hitung jumlah data yang akan dihapus
        $stockMovementCount = StockMovement::where('product_id', $product->id)->count();
        $financeCount = Finance::where('reference_type', 'Product')
            ->where('reference_id', $product->id)
            ->count();
        
        // Hapus produk (cascade delete akan terjadi otomatis via model event)
        $product->delete();
        
        $message = "Produk '{$productName}' berhasil dihapus.";
        if ($stockMovementCount > 0 || $financeCount > 0) {
            $deleted = [];
            if ($stockMovementCount > 0) {
                $deleted[] = "{$stockMovementCount} pergerakan stok";
            }
            if ($financeCount > 0) {
                $deleted[] = "{$financeCount} data keuangan";
            }
            $message .= " Data terkait yang dihapus: " . implode(', ', $deleted) . '.';
        }
        
        return redirect()
            ->route('products.index')
            ->with('success', $message);
    } catch (\Exception $e) {
        Log::error('Product deletion failed: ' . $e->getMessage());
        return redirect()
            ->route('products.index')
            ->with('error', 'Gagal menghapus produk. Silakan coba lagi.');
    }
}
```

## Bagaimana Cascade Delete Bekerja?

### Scenario 1: Hapus via UI
1. User klik tombol hapus di halaman produk
2. `ProductController@destroy()` dipanggil
3. Method menghitung jumlah data terkait (StockMovement dan Finance)
4. `$product->delete()` dipanggil
5. Model event `deleting` dipicu
6. Semua StockMovement dengan product_id dihapus
7. Semua Finance dengan reference_id dan reference_type='Product' dihapus
8. User mendapat feedback tentang data yang dihapus

### Scenario 2: Hapus via Import CSV
Jika produk dihapus melalui import CSV atau API, cascade delete tetap bekerja karena event handler ada di model level.

## Database Constraints

Saat ini database constraint untuk StockMovement sudah ada:
```sql
FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
```

Untuk Finance, tidak ada explicit foreign key constraint (karena polymorphic relationship), namun cascade delete sudah ditangani di application level melalui model event.

## Testing

Untuk mengtest cascade delete:

1. **Buat produk dengan stock movement dan finance record**
   - Import CSV dengan produk baru
   - Atau buat produk manual dengan stok > 0

2. **Verifikasi data terkait ada**
   ```sql
   SELECT * FROM products WHERE id = X;
   SELECT * FROM stock_movements WHERE product_id = X;
   SELECT * FROM finances WHERE reference_id = X AND reference_type = 'Product';
   ```

3. **Hapus produk**
   - Klik tombol hapus di UI produk

4. **Verifikasi cascade delete bekerja**
   - Produk sudah tidak ada di database
   - StockMovement untuk produk sudah terhapus
   - Finance record untuk produk sudah terhapus
   - User melihat pesan sukses yang menginformasikan berapa data yang dihapus

## Catatan Penting

- **Soft Delete**: Implementasi ini menggunakan hard delete (data benar-benar dihapus dari database). Jika diperlukan soft delete di masa depan, update event handler untuk menggunakan `forceDelete()` dengan hati-hati.

- **Audit Trail**: Jika diperlukan tracking audit untuk penghapusan data, tambahkan logging di event handler atau gunakan Laravel Audit package.

- **Permissions**: Pastikan ProductController sudah memiliki permission checking yang tepat sebelum allow delete.

- **Data Integrity**: Jika ada foreign key references dari tabel lain ke Products, ensure constraint juga diterapkan atau handle di model events.
