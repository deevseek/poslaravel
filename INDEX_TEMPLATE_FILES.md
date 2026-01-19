# 📑 Index - Template Import Files

Semua file template dan panduan sudah siap! Berikut adalah daftar lengkap file yang telah dibuat.

## 📦 Template Files (Siap Pakai!)

| File | Format | Tipe | Ukuran | Keterangan |
|------|--------|------|--------|-----------|
| **Template_Kategori.csv** | CSV | Kategori | 283 B | Template kategori format CSV |
| **Template_Kategori.xlsx** | XLSX | Kategori | 4.6 KB | Template kategori format XLSX |
| **Template_Produk.csv** | CSV | Produk | 588 B | Template produk format CSV |
| **Template_Produk.xlsx** | XLSX | Produk | 4.9 KB | Template produk format XLSX |
| **Template_Customer.csv** | CSV | Customer | 402 B | Template customer format CSV |
| **Template_Customer.xlsx** | XLSX | Customer | 4.7 KB | Template customer format XLSX |

### Cara Menggunakan Template
1. Pilih salah satu template (CSV atau XLSX) sesuai kebutuhan
2. Buka file dengan Excel, Google Sheets, atau LibreOffice Calc
3. Edit data sesuai kebutuhan
4. Simpan file
5. Upload melalui sistem → Halaman Kategori/Produk/Customer → Upload CSV/XLSX

---

## 📖 Dokumentasi & Panduan

| File | Tujuan | Untuk Siapa | Baca Jika |
|------|--------|------------|-----------|
| **README_TEMPLATE.md** | Ringkasan lengkap | Semua user | Pertama kali / overview |
| **PANDUAN_TEMPLATE_IMPORT.md** | Panduan detail + troubleshooting | Detail-oriented users | Butuh penjelasan detail |
| **TEMPLATE_QUICK_REFERENCE.md** | Referensi cepat | User yang sudah tahu | Butuh cepat cek format |
| **TEMPLATE_VISUAL_GUIDE.txt** | Panduan visual dengan tabel | Visual learners | Prefer visual format |

### Rekomendasi Baca
- **Pertama kali?** → Baca `README_TEMPLATE.md` dulu
- **Mau detail?** → Baca `PANDUAN_TEMPLATE_IMPORT.md`
- **Buru-buru?** → Lihat `TEMPLATE_QUICK_REFERENCE.md`
- **Visual learner?** → Buka `TEMPLATE_VISUAL_GUIDE.txt`

---

## 🎯 Quick Start (3 Menit)

### Untuk Kategori
```
1. Download: Template_Kategori.csv (atau .xlsx)
2. Edit: Tambah baris dengan nama kategori
3. Save: Simpan file
4. Upload: Halaman Kategori > Upload CSV/XLSX
```

### Untuk Produk
```
1. Download: Template_Produk.csv (atau .xlsx)
2. Edit: Tambah baris dengan data produk
   WAJIB: name, category, stock
   OPSIONAL: sku, price, cost_price, margin_percentage, dll
3. Save: Simpan file
4. Upload: Halaman Produk > Upload CSV/XLSX
```

### Untuk Customer
```
1. Download: Template_Customer.csv (atau .xlsx)
2. Edit: Tambah baris dengan data customer
   WAJIB: name
   OPSIONAL: email, phone, address
3. Save: Simpan file
4. Upload: Halaman Customer > Upload CSV/XLSX
```

---

## ✨ Fitur Unggulan

✅ **Dual Format** - CSV dan XLSX tersedia, pilih yang nyaman
✅ **Contoh Data** - Template sudah berisi contoh data yang benar
✅ **Kolom Fleksibel** - Kolom bisa pakai alias/nama alternatif
✅ **Validasi Otomatis** - Sistem auto-validate setiap baris
✅ **Error Detail** - Pesan error jelas dan actionable
✅ **UTF-8 Support** - Karakter Indonesia fully supported
✅ **XLSX Fixed** - Error 500 XLSX sudah diperbaiki!

---

## 📋 Kolom yang Diperlukan (Singkat)

### Kategori
```
WAJIB: name
OPSIONAL: description
```

### Produk
```
WAJIB: name, category, stock
OPSIONAL: sku, pricing_mode, price, cost_price, margin_percentage, warranty_days, description
```

### Customer
```
WAJIB: name
OPSIONAL: email, phone (atau telepon/telp/no_hp), address (atau alamat)
```

---

## ⚠️ Hal Penting!

1. **Kategori HARUS ADA** sebelum import produk
2. **Nama Kategori SAMA PERSIS** (case-sensitive) di kolom kategori produk
3. **Format Angka**: `1000000` bukan `1.000.000`
4. **Encoding UTF-8** untuk karakter Indonesia
5. **Kolom Kosong**: biarkan kosong, jangan isi "0" atau "-"
6. **Mode Pricing Produk**:
   - Manual: isi `price`, kosongkan `cost_price` dan `margin_percentage`
   - Persentase: isi `cost_price` dan `margin_percentage`, kosongkan `price`

---

## 🔧 Update & Perbaikan

### Apa yang baru?
- ✅ Template file dibuat & tested
- ✅ XLSX error 500 sudah diperbaiki
- ✅ Dokumentasi lengkap dengan example
- ✅ Quick reference untuk akses cepat
- ✅ Visual guide untuk learner visual

### Perbaikan yang dilakukan
**File**: `app/Http/Controllers/Traits/CsvXlsxImportTrait.php`
- Fixed: OpenSpout 5.x cell value extraction
- Fixed: Empty cell handling
- Improved: Error handling
- Result: XLSX upload sekarang berfungsi normal!

---

## 📞 Support & Troubleshooting

### Error Umum
- **"Kolom 'name' wajib ada"** → Pastikan ada kolom `name` atau `nama`
- **"File kosong"** → File harus punya minimal header + 1 data
- **"Kategori tidak ditemukan"** → Nama kategori HARUS ada di database
- **"XLSX error 500"** → Sudah diperbaiki, coba lagi atau gunakan CSV
- **Karakter aneh** → Save dengan encoding UTF-8

Lihat **PANDUAN_TEMPLATE_IMPORT.md** untuk detail troubleshooting.

---

## 📁 File Location

Semua file ada di folder root project:
```
c:\xampp\htdocs\poskomputer\
├── Template_Kategori.csv
├── Template_Kategori.xlsx
├── Template_Produk.csv
├── Template_Produk.xlsx
├── Template_Customer.csv
├── Template_Customer.xlsx
├── README_TEMPLATE.md
├── PANDUAN_TEMPLATE_IMPORT.md
├── TEMPLATE_QUICK_REFERENCE.md
├── TEMPLATE_VISUAL_GUIDE.txt
└── INDEX_TEMPLATE_FILES.md (file ini)
```

---

## 🚀 Next Steps

1. **Baca**: Pilih panduan yang sesuai (README, Detail, atau Quick Ref)
2. **Download**: Ambil template file yang dibutuhkan
3. **Edit**: Isi data sesuai kebutuhan
4. **Upload**: Proses upload via sistem
5. **Verify**: Cek hasilnya

---

## 💡 Tips Sukses

- **Test dulu** dengan 2-3 baris sebelum data banyak
- **Backup** data lama sebelum import massal
- **Validasi** kategori sebelum import produk
- **Periksa** duplikat sebelum upload
- **Baca pesan error** dengan teliti
- **Gunakan XLSX** jika ada karakter khusus (lebih aman)

---

**Selamat menggunakan template! Proses import data jadi lebih mudah! 🎉**

Untuk bantuan lebih lanjut, baca file panduan yang tersedia.
