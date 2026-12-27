# API Documentation (v1)

Dokumentasi ini ditujukan untuk konsumsi aplikasi Android/Flutter.

## Base URL

```
https://<domain>/api/v1
```

Untuk aplikasi Flutter di production, gunakan domain utama `profesionalservis.my.id` untuk proses resolve tenant:

- Endpoint resolver: `POST https://profesionalservis.my.id/api/resolve-tenant`
- Kirim body: `tenant` (slug/subdomain tenant)
- Gunakan nilai `api_url` dari response resolver sebagai base URL final tenant (contoh: `https://{tenant}.profesionalservis.my.id/api/v1`).

## API Index / Health Check

Gunakan endpoint index untuk memastikan API v1 dapat dijangkau.

`GET /` (full path: `/api/v1`)

**Response**
```json
{
  "status": "ok",
  "message": "API v1 is available."
}
```

## Daftar Modul API

Dokumentasi ini mencakup seluruh modul berikut:

- Authentication (`/auth/*`)
- App Config (`/app-config`)
- Dashboard (`/dashboard/*`)
- Attendances (`/attendances`)
- Cash Sessions (`/cash-sessions`)
- Categories (`/categories`)
- Customers (`/customers`)
- Employees (`/employees`)
- Finances (`/finances`)
- HRD Dashboard Settings (`/hrd-dashboards`)
- HRD Settings (`/hrd-settings`)
- Leave Requests / Perijinan (`/leave-requests`)
- Payrolls (`/payrolls`)
- Permissions (`/permissions`)
- Print Orders (`/print-orders`)
- Products (`/products`)
- Purchases (`/purchases`)
- Purchase Items (`/purchase-items`)
- Roles (`/roles`)
- Services (`/services`)
- Service Items (`/service-items`)
- Service Logs (`/service-logs`)
- Settings (`/settings`)
- Stock Movements (`/stock-movements`)
- Suppliers (`/suppliers`)
- Transactions (`/transactions`)
- Transaction Items (`/transaction-items`)
- Users (`/users`)
- Warranties (`/warranties`)
- Warranty Claims (`/warranty-claims`)
- PhotoBook v1 (`/photobook/*`) — lihat `docs/photobook-api.md` untuk detail Android/Flutter terbaru

## Ringkasan Endpoint per Modul

| Modul | Base Path | Ringkasan Endpoint |
| --- | --- | --- |
| Authentication | `/auth/*` | `POST /auth/login`, `GET /auth/me`, `POST /auth/logout` |
| App Config | `/app-config` | `GET /app-config` public untuk nama tenant, logo, warna tema, dan modul aktif |
| Dashboard | `/dashboard/*` | `GET /dashboard/summary` |
| Attendances | `/attendances` | CRUD standar |
| Cash Sessions | `/cash-sessions` | CRUD + validasi sesi aktif + auto hitung saldo penutupan |
| Categories | `/categories` | CRUD standar |
| Customers | `/customers` | CRUD standar |
| Employees | `/employees` | CRUD standar |
| Finances | `/finances` | List period-based + summary keuangan + create transaksi finance + CRUD detail/update/delete |
| HRD Dashboard Settings | `/hrd-dashboards` | CRUD konfigurasi HRD berbasis `settings` dengan key berawalan `hrd_` (list/search/create/detail/update/delete) |
| HRD Settings | `/hrd-settings` | API konfigurasi shift HRD & face recognition yang mengikuti validasi controller web HRD Settings |
| Leave Requests / Perijinan | `/leave-requests` | CRUD perijinan dengan role-based access (`leave.request`, `leave.approve`), approval/rejection flow, sinkronisasi ke absensi saat approved |
| Payrolls | `/payrolls` | CRUD standar |
| Permissions | `/permissions` | CRUD standar |
| Print Orders | `/print-orders` | CRUD standar + `POST /print-orders/{printOrder}/payments` |
| Products | `/products` | CRUD standar |
| Purchases | `/purchases` | CRUD standar |
| Purchase Items | `/purchase-items` | CRUD standar |
| Roles | `/roles` | CRUD standar |
| Services | `/services` | CRUD standar + items, tracking, WhatsApp, receipt, invoice, status, settle debt |
| Service Items | `/service-items` | CRUD standar |
| Service Logs | `/service-logs` | CRUD standar |
| Settings | `/settings` | CRUD standar |
| Stock Movements | `/stock-movements` | CRUD standar |
| Suppliers | `/suppliers` | CRUD standar |
| Transactions | `/transactions` | CRUD khusus: filter list, create dengan item + kalkulasi total, receipt, settle debt, guard delete saat terhubung service |
| Transaction Items | `/transaction-items` | CRUD standar |
| Users | `/users` | CRUD standar |
| Warranties | `/warranties` | CRUD standar |
| Warranty Claims | `/warranty-claims` | CRUD standar |
| PhotoBook v1 | `/photobook/*` | Auth customer, produk, desain/schema editor, order, upload foto/PDF final, shipping, tracking, payment Midtrans; detail di `docs/photobook-api.md` |


## App Config

Endpoint public untuk konfigurasi awal aplikasi mobile setelah base URL tenant diketahui.

`GET /app-config`

**Response**
```json
{
  "tenant_name": "Nama Tenant",
  "logo": "/storage/logo.png",
  "theme_color": "#2563EB",
  "modules": []
}
```

## Authentication

Gunakan token Bearer dari endpoint login.

### Login

`POST /auth/login`

**Request**
```json
{
  "email": "user@example.com",
  "password": "password"
}
```

**Response**
```json
{
  "token": "<token>",
  "token_type": "Bearer",
  "user": {
    "id": 1,
    "name": "Admin",
    "email": "user@example.com"
  }
}
```

### Me

`GET /auth/me`

**Headers**
```
Authorization: Bearer <token>
```

**Response**
```json
{
  "user": {
    "id": 1,
    "name": "Admin",
    "email": "user@example.com"
  }
}
```

### Logout

`POST /auth/logout`

**Headers**
```
Authorization: Bearer <token>
```

**Response**
```json
{
  "message": "Logout berhasil."
}
```

## Dashboard

Endpoint ringkasan untuk kebutuhan dashboard aplikasi.

### Summary

`GET /dashboard/summary`

**Headers**
```
Authorization: Bearer <token>
```

**Query Parameter (Opsional)**
- `days` (integer, default 7): jumlah hari yang ditarik untuk grafik pemasukan/pengeluaran (minimum 1).

**Response**
```json
{
  "data": {
    "today_sales": 1250000,
    "monthly_sales": 45200000,
    "transactions_today": 12,
    "customers_count": 340,
    "products_count": 780,
    "active_services_count": 8,
    "outstanding_purchases": 5000000,
    "recent_transactions": [
      {
        "id": 120,
        "invoice_number": "INV-2026-001",
        "total": 250000,
        "customer": {
          "id": 15,
          "name": "Andi"
        },
        "created_at": "2026-03-10T08:15:30Z"
      }
    ],
    "recent_services": [
      {
        "id": 45,
        "device": "iPhone 13",
        "status": "in_progress",
        "customer": {
          "id": 18,
          "name": "Budi"
        },
        "created_at": "2026-03-10T09:00:00Z"
      }
    ],
    "finance_chart": {
      "labels": ["04 Mar", "05 Mar", "06 Mar", "07 Mar", "08 Mar", "09 Mar", "10 Mar"],
      "income": [100000, 250000, 0, 300000, 200000, 150000, 400000],
      "expense": [50000, 100000, 0, 80000, 60000, 75000, 90000]
    }
  }
}
```

## Common Headers

```
Authorization: Bearer <token>
Content-Type: application/json
```

## Modul Absensi (Attendances)

Resource absensi tersedia di endpoint `/attendances` dengan metode CRUD:

- `GET /attendances` (list)
- `POST /attendances` (create/check-in/check-out)
- `GET /attendances/{id}` (detail)
- `PUT/PATCH /attendances/{id}` (update)
- `DELETE /attendances/{id}` (delete)

### Catatan Penting

- Semua endpoint berada di bawah prefix `/api/v1` dan wajib Bearer token.
- Data response `attendance` memuat relasi `employee.user`.
- `shift_number` saat create/check-in-check-out menerima nilai `1`, `2`, atau `3`.
- Validasi shift tetap mengikuti konfigurasi shift aktif tenant.
- Face recognition di endpoint create:
  - **wajib** jika `Setting::faceRecognitionEnabled()` aktif.
  - **opsional** jika fitur face recognition dimatikan.
- Lokasi absensi wajib berada dalam radius maksimal **20 meter** dari koordinat toko (`STORE_LATITUDE` dan `STORE_LONGITUDE`).

### 1) List Attendances

`GET /attendances`

**Query Parameter (Opsional)**
- `search` (string): mencari di kolom `employee_id`, `attendance_date`, `status`, `method`.
- `per_page` (integer, default 15): jumlah data per halaman.

**Response 200**
```json
{
  "data": [
    {
      "id": 15,
      "employee_id": 4,
      "attendance_date": "2026-03-15",
      "check_in_time": "08:02",
      "check_out_time": "17:05",
      "method": "face_recognition",
      "status": "Hadir",
      "late_minutes": 2,
      "note": "Masuk normal",
      "shift_number": 1,
      "employee": {
        "id": 4,
        "name": "Budi",
        "user": {
          "id": 7,
          "name": "Budi",
          "email": "budi@example.com"
        }
      }
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 1,
    "per_page": 15,
    "total": 1,
    "from": 1,
    "to": 1
  },
  "links": {
    "first": "https://<domain>/api/v1/attendances?page=1",
    "last": "https://<domain>/api/v1/attendances?page=1",
    "prev": null,
    "next": null
  }
}
```

### 2) Create Attendance (Check-in / Check-out)

`POST /attendances`

Endpoint ini menangani **dua mode** lewat field `attendance_type`:
- `checkin`: membuat data absensi baru.
- `checkout`: melengkapi `check_out_time` dari data check-in pada hari & shift terkait.

**Body (checkin)**
```json
{
  "attendance_type": "checkin",
  "employee_id": 4,
  "attendance_date": "2026-03-15",
  "shift_number": 1,
  "check_in_time": "08:05",
  "note": "Masuk",
  "face_recognition_snapshot": "data:image/jpeg;base64,/9j/4AAQSk...",
  "location_latitude": -6.2001,
  "location_longitude": 106.8168
}
```

**Body (checkout)**
```json
{
  "attendance_type": "checkout",
  "employee_id": 4,
  "shift_number": 1,
  "note": "Pulang",
  "face_recognition_snapshot": "data:image/jpeg;base64,/9j/4AAQSk...",
  "location_latitude": -6.2001,
  "location_longitude": 106.8168
}
```

**Validasi utama**
- `attendance_type`: `checkin` atau `checkout`.
- `employee_id`: harus sama dengan employee dari akun login.
- `attendance_date`: wajib saat `checkin`.
- `check_in_time`: wajib saat `checkin`, format `H:i`.
- `check_out_time`: tidak boleh dikirim saat `checkin`.
- `face_recognition_snapshot`: format data URL base64 `png/jpeg/jpg/webp`.
- `location_latitude`, `location_longitude`: koordinat valid.

**Business rule utama**
- Check-in maksimal **30 menit sebelum jam mulai shift**.
- Jika check-in melewati jam shift, `status` menjadi `Terlambat` dan `late_minutes` terhitung otomatis.
- Check-out hanya bisa jika data check-in tersedia dan belum checkout.
- Untuk mode checkout, `attendance_date` otomatis memakai tanggal hari ini.

**Response 201 (checkin sukses)**
```json
{
  "message": "Absensi berhasil dicatat dengan metode face recognition.",
  "data": {
    "id": 16,
    "employee_id": 4,
    "attendance_date": "2026-03-15",
    "check_in_time": "08:05",
    "check_out_time": null,
    "method": "face_recognition",
    "status": "Terlambat",
    "late_minutes": 5,
    "note": "Masuk",
    "shift_number": 1
  }
}
```

**Response 200 (checkout sukses)**
```json
{
  "message": "Checkout berhasil dicatat dengan metode face recognition.",
  "data": {
    "id": 16,
    "employee_id": 4,
    "attendance_date": "2026-03-15",
    "check_in_time": "08:05",
    "check_out_time": "17:10",
    "method": "face_recognition",
    "status": "Hadir",
    "late_minutes": 5,
    "note": "Pulang",
    "shift_number": 1
  }
}
```

