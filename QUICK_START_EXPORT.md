# 🚀 Quick Start - Export Laporan Keuangan

## 5 Menit Setup

### ✅ Sudah Diinstal?
Jika sudah menjalankan project dari git clone, semua sudah ready!

### 📦 Jika Baru Install

```bash
# 1. Install dependencies
composer install
composer require barryvdh/laravel-dompdf

# 2. Generate config (optional)
php artisan vendor:publish --provider="Barryvdh\DomPDF\ServiceProvider"

# 3. Run migrations (jika fresh)
php artisan migrate

# 4. Start server
php artisan serve
```

### 🎯 Langsung Gunakan

1. **Login ke aplikasi**
2. **Buka:** Menu → Keuangan (atau `/finances`)
3. **Pilih:** Bulan menggunakan date picker
4. **Klik salah satu:**
   - **📄 CSV** - Format text/spreadsheet basic
   - **📊 XLSX** - Format Excel profesional ⭐ REKOMENDASI
   - **📋 PDF** - Format siap cetak ⭐ REKOMENDASI

---

## 🎨 3 Format Export

### 1️⃣ CSV (Text)
```
Tanggal,Jenis,Kategori,Nominal,Catatan
2026-01-01,income,Penjualan,50000,Penjualan POS
2026-01-02,expense,HPP,25000,HPP
```
✅ Kompatibel semua aplikasi  
✅ File kecil  
❌ Tidak ada styling

### 2️⃣ XLSX (Excel) - REKOMENDASI
```
┌─────────────────────┐
│ LAPORAN KEUANGAN    │ (bold, header)
│ Periode: Jan 2026   │
├─────────────────────┤
│ Omset POS          │ Rp 50.000.000
│ Total Pengeluaran  │ Rp 40.000.000
│ Laba Bersih        │ Rp 35.000.000
├─────────────────────┤
│ Detail Transaksi    │
│ Tgl  │ Kategori    │ Rp
├──────┼─────────────┼─────────┤
│01/01 │ Penjualan   │ 50.000
│02/01 │ HPP         │ 25.000
```
✅ Bisa edit & analyze lebih lanjut  
✅ Professional styling  
✅ Column width optimized  
✅ Bisa print langsung  
⭐ **TERBAIK untuk data analysis**

### 3️⃣ PDF - REKOMENDASI  
```
╔════════════════════════════════════╗
║     POS KOMPUTER                   ║
║   LAPORAN KEUANGAN                 ║
║   Periode: 01 Jan - 31 Jan 2026   ║
╚════════════════════════════════════╝

📊 RINGKASAN
├─ Omset POS: Rp 50.000.000
├─ Total Pengeluaran: Rp 40.000.000
└─ Laba Bersih: Rp 35.000.000

📋 DETAIL TRANSAKSI
└─ [Tabel lengkap...]

Mengetahui,
_________________
  Pimpinan
```
✅ Professional kop surat  
✅ Siap cetak  
✅ Signature area  
✅ Timestamp otomatis  
⭐ **TERBAIK untuk laporan formal**

---

## 🎯 Use Cases

### Untuk Analisis Data
→ Export **XLSX**
- Buka di Excel
- Buat pivot table
- Analyze trend
- Buat chart

### Untuk Report Formal
→ Export **PDF**
- Print langsung
- Email ke boss
- Arsip digital
- Share dengan tim

### Untuk Import ke Sistem Lain
→ Export **CSV**
- Import ke accounting software
- Import ke Excel macros
- Data interchange

### Untuk Backup
→ Export **XLSX**
- Simpan di cloud (Drive, OneDrive)
- Multiple format versions
- Archive bulanan

---

## 💡 Pro Tips

### 💾 Organize Files
```
📁 Laporan Keuangan
  📁 2026
    📁 Januari
      📄 laporan-keuangan-2026-01.pdf
      📊 laporan-keuangan-2026-01-19_100530.xlsx
    📁 Februari
      ...
```

### 🔄 Workflow Otomatis
1. **Akhir bulan:** Export PDF → Print & Sign
2. **Arsip:** Simpan ke folder drive
3. **Share:** Email PDF ke stakeholder
4. **Analyze:** Buat monthly summary pake XLSX

### ✅ Quality Checklist
- [ ] Data period sudah benar?
- [ ] Semua transaksi tercatat?
- [ ] Nominal match dengan manual check?
- [ ] File berhasil didownload?
- [ ] Bisa dibuka dengan baik?

---

## ❓ FAQ

### P: File berhasil download tapi tidak bisa dibuka?
**A:** 
- Excel: Pastikan punya Excel, LibreOffice Calc, atau Google Sheets
- PDF: Install Adobe Reader atau pakai browser (Chrome, Firefox)

### P: Kenapa XLSX lebih besar dari CSV?
**A:** XLSX include styling, formatting, dan metadata. Kualitas lebih bagus!

### P: Bisa export banyak bulan sekaligus?
**A:** Belum ada fitur range. Workaround: Export satu bulan, kemudian copy-paste ke sheet lain (Excel).

### P: Laporan hilang setelah ekspor?
**A:** Normal! Data tetap ada di database. Laporan hanya copy data untuk analisis.

### P: Bisa customize template laporan?
**A:** Yes! Edit `resources/views/finances/report-pdf.blade.php` untuk customize HTML/CSS.

### P: File XLSX di temp folder terus menumpuk?
**A:** Tidak, auto-delete setelah download. Jika tetap ada, check folder permissions.

### P: Bisa schedule export otomatis?
**A:** Ya, pakai Laravel Task Scheduler di `app/Console/Kernel.php`

### P: Apa bedanya omset dengan pemasukan total?
**A:** 
- Omset = Hasil penjualan (POS + Service)
- Pemasukan Total = Omset + pendapatan lain

---

## 🛠️ Troubleshooting

### ❌ Export button tidak ada
**Solusi:**
- Refresh page
- Clear browser cache
- Login ulang
- Check permission: `can:finance.report`

### ❌ File tidak download
**Solusi:**
- Check browser download folder
- Disable ad blocker
- Try different browser
- Check server logs

### ❌ Error "DomPDF not found"
**Solusi:**
```bash
composer require barryvdh/laravel-dompdf
php artisan vendor:publish --provider="Barryvdh\DomPDF\ServiceProvider"
php artisan serve
```

### ❌ XLSX file corrupted
**Solusi:**
- Retry export
- Check temp folder permissions
- Check PHP memory_limit
- Check disk space

---

## 📞 Support

### Dokumentasi Lengkap
- `FITUR_EXPORT_LAPORAN_KEUANGAN.md` - Technical details
- `DIAGRAM_EXPORT_KEUANGAN.md` - Architecture flow
- `TESTING_CHECKLIST.md` - QA checklist

### Log Files
```
storage/logs/laravel.log - Check untuk error messages
```

### Developer Info
- Controller: `app/Http/Controllers/FinanceController.php`
- Views: `resources/views/finances/`
- Routes: `routes/web.php`

---

## ✨ Version Info

- **Version:** 1.0
- **Release Date:** 19 Januari 2026
- **Status:** ✅ Production Ready
- **Support:** Windows, Mac, Linux

---

## 🎓 Next Steps

1. ✅ **Explore fitur** - Test ketiga format export
2. ✅ **Customize template** - Sesuaikan dengan branding
3. ✅ **Setup workflow** - Buat prosedur monthly
4. ✅ **Archive data** - Backup reports reguler
5. ✅ **Share knowledge** - Train team tentang fitur

---

**Happy Reporting! 📊**

*Untuk pertanyaan atau feedback, lihat dokumentasi lengkap atau hubungi tim development.*
