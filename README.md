PROFESIONAL SERVIS (POS & SERVICE MANAGEMENT)

Tentang Aplikasi
Aplikasi Profesional Servis adalah sistem POS dan manajemen layanan berbasis Laravel untuk toko servis/retail multi-tenant. Aplikasi ini mencakup alur penjualan, servis, inventori, pelanggan, keuangan, dan administrasi tenant berbasis langganan.

Fitur Utama
- Point of Sale (POS): transaksi penjualan, keranjang, checkout, serta cetak struk.
- Manajemen Servis: pembuatan tiket servis, tracking progres, invoice/receipt servis.
- Inventori & Produk: kategori, produk, stok, pembelian, dan pergerakan stok.
- Pelanggan: CRUD pelanggan, import data CSV/XLSX, dan print data pelanggan.
- Keuangan: pencatatan pemasukan/pengeluaran dan export laporan (CSV/XLSX/PDF).
- Garansi: klaim garansi dan pencatatan klaim.
- HR/Attendance: pencatatan kehadiran dengan dukungan face recognition.
- Multi-Tenant + Subscription: tiap tenant memiliki database terpisah dengan kontrol akses berbasis langganan.

Teknologi yang Digunakan
Backend
- Laravel 12 (PHP 8.2+)
- Laravel Breeze (auth scaffolding)
- DomPDF (export PDF)
- OpenSpout & PhpSpreadsheet (export/import XLSX)
- Face Detection (freearhey/laravel-face-detection)

Frontend
- Vite
- Tailwind CSS
- Axios

Tools & Integrasi
- Multi-tenant architecture (database per tenant)
- WhatsApp integration (Baileys) untuk automasi pesan (opsional)

Prasyarat
- PHP 8.2+
- Composer
- Node.js & npm
- Database MySQL/MariaDB

Setup Lokal
1) Install dependency backend
   composer install

2) Copy env & generate key
   cp .env.example .env
   php artisan key:generate

3) Konfigurasi database
   - Buka .env dan isi koneksi DB_* sesuai database lokal.

4) Migrasi database
   php artisan migrate

5) Install dependency frontend
   npm install

6) Build aset
   npm run build

Menjalankan Aplikasi
- Mode development (server + queue + vite sekaligus):
  composer run dev

- Jalankan server saja:
  php artisan serve

Integrasi HRD + Face Recognition (main.py)
1) Install dependency Python (untuk FastAPI service)
   pip install -r requirements.txt

2) Jalankan layanan face recognition
   uvicorn main:app --host 0.0.0.0 --port 8001

3) Pastikan konfigurasi .env Laravel mengarah ke service di atas
   FACE_API_URL=http://127.0.0.1:8001
   FACE_API_HEALTH_URL=http://127.0.0.1:8001/health
   FACE_API_REGISTER_PATH=/register-face-base64
   FACE_API_VERIFY_PATH=/verify-face-base64
   FACE_API_IDENTIFY_PATH=/identify-face-base64

Catatan:
- Dataset wajah dan embedding disimpan di folder storage/face_dataset dan storage/face_embeddings secara default (bisa diubah lewat env FACE_DATASET_DIR & FACE_EMBEDDINGS_DIR).

Multi-Tenant & Subscription (Ringkas)
- Domain utama: profesionalservis.my.id
- Tenant menggunakan subdomain: {slug}.profesionalservis.my.id
- Setiap tenant memiliki database sendiri (tenant_{slug})
- Middleware InitializeTenant memilih koneksi database tenant secara dinamis

Detail arsitektur ada di: docs/tenancy-architecture.md

Dokumentasi Terkait
- Export laporan keuangan: EXPORT_LAPORAN_README.md dan QUICK_START_EXPORT.md
- Template import data: PANDUAN_TEMPLATE_IMPORT.md
- Indeks dokumen: INDEX.md

Script Penting
- composer run setup — install, setup env, migrate, dan build assets.
- composer run dev — menjalankan server, queue, log, dan Vite secara paralel.
- composer run test — menjalankan test suite.

