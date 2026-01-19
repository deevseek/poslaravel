# Fitur Download Laporan Keuangan (XLSX & PDF)

## Deskripsi Fitur
Sistem keuangan sekarang dilengkapi dengan fitur export laporan profesional dalam format:
- **XLSX** (Excel) - Format spreadsheet modern dengan styling
- **PDF** - Format dokumen siap cetak dengan kop surat profesional

## Komponen yang Ditambahkan

### 1. Library Dependencies
```bash
composer require barryvdh/laravel-dompdf
```

Library yang digunakan:
- **OpenSpout** (sudah ada) - Untuk generate XLSX
- **Laravel DomPDF** - Untuk generate PDF

### 2. Update FinanceController

**Import tambahan:**
```php
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use OpenSpout\Writer\Style\Style;
use Barryvdh\DomPDF\Facade\Pdf;
```

**Method baru:**

#### `exportXlsx($request)`
Mengexport laporan keuangan dalam format XLSX dengan:
- Header profesional (Judul, Periode)
- Ringkasan keuangan dalam grid
- Detail transaksi dalam tabel
- Column width otomatis
- Styling (bold header, borders)

**Input:** 
- `month` (Y-m) - Periode laporan

**Output:**
- File XLSX yang dapat didownload
- Nama: `laporan-keuangan-YYYY-MM-DD_HHmmss.xlsx`

#### `exportPdf($request)`
Mengexport laporan keuangan dalam format PDF dengan:
- Kop surat profesional (Logo area & Company Info)
- Ringkasan keuangan visual
- Detail transaksi lengkap
- Signature area
- Siap untuk dicetak (A4 format)

**Input:**
- `month` (Y-m) - Periode laporan

**Output:**
- File PDF yang dapat didownload
- Nama: `laporan-keuangan-YYYY-MM.pdf`

### 3. Routes
Ditambahkan di `routes/web.php`:
```php
Route::get('finances/export-xlsx', 'exportXlsx')->name('finances.export.xlsx')->middleware([...]);
Route::get('finances/export-pdf', 'exportPdf')->name('finances.export.pdf')->middleware([...]);
```

### 4. View Template

**Blade View:** `resources/views/finances/report-pdf.blade.php`

Template HTML/CSS untuk PDF dengan:
- Responsive grid layout
- Professional color scheme (Blue #1e40af primary color)
- Income/Expense color coding (Green/Red)
- Detailed transaction table
- Print-ready formatting

**UI Update:** `resources/views/finances/index.blade.php`

Menambahkan 3 button export di header:
```blade
<a href="{{ route('finances.export', ['month' => $month]) }}" class="...">📄 CSV</a>
<a href="{{ route('finances.export.xlsx', ['month' => $month]) }}" class="...">📊 XLSX</a>
<a href="{{ route('finances.export.pdf', ['month' => $month]) }}" class="...">📋 PDF</a>
```

## Fitur Detail

### Data yang Diekspor

#### Ringkasan Keuangan:
- Omset POS
- Omset Service
- Total Pemasukan
- HPP POS
- HPP Service
- Biaya Operasional
- Total Pengeluaran
- Laba Kotor
- Laba Bersih
- Saldo Bersih

#### Detail Transaksi:
- Tanggal
- Jenis (Pemasukan/Pengeluaran)
- Kategori
- Nominal
- Catatan

### Format XLSX
- Header dengan styling bold
- Grid layout untuk ringkasan
- Tabel detail dengan border
- Column width optimized
- Currency format number_format

### Format PDF
- A4 size dengan margin profesional
- Kop surat dengan company info
- Color-coded summary boxes
- Tabel detail dengan alternating row colors
- Signature area untuk penandatanganan
- Footer dengan timestamp cetak

## Cara Penggunaan

1. **Buka Halaman Keuangan**
   - Go to: Menu → Keuangan

2. **Pilih Periode**
   - Gunakan date picker "Periode" untuk memilih bulan
   - Klik "Filter"

3. **Download Laporan**
   - Klik tombol **📄 CSV** untuk format text/spreadsheet basic
   - Klik tombol **📊 XLSX** untuk format Excel dengan styling
   - Klik tombol **📋 PDF** untuk format siap cetak

## Teknologi

| Komponen | Teknologi |
|----------|-----------|
| XLSX Export | OpenSpout 5.2+ |
| PDF Export | Laravel DomPDF |
| PDF Rendering | DomPDF 3.1+ |
| Styling | Inline CSS |
| Template | Blade View |

## File yang Dimodifikasi

1. **app/Http/Controllers/FinanceController.php**
   - Import library XLSX & PDF
   - Method `exportXlsx()`
   - Method `exportPdf()`

2. **resources/views/finances/report-pdf.blade.php** (NEW)
   - Template HTML dengan CSS styling
   - Data binding untuk laporan

3. **resources/views/finances/index.blade.php**
   - UI buttons untuk download XLSX & PDF

4. **routes/web.php**
   - Route untuk export XLSX
   - Route untuk export PDF

## Notes

- File XLSX sementara disimpan di `storage/app/temp/` dan dihapus setelah download
- PDF di-generate on-the-fly tanpa penyimpanan file sementara
- Middleware `can:finance.report` diterapkan untuk security
- Semua tanggal dalam format Indonesia (d M Y / F Y)
- Currency di-format dengan Rupiah (Rp)

## Troubleshooting

### PDF tidak muncul
- Pastikan DomPDF library sudah ter-install: `composer require barryvdh/laravel-dompdf`
- Cek config pada `config/pdf.php` sudah dibuat
- Verify `resources/views/finances/report-pdf.blade.php` ada

### XLSX tidak ter-generate
- Pastikan `storage/app/temp/` directory writable
- Verify OpenSpout library sudah ter-install
- Check PHP memory_limit cukup besar (~128M)

### File tidak bisa didownload
- Cek permission `storage/app/temp/` directory
- Verify route middleware tidak blocking access
- Check browser cache/download settings

## Future Enhancements

1. Tambah filter berdasarkan kategori
2. Custom header/footer untuk setiap perusahaan
3. Chart/graph di PDF
4. Email laporan otomatis
5. Schedule export bulanan
6. Export ke Google Sheets/Drive
