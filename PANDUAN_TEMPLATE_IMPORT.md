# Panduan Template Import Data

Berikut adalah panduan penggunaan template file untuk mengimport data ke sistem.

## File Template Tersedia

### 1. **Template_Kategori** (CSV & XLSX)
Template untuk mengimport data kategori produk.

**Kolom yang diperlukan:**
- `name` (Wajib) - Nama kategori
- `description` (Opsional) - Deskripsi kategori

**Contoh:**
```
name,description
Elektronik,Kategori untuk barang elektronik
Furniture,Kategori untuk furnitur
```

**Alias/Alternatif Nama Kolom:**
- `name` atau `nama`

---

### 2. **Template_Produk** (CSV & XLSX)
Template untuk mengimport data produk.

**Kolom yang diperlukan:**
- `name` (Wajib) - Nama produk
- `category` (Wajib) - Nama kategori yang sudah ada
- `stock` (Wajib) - Jumlah stok (angka)

**Kolom opsional:**
- `sku` - Kode produk unik
- `pricing_mode` - Mode harga: `manual` atau `persentase`
- `price` - Harga jual (untuk mode manual)
- `cost_price` - Harga pokok (untuk mode persentase)
- `margin_percentage` - Persentase margin (untuk mode persentase)
- `warranty_days` - Hari garansi (angka)
- `description` - Deskripsi produk

**Contoh Mode Manual (dengan harga tetap):**
```
name,category,stock,pricing_mode,price,sku,description
Kaos Polos,Pakaian,50,manual,45000,SKU-SHIRT-001,Kaos 100% katun
```

**Contoh Mode Persentase (harga otomatis dari margin):**
```
name,category,stock,pricing_mode,cost_price,margin_percentage,warranty_days,description
Samsung TV,Elektronik,5,persentase,3000000,25,365,TV Smart 55 inch
```

**Alias/Alternatif Nama Kolom:**
- `name` atau `nama`
- `category` atau `kategori`
- Pricing mode: `manual`, `persentase`, `percentage`, `persen`

---

### 3. **Template_Customer** (CSV & XLSX)
Template untuk mengimport data customer/pelanggan.

**Kolom yang diperlukan:**
- `name` (Wajib) - Nama customer

**Kolom opsional:**
- `email` - Email customer
- `phone` - Nomor telepon/HP
- `address` - Alamat

**Contoh:**
```
name,email,phone,address
Budi Santoso,budi@email.com,081234567890,Jl. Merdeka No. 123
Siti Nurhaliza,siti@email.com,082345678901,Jl. Sudirman No. 456
```

**Alias/Alternatif Nama Kolom:**
- `name` atau `nama`
- `phone` atau `telepon` atau `telp` atau `no_hp` atau `no_telp`
- `address` atau `alamat`

---

## Cara Menggunakan

### Menggunakan Template CSV

1. Buka file template (contoh: `Template_Kategori.csv`) dengan aplikasi spreadsheet:
   - Microsoft Excel
   - Google Sheets
   - LibreOffice Calc
   - Aplikasi spreadsheet lainnya

2. Edit data sesuai kebutuhan:
   - Jangan ubah nama kolom header
   - Isi data pada baris-baris berikutnya
   - Kolom dengan tanda (Wajib) harus diisi

3. Simpan file:
   - Format: `.csv` (Comma Separated Values)
   - Encoding: UTF-8 (untuk karakter Indonesia)

4. Upload melalui sistem:
   - Masuk ke halaman Kategori/Produk/Customer
   - Klik tombol "Upload CSV/XLSX"
   - Pilih file yang sudah disiapkan
   - Klik "Upload" atau "Import"

### Menggunakan Template XLSX

Proses sama dengan CSV, tetapi menggunakan file `.xlsx`:
- Lebih mudah dikerjakan di Excel
- Mendukung format dan styling lebih baik
- Format lebih modern

**Pilih format yang paling nyaman untuk Anda!**

---

## Tips & Trik

### Format Data yang Benar