**Contoh error validasi (422)**
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "employee_id": [
      "Akun login belum terhubung dengan data karyawan."
    ]
  }
}
```

Kemungkinan pesan validasi lain:
- `Wajah tidak sesuai dengan akun login`
- `Pengenalan wajah karyawan belum terdaftar...`
- `Anda belum melakukan check-in`
- `Anda sudah melakukan check-out hari ini`
- `Absensi untuk karyawan, tanggal, dan shift tersebut sudah ada.`
- `Check-in maksimal 30 menit sebelum jam mulai shift.`
- `Anda berada di luar radius absensi (maksimal 20 meter).`

**Contoh error Face API (502)**
```json
{
  "message": "Layanan face recognition tidak tersedia. Silakan coba beberapa saat lagi."
}
```

### 3) Detail Attendance

`GET /attendances/{id}`

**Response 200**
```json
{
  "data": {
    "id": 16,
    "employee_id": 4,
    "attendance_date": "2026-03-15",
    "check_in_time": "08:05",
    "check_out_time": "17:10",
    "method": "face_recognition",
    "status": "Hadir",
    "late_minutes": 5,
    "note": "Pulang",
    "shift_number": 1,
    "employee": {
      "id": 4,
      "name": "Budi",
      "user": {
        "id": 7,
        "name": "Budi",
        "email": "budi@example.com"
      }
    }
  }
}
```

### 4) Update Attendance

`PUT /attendances/{id}` atau `PATCH /attendances/{id}`

**Body (contoh)**
```json
{
  "check_in_time": "08:00",
  "check_out_time": "17:00",
  "note": "Koreksi admin"
}
```

**Perilaku update**
- Bisa update field: `employee_id`, `attendance_date`, `shift_number`, `check_in_time`, `check_out_time`, `method`, `status`, `late_minutes`, `note`.
- Jika `check_in_time` + `check_out_time` diisi, maka `check_out_time` harus setelah `check_in_time`.
- Jika `check_in_time` berubah, maka `late_minutes` dan `status` dihitung ulang otomatis berdasar jadwal shift.

**Response 200**
```json
{
  "data": {
    "id": 16,
    "employee_id": 4,
    "attendance_date": "2026-03-15",
    "check_in_time": "08:00",
    "check_out_time": "17:00",
    "method": "face_recognition",
    "status": "Hadir",
    "late_minutes": 0,
    "note": "Koreksi admin",
    "shift_number": 1
  }
}
```

### 5) Delete Attendance

`DELETE /attendances/{id}`

**Response 200**
```json
{
  "message": "Data absensi berhasil dihapus."
}
```

## Modul Pembelanjaan (Purchases)

Modul pembelanjaan terdiri dari 2 resource utama:

- **Purchases** (`/purchases`): pencatatan transaksi pembelian dari supplier.
- **Purchase Items** (`/purchase-items`): detail item pembelian per produk.

### Catatan Umum

- Semua endpoint berada di bawah base path `/api/v1`.
- Semua request membutuhkan header `Authorization: Bearer <token>`.
- `payment_status` hanya menerima nilai `paid` atau `debt`.
- Endpoint `POST /purchases` akan:
  - Menggunakan `invoice_number` manual dari supplier jika dikirim, atau menghasilkan `invoice_number` otomatis jika dikosongkan.
  - Menghitung `total_amount` dari jumlah `items`.
  - Membuat `purchase_items`.
  - Memperbarui stok produk, `avg_cost`, `cost_price`, dan harga jual (jika mode persentase).
  - Mencatat pergerakan stok (`stock_movements`) dengan `source=purchase`.
- Endpoint `purchase-items` bersifat CRUD generik (tanpa logika stok/total). Gunakan `POST /purchases` untuk pencatatan pembelian lengkap.

### Purchases - List

`GET /purchases`

**Query Parameter (Opsional)**
- `search` (string): mencari berdasarkan `invoice_number`, `notes`, atau `supplier.name`.
- `per_page` (integer, default 15): jumlah data per halaman.

**Response**
```json
{
  "data": [
    {
      "id": 12,
      "supplier_id": 3,
      "invoice_number": "PB-20260310-0001",
      "purchase_date": "2026-03-10",
      "payment_status": "paid",
      "total_amount": "1250000.00",
      "notes": "Pembelian stok awal",
      "supplier": {
        "id": 3,
        "name": "PT Sumber Jaya"
      },
      "items": [
        {
          "id": 90,
          "purchase_id": 12,
          "product_id": 5,
          "quantity": 10,
          "price": "125000.00",
          "subtotal": "1250000.00",
          "product": {
            "id": 5,
            "name": "Printer Ink",
            "sku": "PRN-INK-01"
          }
        }
      ]
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 2,
    "per_page": 15,
    "total": 20,
    "from": 1,
    "to": 15
  },
  "links": {
    "first": "https://<domain>/api/v1/purchases?page=1",
    "last": "https://<domain>/api/v1/purchases?page=2",
    "prev": null,
    "next": "https://<domain>/api/v1/purchases?page=2"
  }
}
```

### Purchases - Detail

`GET /purchases/{id}`

**Response**
```json
{
  "data": {
    "id": 12,
    "supplier_id": 3,
    "invoice_number": "PB-20260310-0001",
    "purchase_date": "2026-03-10",
    "payment_status": "paid",
    "total_amount": "1250000.00",
    "notes": "Pembelian stok awal",
    "supplier": {
      "id": 3,
      "name": "PT Sumber Jaya"
    },
    "items": [
      {
        "id": 90,
        "purchase_id": 12,
        "product_id": 5,
        "quantity": 10,
        "price": "125000.00",
        "subtotal": "1250000.00",
        "product": {
          "id": 5,
          "name": "Printer Ink",
          "sku": "PRN-INK-01"
        }
      }
    ]
  }
}
```

### Purchases - Create

`POST /purchases`

`invoice_number` bersifat opsional. Isi dengan nomor faktur/invoice dari supplier jika ada; kosongkan agar sistem membuat nomor invoice otomatis.

**Request**
```json
{
  "supplier_id": 3,
  "invoice_number": "SUP-INV-2026-001",
  "purchase_date": "2026-03-10",
  "payment_status": "paid",
  "notes": "Pembelian stok awal",
  "items": [
    {
      "product_id": 5,
      "quantity": 10,
      "price": 125000
    }
  ]
}
```

**Response (201)**
```json
{
  "data": {
    "id": 12,
    "supplier_id": 3,
    "invoice_number": "PB-20260310-0001",
    "purchase_date": "2026-03-10",
    "payment_status": "paid",
    "total_amount": "1250000.00",
    "notes": "Pembelian stok awal",
    "supplier": {
      "id": 3,
      "name": "PT Sumber Jaya"
    },
    "items": [
      {
        "id": 90,
        "purchase_id": 12,
        "product_id": 5,
        "quantity": 10,
        "price": "125000.00",
        "subtotal": "1250000.00",
        "product": {
          "id": 5,
          "name": "Printer Ink",
          "sku": "PRN-INK-01"
        }
      }
    ]
  }
}
```

### Purchases - Update

`PATCH /purchases/{id}`

**Request**
```json
{
  "payment_status": "debt",
  "notes": "Pembayaran tempo 14 hari"
}
```

**Response**
```json
{
  "data": {
    "id": 12,
    "supplier_id": 3,
    "invoice_number": "PB-20260310-0001",
    "purchase_date": "2026-03-10",
    "payment_status": "debt",
    "total_amount": "1250000.00",
    "notes": "Pembayaran tempo 14 hari",
    "supplier": {
      "id": 3,
      "name": "PT Sumber Jaya"
    },
    "items": [
      {
        "id": 90,
        "purchase_id": 12,
        "product_id": 5,
        "quantity": 10,
        "price": "125000.00",
        "subtotal": "1250000.00",
        "product": {
          "id": 5,
          "name": "Printer Ink",
          "sku": "PRN-INK-01"
        }
      }
    ]
  }
}
```

### Purchase Items (Purchasing Item)

Modul ini mencatat detail item pembelian per produk. Endpoint ini bersifat CRUD generik, tanpa pembaruan stok otomatis. Untuk pencatatan pembelian lengkap dan pembaruan stok, gunakan `POST /purchases`.

### Data Object

Representasi purchase item pada response.

```json
{
  "id": 90,
  "purchase_id": 12,
  "product_id": 5,
  "quantity": 10,
  "price": "125000.00",
  "subtotal": "1250000.00",
  "purchase": {
    "id": 12,
    "invoice_number": "INV-2503-0001",
    "supplier_id": 3,
    "purchase_date": "2026-03-10",
    "payment_status": "paid",
    "total_amount": "1250000.00"
  },
  "product": {
    "id": 5,
    "name": "Printer Ink",
    "sku": "PRN-INK-01"
  }
}
```

### Purchase Items - List

`GET /purchase-items`

**Query Parameter (Opsional)**
- `search` (string): mencari berdasarkan `purchase_id` atau `product_id`.
- `purchase_id` (integer): filter berdasarkan `purchase_id`.
- `product_id` (integer): filter berdasarkan `product_id`.
- `per_page` (integer, default 15): jumlah data per halaman.

**Response**
```json
{
  "data": [
    {
      "id": 90,
      "purchase_id": 12,
      "product_id": 5,
      "quantity": 10,
      "price": "125000.00",
      "subtotal": "1250000.00",
      "purchase": {
        "id": 12,
        "invoice_number": "INV-2503-0001",
        "supplier_id": 3,
        "purchase_date": "2026-03-10",
        "payment_status": "paid",
        "total_amount": "1250000.00"
      },
      "product": {
        "id": 5,
        "name": "Printer Ink",
        "sku": "PRN-INK-01"
      }
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 1,
    "per_page": 15,
    "total": 1,
    "from": 1,
    "to": 1
  },
  "links": {
    "first": "https://<domain>/api/v1/purchase-items?page=1",
    "last": "https://<domain>/api/v1/purchase-items?page=1",
    "prev": null,
    "next": null
  }
}
```

### Purchase Items - Detail

`GET /purchase-items/{id}`

**Response**
```json
{
  "data": {
    "id": 90,
    "purchase_id": 12,
    "product_id": 5,
    "quantity": 10,
    "price": "125000.00",
    "subtotal": "1250000.00",
    "purchase": {
      "id": 12,
      "invoice_number": "INV-2503-0001",
      "supplier_id": 3,
      "purchase_date": "2026-03-10",
      "payment_status": "paid",
      "total_amount": "1250000.00"
    },
    "product": {
      "id": 5,
      "name": "Printer Ink",
      "sku": "PRN-INK-01"
    }
  }
}
```

### Purchase Items - Create

`POST /purchase-items`

**Request Body**
- `purchase_id` (integer, required): harus terdaftar di tabel `purchases`.
- `product_id` (integer, required): harus terdaftar di tabel `products`.
- `quantity` (integer, required, min 1): jumlah item.
- `price` (number, required, min 0): harga satuan.

**Request**
```json
{
  "purchase_id": 12,
  "product_id": 5,
  "quantity": 10,
  "price": 125000
}
```

**Catatan**
- `subtotal` dihitung otomatis dari `quantity * price` oleh sistem.

**Response (201)**
```json
{
  "data": {
    "id": 91,
    "purchase_id": 12,
    "product_id": 5,
    "quantity": 10,
    "price": "125000.00",
    "subtotal": "1250000.00",
    "purchase": {
      "id": 12,
      "invoice_number": "INV-2503-0001",
      "supplier_id": 3,
      "purchase_date": "2026-03-10",
      "payment_status": "paid",
      "total_amount": "1250000.00"
    },
    "product": {
      "id": 5,
      "name": "Printer Ink",
      "sku": "PRN-INK-01"
    }
  }
}
```

### Purchase Items - Update

`PATCH /purchase-items/{id}`

**Request Body**
- `purchase_id` (integer, opsional): harus terdaftar di tabel `purchases`.
- `product_id` (integer, opsional): harus terdaftar di tabel `products`.
- `quantity` (integer, opsional, min 1): jumlah item.
- `price` (number, opsional, min 0): harga satuan.

**Request**
```json
{
  "quantity": 12,
  "price": 125000
}
```

**Catatan**
- Jika hanya mengubah `quantity` atau `price`, sistem akan menghitung ulang `subtotal`.

**Response**
```json
{
  "data": {
    "id": 91,
    "purchase_id": 12,
    "product_id": 5,
    "quantity": 12,
    "price": "125000.00",
    "subtotal": "1500000.00",
    "purchase": {
      "id": 12,
      "invoice_number": "INV-2503-0001",
      "supplier_id": 3,
      "purchase_date": "2026-03-10",
      "payment_status": "paid",
      "total_amount": "1250000.00"
    },
    "product": {
      "id": 5,
      "name": "Printer Ink",
      "sku": "PRN-INK-01"
    }
  }
}
```

### Purchase Items - Delete

`DELETE /purchase-items/{id}`

**Response**
```json
{
  "message": "Deleted."
}
```

## Products

Modul ini digunakan untuk mengelola data produk, termasuk harga (manual/persentase), stok, kategori, dan ringkasan refund garansi.

### Endpoint

- `GET /products` → daftar produk (dengan pagination)
- `GET /products/{id}` → detail 1 produk
- `POST /products` → tambah produk
- `PUT /products/{id}` / `PATCH /products/{id}` → ubah produk
- `DELETE /products/{id}` → hapus produk

### Data Object (Product)

Representasi object produk utama pada response:

```json
{
  "id": 12,
  "category_id": 3,
  "name": "Keyboard Mechanical",
  "sku": "KBD-2503-0001",
  "cost_price": "350000.00",
  "avg_cost": "345000.00",
  "price": "525000.00",
  "pricing_mode": "percentage",
  "margin_percentage": "50.00",
  "stock": 25,
  "warranty_days": 180,
  "description": "Switch blue",
  "created_at": "2025-03-10T08:00:00.000000Z",
  "updated_at": "2025-03-10T08:00:00.000000Z",
  "category": {
    "id": 3,
    "name": "Aksesoris"
  }
}
```

---

### 1) List Products

`GET /products`

#### Query Parameters (Opsional)
- `search` (string): cari `name` / `sku` (case-insensitive).
- `category_id` (integer): filter per kategori.
- `refund_scope` (string): isi `warranty_refund` untuk menampilkan produk yang punya histori refund sparepart garansi.
- `per_page` (integer, default `15`): jumlah data per halaman.

#### Contoh Request
```bash
curl -X GET "https://<domain>/api/v1/products?search=keyboard&refund_scope=warranty_refund&per_page=10"   -H "Authorization: Bearer <token>"
```

#### Response 200
```json
{
  "data": [
    {
      "id": 12,
      "category_id": 3,
      "name": "Keyboard Mechanical",
      "sku": "KBD-2503-0001",
      "cost_price": "350000.00",
      "avg_cost": "345000.00",
      "price": "525000.00",
      "pricing_mode": "percentage",
      "margin_percentage": "50.00",
      "stock": 25,
      "warranty_days": 180,
      "description": "Switch blue",
      "created_at": "2025-03-10T08:00:00.000000Z",
      "updated_at": "2025-03-10T08:00:00.000000Z",
      "category": {
        "id": 3,
        "name": "Aksesoris"
      },
      "warranty_refund_service_count": 2,
      "warranty_refund_quantity": "4"
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 4,
    "per_page": 10,
    "total": 32,
    "from": 1,
    "to": 10
  },
  "links": {
    "first": "https://<domain>/api/v1/products?page=1",
    "last": "https://<domain>/api/v1/products?page=4",
    "prev": null,
    "next": "https://<domain>/api/v1/products?page=2"
  }
}
```

> Catatan:
> - Data diurutkan dari terbaru (`latest`) berdasarkan `created_at`.
> - `warranty_refund_service_count` = jumlah service unik (distinct `reference`) untuk refund sparepart garansi.
> - `warranty_refund_quantity` = total quantity stok masuk dari refund sparepart garansi.

---

### 2) Detail Product

`GET /products/{id}`

#### Contoh Request
```bash
curl -X GET "https://<domain>/api/v1/products/12"   -H "Authorization: Bearer <token>"
```

#### Response 200
```json
{
  "data": {
    "id": 12,
    "category_id": 3,
    "name": "Keyboard Mechanical",
    "sku": "KBD-2503-0001",
    "cost_price": "350000.00",
    "avg_cost": "345000.00",
    "price": "525000.00",
    "pricing_mode": "percentage",
    "margin_percentage": "50.00",
    "stock": 25,
    "warranty_days": 180,
    "description": "Switch blue",
    "created_at": "2025-03-10T08:00:00.000000Z",
    "updated_at": "2025-03-10T08:00:00.000000Z",
    "category": {
      "id": 3,
      "name": "Aksesoris"
    },
    "stock_movements": [
      {
        "id": 301,
        "product_id": 12,
        "type": "in",
        "source": "service",
        "reference": "SRV-2026-0098",
        "quantity": 2,
        "note": "Refund sparepart garansi - LCD",
        "created_at": "2026-04-19T10:22:00.000000Z"
      }
    ]
  },
  "meta": {
    "barcode_value": "KBD-2503-0001",
    "barcode_url": "https://bwipjs-api.metafloor.com/?bcid=code39&scale=2&includetext&text=KBD-2503-0001",
    "qr_url": "https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=KBD-2503-0001",
    "warranty_refund_service_count": 2,
    "warranty_refund_quantity": 4
  }
}
```

> Catatan:
> - Detail memuat relasi `category` dan maksimal 5 `stock_movements` terbaru.
> - Jika SKU kosong, `barcode_value` otomatis jadi `PROD-{id}`.

---

### 3) Create Product

`POST /products`

#### Request Body
```json
{
  "category_id": 3,
  "name": "Keyboard Mechanical",
  "sku": "KBD-2503-0001",
  "cost_price": 350000,
  "price": 525000,
  "pricing_mode": "manual",
  "margin_percentage": null,
  "stock": 25,
  "warranty_days": 180,
  "description": "Switch blue"
}
```

#### Validasi & Aturan
- `category_id` wajib dan harus ada di tabel categories.
- `name` wajib, string, maksimum 255 karakter.
- `sku` opsional, unik. Jika kosong, sistem auto-generate SKU berbasis kategori.
- `pricing_mode` wajib: `manual` / `percentage`.
- Jika `pricing_mode = manual`: `price` wajib, `margin_percentage` akan menjadi `null`.
- Jika `pricing_mode = percentage`: `cost_price` dan `margin_percentage` wajib, `cost_price > 0`, lalu `price` dihitung otomatis.
- `stock` wajib integer, minimum 0.
- `warranty_days` opsional integer minimum 0.

#### Contoh Request
```bash
curl -X POST "https://<domain>/api/v1/products"   -H "Authorization: Bearer <token>"   -H "Content-Type: application/json"   -d '{
    "category_id": 3,
    "name": "Keyboard Mechanical",
    "pricing_mode": "percentage",
    "cost_price": 350000,
    "margin_percentage": 40,
    "stock": 25
  }'
```

#### Response 201
```json
{
  "data": {
    "id": 12,
    "category_id": 3,
    "name": "Keyboard Mechanical",
    "sku": "KBD-2503-0001",
    "cost_price": "350000.00",
    "avg_cost": "0.00",
    "price": "490000.00",
    "pricing_mode": "percentage",
    "margin_percentage": "40.00",
    "stock": 25,
    "warranty_days": null,
    "description": null,
    "created_at": "2025-03-10T08:00:00.000000Z",
    "updated_at": "2025-03-10T08:00:00.000000Z"
  }
}
```

---

### 4) Update Product

`PUT /products/{id}` atau `PATCH /products/{id}`

#### Request Body (Contoh)
```json
{
  "pricing_mode": "percentage",
  "cost_price": 400000,
  "margin_percentage": 30,
  "stock": 30
}
```

#### Validasi & Aturan
- Semua field bersifat opsional (`sometimes`) tapi akan divalidasi jika dikirim.
- `sku` harus unik terhadap produk lain.
- Jika `pricing_mode` berubah ke `manual`, `margin_percentage` akan diset `null`.
- Jika mode `percentage` dan `margin_percentage` tersedia, `price` dihitung ulang otomatis dari `cost_price` + `margin_percentage`.

#### Response 200
```json
{
  "data": {
    "id": 12,
    "category_id": 3,
    "name": "Keyboard Mechanical",
    "sku": "KBD-2503-0001",
    "cost_price": "400000.00",
    "avg_cost": "345000.00",
    "price": "520000.00",
    "pricing_mode": "percentage",
    "margin_percentage": "30.00",
    "stock": 30,
    "warranty_days": 180,
    "description": "Switch blue",
    "created_at": "2025-03-10T08:00:00.000000Z",
    "updated_at": "2025-03-10T09:00:00.000000Z",
    "category": {
      "id": 3,
      "name": "Aksesoris"
    }
  }
}
```

---

### 5) Delete Product

`DELETE /products/{id}`

#### Response 200
```json
{
  "message": "Deleted."
}
```

---

### Error Response (Umum)

#### 401 Unauthorized
```json
{
  "message": "Unauthenticated."
}
```

#### 404 Not Found
```json
{
  "message": "No query results for model [App\Models\Product] 999"
}
```

#### 422 Validation Error
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "category_id": [
      "The category id field is required."
    ],
    "pricing_mode": [
      "The selected pricing mode is invalid."
    ]
  }
}
```

Untuk upload file (absensi wajah), gunakan `multipart/form-data`.

## Format Response

### List (pagination)
Endpoint list otomatis mengembalikan data ter-paginate Laravel (`data`, `links`, `meta`).

Query parameter:
- `per_page` (opsional)
- `search` (opsional, hanya untuk resource tertentu)

Contoh:
```
GET /customers?per_page=20&search=andi
```

### Detail

```
GET /customers/{id}
```

```json
{
  "data": {
    "id": 1,
    "name": "Andi"
  }
}
```

### Create/Update

```
POST /customers
PATCH /customers/{id}
```

```json
{
  "data": {
    "id": 1,
    "name": "Andi"
  }
}
```

### Delete

```
DELETE /customers/{id}
```

```json
{
  "message": "Deleted."
}
```

## Customers

Modul customer menggunakan resource `/customers` **di bawah prefix `/api/v1`**. Jika memanggil `/customers` tanpa prefix `/api/v1`, server akan mengembalikan `404 Not Found`.

**Base URL**
```
/api/v1/customers
```

**Headers**
```
Authorization: Bearer <token>
Content-Type: application/json
```

### Data Fields

| Field | Type | Notes |
| --- | --- | --- |
| name | string | **required** saat create, nama pelanggan |
| email | string | optional, harus unik |
| phone | string | optional |
| address | string | optional |

### Customer Index (List)

Endpoint index untuk modul customer.

`GET /api/v1/customers`

**Query Parameters**
- `per_page` (opsional, default 15)
- `search` (opsional, mencari di `name`, `email`, `phone`)

**Contoh**
```
GET /api/v1/customers?per_page=20&search=andi
```

**Response sukses (200)**
```json
{
  "data": [
    {
      "id": 1,
      "name": "Andi",
      "email": "andi@example.com",
      "phone": "08123456789",
      "address": "Jakarta",
      "created_at": "2026-03-10T09:00:00Z",
      "updated_at": "2026-03-10T09:00:00Z"
    }
  ],
  "links": {
    "first": "http://localhost/api/v1/customers?page=1",
    "last": "http://localhost/api/v1/customers?page=1",
    "prev": null,
    "next": null
  },
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 1,
    "path": "http://localhost/api/v1/customers",
    "per_page": 20,
    "to": 1,
    "total": 1
  }
}
```

### Detail Customer

`GET /api/v1/customers/{id}`

**Response sukses (200)**
```json
{
  "data": {
    "id": 1,
    "name": "Andi",
    "email": "andi@example.com",
    "phone": "08123456789",
    "address": "Jakarta",
    "created_at": "2026-03-10T09:00:00Z",
    "updated_at": "2026-03-10T09:00:00Z"
  }
}
```

### Create Customer

`POST /api/v1/customers`

**Request Body**
```json
{
  "name": "Andi",
  "email": "andi@example.com",
  "phone": "08123456789",
  "address": "Jakarta"
}
```

**Response sukses (201)**
```json
{
  "data": {
    "id": 1,
    "name": "Andi",
    "email": "andi@example.com",
    "phone": "08123456789",
    "address": "Jakarta",
    "created_at": "2026-03-10T09:00:00Z",
    "updated_at": "2026-03-10T09:00:00Z"
  }
}
```

### Update Customer

`PATCH /api/v1/customers/{id}`

**Request Body**
```json
{
  "phone": "08111111111",
  "address": "Bandung"
}
```

**Response sukses (200)**
```json
{
  "data": {
    "id": 1,
    "name": "Andi",
    "email": "andi@example.com",
    "phone": "08111111111",
    "address": "Bandung",
    "created_at": "2026-03-10T09:00:00Z",
    "updated_at": "2026-03-10T09:10:00Z"
  }
}
```

### Delete Customer

`DELETE /api/v1/customers/{id}`

**Response sukses (200)**
```json
{
  "message": "Deleted."
}
```

## Categories

Modul kategori menggunakan resource `/categories` **di bawah prefix `/api/v1`**. Jika memanggil `/categories` tanpa prefix `/api/v1`, server akan mengembalikan `404 Not Found`.

**Base URL**
```
/api/v1/categories
```

**Headers**
```
Authorization: Bearer <token>
Content-Type: application/json
```

### Ringkasan Endpoint

| Method | Endpoint | Deskripsi |
| --- | --- | --- |
| GET | `/api/v1/categories` | Ambil daftar kategori (pagination + search). |
| GET | `/api/v1/categories/{id}` | Ambil detail kategori. |
| POST | `/api/v1/categories` | Buat kategori baru. |
| PATCH | `/api/v1/categories/{id}` | Perbarui kategori (partial update). |
| DELETE | `/api/v1/categories/{id}` | Hapus kategori. |

### Data Fields

| Field | Type | Notes |
| --- | --- | --- |
| name | string | **required** saat create, unik, nama kategori |
| description | string | optional, deskripsi kategori |

### Validasi

**Create**
- `name`: required, string, max 255 karakter
- `description`: nullable, string

**Update**
- `name`: optional, string, max 255 karakter
- `description`: optional, nullable, string

### Category Index (List)

Endpoint index untuk modul kategori.

`GET /api/v1/categories`

**Query Parameters**
- `per_page` (opsional, default 15)
- `search` (opsional, mencari di `name`)

**Contoh**
```
GET /api/v1/categories?per_page=20&search=aksesoris
```

**Response sukses (200)**
```json
{
  "data": [
    {
      "id": 1,
      "name": "Aksesoris",
      "description": "Aksesoris tambahan",
      "created_at": "2026-03-10T09:00:00Z",
      "updated_at": "2026-03-10T09:00:00Z"
    }
  ],
  "links": {
    "first": "http://localhost/api/v1/categories?page=1",
    "last": "http://localhost/api/v1/categories?page=1",
    "prev": null,
    "next": null
  },
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 1,
    "path": "http://localhost/api/v1/categories",
    "per_page": 20,
    "to": 1,
    "total": 1
  }
}
```

### Detail Category

`GET /api/v1/categories/{id}`

**Response sukses (200)**
```json
{
  "data": {
    "id": 1,
    "name": "Aksesoris",
    "description": "Aksesoris tambahan",
    "created_at": "2026-03-10T09:00:00Z",
    "updated_at": "2026-03-10T09:00:00Z"
  }
}
```

### Create Category

`POST /api/v1/categories`

**Request Body**
```json
{
  "name": "Aksesoris",
  "description": "Aksesoris tambahan"
}
```

**Response sukses (201)**
```json
{
  "data": {
    "id": 1,
    "name": "Aksesoris",
    "description": "Aksesoris tambahan",
    "created_at": "2026-03-10T09:00:00Z",
    "updated_at": "2026-03-10T09:00:00Z"
  }
}
```

**Response gagal (422)**
```json
{
  "message": "The name field is required.",
  "errors": {
    "name": [
      "The name field is required."
    ]
  }
}
```

### Update Category

`PATCH /api/v1/categories/{id}`

**Request Body**
```json
{
  "description": "Update deskripsi kategori"
}
```

**Response sukses (200)**
```json
{
  "data": {
    "id": 1,
    "name": "Aksesoris",
    "description": "Update deskripsi kategori",
    "created_at": "2026-03-10T09:00:00Z",
    "updated_at": "2026-03-10T09:10:00Z"
  }
}
```

**Response gagal (404)**
```json
{
  "message": "No query results for model [App\\\\Models\\\\Category] {id}"
}
```

### Delete Category

`DELETE /api/v1/categories/{id}`

**Response sukses (200)**
```json
{
  "message": "Deleted."
}
```

**Response gagal (404)**
```json
{
  "message": "No query results for model [App\\\\Models\\\\Category] {id}"
}
```

## Error

- `401 Unauthorized` jika token tidak valid.
- `404 Not Found` jika resource tidak terdaftar atau data tidak ditemukan.
- `422 Unprocessable Entity` jika validasi gagal.
- `502 Bad Gateway` jika integrasi eksternal gagal (mis. face verification).

## Attendance (Face Recognition)

Endpoint absensi menggunakan verifikasi wajah, mencatat check-in dan check-out melalui resource `attendances`.

### Create Attendance (Check-in / Check-out)

`POST /api/v1/attendances`

**Headers**
```
Authorization: Bearer <token>
Content-Type: application/json
```

**Request Body**
```json
{
  "attendance_type": "checkin",
  "employee_id": 10,
  "attendance_date": "2026-03-10",
  "check_in_time": "08:55",
  "note": "Masuk shift pagi",
  "face_recognition_snapshot": "data:image/jpeg;base64,/9j/4AAQSkZJRgABAQAAAQABAAD...",
  "location_latitude": -6.1754,
  "location_longitude": 106.8272
}
```

**Catatan request**
- `attendance_type` wajib diisi: `checkin` atau `checkout`.
- `check_in_time` wajib untuk `checkin`.
- `check_out_time` wajib untuk `checkout`.
- `face_recognition_snapshot` wajib berupa base64 data URL (`png`, `jpeg`, `jpg`, `webp`).
- Lokasi absensi divalidasi maksimal radius 20 meter dari lokasi toko.

**Response sukses (201) - Check-in**
```json
{
  "message": "Absensi berhasil dicatat dengan metode face recognition.",
  "data": {
    "id": 120,
    "employee_id": 10,
    "attendance_date": "2026-03-10",
    "check_in_time": "08:55",
    "check_out_time": null,
    "method": "face_recognition",
    "status": "Hadir",
    "late_minutes": 0,
    "note": "Masuk shift pagi",
    "employee": {
      "id": 10,
      "user": {
        "id": 5,
        "name": "Dewi Andini"
      }
    }
  }
}
```

**Response sukses (200) - Check-out**
```json
{
  "message": "Checkout berhasil dicatat dengan metode face recognition.",
  "data": {
    "id": 120,
    "employee_id": 10,
    "attendance_date": "2026-03-10",
    "check_in_time": "08:55",
    "check_out_time": "17:05",
    "method": "face_recognition",
    "status": "Hadir",
    "late_minutes": 0,
    "note": "Masuk shift pagi",
    "employee": {
      "id": 10,
      "user": {
        "id": 5,
        "name": "Dewi Andini"
      }
    }
  }
}
```

**Response gagal (422)**
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "face_recognition_snapshot": [
      "Wajah terdeteksi tetapi tidak cocok dengan data terdaftar."
    ]
  }
}
```

**Response gagal (502)**
```json
{
  "message": "Layanan face recognition tidak tersedia. Silakan coba beberapa saat lagi."
}
```

## CRUD Resources

Semua endpoint berikut memerlukan header:
```
Authorization: Bearer <token>
```

Setiap resource mendukung:
- `GET /resource` (list)
- `POST /resource` (create)
- `GET /resource/{id}` (detail)
- `PUT/PATCH /resource/{id}` (update)
- `DELETE /resource/{id}` (delete)

> Catatan validasi: seluruh field bersifat opsional (`sometimes`), tetapi secara bisnis Anda tetap perlu mengirim field penting ketika membuat data.

### Attendance Logs (`/attendance-logs`)

Searchable: `user_id`, `type`, `device_info`.

| Field | Type | Notes |
| --- | --- | --- |
| user_id | integer | ID user yang melakukan absensi |
| type | string | `checkin` / `checkout` |
| confidence | float | skor verifikasi wajah |
| captured_at | datetime | waktu capture |
| ip_address | string | IP address |
| device_info | string | user agent / device |
| created_at | datetime | waktu log dibuat |

### Attendances (`/attendances`)

Searchable: `employee_id`, `attendance_date`, `status`, `method`.

| Field | Type | Notes |
| --- | --- | --- |
| employee_id | integer | relasi ke employee |
| attendance_date | date | tanggal absensi |
| check_in_time | time/string | jam masuk |
| check_out_time | time/string | jam keluar |
| method | string | metode absensi |
| status | string | status absensi |
| late_minutes | integer | total keterlambatan (menit) |
| note | string | catatan |

### Cash Sessions (`/cash-sessions`)

Searchable: `note`.

Resource sesi kas tersedia pada endpoint:
- `GET /cash-sessions` (list)
- `POST /cash-sessions` (buka sesi kas / create)
- `GET /cash-sessions/{id}` (detail)
- `PUT/PATCH /cash-sessions/{id}` (update, termasuk tutup sesi kas)
- `DELETE /cash-sessions/{id}` (hapus)

#### Aturan Bisnis Khusus

- Hanya boleh ada **1 sesi kas aktif** (data dengan `closed_at = null`) pada saat create.
- Jika create/update mengirim `closed_at` tetapi `closing_balance` tidak dikirim, API akan menghitung otomatis:
  - `closing_balance = opening_balance + total_income - total_expense_cash`
  - `total_income` dihitung dari relasi `finances` (`type = income`) dengan filter `withoutProductAssets()`.
  - `total_expense_cash` dihitung dari relasi `finances` (`type = expense` dan `impact_cash = true`).

#### Query Parameter List

| Parameter | Type | Wajib | Keterangan |
| --- | --- | --- | --- |
| search | string | Tidak | Mencari berdasarkan `note`. |
| per_page | integer | Tidak | Jumlah data per halaman (default `15`). |

#### Skema Field

| Field | Type | Notes |
| --- | --- | --- |
| opening_balance | decimal | saldo awal, minimal `0` |
| closing_balance | decimal nullable | saldo akhir, minimal `0` |
| note | string nullable | catatan, maksimal 500 karakter |
| opened_at | datetime nullable | waktu sesi dibuka |
| closed_at | datetime nullable | waktu sesi ditutup, harus >= `opened_at` |
| created_at | datetime | waktu data dibuat |
| updated_at | datetime | waktu data diperbarui |

#### Validasi Create (`POST /cash-sessions`)

| Field | Rule |
| --- | --- |
| opening_balance | required, numeric, min:0 |
| closing_balance | nullable, numeric, min:0 |
| note | nullable, string, max:500 |
| opened_at | nullable, date |
| closed_at | nullable, date, after_or_equal:opened_at |

Jika create berhasil:
- `opened_at` default ke waktu saat request (`now()`) jika tidak dikirim.
- response `201` dengan payload `data` berisi object `cash_session`.

Jika masih ada sesi aktif:
- response `422` dengan message: `Masih ada kas yang belum ditutup.`

#### Validasi Update (`PUT/PATCH /cash-sessions/{id}`)

Semua field bersifat opsional (`sometimes`) dengan rule yang sama seperti create, kecuali `opening_balance` tidak wajib.

#### Contoh Request Create

```json
{
  "opening_balance": 500000,
  "note": "Kas awal shift pagi"
}
```

#### Contoh Response Create (201)

```json
{
  "data": {
    "id": 12,
    "opening_balance": "500000.00",
    "closing_balance": null,
    "note": "Kas awal shift pagi",
    "opened_at": "2026-06-18T08:00:00.000000Z",
    "closed_at": null,
    "created_at": "2026-06-18T08:00:00.000000Z",
    "updated_at": "2026-06-18T08:00:00.000000Z"
  }
}
```

#### Contoh Response List (200)

```json
{
  "data": [
    {
      "id": 12,
      "opening_balance": "500000.00",
      "closing_balance": "725000.00",
      "note": "Kas awal shift pagi",
      "opened_at": "2026-06-18T08:00:00.000000Z",
      "closed_at": "2026-06-18T20:00:00.000000Z",
      "created_at": "2026-06-18T08:00:00.000000Z",
      "updated_at": "2026-06-18T20:00:00.000000Z"
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 1,
    "per_page": 15,
    "total": 1,
    "from": 1,
    "to": 1
  },
  "links": {
    "first": "https://<domain>/api/v1/cash-sessions?page=1",
    "last": "https://<domain>/api/v1/cash-sessions?page=1",
    "prev": null,
    "next": null
  }
}
```

### Categories (`/categories`)

Searchable: `name`.

| Field | Type | Notes |
| --- | --- | --- |
| name | string | nama kategori |
| description | string | deskripsi |

### Customers (`/customers`)

Searchable: `name`, `email`, `phone`.

| Field | Type | Notes |
| --- | --- | --- |
| name | string | nama pelanggan |
| email | string | email pelanggan |
| phone | string | nomor telepon |
| address | string | alamat |

### Employees (`/employees`)

Searchable: `name`, `email`, `phone`.

Modul karyawan pada API **tidak lagi sekadar CRUD generik**. Endpoint ini mengikuti aturan bisnis pada controller web karyawan, termasuk pembatasan `user_id` role `karyawan` dan alur face recognition.

#### Endpoint

- `GET /employees` — list karyawan (dengan relasi `user`)
- `POST /employees` — tambah karyawan
- `GET /employees/{id}` — detail karyawan (dengan relasi `user` dan `payrolls`)
- `PUT/PATCH /employees/{id}` — ubah data karyawan
- `DELETE /employees/{id}` — hapus karyawan

#### Field Data Karyawan

| Field | Type | Required | Notes |
| --- | --- | --- | --- |
| user_id | integer | no | hanya boleh user dengan role `karyawan` yang belum terhubung ke employee lain |
| name | string | yes | nama karyawan |
| position | string | no | jabatan |
| email | string | no | harus unik pada tabel `employees` |
| phone | string | no | nomor telepon |
| address | string | no | alamat |
| join_date | date | no | format `YYYY-MM-DD` |
| base_salary | numeric | no | minimal `0` |
| is_active | boolean | no | default `true` saat create; default `false` saat update jika field tidak dikirim |
| face_recognition_snapshot | base64 image string | no | format: `data:image/{png|jpeg|jpg|webp};base64,...` |
| reset_face_recognition | boolean | no (update only) | reset data registrasi wajah |
| remove_face_recognition_scan | boolean | no (update only) | hapus file scan wajah tersimpan |

#### Catatan Face Recognition

- Jika `Setting::faceRecognitionEnabled()` **nonaktif**:
  - snapshot disimpan ke storage publik (`face_recognition_scan_path`),
  - `face_recognition_registered_at` di-`null`.
- Jika `Setting::faceRecognitionEnabled()` **aktif**:
  - snapshot diproses melalui `FaceRecognitionService`,
  - jika sukses, `face_recognition_registered_at` diisi timestamp,
  - jika gagal (tidak ada wajah/lebih dari satu wajah/service error), API mengembalikan **422**.

#### 1) List Employees

`GET /employees`

**Query Parameter (Opsional)**
- `search` (string): mencari di `name`, `email`, `phone`.
- `per_page` (integer, default `15`): jumlah data per halaman.

**Response 200**
```json
{
  "data": [
    {
      "id": 12,
      "user_id": 8,
      "name": "Budi Santoso",
      "position": "Kasir",
      "email": "budi@contoh.id",
      "phone": "08123456789",
      "address": "Jl. Mawar No. 12",
      "join_date": "2026-01-10",
      "base_salary": "3500000.00",
      "is_active": true,
      "face_recognition_signature": null,
      "face_recognition_registered_at": "2026-07-01T09:00:00.000000Z",
      "face_recognition_scan_path": null,
      "created_at": "2026-07-01T09:00:00.000000Z",
      "updated_at": "2026-07-01T09:00:00.000000Z",
      "user": {
        "id": 8,
        "name": "Budi Santoso",
        "email": "budi@contoh.id"
      }
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 1,
    "per_page": 15,
    "total": 1,
    "from": 1,
    "to": 1
  },
  "links": {
    "first": "https://<domain>/api/v1/employees?page=1",
    "last": "https://<domain>/api/v1/employees?page=1",
    "prev": null,
    "next": null
  }
}
```

#### 2) Create Employee

`POST /employees`

**Request Body (contoh minimal)**
```json
{
  "name": "Siti Rahma",
  "is_active": true
}
```

**Request Body (contoh lengkap + face snapshot)**
```json
{
  "user_id": 10,
  "name": "Siti Rahma",
  "position": "Teknisi",
  "email": "siti@contoh.id",
  "phone": "081298765432",
  "address": "Jl. Melati No. 9",
  "join_date": "2026-06-01",
  "base_salary": 4200000,
  "is_active": true,
  "face_recognition_snapshot": "data:image/jpeg;base64,/9j/4AAQSk..."
}
```

**Response 201**
```json
{
  "message": "Data karyawan berhasil ditambahkan.",
  "data": {
    "id": 13,
    "name": "Siti Rahma"
  }
}
```

#### 3) Detail Employee

`GET /employees/{id}`

**Response 200**
```json
{
  "data": {
    "id": 13,
    "name": "Siti Rahma",
    "user": {
      "id": 10,
      "name": "Siti Rahma"
    },
    "payrolls": []
  }
}
```

#### 4) Update Employee

`PUT /employees/{id}` atau `PATCH /employees/{id}`

**Request Body (contoh)**
```json
{
  "name": "Siti Rahmawati",
  "position": "Senior Teknisi",
  "is_active": true,
  "reset_face_recognition": false,
  "remove_face_recognition_scan": false
}
```

**Response 200**
```json
{
  "message": "Data karyawan berhasil diperbarui.",
  "data": {
    "id": 13,
    "name": "Siti Rahmawati"
  }
}
```

#### 5) Delete Employee

`DELETE /employees/{id}`

**Response 200**
```json
{
  "message": "Data karyawan berhasil dihapus."
}
```

#### Contoh Error Validasi (422)

```json
{
  "message": "The given data was invalid.",
  "errors": {
    "user_id": [
      "The selected user id is invalid."
    ],
    "email": [
      "The email has already been taken."
    ]
  }
}
```

#### Contoh Error Face Recognition (422)

```json
{
  "message": "Wajah tidak terdeteksi pada foto. Silakan ulangi pemindaian."
}
```

### Finances (`/finances`)

Searchable (index): `type`, `category`, `note`, `source`.

Endpoint finance memiliki perilaku khusus yang **berbeda** dari resource CRUD generik lain:

- `GET /finances` mendukung filter periode (`month` / `date`) dan mengembalikan ringkasan keuangan (`summary`).
- `POST /finances` menerapkan validasi bisnis finance (blok kategori `Persediaan`) dan otomatis update saldo `Kas Toko` bila transaksi mempengaruhi kas.

#### 1) List Finances (dengan ringkasan)

`GET /finances`

**Query Parameter (Opsional)**

- `month` (string, format `YYYY-MM`, default bulan berjalan)
- `date` (string, format `YYYY-MM-DD`) → jika diisi, filter per hari (override `month`)
- `search` (string) → cari di field: `type`, `category`, `note`, `source`
- `type` (string) → `income` atau `expense`
- `per_page` (integer, default `15`)

**Catatan Filter Data**

- Data dengan `type` `inventory` / `Persediaan` tidak ditampilkan.
- Data dengan `category` mengandung kata `Persediaan` juga tidak ditampilkan.

**Response 200 (contoh)**

```json
{
  "data": [
    {
      "id": 120,
      "cash_session_id": 17,
      "type": "income",
      "category": "Penjualan",
      "nominal": "1250000.00",
      "note": "Penjualan POS",
      "recorded_at": "2026-04-12",
      "impact_cash": true,
      "source": "pos",
      "created_at": "2026-04-12T09:01:00.000000Z",
      "updated_at": "2026-04-12T09:01:00.000000Z",
      "cash_session": {
        "id": 17,
        "opening_balance": "500000.00",
        "closing_balance": null,
        "opened_at": "2026-04-12 08:00:00",
        "closed_at": null
      }
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 3,
    "per_page": 15,
    "total": 37,
    "from": 1,
    "to": 15
  },
  "links": {
    "first": "https://example.com/api/v1/finances?page=1",
    "last": "https://example.com/api/v1/finances?page=3",
    "prev": null,
    "next": "https://example.com/api/v1/finances?page=2"
  },
  "summary": {
    "pos_income": "3000000.00",
    "service_income": "1500000.00",
    "total_income": 4500000,
    "pos_hpp": "1200000.00",
    "service_hpp": "400000.00",
    "warranty_hpp": "50000.00",
    "total_hpp": 1650000,
    "operational_expense": "350000.00",
    "gross_profit": 2850000,
    "net_profit": 2500000,
    "today_income": "1000000.00",
    "today_expense": "150000.00",
    "inventory_asset_value": 8900000,
    "cash_account_balance": "6750000.00"
  },
  "period": {
    "month": "2026-04",
    "filter_date": null
  }
}
```

#### 2) Create Finance Transaction

`POST /finances`

**Request Body**

```json
{
  "type": "expense",
  "category": "Biaya Operasional",
  "nominal": 250000,
  "note": "Beli ATK",
  "recorded_at": "2026-04-12",
  "source": "office"
}
```

**Validasi Request**

- `type` wajib: `income` / `expense`
- `category` wajib, maksimal 100 karakter, **tidak boleh** mengandung kata `Persediaan`
- `nominal` wajib numeric dan minimal `0`
- `recorded_at` wajib format tanggal valid
- `note` opsional maksimal 500 karakter
- `source` opsional maksimal 50 karakter

**Aturan Bisnis Saat Simpan**

- Sistem mengambil sesi kas aktif (`CashSession::active()`) terbaru, lalu menyimpan `cash_session_id` jika ada.
- `impact_cash` otomatis ditentukan:
  - selalu `true` untuk `type = income`
  - untuk `expense`, `false` jika kategori termasuk `HPP` atau `HPP Garansi`
- Jika `impact_cash = true`, saldo akun `Kas Toko` otomatis bertambah/berkurang sesuai tipe transaksi.

**Response 201 (contoh)**

```json
{
  "message": "Transaksi keuangan berhasil dicatat.",
  "data": {
    "id": 121,
    "cash_session_id": 17,
    "type": "expense",
    "category": "Biaya Operasional",
    "nominal": "250000.00",
    "note": "Beli ATK",
    "recorded_at": "2026-04-12",
    "impact_cash": true,
    "source": "office",
    "created_at": "2026-04-12T11:22:33.000000Z",
    "updated_at": "2026-04-12T11:22:33.000000Z"
  }
}
```

#### 3) Detail Finance

`GET /finances/{id}`

**Response 200 (contoh)**

```json
{
  "data": {
    "id": 121,
    "cash_session_id": 17,
    "type": "expense",
    "category": "Biaya Operasional",
    "nominal": "250000.00",
    "note": "Beli ATK",
    "recorded_at": "2026-04-12",
    "impact_cash": true,
    "source": "office",
    "created_at": "2026-04-12T11:22:33.000000Z",
    "updated_at": "2026-04-12T11:22:33.000000Z"
  }
}
```

#### 4) Update Finance

`PUT/PATCH /finances/{id}`

Endpoint update mengikuti pola generic resource controller dengan field yang dapat diubah:

- `type` (`income`/`expense`)
- `category`
- `nominal`
- `note`
- `recorded_at`
- `impact_cash`
- `source`
- `cash_session_id`

> Catatan: endpoint update **tidak** menjalankan ulang penyesuaian saldo kas otomatis seperti endpoint create.

**Request Body (contoh)**

```json
{
  "note": "Biaya operasional kantor (revisi)",
  "nominal": 275000
}
```

**Response 200 (contoh)**

```json
{
  "data": {
    "id": 121,
    "nominal": "275000.00",
    "note": "Biaya operasional kantor (revisi)",
    "updated_at": "2026-04-12T11:45:10.000000Z"
  }
}
```

#### 5) Delete Finance

`DELETE /finances/{id}`

**Response 200**

```json
{
  "message": "Deleted."
}
```

#### Contoh Error Validasi (422)

```json
{
  "message": "The given data was invalid.",
  "errors": {
    "category": [
      "Kategori tidak boleh berisi Persediaan."
    ],
    "type": [
      "The selected type is invalid."
    ]
  }
}
```

| Field | Type | Notes |
| --- | --- | --- |
| cash_session_id | integer | relasi ke sesi kas |
| type | string | tipe transaksi |
| category | string | kategori kas |
| nominal | decimal | jumlah |
| note | string | catatan |
| recorded_at | date | tanggal pencatatan |
| reference_id | integer | referensi data |
| reference_type | string | tipe referensi |
| source | string | sumber |
| created_by | integer | pembuat |

### Payrolls (`/payrolls`)

Searchable (index): `note` dan `employee.name`.

Endpoint payroll memiliki perilaku khusus yang sinkron dengan modul payroll web:

- `GET /payrolls` mendukung pencarian dan filter `employee_id`.
- `POST /payrolls` otomatis menghitung `total` (`base_salary + allowance - deduction`) dan membuat transaksi `Finance` (kategori `Payroll`).
- `PUT/PATCH /payrolls/{id}` memperbarui payroll sekaligus sinkronisasi transaksi `Finance` terkait.
- `DELETE /payrolls/{id}` menghapus payroll dan transaksi `Finance` referensinya.

#### 1) List Payrolls

`GET /payrolls`

**Query Parameter (Opsional)**

- `search` (string): cari pada catatan payroll (`note`) atau nama karyawan (`employee.name`).
- `employee_id` (integer): filter payroll berdasarkan karyawan.
- `per_page` (integer, default `15`): jumlah data per halaman.

**Response 200 (contoh)**

```json
{
  "data": [
    {
      "id": 21,
      "employee_id": 12,
      "period_start": "2026-03-01",
      "period_end": "2026-03-31",
      "pay_date": "2026-04-01",
      "base_salary": "3500000.00",
      "allowance": "500000.00",
      "deduction": "100000.00",
      "total": "3900000.00",
      "note": "Gaji bulan Maret",
      "created_by": 1,
      "created_at": "2026-04-01T08:00:00.000000Z",
      "updated_at": "2026-04-01T08:00:00.000000Z",
      "employee": {
        "id": 12,
        "name": "Budi Santoso",
        "user": {
          "id": 8,
          "name": "Budi Santoso",
          "email": "budi@contoh.id"
        }
      }
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 2,
    "per_page": 15,
    "total": 20,
    "from": 1,
    "to": 15
  },
  "links": {
    "first": "https://<domain>/api/v1/payrolls?page=1",
    "last": "https://<domain>/api/v1/payrolls?page=2",
    "prev": null,
    "next": "https://<domain>/api/v1/payrolls?page=2"
  }
}
```

#### 2) Create Payroll

`POST /payrolls`

**Request Body (contoh)**

```json
{
  "employee_id": 12,
  "period_start": "2026-03-01",
  "period_end": "2026-03-31",
  "pay_date": "2026-04-01",
  "base_salary": 3500000,
  "allowance": 500000,
  "deduction": 100000,
  "note": "Gaji bulan Maret"
}
```

**Validasi Request**

- `employee_id` wajib, harus ada di tabel `employees`.
- `period_start` wajib, format tanggal valid.
- `period_end` wajib, format tanggal valid, harus `>= period_start`.
- `pay_date` wajib, format tanggal valid.
- `base_salary` wajib numeric, minimal `0`.
- `allowance` opsional numeric, minimal `0` (default `0`).
- `deduction` opsional numeric, minimal `0` (default `0`).
- `note` opsional string, maksimal `500` karakter.

**Aturan Bisnis Saat Simpan**

- `total` dihitung otomatis oleh server: `base_salary + allowance - deduction`.
- `created_by` payroll diisi dari user login (`auth()->id()`).
- Sistem membuat atau mengaitkan transaksi `Finance` dengan:
  - `type = expense`
  - `category = Payroll`
  - `source = payroll`
  - `reference_type = payroll`
  - `reference_id = id payroll`
  - `recorded_at = pay_date`
  - `nominal = total`
- Jika ada sesi kas aktif, `cash_session_id` finance diisi dari sesi tersebut.

**Response 201 (contoh)**

```json
{
  "message": "Payroll berhasil dicatat dan terhubung ke keuangan.",
  "data": {
    "id": 21,
    "employee_id": 12,
    "period_start": "2026-03-01",
    "period_end": "2026-03-31",
    "pay_date": "2026-04-01",
    "base_salary": "3500000.00",
    "allowance": "500000.00",
    "deduction": "100000.00",
    "total": "3900000.00",
    "note": "Gaji bulan Maret",
    "created_by": 1,
    "employee": {
      "id": 12,
      "name": "Budi Santoso"
    }
  }
}
```

#### 3) Detail Payroll

`GET /payrolls/{id}`

**Response 200 (contoh)**

```json
{
  "data": {
    "id": 21,
    "employee_id": 12,
    "period_start": "2026-03-01",
    "period_end": "2026-03-31",
    "pay_date": "2026-04-01",
    "base_salary": "3500000.00",
    "allowance": "500000.00",
    "deduction": "100000.00",
    "total": "3900000.00",
    "note": "Gaji bulan Maret",
    "employee": {
      "id": 12,
      "name": "Budi Santoso",
      "user": {
        "id": 8,
        "name": "Budi Santoso",
        "email": "budi@contoh.id"
      }
    }
  }
}
```

#### 4) Update Payroll

`PUT/PATCH /payrolls/{id}`

**Request Body (contoh)**

```json
{
  "employee_id": 12,
  "period_start": "2026-03-01",
  "period_end": "2026-03-31",
  "pay_date": "2026-04-02",
  "base_salary": 3600000,
  "allowance": 450000,
  "deduction": 100000,
  "note": "Revisi payroll Maret"
}
```

**Catatan Update**

- Validasi update sama dengan create (semua field payroll wajib dikirim).
- `total` dihitung ulang otomatis di server.
- Sistem memperbarui transaksi `Finance` referensi payroll:
  - jika data finance sudah ada, akan di-update,
  - jika belum ada, akan dibuat baru otomatis.

**Response 200 (contoh)**

```json
{
  "message": "Payroll berhasil diperbarui.",
  "data": {
    "id": 21,
    "employee_id": 12,
    "base_salary": "3600000.00",
    "allowance": "450000.00",
    "deduction": "100000.00",
    "total": "3950000.00",
    "note": "Revisi payroll Maret"
  }
}
```

#### 5) Delete Payroll

`DELETE /payrolls/{id}`

**Response 200**

```json
{
  "message": "Payroll berhasil dihapus."
}
```

#### Contoh Error Validasi (422)

```json
{
  "message": "The given data was invalid.",
  "errors": {
    "employee_id": [
      "The selected employee id is invalid."
    ],
    "period_end": [
      "The period end field must be a date after or equal to period start."
    ]
  }
}
```

| Field | Type | Notes |
| --- | --- | --- |
| employee_id | integer | relasi ke employee |
| period_start | date | awal periode |
| period_end | date | akhir periode |
| pay_date | date | tanggal gaji |
| base_salary | decimal | gaji pokok |
| allowance | decimal | tunjangan |
| deduction | decimal | potongan |
| total | decimal | total gaji |
| note | string | catatan |
| created_by | integer | pembuat |

### Permissions (`/permissions`)

Modul permission sekarang menggunakan controller CRUD khusus (`App\Http\Controllers\Api\PermissionController`) dengan perilaku validasi dan slug yang eksplisit.

#### Header Wajib

```
Authorization: Bearer <token>
Content-Type: application/json
```

#### 1) List Permissions

`GET /permissions`

**Query Parameter (Opsional)**
- `search` (string): mencari data berdasarkan `name` atau `slug`.
- `per_page` (integer, default 15): jumlah data per halaman.

**Response 200**
```json
{
  "data": [
    {
      "id": 1,
      "name": "Manage Role",
      "slug": "manage-role",
      "description": "Akses kelola role",
      "created_at": "2026-04-10T07:12:00.000000Z",
      "updated_at": "2026-04-10T07:12:00.000000Z"
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 1,
    "per_page": 15,
    "total": 1,
    "from": 1,
    "to": 1
  },
  "links": {
    "first": "https://<domain>/api/v1/permissions?page=1",
    "last": "https://<domain>/api/v1/permissions?page=1",
    "prev": null,
    "next": null
  }
}
```

#### 2) Detail Permission

`GET /permissions/{id}`

**Response 200**
```json
{
  "data": {
    "id": 1,
    "name": "Manage Role",
    "slug": "manage-role",
    "description": "Akses kelola role",
    "created_at": "2026-04-10T07:12:00.000000Z",
    "updated_at": "2026-04-10T07:12:00.000000Z"
  }
}
```

#### 3) Create Permission

`POST /permissions`

**Request Body**
```json
{
  "name": "Manage User",
  "slug": "manage-user",
  "description": "Akses kelola user"
}
```

**Aturan Validasi**
- `name`: wajib, string, maksimal 255 karakter, unik di tabel `permissions.name`.
- `slug`: opsional, string, maksimal 255 karakter, unik di tabel `permissions.slug`.
- `description`: opsional, string, maksimal 500 karakter.
- Jika `slug` tidak dikirim, sistem otomatis membuat slug dari `name` (contoh: `Manage User` -> `manage-user`).

**Response 201**
```json
{
  "data": {
    "id": 2,
    "name": "Manage User",
    "slug": "manage-user",
    "description": "Akses kelola user",
    "created_at": "2026-04-10T07:30:00.000000Z",
    "updated_at": "2026-04-10T07:30:00.000000Z"
  }
}
```

#### 4) Update Permission

`PUT/PATCH /permissions/{id}`

**Request Body (contoh partial update)**
```json
{
  "name": "Manage User & Staff",
  "description": "Akses kelola user dan staff"
}
```

**Aturan Validasi**
- `name`: opsional (jika dikirim wajib terisi), string, maksimal 255 karakter, unik (ignore ID yang sedang di-update).
- `slug`: opsional (boleh `null`), string, maksimal 255 karakter, unik (ignore ID yang sedang di-update).
- `description`: opsional (boleh `null`), string, maksimal 500 karakter.
- Jika `name` diubah tetapi `slug` tidak dikirim, slug akan otomatis diregenerasi dari `name` baru.
- Jika `slug` dikirim sebagai string kosong, sistem fallback:
  - pakai slug hasil generate dari `name` baru (jika `name` ikut dikirim), atau
  - pakai slug lama (jika hanya kirim `slug` kosong tanpa `name`).

**Response 200**
```json
{
  "data": {
    "id": 2,
    "name": "Manage User & Staff",
    "slug": "manage-user-staff",
    "description": "Akses kelola user dan staff",
    "created_at": "2026-04-10T07:30:00.000000Z",
    "updated_at": "2026-04-10T08:00:00.000000Z"
  }
}
```

#### 5) Delete Permission

`DELETE /permissions/{id}`

**Perilaku Penting**
- Sebelum data permission dihapus, relasi many-to-many ke role (`permission_role`) akan di-`detach` dulu untuk menjaga kebersihan pivot relation.

**Response 200**
```json
{
  "message": "Deleted."
}
```

#### Contoh Error Validasi (422)

```json
{
  "message": "The given data was invalid.",
  "errors": {
    "name": [
      "The name field is required."
    ],
    "slug": [
      "The slug has already been taken."
    ]
  }
}
```

| Field | Type | Required | Notes |
| --- | --- | --- | --- |
| name | string | Ya (saat create), Opsional (saat update) | nama permission, unik |
| slug | string | Opsional | identifier permission, unik, auto-generate jika create tanpa slug |
| description | string | Opsional | deskripsi permission, max 500 karakter |

### Products (`/products`)

Searchable: `name`, `sku`.

| Field | Type | Notes |
| --- | --- | --- |
| category_id | integer | relasi ke kategori |
| name | string | nama produk |
| sku | string | SKU |
| cost_price | decimal | harga pokok |
| avg_cost | decimal | rata-rata biaya |
| price | decimal | harga jual |
| pricing_mode | string | `manual` / `percentage` |
| margin_percentage | decimal | margin (%) |
| stock | integer | stok |
| warranty_days | integer | masa garansi (hari) |
| description | string | deskripsi |

### Purchases (`/purchases`)

Searchable: `invoice_number`, `supplier_id`.

| Field | Type | Notes |
| --- | --- | --- |
| supplier_id | integer | relasi ke supplier |
| invoice_number | string | nomor invoice |
| purchase_date | date | tanggal pembelian |
| payment_status | string | status pembayaran |
| total_amount | decimal | total |
| notes | string | catatan |

### Purchase Items (`/purchase-items`)

Searchable: `purchase_id`, `product_id`.

| Field | Type | Notes |
| --- | --- | --- |
| purchase_id | integer | relasi ke purchase |
| product_id | integer | relasi ke produk |
| quantity | integer | jumlah |
| price | decimal | harga satuan |
| subtotal | decimal | subtotal |

### Roles (`/roles`)

Searchable: `name`, `slug`.

Role API sudah mendukung relasi permission secara penuh, sehingga response role selalu membawa array `permissions`.

| Field | Type | Notes |
| --- | --- | --- |
| name | string | **required** saat create, wajib string max 255 |
| slug | string/null | opsional, unique, jika kosong akan otomatis dibuat dari `name` |
| description | string/null | opsional, deskripsi role (max 500) |
| permissions | integer[] | opsional, array id permission yang akan di-sync ke role |

#### Daftar Role

`GET /roles`

**Query Parameter**
- `search` (string, opsional): pencarian di kolom `name` atau `slug`.
- `per_page` (integer, opsional, default 15): jumlah data per halaman.

**Response**
```json
{
  "data": [
    {
      "id": 1,
      "name": "Administrator",
      "slug": "administrator",
      "description": "Akses penuh sistem",
      "created_at": "2026-03-10T08:00:00Z",
      "updated_at": "2026-03-10T08:00:00Z",
      "permissions": [
        {
          "id": 1,
          "name": "Manage User",
          "slug": "manage-user",
          "description": "Kelola user",
          "created_at": "2026-03-10T08:00:00Z",
          "updated_at": "2026-03-10T08:00:00Z",
          "pivot": {
            "role_id": 1,
            "permission_id": 1,
            "created_at": "2026-03-10T08:00:00Z",
            "updated_at": "2026-03-10T08:00:00Z"
          }
        }
      ]
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 1,
    "per_page": 15,
    "total": 1,
    "from": 1,
    "to": 1
  },
  "links": {
    "first": "https://<domain>/api/v1/roles?page=1",
    "last": "https://<domain>/api/v1/roles?page=1",
    "prev": null,
    "next": null
  }
}
```

#### Detail Role

`GET /roles/{id}`

**Response**
```json
{
  "data": {
    "id": 1,
    "name": "Administrator",
    "slug": "administrator",
    "description": "Akses penuh sistem",
    "created_at": "2026-03-10T08:00:00Z",
    "updated_at": "2026-03-10T08:00:00Z",
    "permissions": [
      {
        "id": 1,
        "name": "Manage User",
        "slug": "manage-user",
        "description": "Kelola user"
      }
    ]
  }
}
```

#### Buat Role

`POST /roles`

**Request Body**
```json
{
  "name": "Kasir",
  "slug": "kasir",
  "description": "Role untuk operasional kasir",
  "permissions": [2, 4, 8]
}
```

**Catatan Validasi**
- `name` wajib diisi.
- `slug` opsional, tetapi jika diisi harus unique.
- `permissions` opsional, tapi bila diisi setiap item harus id permission yang valid (`exists:permissions,id`).

**Response 201**
```json
{
  "data": {
    "id": 9,
    "name": "Kasir",
    "slug": "kasir",
    "description": "Role untuk operasional kasir",
    "created_at": "2026-03-10T09:30:00Z",
    "updated_at": "2026-03-10T09:30:00Z",
    "permissions": [
      {
        "id": 2,
        "name": "Create Transaction",
        "slug": "create-transaction"
      },
      {
        "id": 4,
        "name": "View Product",
        "slug": "view-product"
      },
      {
        "id": 8,
        "name": "Open Cash Session",
        "slug": "open-cash-session"
      }
    ]
  }
}
```

#### Update Role

`PUT/PATCH /roles/{id}`

**Request Body (contoh partial update)**
```json
{
  "name": "Kasir Senior",
  "permissions": [2, 4, 8, 10]
}
```

**Perilaku Update**
- Field bersifat parsial (`sometimes`), jadi boleh kirim hanya field yang ingin diubah.
- Jika `name` diubah tanpa mengirim `slug`, maka `slug` otomatis di-generate dari `name` terbaru.
- Jika `permissions` dikirim, relasi role-permission akan di-`sync` mengikuti array terbaru.
- Jika `permissions` tidak dikirim, relasi permission lama tetap dipertahankan.

**Response 200**
```json
{
  "data": {
    "id": 9,
    "name": "Kasir Senior",
    "slug": "kasir-senior",
    "description": "Role untuk operasional kasir",
    "permissions": [
      { "id": 2, "name": "Create Transaction", "slug": "create-transaction" },
      { "id": 4, "name": "View Product", "slug": "view-product" },
      { "id": 8, "name": "Open Cash Session", "slug": "open-cash-session" },
      { "id": 10, "name": "Close Cash Session", "slug": "close-cash-session" }
    ]
  }
}
```

#### Hapus Role

`DELETE /roles/{id}`

**Perilaku Delete**
- Sistem akan melepaskan relasi role ke `permissions` dan `users` terlebih dahulu.
- Setelah itu data role dihapus permanen.

**Response 200**
```json
{
  "message": "Deleted."
}
```

#### Error Response yang Umum (Roles)

**Validation Error (422)**
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "slug": [
      "The slug has already been taken."
    ],
    "permissions.0": [
      "The selected permissions.0 is invalid."
    ]
  }
}
```

**Unauthorized (401)**
```json
{
  "message": "Unauthenticated."
}
```

**Not Found (404)**
```json
{
  "message": "No query results for model [App\Models\Role] {id}"
}
```

### Services (`/services`)

Searchable: `customer_name`, `status`, `service_type`.

| Field | Type | Notes |
| --- | --- | --- |
| customer_id | integer | relasi ke customer |
| transaction_id | integer | relasi ke transaction |
| device | string | nama perangkat |
| serial_number | string | serial number |
| accessories | string | kelengkapan |
| complaint | string | keluhan |
| diagnosis | string | diagnosa |
| notes | string | catatan |
| service_fee | decimal | biaya servis |
| warranty_days | integer | garansi servis |
| status | string | status servis |

#### Tracking service (untuk Flutter)

- `GET /services/{id}/tracking` mengembalikan payload pelacakan siap pakai untuk aplikasi Flutter.
- `GET /services/{id}` sekarang juga menyertakan `meta.tracking` agar mobile app tidak perlu request tambahan bila hanya butuh URL progress + QR.

Contoh response ringkas `GET /services/{id}/tracking`:

```json
{
  "data": {
    "service": {
      "id": 12,
      "device": "iPhone 12",
      "status": "dikerjakan"
    },
    "tracking": {
      "service_number": "SVC-20260320-0012",
      "progress_url": "https://<domain>/service-progress/12?signature=...",
      "qr_url": "https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=https%3A%2F%2F<domain>%2Fservice-progress%2F12%3Fsignature%3D..."
    }
  }
}
```

#### Siapkan notifikasi WhatsApp dari template sistem

- Endpoint: `POST /services/{id}/notify-whatsapp`
- Tujuan: backend menyiapkan pesan + link WhatsApp (`wa.me` dan `web.whatsapp.com`) berdasarkan template notifikasi service yang sudah ada di sistem.
- Catatan: endpoint ini **tidak** mengirim pesan otomatis ke gateway pihak ketiga.

**Body (JSON)**

```json
{
  "template": "created",
  "message": null
}
```

Keterangan:
- `template` opsional: `created`, `diagnosis`, `in_progress`, `done`, `picked_up`, `canceled`.
- `message` opsional: jika diisi, akan override isi template.

**Response 200 (berhasil)**

```json
{
  "message": "Link notifikasi WhatsApp berhasil dibuat.",
  "data": {
    "service_id": 12,
    "template": "created",
    "recipient_phone": "08123456789",
    "notification": {
      "key": "created",
      "label": "Notifikasi Service Diterima",
      "message": "Halo ...",
      "link": "https://wa.me/628123456789?text=...",
      "web_link": "https://web.whatsapp.com/send?phone=628123456789&text=..."
    }
  }
}
```

**Response 422 (nomor customer tidak valid)**

```json
{
  "message": "Nomor WhatsApp customer tidak valid."
}
```

### Service Items (`/service-items`)

Searchable: `service_id`, `product_id`.

| Field | Type | Notes |
| --- | --- | --- |
| service_id | integer | relasi ke service |
| product_id | integer | relasi ke produk |
| quantity | integer | jumlah |
| price | decimal | harga satuan |
| total | decimal | total |

### Service Logs (`/service-logs`)

Searchable: `service_id`, `status`.

| Field | Type | Notes |
| --- | --- | --- |
| service_id | integer | relasi ke service |
| user_id | integer | user pencatat |
| message | string | pesan log |

### Settings (`/settings`)

Endpoint settings dipakai untuk konfigurasi toko. Berbeda dengan modul CRUD lain,
endpoint `POST /settings` berfungsi sebagai **upsert batch** untuk key setting utama toko
(selaras dengan halaman web pengaturan).

#### Key Setting yang Didukung Batch Upsert

| Key | Type | Wajib | Validasi | Keterangan |
| --- | --- | --- | --- | --- |
| `store_name` | string | Ya | max 255 | nama toko |
| `store_address` | string | Ya | - | alamat toko |
| `store_phone` | string | Ya | max 255 | nomor telepon toko |
| `store_hours` | string | Ya | max 255 | jam operasional |
| `transaction_prefix` | string | Ya | max 10 | prefix nomor transaksi |
| `transaction_padding` | integer | Ya | min 1, max 10 | panjang padding nomor transaksi |
| `store_logo_path` | string/file | Tidak | string max 255 atau image max 2MB | URL/logo toko |
| `store_latitude` | numeric | Tidak | -90 s/d 90 | koordinat lintang toko |
| `store_longitude` | numeric | Tidak | -180 s/d 180 | koordinat bujur toko |

#### 1) Ambil Setting Toko

`GET /settings`

**Response 200**
```json
{
  "data": {
    "store_name": "Toko Maju Jaya",
    "store_address": "Jl. Merdeka No. 10",
    "store_phone": "081234567890",
    "store_hours": "09:00 - 21:00",
    "transaction_prefix": "INV",
    "transaction_padding": "4",
    "store_logo_path": "/storage/store-logos/logo.png",
    "store_latitude": "-6.200000",
    "store_longitude": "106.816666"
  }
}
```

> Catatan: beberapa nilai disimpan sebagai string di database (`value`), termasuk numerik.

#### 2) Simpan/Update Batch Setting Toko

`POST /settings`

Gunakan `multipart/form-data` jika mengirim file logo, atau `application/json` jika tanpa file.

**Contoh Request JSON**
```json
{
  "store_name": "Toko Maju Jaya",
  "store_address": "Jl. Merdeka No. 10",
  "store_phone": "081234567890",
  "store_hours": "09:00 - 21:00",
  "transaction_prefix": "INV",
  "transaction_padding": 4,
  "store_latitude": -6.2,
  "store_longitude": 106.816666
}
```

**Contoh Request Multipart (dengan logo)**
- `store_name`: `Toko Maju Jaya`
- `store_address`: `Jl. Merdeka No. 10`
- `store_phone`: `081234567890`
- `store_hours`: `09:00 - 21:00`
- `transaction_prefix`: `INV`
- `transaction_padding`: `4`
- `store_logo_path`: `<file image>`
- `store_latitude`: `-6.2`
- `store_longitude`: `106.816666`

**Response 201**
```json
{
  "message": "Pengaturan berhasil diperbarui.",
  "data": {
    "store_name": "Toko Maju Jaya",
    "store_address": "Jl. Merdeka No. 10",
    "store_phone": "081234567890",
    "store_hours": "09:00 - 21:00",
    "transaction_prefix": "INV",
    "transaction_padding": 4,
    "store_logo_path": "/storage/store-logos/logo.png",
    "store_latitude": -6.2,
    "store_longitude": 106.816666
  }
}
```

#### 3) Detail Setting by ID

`GET /settings/{id}`

**Response 200**
```json
{
  "data": {
    "id": 1,
    "key": "store_name",
    "value": "Toko Maju Jaya",
    "created_at": "2026-03-10T08:10:00Z",
    "updated_at": "2026-03-10T09:10:00Z"
  }
}
```

#### 4) Update Satu Setting by ID

`PUT/PATCH /settings/{id}`

Field yang didukung:
- `key` (opsional, string, harus unik)
- `value` (opsional, nullable string)
- `value_file` (opsional, file image max 2MB; hanya dipakai jika key setting saat ini adalah `store_logo_path`)

**Contoh Request JSON**
```json
{
  "value": "082233445566"
}
```

**Contoh Request Multipart untuk logo**
- `value_file`: `<file image>`

**Response 200**
```json
{
  "message": "Setting berhasil diperbarui.",
  "data": {
    "id": 7,
    "key": "store_logo_path",
    "value": "/storage/store-logos/new-logo.png",
    "created_at": "2026-03-10T08:10:00Z",
    "updated_at": "2026-03-10T10:10:00Z"
  }
}
```

#### 5) Hapus Setting by ID

`DELETE /settings/{id}`

**Response 200**
```json
{
  "message": "Deleted."
}
```

#### Error Response Umum

**401 Unauthorized** (token tidak valid / tidak ada)
```json
{
  "message": "Unauthenticated."
}
```

**422 Validation Error**
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "store_name": [
      "The store name field is required."
    ],
    "transaction_padding": [
      "The transaction padding field must be between 1 and 10."
    ]
  }
}
```

### Stock Movements (`/stock-movements`)

Modul ini dipakai untuk mencatat pergerakan stok masuk/keluar per produk.

- Base path: `/api/v1/stock-movements`
- Auth: wajib Bearer token (`Authorization: Bearer <token>`)
- Relasi yang ikut dimuat pada response: `product.category`

#### Struktur Data

| Field | Type | Wajib | Notes |
| --- | --- | --- | --- |
| product_id | integer | Ya (create) | ID produk (`exists:products,id`) |
| type | string | Ya (create) | Jenis pergerakan: `in` / `out` |
| quantity | integer | Ya (create) | Jumlah unit, minimal `1` |
| source | string | Tidak | Sumber mutasi (max 100 karakter) |
| reference | string | Tidak | Nomor referensi dokumen (max 100 karakter) |
| note | string | Tidak | Catatan tambahan (max 255 karakter) |

> Catatan: model akan menormalkan `quantity` menjadi bilangan positif dan otomatis menyesuaikan stok produk saat create/update/delete mutasi.

---

#### 1) List Stock Movements

`GET /stock-movements`

**Query Parameter (Opsional)**
- `search` (string): mencari pada `reference`, `type`, `source`, `note`, serta `product.name` dan `product.sku`.
- `per_page` (integer, default 15): jumlah data per halaman.

**Response 200**
```json
{
  "data": [
    {
      "id": 15,
      "product_id": 3,
      "type": "in",
      "source": "purchase",
      "reference": "PB-20260315-0001",
      "quantity": 10,
      "note": "Pembelian supplier",
      "created_at": "2026-03-15T09:00:00.000000Z",
      "updated_at": "2026-03-15T09:00:00.000000Z",
      "product": {
        "id": 3,
        "category_id": 2,
        "name": "Tempered Glass",
        "sku": "TG-001",
        "stock": 120,
        "category": {
          "id": 2,
          "name": "Aksesoris"
        }
      }
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 3,
    "per_page": 15,
    "total": 41,
    "from": 1,
    "to": 15
  },
  "links": {
    "first": "https://<domain>/api/v1/stock-movements?page=1",
    "last": "https://<domain>/api/v1/stock-movements?page=3",
    "prev": null,
    "next": "https://<domain>/api/v1/stock-movements?page=2"
  }
}
```

---

#### 2) Detail Stock Movement

`GET /stock-movements/{id}`

**Response 200**
```json
{
  "data": {
    "id": 15,
    "product_id": 3,
    "type": "in",
    "source": "purchase",
    "reference": "PB-20260315-0001",
    "quantity": 10,
    "note": "Pembelian supplier",
    "created_at": "2026-03-15T09:00:00.000000Z",
    "updated_at": "2026-03-15T09:00:00.000000Z",
    "product": {
      "id": 3,
      "category_id": 2,
      "name": "Tempered Glass",
      "sku": "TG-001",
      "stock": 120,
      "category": {
        "id": 2,
        "name": "Aksesoris"
      }
    }
  }
}
```

---

#### 3) Tambah Stock Movement

`POST /stock-movements`

**Body**
```json
{
  "product_id": 3,
  "type": "out",
  "quantity": 2,
  "source": "manual_adjustment",
  "reference": "ADJ-20260315-01",
  "note": "Barang rusak"
}
```

**Validasi**
- `product_id`: `required|exists:products,id`
- `type`: `required|in:in,out`
- `quantity`: `required|integer|min:1`
- `source`: `nullable|string|max:100`
- `reference`: `nullable|string|max:100`
- `note`: `nullable|string|max:255`

**Response 201**
```json
{
  "data": {
    "id": 16,
    "product_id": 3,
    "type": "out",
    "source": "manual_adjustment",
    "reference": "ADJ-20260315-01",
    "quantity": 2,
    "note": "Barang rusak",
    "created_at": "2026-03-15T10:05:00.000000Z",
    "updated_at": "2026-03-15T10:05:00.000000Z",
    "product": {
      "id": 3,
      "name": "Tempered Glass",
      "sku": "TG-001",
      "category": {
        "id": 2,
        "name": "Aksesoris"
      }
    }
  }
}
```

---

#### 4) Update Stock Movement

`PUT/PATCH /stock-movements/{id}`

**Body (contoh parsial)**
```json
{
  "type": "in",
  "quantity": 5,
  "note": "Koreksi stok"
}
```

**Validasi**
- `type`: `sometimes|in:in,out`
- `quantity`: `sometimes|integer|min:1`
- `source`: `sometimes|nullable|string|max:100`
- `reference`: `sometimes|nullable|string|max:100`
- `note`: `sometimes|nullable|string|max:255`

**Response 200**
```json
{
  "data": {
    "id": 16,
    "product_id": 3,
    "type": "in",
    "source": "manual_adjustment",
    "reference": "ADJ-20260315-01",
    "quantity": 5,
    "note": "Koreksi stok",
    "created_at": "2026-03-15T10:05:00.000000Z",
    "updated_at": "2026-03-15T10:20:00.000000Z",
    "product": {
      "id": 3,
      "name": "Tempered Glass",
      "sku": "TG-001",
      "category": {
        "id": 2,
        "name": "Aksesoris"
      }
    }
  }
}
```

---

#### 5) Hapus Stock Movement

`DELETE /stock-movements/{id}`

**Response 200**
```json
{
  "message": "Pergerakan stok berhasil dihapus."
}
```

---

#### Error Response Umum

**401 Unauthorized**
```json
{
  "message": "Unauthenticated."
}
```

**404 Not Found** (ID tidak ditemukan)
```json
{
  "message": "No query results for model [App\Models\StockMovement] <id>"
}
```

**422 Validation Error**
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "product_id": [
      "The selected product id is invalid."
    ],
    "type": [
      "The selected type is invalid."
    ],
    "quantity": [
      "The quantity field must be at least 1."
    ]
  }
}
```

### Suppliers (`/suppliers`)

Modul ini dipakai untuk manajemen master supplier yang dipakai di transaksi pembelian.

#### Ringkasan Endpoint

| Method | Endpoint | Fungsi |
| --- | --- | --- |
| GET | `/suppliers` | daftar supplier (dengan search + pagination) |
| GET | `/suppliers/{id}` | detail supplier |
| POST | `/suppliers` | tambah supplier baru |
| PATCH | `/suppliers/{id}` | ubah data supplier |
| DELETE | `/suppliers/{id}` | hapus supplier |

#### Struktur Data Supplier

| Field | Type | Required | Notes |
| --- | --- | --- | --- |
| name | string | Ya | nama supplier, max 255 karakter |
| contact_person | string/null | Tidak | nama PIC supplier, max 255 karakter |
| email | string/null | Tidak | format email valid, unik |
| phone | string/null | Tidak | nomor telepon, max 50 karakter |
| address | string/null | Tidak | alamat supplier |

#### Aturan Umum

- Semua endpoint memakai prefix `/api/v1` dan wajib header Bearer token.
- Input string pada field `name`, `contact_person`, `email`, `phone`, `address` akan di-`trim`.
- Jika field string diisi kosong (`""`) setelah trim, nilainya akan dianggap `null` untuk field nullable.
- Untuk endpoint update (`PATCH`), field `name` tetap wajib ada (required), mengikuti validasi controller supplier web.

#### 1) Daftar Supplier

`GET /suppliers`

**Query Parameter (Opsional)**
- `search` (string): pencarian pada `name`, `contact_person`, `email`, `phone`, `address`.
- `per_page` (integer, default `10`): jumlah data per halaman.

**Response 200**
```json
{
  "data": [
    {
      "id": 12,
      "name": "PT Sumber Jaya",
      "contact_person": "Rina",
      "email": "rina@sumberjaya.co.id",
      "phone": "08123456789",
      "address": "Jl. Merdeka No. 10",
      "created_at": "2026-03-10T08:10:00Z",
      "updated_at": "2026-03-10T08:10:00Z"
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 4,
    "per_page": 10,
    "total": 36,
    "from": 1,
    "to": 10
  },
  "links": {
    "first": "https://<domain>/api/v1/suppliers?page=1",
    "last": "https://<domain>/api/v1/suppliers?page=4",
    "prev": null,
    "next": "https://<domain>/api/v1/suppliers?page=2"
  }
}
```

#### 2) Detail Supplier

`GET /suppliers/{id}`

**Response 200**
```json
{
  "data": {
    "id": 12,
    "name": "PT Sumber Jaya",
    "contact_person": "Rina",
    "email": "rina@sumberjaya.co.id",
    "phone": "08123456789",
    "address": "Jl. Merdeka No. 10",
    "created_at": "2026-03-10T08:10:00Z",
    "updated_at": "2026-03-10T08:10:00Z"
  }
}
```

#### 3) Tambah Supplier

`POST /suppliers`

**Body**
```json
{
  "name": "PT Sumber Jaya",
  "contact_person": "Rina",
  "email": "rina@sumberjaya.co.id",
  "phone": "08123456789",
  "address": "Jl. Merdeka No. 10"
}
```

**Validasi**
- `name`: `required|string|max:255`
- `contact_person`: `nullable|string|max:255`
- `email`: `nullable|email|max:255|unique:suppliers,email`
- `phone`: `nullable|string|max:50`
- `address`: `nullable|string`

**Response 201**
```json
{
  "data": {
    "id": 12,
    "name": "PT Sumber Jaya",
    "contact_person": "Rina",
    "email": "rina@sumberjaya.co.id",
    "phone": "08123456789",
    "address": "Jl. Merdeka No. 10",
    "created_at": "2026-03-10T08:10:00Z",
    "updated_at": "2026-03-10T08:10:00Z"
  }
}
```

#### 4) Ubah Supplier

`PATCH /suppliers/{id}`

> Catatan: meskipun menggunakan PATCH, endpoint ini mengharuskan field `name` ada di payload.

**Body**
```json
{
  "name": "PT Sumber Jaya Abadi",
  "contact_person": "Rina W.",
  "email": "rina@sumberjaya.co.id",
  "phone": "08123456780",
  "address": "Jl. Merdeka No. 11"
}
```

**Validasi**
- `name`: `required|string|max:255`
- `contact_person`: `nullable|string|max:255`
- `email`: `nullable|email|max:255|unique:suppliers,email,{id}`
- `phone`: `nullable|string|max:50`
- `address`: `nullable|string`

**Response 200**
```json
{
  "data": {
    "id": 12,
    "name": "PT Sumber Jaya Abadi",
    "contact_person": "Rina W.",
    "email": "rina@sumberjaya.co.id",
    "phone": "08123456780",
    "address": "Jl. Merdeka No. 11",
    "created_at": "2026-03-10T08:10:00Z",
    "updated_at": "2026-03-12T02:00:00Z"
  }
}
```

#### 5) Hapus Supplier

`DELETE /suppliers/{id}`

**Response 200**
```json
{
  "message": "Deleted."
}
```

#### Error Response Umum Modul Supplier

**401 Unauthorized**
```json
{
  "message": "Unauthenticated."
}
```

**404 Not Found**
```json
{
  "message": "No query results for model [App\Models\Supplier] <id>"
}
```

**422 Validation Error (contoh create/update)**
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "name": [
      "The name field is required."
    ],
    "email": [
      "The email has already been taken."
    ]
  }
}
```

### Transactions (`/transactions`)

Endpoint transaksi menggunakan controller khusus (bukan CRUD generik), sehingga mendukung filter data, kalkulasi nilai transaksi dari item, auto-generate invoice number, serta validasi bisnis saat hapus data.

#### Ringkasan Endpoint

- `GET /transactions` → list transaksi + filter + pagination.
- `POST /transactions` → buat transaksi baru (opsional dengan item transaksi).
- `GET /transactions/{id}` → detail transaksi.
- `GET /transactions/{id}/receipt` → payload lengkap struk POS untuk aplikasi mobile/Flutter.
- `PUT/PATCH /transactions/{id}` → update data header transaksi.
- `DELETE /transactions/{id}` → hapus transaksi (ditolak jika dipakai modul service).

#### Field Header Transaksi

| Field | Type | Wajib | Notes |
| --- | --- | --- | --- |
| invoice_number | string | opsional | Jika tidak dikirim, API akan generate otomatis sesuai setting prefix dan padding nomor invoice. |
| customer_id | integer | opsional | ID customer. Harus ada di tabel `customers`. |
| subtotal | decimal | kondisional | Wajib jika tidak mengirim `items`. Jika `items` dikirim, subtotal akan dihitung otomatis bila field ini kosong. |
| discount | decimal | opsional | Default `0`. |
| total | decimal | opsional | Jika kosong, dihitung otomatis `subtotal - discount` (minimal `0`). |
| payment_method | enum | wajib | Salah satu: `cash`, `transfer`, `e-wallet`. |
| paid_amount | decimal | wajib | Jumlah pembayaran. Harus >= `total`. |
| change_amount | decimal | opsional | Jika kosong, dihitung otomatis `paid_amount - total` (minimal `0`). |
| items | array | opsional | Daftar item transaksi saat create. |

#### Field Item Transaksi (`items[]` saat create)

| Field | Type | Wajib | Notes |
| --- | --- | --- | --- |
| product_id | integer | wajib jika `items` ada | ID produk valid di tabel `products`. |
| quantity | integer | wajib jika `items` ada | Minimal `1`. |
| price | decimal | wajib jika `items` ada | Harga jual per item. |
| discount | decimal | opsional | Default `0`. |
| hpp | decimal | opsional | Default `0`. |
| subtotal_hpp | decimal | opsional | Default `0`. |
| total | decimal | opsional | Jika kosong, dihitung `price * quantity`. |

#### 1) List Transactions

`GET /transactions`

**Query Parameter (opsional)**
- `search` (string): cari pada `invoice_number`, `payment_method`, dan `customer.name`.
- `customer_id` (integer): filter berdasarkan customer.
- `from` (date `YYYY-MM-DD`): filter tanggal transaksi dari tanggal tertentu.
- `to` (date `YYYY-MM-DD`): filter tanggal transaksi sampai tanggal tertentu.
- `per_page` (integer, default 15): jumlah data per halaman.

**Response 200**
```json
{
  "data": [
    {
      "id": 101,
      "invoice_number": "INV-20261101-0001",
      "customer_id": 12,
      "subtotal": "250000.00",
      "discount": "10000.00",
      "total": "240000.00",
      "payment_method": "cash",
      "paid_amount": "250000.00",
      "change_amount": "10000.00",
      "created_at": "2026-11-01T08:10:00.000000Z",
      "updated_at": "2026-11-01T08:10:00.000000Z",
      "customer": {
        "id": 12,
        "name": "Budi",
        "phone": "08123456789"
      },
      "items": [
        {
          "id": 501,
          "transaction_id": 101,
          "product_id": 7,
          "quantity": 2,
          "price": "125000.00",
          "discount": "0.00",
          "hpp": "80000.00",
          "subtotal_hpp": "160000.00",
          "total": "250000.00",
          "product": {
            "id": 7,
            "name": "Mouse Wireless"
          }
        }
      ]
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 1,
    "per_page": 15,
    "total": 1,
    "from": 1,
    "to": 1
  },
  "links": {
    "first": "https://domain.test/api/v1/transactions?page=1",
    "last": "https://domain.test/api/v1/transactions?page=1",
    "prev": null,
    "next": null
  }
}
```

#### 2) Create Transaction

`POST /transactions`

**Request body (contoh dengan item)**
```json
{
  "customer_id": 12,
  "payment_method": "cash",
  "paid_amount": 250000,
  "discount": 10000,
  "items": [
    {
      "product_id": 7,
      "quantity": 2,
      "price": 125000,
      "hpp": 80000
    }
  ]
}
```

**Response 201**
```json
{
  "data": {
    "id": 101,
    "invoice_number": "INV-20261101-0001",
    "customer_id": 12,
    "subtotal": "250000.00",
    "discount": "10000.00",
    "total": "240000.00",
    "payment_method": "cash",
    "paid_amount": "250000.00",
    "change_amount": "10000.00",
    "customer": {
      "id": 12,
      "name": "Budi"
    },
    "items": [
      {
        "id": 501,
        "transaction_id": 101,
        "product_id": 7,
        "quantity": 2,
        "price": "125000.00",
        "discount": "0.00",
        "hpp": "80000.00",
        "subtotal_hpp": "0.00",
        "total": "250000.00",
        "product": {
          "id": 7,
          "name": "Mouse Wireless"
        }
      }
    ]
  }
}
```

#### 3) Detail Transaction

`GET /transactions/{id}`

**Response 200**
```json
{
  "data": {
    "id": 101,
    "invoice_number": "INV-20261101-0001",
    "customer_id": 12,
    "subtotal": "250000.00",
    "discount": "10000.00",
    "total": "240000.00",
    "payment_method": "cash",
    "paid_amount": "250000.00",
    "change_amount": "10000.00",
    "customer": {
      "id": 12,
      "name": "Budi"
    },
    "items": [
      {
        "id": 501,
        "product_id": 7,
        "quantity": 2,
        "price": "125000.00",
        "total": "250000.00",
        "product": {
          "id": 7,
          "name": "Mouse Wireless"
        }
      }
    ]
  }
}
```

#### 4) Receipt Transaction

`GET /transactions/{id}/receipt`

Endpoint ini mengembalikan payload lengkap untuk mencetak struk POS di aplikasi mobile agar field yang tersedia setara dengan kebutuhan blade invoice POS. Relasi `customer` dan `items.product` sudah dimuat, termasuk `product.warranty_days`.

**Headers**
```
Authorization: Bearer <token>
```

**Response 200**
```json
{
  "data": {
    "transaction": {
      "id": 101,
      "invoice_number": "INV-20261101-0001",
      "customer_id": 12,
      "subtotal": "250000.00",
      "discount": "10000.00",
      "tax_rate": "0.00",
      "tax_amount": "0.00",
      "total": "240000.00",
      "payment_method": "cash",
      "paid_amount": "250000.00",
      "change_amount": "10000.00",
      "customer": {
        "id": 12,
        "name": "Budi",
        "phone": "08123456789"
      },
      "items": [
        {
          "id": 501,
          "transaction_id": 101,
          "product_id": 7,
          "quantity": 2,
          "price": "125000.00",
          "discount": "0.00",
          "hpp": "80000.00",
          "subtotal_hpp": "160000.00",
          "total": "250000.00",
          "product": {
            "id": 7,
            "name": "Mouse Wireless",
            "warranty_days": 0
          }
        }
      ]
    },
    "store": {
      "name": "Nama Toko",
      "address": "Alamat toko",
      "phone": "08123456789",
      "bank_account_number": "BCA 1234567890 a.n. Nama Toko",
      "bank_account_numbers": [
        "BCA 1234567890 a.n. Nama Toko"
      ],
      "npwp_number": "12.345.678.9-012.345",
      "hours": "Senin-Sabtu 08:00-17:00",
      "logo": "/storage/store-logos/logo.png",
      "logo_url": "https://domain.test/storage/store-logos/logo.png"
    },
    "warranty_term_lines": [
      "Barang yang sudah dibeli tidak dapat dikembalikan atau ditukar, kecuali terdapat kesepakatan sebelumnya.",
      "Garansi produk mengikuti ketentuan dari pabrikan/distributor (jika ada).",
      "Dengan diterimanya invoice ini, pelanggan dianggap telah memeriksa barang dan menyetujui kondisi serta ketentuan yang berlaku."
    ],
    "payment_method_label": "CASH",
    "receipt": {
      "template": "pos_receipt",
      "version": 1,
      "store": {
        "name": "Nama Toko",
        "address": "Alamat toko",
        "phone": "08123456789",
        "bank_account_number": "BCA 1234567890 a.n. Nama Toko",
        "bank_account_numbers": [
          "BCA 1234567890 a.n. Nama Toko"
        ],
        "npwp_number": "12.345.678.9-012.345",
        "hours": "Senin-Sabtu 08:00-17:00",
        "logo_url": "https://domain.test/storage/store-logos/logo.png"
      },
      "header": {
        "invoice_number": "INV-20261101-0001",
        "issued_at": "2026-11-01T09:30:00.000000Z",
        "issued_at_formatted": "01/11/2026 09:30",
        "customer_name": "Budi",
        "payment_method": "cash",
        "payment_method_label": "CASH"
      },
      "items": [
        {
          "id": 501,
          "name": "Mouse Wireless",
          "sku": "SKU-001",
          "quantity": 2,
          "unit_price": 125000.00,
          "discount": 0.00,
          "subtotal": 250000.00,
          "serial_numbers": []
        }
      ],
      "warranty_items": [
        {
          "name": "Monitor",
          "days": 24,
          "start": "01/11/2026",
          "end": "31/10/2027"
        }
      ],
      "totals": {
        "subtotal": 250000.00,
        "discount": 10000.00,
        "tax": 0.00,
        "tax_rate": 0.00,
        "total": 240000.00,
        "paid": 250000.00,
        "change": 10000.00,
        "remaining": 0.00
      },
      "warranty_terms": [
        "Barang yang sudah dibeli tidak dapat dikembalikan atau ditukar, kecuali terdapat kesepakatan sebelumnya.",
        "Garansi produk mengikuti ketentuan dari pabrikan/distributor (jika ada)."
      ],
      "footer": {
        "thank_you": "Terima kasih atas kepercayaan Anda.",
        "signature_customer": "PELANGGAN",
        "signature_admin": "Kasir",
        "store_name": "Nama Toko"
      },
      "paper_sizes": [
        "58",
        "80"
      ]
    }
  }
}
```

Field `data.receipt` adalah template stabil yang dipakai Flutter. Field lama (`transaction`, `store`, `warranty_term_lines`, `payment_method_label`) tetap tersedia agar aplikasi lama tidak terputus.

#### 5) Update Transaction

`PUT/PATCH /transactions/{id}`

> Catatan: endpoint update hanya mengubah data header transaksi (`customer_id`, `payment_method`, `paid_amount`, `discount`, `subtotal`, `total`, `change_amount`).

**Request body (contoh)**
```json
{
  "payment_method": "transfer",
  "paid_amount": 240000,
  "change_amount": 0
}
```

**Response 200**
```json
{
  "data": {
    "id": 101,
    "invoice_number": "INV-20261101-0001",
    "payment_method": "transfer",
    "paid_amount": "240000.00",
    "change_amount": "0.00"
  }
}
```

#### 6) Hapus Transaction

`DELETE /transactions/{id}`

**Response 200**
```json
{
  "message": "Transaksi berhasil dihapus."
}
```

#### Error Response Umum Modul Transaction

**401 Unauthorized**
```json
{
  "message": "Unauthenticated."
}
```

**404 Not Found**
```json
{
  "message": "No query results for model [App\Models\Transaction] <id>"
}
```

**422 Validation Error (contoh paid_amount kurang)**
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "paid_amount": [
      "Jumlah pembayaran kurang dari total."
    ]
  }
}
```

**422 Business Rule (transaksi terhubung service)**
```json
{
  "message": "Transaksi ini terhubung dengan data service dan tidak dapat dihapus."
}
```

### Transaction Items (`/transaction-items`)

Searchable: `transaction_id`, `product_id`.

| Field | Type | Notes |
| --- | --- | --- |
| transaction_id | integer | relasi ke transaction |
| product_id | integer | relasi ke produk |
| quantity | integer | jumlah |
| price | decimal | harga satuan |
| discount | decimal | diskon |
| hpp | decimal | harga pokok penjualan |
| subtotal_hpp | decimal | subtotal HPP |
| total | decimal | total |

### Users (`/users`)

Modul user pada API sudah memakai controller khusus (bukan generic CRUD), sehingga perilaku validasi dan relasi role mengikuti modul user web.

Searchable: `name`, `email`.

#### Endpoint

- `GET /users` → list user (dengan relasi `roles`)
- `GET /users/{id}` → detail user (dengan relasi `roles`)
- `POST /users` → create user + assign role
- `PUT /users/{id}` / `PATCH /users/{id}` → update user + optional update password + optional sync role
- `DELETE /users/{id}` → hapus user + detach role pivot

#### Query Parameter (Index)

- `search` (string, opsional): mencari pada kolom `name` dan `email`.
- `per_page` (integer, opsional, default `15`): jumlah data per halaman.

#### Request Body Fields

| Field | Type | Store | Update | Notes |
| --- | --- | --- | --- | --- |
| name | string | wajib | wajib | max 255 |
| email | string | wajib | wajib | format email, max 255, unique (`users.email`) |
| password | string | wajib | opsional | min 8, `confirmed` |
| password_confirmation | string | wajib (ikut rule confirmed) | jika `password` diisi | harus sama dengan `password` |
| roles | array[int] | opsional | opsional | id role valid (`exists:roles,id`) |

#### Catatan Perilaku Penting

- Password otomatis di-hash oleh model `User` karena cast `password => hashed`.
- Pada **create**, jika `roles` tidak dikirim maka user dibuat tanpa role.
- Pada **update**, role hanya di-`sync` jika field `roles` dikirim.
  - Artinya, jika `roles` tidak dikirim sama sekali, role lama **tetap**.
  - Jika `roles: []` dikirim, seluruh role user akan dilepas.
- Pada **delete**, relasi role di pivot akan di-detach lebih dulu, baru user dihapus.

#### Response Contoh

##### 1) List Users

`GET /users?search=andi&per_page=10`

```json
{
  "data": [
    {
      "id": 3,
      "name": "Andi Saputra",
      "email": "andi@example.com",
      "created_at": "2026-04-10T08:00:00.000000Z",
      "updated_at": "2026-04-10T08:00:00.000000Z",
      "roles": [
        {
          "id": 1,
          "name": "Admin",
          "slug": "admin",
          "description": null,
          "created_at": "2026-04-01T00:00:00.000000Z",
          "updated_at": "2026-04-01T00:00:00.000000Z",
          "pivot": {
            "user_id": 3,
            "role_id": 1,
            "created_at": "2026-04-10T08:00:00.000000Z",
            "updated_at": "2026-04-10T08:00:00.000000Z"
          }
        }
      ]
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 1,
    "per_page": 10,
    "total": 1,
    "from": 1,
    "to": 1
  },
  "links": {
    "first": "https://example.com/api/v1/users?page=1",
    "last": "https://example.com/api/v1/users?page=1",
    "prev": null,
    "next": null
  }
}
```

##### 2) Detail User

`GET /users/3`

```json
{
  "data": {
    "id": 3,
    "name": "Andi Saputra",
    "email": "andi@example.com",
    "created_at": "2026-04-10T08:00:00.000000Z",
    "updated_at": "2026-04-10T08:00:00.000000Z",
    "roles": [
      {
        "id": 1,
        "name": "Admin",
        "slug": "admin",
        "description": null,
        "created_at": "2026-04-01T00:00:00.000000Z",
        "updated_at": "2026-04-01T00:00:00.000000Z",
        "pivot": {
          "user_id": 3,
          "role_id": 1,
          "created_at": "2026-04-10T08:00:00.000000Z",
          "updated_at": "2026-04-10T08:00:00.000000Z"
        }
      }
    ]
  }
}
```

##### 3) Create User

`POST /users`

```json
{
  "name": "Kasir A",
  "email": "kasir.a@example.com",
  "password": "password123",
  "password_confirmation": "password123",
  "roles": [2]
}
```

**Response 201**
```json
{
  "data": {
    "id": 10,
    "name": "Kasir A",
    "email": "kasir.a@example.com",
    "created_at": "2026-04-10T09:00:00.000000Z",
    "updated_at": "2026-04-10T09:00:00.000000Z",
    "roles": [
      {
        "id": 2,
        "name": "Kasir",
        "slug": "kasir",
        "description": null,
        "created_at": "2026-04-01T00:00:00.000000Z",
        "updated_at": "2026-04-01T00:00:00.000000Z",
        "pivot": {
          "user_id": 10,
          "role_id": 2,
          "created_at": "2026-04-10T09:00:00.000000Z",
          "updated_at": "2026-04-10T09:00:00.000000Z"
        }
      }
    ]
  }
}
```

##### 4) Update User (tanpa ubah password)

`PUT /users/10`

```json
{
  "name": "Kasir Shift 1",
  "email": "kasir.shift1@example.com",
  "roles": [2, 3]
}
```

**Response 200**
```json
{
  "data": {
    "id": 10,
    "name": "Kasir Shift 1",
    "email": "kasir.shift1@example.com",
    "created_at": "2026-04-10T09:00:00.000000Z",
    "updated_at": "2026-04-10T10:00:00.000000Z",
    "roles": [
      {
        "id": 2,
        "name": "Kasir",
        "slug": "kasir",
        "description": null
      },
      {
        "id": 3,
        "name": "Supervisor",
        "slug": "supervisor",
        "description": null
      }
    ]
  }
}
```

##### 5) Update User (sekaligus ubah password)

`PATCH /users/10`

```json
{
  "name": "Kasir Shift 1",
  "email": "kasir.shift1@example.com",
  "password": "newpassword123",
  "password_confirmation": "newpassword123"
}
```

##### 6) Delete User

`DELETE /users/10`

**Response 200**
```json
{
  "message": "User berhasil dihapus."
}
```

#### Error Response Umum

**422 Validation Error (contoh email duplicate)**
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "email": [
      "The email has already been taken."
    ]
  }
}
```

**422 Validation Error (contoh konfirmasi password salah)**
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "password": [
      "The password confirmation does not match."
    ]
  }
}
```

**404 Not Found (id user tidak ada)**
```json
{
  "message": "No query results for model [App\Models\User] 9999"
}
```

## Modul Warranty (`/warranties`)

Modul ini dipakai untuk CRUD data garansi produk/servis. Endpoint ini menjalankan refresh status garansi kedaluwarsa secara otomatis saat list dan detail dipanggil.

### Aturan Data

- `type` wajib salah satu: `product` atau `service`.
- `status` wajib salah satu: `active`, `in_service`, `claimed`, `expired`.
- `end_date` harus tanggal yang sama atau setelah `start_date`.
- `coverage_json` bisa dikirim sebagai objek/array JSON **atau** string JSON valid.

### Field Warranty

| Field | Type | Notes |
| --- | --- | --- |
| type | string | tipe garansi (`product`/`service`) |
| reference_id | integer | referensi ID produk/servis asal |
| customer_id | integer/null | relasi ke customer |
| start_date | date | tanggal mulai garansi |
| end_date | date | tanggal akhir garansi |
| description | string/null | deskripsi garansi |
| status | string | status garansi |
| max_claims | integer/null | batas maksimal klaim |
| claims_used | integer/null | total klaim yang sudah dipakai |
| coverage_json | object/array/null | cakupan garansi |

### 1) List Warranty

`GET /warranties`

**Query Parameter (Opsional)**
- `search` (string): pencarian di kolom `status` atau `type`.
- `per_page` (integer, default 15): jumlah data per halaman.

**Response 200 (contoh)**
```json
{
  "data": [
    {
      "id": 15,
      "type": "product",
      "reference_id": 120,
      "customer_id": 5,
      "start_date": "2026-03-01",
      "end_date": "2026-09-01",
      "description": "Garansi mesin 6 bulan",
      "status": "active",
      "max_claims": 2,
      "claims_used": 0,
      "coverage_json": {
        "parts": ["mainboard", "psu"],
        "labor": true
      },
      "customer": {
        "id": 5,
        "name": "Budi"
      }
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 1,
    "per_page": 15,
    "total": 1,
    "from": 1,
    "to": 1
  },
  "links": {
    "first": "https://<domain>/api/v1/warranties?page=1",
    "last": "https://<domain>/api/v1/warranties?page=1",
    "prev": null,
    "next": null
  }
}
```

### 2) Detail Warranty

`GET /warranties/{id}`

Relasi yang ikut diload:
- `customer`
- `claims.serviceJob`
- `claims.logs.changedBy`
- `claims.approvedBy`

**Response 200 (contoh ringkas)**
```json
{
  "data": {
    "id": 15,
    "type": "product",
    "status": "active",
    "customer": {
      "id": 5,
      "name": "Budi"
    },
    "claims": []
  }
}
```

### 3) Create Warranty

`POST /warranties`

**Request Body (contoh)**
```json
{
  "type": "product",
  "reference_id": 120,
  "customer_id": 5,
  "start_date": "2026-03-01",
  "end_date": "2026-09-01",
  "description": "Garansi mesin 6 bulan",
  "status": "active",
  "max_claims": 2,
  "claims_used": 0,
  "coverage_json": {
    "parts": ["mainboard", "psu"],
    "labor": true
  }
}
```

> `coverage_json` juga boleh dikirim string JSON, contoh:
> `"coverage_json": "{\"parts\":[\"mainboard\"],\"labor\":true}"`

**Response 201**
```json
{
  "data": {
    "id": 16,
    "type": "product",
    "reference_id": 120,
    "customer_id": 5,
    "status": "active"
  }
}
```

### 4) Update Warranty

`PUT/PATCH /warranties/{id}`

- Semua field bersifat parsial (`sometimes`) saat update.
- Jika mengirim `start_date` atau `end_date`, kombinasi keduanya tetap divalidasi (`end_date >= start_date`).

**Request Body (contoh)**
```json
{
  "status": "in_service",
  "claims_used": 1,
  "coverage_json": "{\"parts\":[\"mainboard\",\"psu\"],\"labor\":false}"
}
```

**Response 200**
```json
{
  "data": {
    "id": 16,
    "status": "in_service",
    "claims_used": 1
  }
}
```

### 5) Delete Warranty

`DELETE /warranties/{id}`

**Response 200**
```json
{
  "message": "Deleted."
}
```

### Error Response (Warranty)

**422 Validation Error (contoh format `coverage_json` salah)**
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "coverage_json": [
      "The coverage json field must contain valid JSON object or array."
    ]
  }
}
```

### Warranty Claims (`/warranty-claims`)

Modul warranty claim tersedia di endpoint `/warranty-claims` dengan metode CRUD:

- `GET /warranty-claims` (list)
- `POST /warranty-claims` (create)
- `GET /warranty-claims/{id}` (detail)
- `PUT/PATCH /warranty-claims/{id}` (update)
- `DELETE /warranty-claims/{id}` (delete)

### Catatan Penting

- Semua endpoint berada di bawah prefix `/api/v1` dan wajib Bearer token.
- Saat create, klaim hanya bisa dibuat jika warranty masih bisa diklaim (`canBeClaimed()`).
- Satu warranty tidak bisa memiliki lebih dari satu klaim aktif pada saat bersamaan.
- Saat create, sistem otomatis menulis log status awal ke tabel `warranty_claim_logs`.
- Saat update, jika field `status` dikirim, perpindahan status diproses via `transitionStatus()` sehingga log perubahan status tetap tercatat.

### Enumerasi Status Warranty Claim

Nilai `status` yang valid:

- `submitted`
- `diagnosis`
- `approved`
- `rejected`
- `in_service`
- `resolved`
- `closed`

### Field Warranty Claim

| Field | Type | Wajib | Notes |
| --- | --- | --- | --- |
| warranty_id | integer | Ya (create) | relasi ke `warranties.id` |
| claim_date | date | Ya (create) | format tanggal valid (`YYYY-MM-DD`) |
| technician_notes | string | Ya (create) | catatan teknisi |
| status | string | Tidak | harus salah satu dari status valid |
| resolution | string/null | Tidak | ringkasan penyelesaian |
| approved_by | integer/null | Tidak | relasi ke `users.id` |
| approved_at | datetime/null | Tidak | waktu approval |
| rejected_reason | string/null | Tidak | alasan penolakan |
| closed_at | datetime/null | Tidak | waktu penutupan klaim |
| notes | string/null | Tidak (update saja) | catatan untuk log transisi status |

### 1) List Warranty Claims

`GET /warranty-claims`

**Query Parameter (Opsional)**
- `search` (string): cari data di `status`, `warranty_id`, atau `technician_notes`.
- `status` (string): filter status, hanya dipakai jika nilainya valid.
- `warranty_id` (integer): filter berdasarkan warranty tertentu.
- `per_page` (integer, default 15): jumlah data per halaman.

**Response 200**
```json
{
  "data": [
    {
      "id": 23,
      "warranty_id": 16,
      "claim_date": "2026-05-02",
      "technician_notes": "LCD blank sesekali",
      "status": "submitted",
      "resolution": null,
      "approved_by": null,
      "approved_at": null,
      "rejected_reason": null,
      "closed_at": null,
      "warranty": {
        "id": 16,
        "status": "in_service",
        "customer": {
          "id": 5,
          "name": "Andi"
        }
      },
      "approved_by": null,
      "service_job": null
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 1,
    "per_page": 15,
    "total": 1,
    "from": 1,
    "to": 1
  },
  "links": {
    "first": "https://<domain>/api/v1/warranty-claims?page=1",
    "last": "https://<domain>/api/v1/warranty-claims?page=1",
    "prev": null,
    "next": null
  }
}
```

### 2) Create Warranty Claim

`POST /warranty-claims`

**Request Body (contoh minimal)**
```json
{
  "warranty_id": 16,
  "claim_date": "2026-05-02",
  "technician_notes": "LCD blank sesekali"
}
```

**Request Body (contoh lengkap)**
```json
{
  "warranty_id": 16,
  "claim_date": "2026-05-02",
  "technician_notes": "LCD blank sesekali",
  "status": "submitted",
  "resolution": null,
  "approved_by": null,
  "approved_at": null,
  "rejected_reason": null,
  "closed_at": null
}
```

**Response 201**
```json
{
  "data": {
    "id": 23,
    "warranty_id": 16,
    "claim_date": "2026-05-02",
    "technician_notes": "LCD blank sesekali",
    "status": "submitted",
    "logs": [
      {
        "id": 44,
        "old_status": null,
        "new_status": "submitted",
        "notes": "LCD blank sesekali"
      }
    ]
  }
}
```

### 3) Detail Warranty Claim

`GET /warranty-claims/{id}`

Response detail memuat relasi `warranty.customer`, `approvedBy`, `serviceJob`, `service`, dan `logs.changedBy`.

**Response 200**
```json
{
  "data": {
    "id": 23,
    "warranty_id": 16,
    "claim_date": "2026-05-02",
    "technician_notes": "LCD blank sesekali",
    "status": "diagnosis"
  }
}
```

### 4) Update Warranty Claim

`PUT/PATCH /warranty-claims/{id}`

- Semua field bersifat parsial (`sometimes`) saat update.
- Untuk menulis log transisi status, kirim `status` baru + opsional `notes`.

**Request Body (contoh update status + catatan log)**
```json
{
  "status": "approved",
  "notes": "Lolos pengecekan dan lanjut service"
}
```

**Request Body (contoh update field non-status)**
```json
{
  "technician_notes": "LCD blank setelah pemakaian 10 menit",
  "resolution": "Ganti fleksibel display"
}
```

**Response 200**
```json
{
  "data": {
    "id": 23,
    "status": "approved",
    "technician_notes": "LCD blank setelah pemakaian 10 menit",
    "resolution": "Ganti fleksibel display"
  }
}
```

### 5) Delete Warranty Claim

`DELETE /warranty-claims/{id}`

**Response 200**
```json
{
  "message": "Deleted."
}
```

### Error Response (Warranty Claim)

**422 Validation Error (contoh warranty tidak bisa diklaim)**
```json
{
  "message": "Garansi tidak dapat diklaim saat ini."
}
```

**422 Validation Error (contoh warranty masih punya klaim aktif)**
```json
{
  "message": "Garansi ini masih memiliki klaim aktif."
}
```

**422 Validation Error (contoh field tidak valid)**
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "status": [
      "The selected status is invalid."
    ]
  }
}
```

## Penamaan Route (Internal)

Untuk kebutuhan internal Laravel (route name), semua resource API menggunakan prefix `api.`.
Contoh: endpoint `GET /settings` memakai nama route `api.settings.index`.

## Contoh Create

```
POST /customers
```

```json
{
  "name": "Andi",
  "email": "andi@example.com",
  "phone": "08123456789",
  "address": "Jakarta"
}
```

## Contoh Update

```
PATCH /customers/1
```

```json
{
  "phone": "08111111111"
}
```


## Modul HRD Dashboard Settings (`/hrd-dashboards`)

Modul ini digunakan untuk mengelola konfigurasi HRD yang disimpan di tabel `settings` dengan prefix key `hrd_` (contoh: `hrd_shift_count`, `hrd_shift_1_start`, `hrd_face_recognition_enabled`).

### Endpoint yang tersedia

- `GET /hrd-dashboards` → list + pagination + search
- `POST /hrd-dashboards` → create setting HRD baru
- `GET /hrd-dashboards/{id}` → detail setting HRD
- `PUT/PATCH /hrd-dashboards/{id}` → update setting HRD
- `DELETE /hrd-dashboards/{id}` → hapus setting HRD

### Aturan validasi payload

- `key`
  - tipe: `string`
  - wajib saat create (`POST`)
  - opsional saat update (`PUT/PATCH`)
  - maksimal 255 karakter
  - harus unik di tabel `settings`
  - wajib berformat prefix `hrd_` (regex: `^hrd_[a-z0-9_]+$`, case-insensitive)
- `value`
  - tipe: `string|null`
  - opsional saat create/update

### Catatan perilaku endpoint

- Endpoint list (`GET /hrd-dashboards`) hanya menampilkan data `settings` dengan key `hrd_%`.
- Endpoint detail/update/delete (`GET/PUT/PATCH/DELETE /hrd-dashboards/{id}`) akan `404` jika data bukan key `hrd_%` walaupun `id` valid.
- Parameter `search` pada list melakukan pencarian pada kolom `key` dan `value`.

### 1) List HRD Dashboard Settings

`GET /hrd-dashboards`

**Query Parameter (opsional)**
- `search` (string): pencarian pada `key` dan `value`.
- `per_page` (integer, default `15`): jumlah data per halaman.

**Response 200**
```json
{
  "data": [
    {
      "id": 101,
      "key": "hrd_shift_count",
      "value": "2",
      "created_at": "2026-04-01T09:00:00.000000Z",
      "updated_at": "2026-04-01T09:00:00.000000Z"
    },
    {
      "id": 102,
      "key": "hrd_shift_1_start",
      "value": "08:00",
      "created_at": "2026-04-01T09:00:00.000000Z",
      "updated_at": "2026-04-01T09:00:00.000000Z"
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 1,
    "per_page": 15,
    "total": 2,
    "from": 1,
    "to": 2
  },
  "links": {
    "first": "https://example.com/api/v1/hrd-dashboards?page=1",
    "last": "https://example.com/api/v1/hrd-dashboards?page=1",
    "prev": null,
    "next": null
  }
}
```

### 2) Create HRD Dashboard Setting

`POST /hrd-dashboards`

**Request**
```json
{
  "key": "hrd_face_recognition_enabled",
  "value": "1"
}
```

**Response 201**
```json
{
  "data": {
    "id": 103,
    "key": "hrd_face_recognition_enabled",
    "value": "1",
    "created_at": "2026-04-01T09:10:00.000000Z",
    "updated_at": "2026-04-01T09:10:00.000000Z"
  }
}
```

### 3) Detail HRD Dashboard Setting

`GET /hrd-dashboards/{id}`

**Response 200**
```json
{
  "data": {
    "id": 103,
    "key": "hrd_face_recognition_enabled",
    "value": "1",
    "created_at": "2026-04-01T09:10:00.000000Z",
    "updated_at": "2026-04-01T09:10:00.000000Z"
  }
}
```

### 4) Update HRD Dashboard Setting

`PUT /hrd-dashboards/{id}` atau `PATCH /hrd-dashboards/{id}`

**Request**
```json
{
  "value": "0"
}
```

**Response 200**
```json
{
  "data": {
    "id": 103,
    "key": "hrd_face_recognition_enabled",
    "value": "0",
    "created_at": "2026-04-01T09:10:00.000000Z",
    "updated_at": "2026-04-01T09:20:00.000000Z"
  }
}
```

### 5) Delete HRD Dashboard Setting

`DELETE /hrd-dashboards/{id}`

**Response 200**
```json
{
  "message": "Deleted."
}
```

### Contoh response error validasi (422)

```json
{
  "message": "The key field format is invalid.",
  "errors": {
    "key": [
      "The key field format is invalid."
    ]
  }
}
```


## Modul HRD Settings (`/hrd-settings`)

Modul ini adalah API khusus konfigurasi HRD yang menyesuaikan perilaku web controller `HrdSettingController`.

Fokus modul:
- jumlah shift kerja (`hrd_shift_count`)
- jadwal tiap shift (`hrd_shift_1_start/end`, `hrd_shift_2_start/end`, `hrd_shift_3_start/end`)
- jam kerja utama (`hrd_work_start`, `hrd_work_end`)
- status face recognition (`hrd_face_recognition_enabled`)

### Endpoint yang tersedia

- `GET /hrd-settings` → ambil seluruh konfigurasi HRD + metadata
- `POST /hrd-settings` → simpan/update seluruh konfigurasi HRD (bulk update)
- `GET /hrd-settings/{hrd_setting}` → detail 1 setting HRD berdasarkan `id` atau `key`
- `PUT/PATCH /hrd-settings/{hrd_setting}` → simpan/update seluruh konfigurasi HRD (wajib payload lengkap, parameter path hanya untuk target validasi)
- `DELETE /hrd-settings/{hrd_setting}` → hapus 1 setting HRD berdasarkan `id` atau `key`

> Catatan: sesuai implementasi saat ini, endpoint `POST` dan `PUT/PATCH` memakai payload yang sama untuk update konfigurasi global HRD (bukan update 1 key parsial).

### Daftar key HRD yang dikelola endpoint ini

- `hrd_shift_count`
- `hrd_work_start`
- `hrd_work_end`
- `hrd_shift_1_start`
- `hrd_shift_1_end`
- `hrd_shift_2_start`
- `hrd_shift_2_end`
- `hrd_shift_3_start`
- `hrd_shift_3_end`
- `hrd_face_recognition_enabled`

### Aturan validasi payload (POST & PUT/PATCH)

- `hrd_shift_count`
  - wajib
  - integer
  - nilai: `1` sampai `3`
- `hrd_shift_1_start`
  - wajib
  - format jam `H:i` (contoh `08:00`)
- `hrd_shift_1_end`
  - wajib
  - format jam `H:i`
  - harus berbeda dari `hrd_shift_1_start`
- `hrd_shift_2_start`
  - wajib jika `hrd_shift_count` = `2` atau `3`
  - nullable
  - format jam `H:i`
- `hrd_shift_2_end`
  - wajib jika `hrd_shift_count` = `2` atau `3`
  - nullable
  - format jam `H:i`
  - harus berbeda dari `hrd_shift_2_start`
- `hrd_shift_3_start`
  - wajib jika `hrd_shift_count` = `3`
  - nullable
  - format jam `H:i`
- `hrd_shift_3_end`
  - wajib jika `hrd_shift_count` = `3`
  - nullable
  - format jam `H:i`
  - harus berbeda dari `hrd_shift_3_start`
- `hrd_face_recognition_enabled`
  - opsional
  - boolean (`true/false`, `1/0`)

### Perilaku penyimpanan

- `hrd_work_start` otomatis diisi dari `hrd_shift_1_start`.
- `hrd_work_end` otomatis diisi dari `hrd_shift_1_end`.
- `hrd_face_recognition_enabled` disimpan sebagai string `'1'` atau `'0'`.
- Hanya shift sesuai `hrd_shift_count` yang disimpan pada loop penulisan shift.

### 1) Get HRD Settings (Aggregate)

`GET /hrd-settings`

**Response 200**
```json
{
  "data": {
    "settings": {
      "hrd_shift_count": "2",
      "hrd_work_start": "08:00",
      "hrd_work_end": "17:00",
      "hrd_shift_1_start": "08:00",
      "hrd_shift_1_end": "17:00",
      "hrd_shift_2_start": "17:00",
      "hrd_shift_2_end": "23:00",
      "hrd_face_recognition_enabled": "1"
    },
    "faceRecognitionStatus": {
      "enabled": true,
      "model_ready": true
    },
    "shiftCount": 2,
    "shiftSchedules": {
      "1": { "start": "08:00", "end": "17:00" },
      "2": { "start": "17:00", "end": "23:00" },
      "3": { "start": "23:00", "end": "07:00" }
    }
  }
}
```

### 2) Create/Save HRD Settings

`POST /hrd-settings`

**Request**
```json
{
  "hrd_shift_count": 2,
  "hrd_shift_1_start": "08:00",
  "hrd_shift_1_end": "17:00",
  "hrd_shift_2_start": "17:00",
  "hrd_shift_2_end": "23:00",
  "hrd_shift_3_start": null,
  "hrd_shift_3_end": null,
  "hrd_face_recognition_enabled": true
}
```

**Response 201**
```json
{
  "message": "Pengaturan HRD berhasil diperbarui.",
  "data": {
    "hrd_shift_count": "2",
    "hrd_work_start": "08:00",
    "hrd_work_end": "17:00",
    "hrd_shift_1_start": "08:00",
    "hrd_shift_1_end": "17:00",
    "hrd_shift_2_start": "17:00",
    "hrd_shift_2_end": "23:00",
    "hrd_face_recognition_enabled": "1"
  }
}
```

### 3) Detail 1 HRD Setting

`GET /hrd-settings/{hrd_setting}`

`{hrd_setting}` dapat diisi:
- `id` numerik (contoh: `12`)
- `key` setting (contoh: `hrd_shift_count`)

**Response 200**
```json
{
  "data": {
    "id": 12,
    "key": "hrd_shift_count",
    "value": "2",
    "created_at": "2026-04-01T09:00:00.000000Z",
    "updated_at": "2026-04-01T09:00:00.000000Z"
  }
}
```

### 4) Update/Save HRD Settings

`PUT /hrd-settings/{hrd_setting}` atau `PATCH /hrd-settings/{hrd_setting}`

> Walaupun ada path parameter, payload yang divalidasi tetap payload konfigurasi HRD lengkap seperti endpoint `POST`.

**Request**
```json
{
  "hrd_shift_count": 3,
  "hrd_shift_1_start": "07:00",
  "hrd_shift_1_end": "15:00",
  "hrd_shift_2_start": "15:00",
  "hrd_shift_2_end": "23:00",
  "hrd_shift_3_start": "23:00",
  "hrd_shift_3_end": "07:00",
  "hrd_face_recognition_enabled": false
}
```

**Response 200**
```json
{
  "message": "Pengaturan HRD berhasil diperbarui.",
  "data": {
    "hrd_shift_count": "3",
    "hrd_work_start": "07:00",
    "hrd_work_end": "15:00",
    "hrd_shift_1_start": "07:00",
    "hrd_shift_1_end": "15:00",
    "hrd_shift_2_start": "15:00",
    "hrd_shift_2_end": "23:00",
    "hrd_shift_3_start": "23:00",
    "hrd_shift_3_end": "07:00",
    "hrd_face_recognition_enabled": "0"
  }
}
```

### 5) Delete 1 HRD Setting

`DELETE /hrd-settings/{hrd_setting}`

**Response 200**
```json
{
  "message": "Deleted."
}
```

### Contoh error validasi (422)

```json
{
  "message": "The hrd shift 2 start field is required when hrd shift count is 2 or 3.",
  "errors": {
    "hrd_shift_2_start": [
      "The hrd shift 2 start field is required when hrd shift count is 2 or 3."
    ]
  }
}
```

## Modul Perijinan (Leave Requests)

Resource perijinan tersedia di endpoint `/leave-requests` dengan metode CRUD:

- `GET /leave-requests` (list)
- `POST /leave-requests` (buat pengajuan)
- `GET /leave-requests/{id}` (detail)
- `PUT/PATCH /leave-requests/{id}` (approve/reject oleh HRD)
- `DELETE /leave-requests/{id}` (hapus pengajuan pending)

### Aturan Akses & Bisnis

- Semua endpoint berada di bawah prefix `/api/v1` dan wajib Bearer token.
- Permission yang digunakan:
  - `leave.request`: user karyawan dapat membuat/melihat/hapus pengajuan milik sendiri (hanya jika status `pending`).
  - `leave.approve`: user HRD dapat melihat seluruh pengajuan dan memproses approve/reject.
- Pengajuan duplikat untuk `employee_id` + `leave_date` dengan status `pending` atau `approved` akan ditolak.
- Hanya pengajuan berstatus `pending` yang bisa diproses (approve/reject) atau dihapus.
- Saat status diubah menjadi `approved`, sistem otomatis membuat/memperbarui absensi (`attendances`) pada tanggal izin dengan: `method = izin`, `status = Izin`, dan `late_minutes = 0`.

### 1) List Perijinan

`GET /leave-requests`

**Query Parameter (Opsional)**
- `search` (string): pencarian pada kolom `reason` dan `status`.
- `status` (string): filter status `pending`, `approved`, atau `rejected`.
- `per_page` (integer, default 15): jumlah data per halaman.

**Catatan akses list**
- HRD (`leave.approve`) melihat semua data.
- Karyawan (`leave.request`) hanya melihat data milik sendiri.

**Response 200**
```json
{
  "data": [
    {
      "id": 10,
      "employee_id": 4,
      "leave_date": "2026-07-20",
      "reason": "Izin kontrol ke dokter",
      "status": "pending",
      "approved_by": null,
      "approved_at": null,
      "rejection_note": null,
      "employee": {
        "id": 4,
        "name": "Budi"
      },
      "approver": null
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 1,
    "per_page": 15,
    "total": 1,
    "from": 1,
    "to": 1
  },
  "links": {
    "first": "https://<domain>/api/v1/leave-requests?page=1",
    "last": "https://<domain>/api/v1/leave-requests?page=1",
    "prev": null,
    "next": null
  }
}
```

### 2) Buat Pengajuan Izin

`POST /leave-requests`

**Body**
```json
{
  "leave_date": "2026-07-20",
  "reason": "Izin kontrol ke dokter"
}
```

**Validasi**
- `leave_date`: required, format date, tidak boleh kurang dari hari ini (`after_or_equal:today`).
- `reason`: required, string, min 5 karakter, max 1000 karakter.

**Response 201**
```json
{
  "message": "Pengajuan ijin berhasil dikirim dan menunggu persetujuan HRD.",
  "data": {
    "id": 10,
    "employee_id": 4,
    "leave_date": "2026-07-20",
    "reason": "Izin kontrol ke dokter",
    "status": "pending",
    "approved_by": null,
    "approved_at": null,
    "rejection_note": null
  }
}
```

**Response error 422 (contoh)**
```json
{
  "message": "Pengajuan ijin untuk tanggal tersebut sudah ada."
}
```

### 3) Detail Pengajuan

`GET /leave-requests/{id}`

**Catatan akses detail**
- HRD dapat melihat semua detail.
- Karyawan hanya bisa melihat detail milik sendiri.

**Response 200**
```json
{
  "data": {
    "id": 10,
    "employee_id": 4,
    "leave_date": "2026-07-20",
    "reason": "Izin kontrol ke dokter",
    "status": "pending",
    "approved_by": null,
    "approved_at": null,
    "rejection_note": null
  }
}
```

### 4) Proses Pengajuan (Approve / Reject)

`PUT/PATCH /leave-requests/{id}`

Endpoint ini dipakai HRD untuk memproses pengajuan.

**Body approve**
```json
{
  "status": "approved"
}
```

**Body reject**
```json
{
  "status": "rejected",
  "rejection_note": "Keterangan belum lengkap, silakan ajukan ulang."
}
```

**Validasi**
- `status`: required, `approved` atau `rejected`.
- `rejection_note`: wajib diisi jika `status = rejected`, min 5 karakter, max 500 karakter.

**Response 200 (approve)**
```json
{
  "message": "Pengajuan ijin disetujui dan dicatat ke absensi.",
  "data": {
    "id": 10,
    "status": "approved",
    "approved_by": 1,
    "approved_at": "2026-07-19T10:00:00.000000Z",
    "rejection_note": null
  }
}
```

**Response 200 (reject)**
```json
{
  "message": "Pengajuan ijin ditolak.",
  "data": {
    "id": 10,
    "status": "rejected",
    "approved_by": 1,
    "approved_at": "2026-07-19T10:00:00.000000Z",
    "rejection_note": "Keterangan belum lengkap, silakan ajukan ulang."
  }
}
```

**Response error 422 (contoh)**
```json
{
  "message": "Pengajuan ini sudah diproses sebelumnya."
}
```

### 5) Hapus Pengajuan

`DELETE /leave-requests/{id}`

**Aturan**
- HRD bisa menghapus pengajuan `pending` mana pun.
- Karyawan hanya bisa menghapus pengajuan `pending` milik sendiri.
- Jika status bukan `pending`, request akan ditolak.

**Response 200**
```json
{
  "message": "Deleted."
}
```

**Response error 422 (contoh)**
```json
{
  "message": "Hanya pengajuan dengan status pending yang dapat dihapus."
}
```
