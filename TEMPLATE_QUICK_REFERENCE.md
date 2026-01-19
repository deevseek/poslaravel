# Template Import - Quick Reference

## 📋 Template Files Available

| File | Tipe | Kolom Wajib | Kolom Opsional |
|------|------|------------|-----------------|
| **Template_Kategori** | CSV / XLSX | name | description |
| **Template_Produk** | CSV / XLSX | name, category, stock | sku, pricing_mode, price, cost_price, margin_percentage, warranty_days, description |
| **Template_Customer** | CSV / XLSX | name | email, phone, address |

---

## ⚙️ Kolom Alternatif (Alias)

### Kategori
- `name` = `nama`
- `description` = `deskripsi`, `desc`

### Produk
- `name` = `nama`
- `category` = `kategori`, `cat`
- `stock` = `stok`, `qty`
- `cost_price` = `harga_pokok`, `modal`
- `price` = `harga_jual`, `harga`
- `pricing_mode` = `mode_harga`, `jenis_harga`
- `margin_percentage` = `margin`, `margin_persen`
- `warranty_days` = `garansi`, `warranty`

### Customer
- `name` = `nama`
- `phone` = `telepon`, `telp`, `no_hp`, `no_telp`
- `address` = `alamat`
- `email` = `email_address`

---

## 💡 Tips Cepat

### Format Harga Produk

**Mode Manual (Harga Tetap):**
```
name          | category | stock | pricing_mode | price    | cost_price | margin_percentage
Kaos Polos    | Pakaian  | 50    | manual       | 45000    |            |
```
✓ Isi `price` 
✗ Kosongkan `cost_price` dan `margin_percentage`

**Mode Persentase (Harga Otomatis):**
```
name          | category  | stock | pricing_mode | cost_price | margin_percentage | price
Samsung TV    | Elektronik| 5     | persentase   | 3000000    | 25                |
```
✓ Isi `cost_price` dan `margin_percentage`
✗ Kosongkan `price` (akan dihitung otomatis)

---

## ✅ Checklist Sebelum Upload

- [ ] File format: CSV atau XLSX?
- [ ] Header (baris pertama) benar?
- [ ] Semua kolom wajib terisi?
- [ ] Format angka benar? (1000000 bukan 1.000.000)
- [ ] Kategori produk sudah ada di database?
- [ ] Tidak ada spasi atau karakter aneh di data?
- [ ] Encoding: UTF-8?

---

## 🚨 Error Umum & Solusi

| Error | Solusi |
|-------|--------|
| "Kolom 'name' wajib ada" | Pastikan ada kolom `name` atau `nama` |
| "File kosong" | File harus punya minimal header + 1 data |
| "Header tidak ditemukan" | Jangan hapus baris pertama (header) |
| "Kategori tidak ditemukan" | Pastikan nama kategori SAMA PERSIS dengan di database |
| "XLSX error 500" | Gunakan format CSV atau refresh page |
| "Email sudah terdaftar" | Customer dengan email sama sudah ada, ubah atau hapus dulu |

---

## 📥 Cara Upload

1. Klik tombol **"Upload CSV/XLSX"** di halaman Kategori/Produk/Customer
2. Pilih file template yang sudah disiapkan
3. Klik **"Upload"** atau **"Import"**
4. Tunggu proses selesai
5. Lihat pesan sukses atau error

---

## 📝 Contoh Data Singkat

### Kategori
```
name,description
Elektronik,Barang elektronik
Furniture,Furnitur rumah
```

### Produk
```
name,category,stock,pricing_mode,cost_price,margin_percentage
Samsung TV,Elektronik,5,persentase,3000000,25
Sofa Kulit,Furniture,3,manual,,
```

### Customer
```
name,email,phone,address
Budi Santoso,budi@email.com,081234567890,Jl. Merdeka 123
Siti Nurhaliza,siti@email.com,082345678901,Jl. Sudirman 456
```

---

**Untuk panduan lengkap, lihat file: PANDUAN_TEMPLATE_IMPORT.md**