Profesional Servis dibuat untuk mempercepat operasional toko servis/retail dengan workflow yang terintegrasi dari penjualan hingga laporan.

## API Absensi & Karyawan

Endpoint terbaru untuk modul absensi:

| Method & Path | Fungsi |
| --- | --- |
| `GET /api/v1/employee/me` | Mengambil karyawan yang terhubung dengan akun login yang aktif. |
| `GET /api/v1/attendances/rekap?period_type=harian\|mingguan\|bulanan&date=...&week=...&month=...&employee_id=...` | Rekap absensi per hari/minggu/bulan, ringkasan, per employee, dan per hari. |
| `POST /api/v1/attendances` | Check-in/check-out dengan snapshot wajah dan lokasi (face recognition). |

Contoh rekap bulanan:

```bash
curl -H "Authorization: Bearer $TOKEN" \
  "https://profesionalservis.my.id/api/v1/attendances/rekap?period_type=bulanan&month=2026-12"
```

Respons rekap memuat `data.summary`, `data.rows` (per employee), dan `data.daily`
(per tanggal). Parameter `employee_id` bisa dipakai untuk membatasi satu karyawan.

Perbaikan pada endpoint karyawan: method `show`, `update`, dan `destroy` pada
`EmployeeController` serta `UserController` dikembalikan ke signature
`Request $request` dan memakai `findModel($request)` seperti base controller.
Pemahaman signature yang lama menyebabkan fatal error saat route/controller
ter-reflect, yang tampil sebagai HTTP 500 pada rute karyawan. Aplikasi Android
menggunakan `/api/v1/employee/me` lebih dulu, dengan fallback ke daftar
`/api/v1/employees` hanya bila endpoint tersebut tidak ada (404/405).

Uji baru: `tests/Feature/AttendanceNewEndpointsTest.php` (9 tes, 56 assertion)
mencakup `employee/me`, show/update/delete karyawan, dan rekap harian/bulanan,
termasuk filter `employee_id` dan fallback bulan invalid.

## Troubleshooting Upload 413 (Nginx)

Jika upload gagal dengan `413 Request Entity Too Large` (terutama di aaPanel/BT Panel), lihat panduan: `docs/troubleshooting-413-nginx.md`.


## Deployment credential testing J&T

Jangan commit credential J&T asli ke repository. Untuk server production/testing, isi nilai berikut di `.env` server atau simpan lewat menu **Pengaturan Tenant** agar menjadi satu konfigurasi global untuk semua tenant:

```dotenv
JNT_ENABLED=true
JNT_ENV=sandbox
JNT_ORDER_ENDPOINT=https://demo-ecommerce.inuat-jntexpress.id/jts-idn-ecommerce-api/api/order/create
JNT_TARIFF_ENDPOINT=https://demo-general.inuat-jntexpress.id/jandt_track/inquiry.action
JNT_TRACK_ENDPOINT=https://demo-general.inuat-jntexpress.id/jandt_track/track/trackAction!tracking.action
JNT_CANCEL_ENDPOINT=https://demo-ecommerce.inuat-jntexpress.id/jts-idn-ecommerce-api/api/order/cancel
JNT_USERNAME=
JNT_API_KEY=
JNT_ORDER_KEY=
JNT_TARIFF_KEY=
JNT_CANCEL_KEY=
JNT_CUS_NAME=
JNT_ECCOMPANY_ID=
JNT_TRACK_BASIC_USERNAME=
JNT_TRACK_BASIC_PASSWORD=
JNT_DEFAULT_PRODUCT_TYPE=EZ
JNT_ENABLED_PRODUCT_TYPES=EZ,JND
```

Untuk akun production `PROFESIONALSERVIS`, aplikasi juga otomatis mengecek `EZ,JND` saat `JNT_ENABLED_PRODUCT_TYPES` belum terisi. Tetap isi env/setting ini secara eksplisit agar daftar layanan aktif mudah diaudit dan dapat diubah tanpa deploy kode.

Setelah `.env` server diperbarui, jalankan:

```bash
php artisan config:clear
php artisan cache:clear
php artisan jnt:install-testing-credentials
```
