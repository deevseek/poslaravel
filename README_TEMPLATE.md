# 📦 File Template & Panduan Import

## 🎯 Apa yang baru?

Saya sudah membuat template file CSV dan XLSX lengkap untuk memudahkan import data. File ini siap digunakan dan sudah ditest.

---

## 📁 File yang Tersedia

### **Template Files** (Siap pakai!)

1. **Template_Kategori.csv** - Template Kategori (CSV)
2. **Template_Kategori.xlsx** - Template Kategori (XLSX)
3. **Template_Produk.csv** - Template Produk (CSV)
4. **Template_Produk.xlsx** - Template Produk (XLSX)  
5. **Template_Customer.csv** - Template Customer (CSV)
6. **Template_Customer.xlsx** - Template Customer (XLSX)

### **Dokumentasi**

1. **PANDUAN_TEMPLATE_IMPORT.md** - Panduan lengkap (Indonesia)
2. **TEMPLATE_QUICK_REFERENCE.md** - Quick reference/ringkasan cepat

---

## 🚀 Cara Menggunakan

### **Opsi 1: Menggunakan Template File Langsung**

1. **Download salah satu template** (CSV atau XLSX)
   - Pilih sesuai selera: CSV lebih universal, XLSX lebih mudah di Excel
   
2. **Edit file dengan spreadsheet app**
   - Microsoft Excel
   - Google Sheets
   - LibreOffice Calc
   - Aplikasi lainnya
   
3. **Simpan file**
   - Pastikan format sama (CSV tetap CSV, XLSX tetap XLSX)
   - Encoding UTF-8 untuk karakter Indonesia

4. **Upload melalui sistem**
   - Masuk ke halaman Kategori/Produk/Customer
   - Klik "Upload CSV/XLSX"
   - Pilih file template yang sudah diisi
   - Klik "Upload"

---

## ✨ Fitur & Keunggulan

✅ **Template Lengkap** - Semua kolom wajib dan opsional sudah tersedia

✅ **Dual Format** - Pilih CSV atau XLSX sesuai selera

✅ **Contoh Data** - Template sudah punya contoh data yang benar

✅ **Alias Kolom** - Kolom bisa pakai nama alternatif (misal: "nama" = "name")

✅ **Validasi Otomatis** - Sistem akan validasi setiap baris

✅ **Pesan Error Detail** - Jika ada error, tahu baris mana dan masalahnya apa

✅ **Support UTF-8** - Karakter Indonesia (ä, é, ö, dst) didukung penuh

---

## 📋 Kolom yang Diperlukan

### **Kategori**
```
WAJIB: name (nama kategori)
OPSIONAL: description (deskripsi)
```

### **Produk**
```
WAJIB: 
  - name (nama produk)
  - category (nama kategori - HARUS ADA di database!)
  - stock (jumlah stok, angka)

OPSIONAL:
  - sku (kode produk)
  - pricing_mode (manual atau persentase)
  - price (harga jual, untuk mode manual)
  - cost_price (harga pokok, untuk mode persentase)
  - margin_percentage (margin %, untuk mode persentase)
  - warranty_days (hari garansi)
  - description (deskripsi produk)
```

### **Customer**
```
WAJIB: name (nama customer)
OPSIONAL: email, phone, address
```

---

## ⚠️ Hal Penting!

### **1. Format Harga Produk**

Ada 2 mode pricing:

**Mode MANUAL** (Harga Tetap):
- Isi: `price` (harga jual)
- Kosongkan: `cost_price`, `margin_percentage`

**Mode PERSENTASE** (Harga Otomatis):
- Isi: `cost_price` (harga pokok), `margin_percentage` (margin %)
- Kosongkan: `price` (akan dihitung otomatis)
- Rumus: `price = cost_price * (1 + margin_percentage/100)`

### **2. Kategori Produk**

- Nama kategori di kolom `category` HARUS **SAMA PERSIS** dengan kategori yang ada
- Contoh: "Elektronik" bukan "elektronik" atau "ELEKTRONIK"
- **Import kategori DULU sebelum import produk!**

### **3. Format Angka**

```
✓ Benar:   1000000
✗ Salah:   1.000.000  (ada titik separator)
✗ Salah:   1,000,000  (ada koma separator)
```

### **4. Kolom Kosong/Opsional**

Jika tidak ada data:
```
✓ Biarkan kosong (cells benar)
✗ Jangan isi dengan 0, -, atau n/a
```

---

## 🔧 Fix yang Sudah Dilakukan

### **Perbaikan XLSX Error 500**

Sudah diperbaiki di file: `app/Http/Controllers/Traits/CsvXlsxImportTrait.php`

**Masalah:** OpenSpout 5.x tidak langsung mengkonversi cell objects ke values

**Solusi:** 
- Sekarang explicit mengekstrak value dari setiap cell
- Handle empty cells dengan proper
- Support untuk XLSX dan XLS format

**Hasil:** XLSX upload sekarang berfungsi normal!

---

## 📖 Dokumentasi Lengkap

Untuk panduan detail, buka file:
- **PANDUAN_TEMPLATE_IMPORT.md** - Lengkap dengan contoh dan troubleshooting
- **TEMPLATE_QUICK_REFERENCE.md** - Ringkasan cepat untuk referensi

---

## 💬 Contoh Data Siap Pakai

Semua template sudah punya **contoh data yang benar**:

### **Template_Kategori.csv**
```
name,description
Elektronik,Kategori untuk barang elektronik dan perangkat
Furniture,Kategori untuk furnitur dan perabotan rumah
Pakaian,Kategori untuk pakaian dan aksesori
Makanan,Kategori untuk makanan dan minuman
```

### **Template_Produk.csv**
```
name,category,stock,pricing_mode,cost_price,price,margin_percentage,sku,warranty_days,description
Samsung 55" Smart TV,Elektronik,5,persentase,3000000,,25,,365,TV LED Smart 55 inch dengan resolusi 4K
Sofa Kulit 3 Seater,Furniture,3,manual,,4500000,,SKU-SOFA-001,,Sofa kulit asli warna hitam
```

### **Template_Customer.csv**
```
name,email,phone,address
Budi Santoso,budi@email.com,081234567890,Jl. Merdeka No. 123 Jakarta
Siti Nurhaliza,siti@email.com,082345678901,Jl. Sudirman No. 456 Bandung
```

---

## ✅ Checklist Sebelum Upload

- [ ] File sudah disiapkan (CSV atau XLSX)
- [ ] Header (baris pertama) tidak diedit
- [ ] Semua kolom WAJIB terisi
- [ ] Format data benar (angka, teks, dll)
- [ ] Kategori sudah ada (untuk produk)
- [ ] Encoding UTF-8 (jika save manual)
- [ ] Tidak ada spasi/karakter aneh di awal/akhir data

---

## 🎓 Tips Sukses

1. **Test dulu** dengan 2-3 baris data sebelum import data banyak
2. **Backup** data sebelum import massal
3. **Validasi kategori** sebelum import produk
4. **Periksa duplikat** sebelum import
5. **Gunakan XLSX** jika ada karakter khusus (lebih aman)
6. **Lihat pesan error** dengan teliti jika ada masalah

---

## 📞 Support

Jika ada error:
1. Baca pesan error dengan teliti - biasanya sudah jelas
2. Lihat **PANDUAN_TEMPLATE_IMPORT.md** bagian "Troubleshooting"
3. Periksa format data sesuai panduan
4. Coba upload ulang dengan data yang sudah diperbaiki

---

**Selamat menggunakan template! Semoga proses import data menjadi lebih mudah dan cepat!** 🚀