**Untuk Nomor/Angka:**
- Tidak perlu tanda titik atau koma pemisah
- Contoh: `1000000` bukan `1.000.000`
- Gunakan angka bulat atau desimal: `100.50`

**Untuk Kolom Kosong/Opsional:**
- Biarkan kosong jika tidak ada data
- Jangan isi dengan "0" atau "-" jika tidak diperlukan

**Untuk Kategori pada Produk:**
- Pastikan nama kategori **HARUS SAMA PERSIS** dengan kategori yang sudah ada
- Jika kategori belum ada, buat kategori terlebih dahulu
- Contoh: "Elektronik" bukan "elektronik" atau "ELEKTRONIK"

### Validasi Data

Sistem akan otomatis validasi:
- Kolom wajib harus terisi
- Format data harus sesuai tipe (angka, teks, dll)
- Tidak ada duplikat untuk kategori dan email
- Category harus ada di database

Jika ada error:
- Sistem akan menampilkan baris mana yang error
- Pesan error akan menjelaskan masalahnya
- Perbaiki data dan coba upload lagi

---

## Contoh Data Lengkap

### Kategori Lengkap
```
name,description
Elektronik,Barang elektronik dan perangkat
Furniture,Furnitur dan perabotan rumah
Pakaian,Pakaian dan aksesori
Makanan,Makanan dan minuman
Peralatan Rumah Tangga,Peralatan dapur dan rumah tangga
```

### Produk Lengkap
```
name,category,stock,pricing_mode,cost_price,price,margin_percentage,sku,warranty_days,description
Samsung 55" Smart TV,Elektronik,5,persentase,3000000,,25,,365,TV LED Smart 55 inch 4K
Sofa Kulit 3 Seater,Furniture,3,manual,,4500000,,SKU-SOFA-001,,Sofa kulit asli
Kaos Polos Putih,Pakaian,50,manual,,45000,,SKU-SHIRT-001,,Kaos 100% katun
Kulkas Samsung,Elektronik,8,persentase,1500000,,20,,730,Kapasitas 500L
Meja Makan Jati,Furniture,2,persentase,800000,,30,,,"Meja 6 kursi"
```

### Customer Lengkap
```
name,email,phone,address
Budi Santoso,budi@email.com,081234567890,Jl. Merdeka No. 123 Jakarta
Siti Nurhaliza,siti@email.com,082345678901,Jl. Sudirman No. 456 Bandung
Ahmad Wijaya,ahmad@email.com,083456789012,Jl. Ahmad Yani No. 789 Surabaya
Dewi Lestari,dewi@email.com,084567890123,Jl. Gatot Subroto No. 321 Medan
Rino Hermawan,rino@email.com,085678901234,Jl. Jenderal Sudirman No. 654 Yogyakarta
```

---

## Troubleshooting

### Error: "File kosong atau tidak memiliki data"
- Pastikan file memiliki minimal 2 baris (header + 1 data)
- Jangan hapus baris header

### Error: "Header tidak ditemukan"
- Pastikan baris pertama berisi nama kolom
- Jangan tambah baris kosong di atas header

### Error: "Kolom 'name' wajib ada"
- Pastikan ada kolom dengan nama `name` atau `nama`
- Periksa ejaan dan spasi

### Error: "Gagal membaca file"
- Gunakan format UTF-8 untuk karakter Indonesia
- Pastikan file tidak corrupt
- Coba gunakan format CSV jika XLSX bermasalah

### Proses upload lama/timeout
- Untuk file besar (>5000 baris), split menjadi beberapa file
- Coba upload di waktu traffic rendah
- Gunakan koneksi internet yang stabil

---

## Informasi Penting

- **Backup data** sebelum import data massal
- **Test dulu** dengan beberapa baris untuk memastikan format benar
- **Validasi kategori** sebelum import produk
- **Periksa duplikat** sebelum import untuk menghindari data ganda

Untuk bantuan lebih lanjut, hubungi administrator sistem.
