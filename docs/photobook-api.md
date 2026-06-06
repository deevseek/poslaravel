# API PhotoBook v1 untuk Android/Flutter

Dokumen ini adalah acuan endpoint PhotoBook v1 yang aktif saat ini untuk aplikasi Android/Flutter.

## Base URL

Gunakan format berikut:

```text
https://<domain-tenant>/api/v1
```

Contoh production tenant:

```text
https://{tenant}.profesionalservis.my.id/api/v1
```

Untuk mendapatkan URL tenant dari aplikasi mobile, panggil resolver di domain utama:

```http
POST https://profesionalservis.my.id/api/resolve-tenant
Content-Type: application/json
Accept: application/json

{
  "tenant": "slug-tenant"
}
```

Gunakan nilai `api_url` dari response sebagai base URL final tenant.

## Format Response

Response sukses endpoint PhotoBook v1 memakai format:

```json
{
  "success": true,
  "message": "Pesan sukses",
  "data": {}
}
```

Response validasi mengikuti format Laravel `422 Unprocessable Entity`. Endpoint protected mengembalikan `401 Unauthorized` jika token kosong/tidak valid.

## Header Standar Flutter

Endpoint public:

```http
Accept: application/json
Content-Type: application/json
```

Endpoint protected customer PhotoBook:

```http
Authorization: Bearer <token_customer>
Accept: application/json
```

> Token customer dari login Google disimpan di database dalam bentuk hash. Aplikasi Flutter harus menyimpan token plaintext yang diterima saat login dan mengirimkannya sebagai Bearer token.

## Ringkasan Endpoint Aktif

### Public

| Method | Path lengkap | Fungsi |
| --- | --- | --- |
| `POST` | `/api/v1/photobook/auth/google` | Login/register customer dari data Google. |
| `GET` | `/api/v1/photobook/products` | List produk PhotoBook aktif, paginated. |
| `GET` | `/api/v1/photobook/products/{id}` | Detail produk aktif. |
| `GET` | `/api/v1/photobook/products/{product_id}/designs` | List desain aktif yang terhubung ke produk. |
| `GET` | `/api/v1/photobook/designs` | List semua desain customer-ready, paginated. |
| `GET` | `/api/v1/photobook/designs/{id}` | Detail desain beserta schema editor. |
| `GET` | `/api/v1/photobook/designs/{id}/download-idml` | Ambil URL file IDML desain. |
| `POST` | `/api/v1/photobook/calculate-price` | Hitung harga cetak sebelum order. |
| `POST` | `/api/v1/photobook/shipping/rates` | Estimasi ongkir. |
| `POST` | `/api/v1/photobook/webhook/jnt` | Webhook J&T/JNT untuk backend, bukan dipanggil aplikasi mobile. |

### Protected Customer

| Method | Path lengkap | Fungsi |
| --- | --- | --- |
| `GET` | `/api/v1/photobook/auth/me` | Data customer login. |
| `POST` | `/api/v1/photobook/auth/logout` | Logout dan invalidate token. |
| `POST` | `/api/v1/photobook/orders` | Buat order PhotoBook. |
| `GET` | `/api/v1/photobook/orders` | List order milik customer login, paginated. |
| `GET` | `/api/v1/photobook/orders/{order_number}` | Detail order milik customer login. |
| `POST` | `/api/v1/photobook/orders/upload-photo` | Upload foto mentah/customer untuk order. |
| `POST` | `/api/v1/photobook/orders/{order_number}/save-project` | Simpan JSON project/editor Flutter. |
| `POST` | `/api/v1/photobook/orders/{order_number}/upload-final-pdf` | Upload PDF final siap cetak. |
| `GET` | `/api/v1/photobook/orders/{order_number}/print-file` | Ambil metadata file cetak final. |
| `GET` | `/api/v1/photobook/orders/{order_number}/tracking` | Ambil status tracking order. |
| `POST` | `/api/v1/photobook/payment/create` | Buat payment Midtrans Snap. |

## Detail Endpoint

### 1. Login Google

```http
POST /api/v1/photobook/auth/google
```

Body JSON:

```json
{
  "email": "customer@example.com",
  "name": "Nama Customer",
  "google_id": "google-user-id",
  "avatar": "https://example.com/avatar.png",
  "phone": "08123456789",
  "address": "Alamat customer"
}
```

Field wajib: `email`, `name`, `google_id`.

Response penting:

```json
{
  "success": true,
  "message": "Login Google berhasil",
  "data": {
    "token": "plain-token-untuk-bearer",
    "customer": {
      "id": 1,
      "name": "Nama Customer",
      "email": "customer@example.com",
      "avatar": "https://example.com/avatar.png",
      "phone": "08123456789",
      "address": "Alamat customer"
    }
  }
}
```

### 2. Customer Login

```http
GET /api/v1/photobook/auth/me
Authorization: Bearer <token_customer>
```

```http
POST /api/v1/photobook/auth/logout
Authorization: Bearer <token_customer>
```

### 3. Produk

```http
GET /api/v1/photobook/products
GET /api/v1/photobook/products/{id}
```

Field produk utama:

```json
{
  "id": 1,
  "name": "PhotoBook A4",
  "category": "premium",
  "size": "A4",
  "base_price": 100000,
  "default_pages": 20,
  "additional_page_price": 5000,
  "cover_type": "hardcover",
  "paper_type": "art paper",
  "production_estimate_days": 3,
  "image_url": "https://...",
  "active_designs_count": 4
}
```

### 4. Desain

```http
GET /api/v1/photobook/products/{product_id}/designs
GET /api/v1/photobook/designs
GET /api/v1/photobook/designs/{id}
GET /api/v1/photobook/designs/{id}/download-idml
```

Endpoint desain mengembalikan schema editor yang sudah dinormalisasi untuk Flutter. Field penting:

- `thumbnail_url`
- `idml_available`
- `idml_file_url`
- `download_idml_endpoint`
- `design_price`
- `total_pages`, `schema_pages_count`, `preview_pages_count`
- `design_schema.pages[]`
- `page_previews`
- `preview_status`, `schema_status`, `package_status`
- `warning`
- `has_background`

Filter desain untuk customer saat ini:

- desain berstatus `approved`;
- desain aktif;
- desain memiliki `design_schema`;
- package desain sudah `extracted`;
- schema berasal dari `idml_package`;
- `schema_status` adalah `ready`;
- untuk endpoint product designs, hasil akhir hanya desain dengan `preview_status=ready` atau `has_background=true`.

### 5. Calculate Price

```http
POST /api/v1/photobook/calculate-price
Content-Type: application/json
```

Body JSON:

```json
{
  "product_id": 1,
  "contributor_design_id": 10,
  "page_count": 24,
  "print_quantity": 2
}
```

`contributor_design_id` boleh `null`. Jika diisi, desain harus tersedia untuk customer dan terhubung ke produk.

Response data:

```json
{
  "base_price": 100000,
  "default_pages": 20,
  "additional_pages": 4,
  "additional_page_price": 5000,
  "additional_page_total": 40000,
  "design_price": 25000,
  "subtotal_print": 265000,
  "total_before_shipping": 265000
}
```

### 6. Buat Order

```http
POST /api/v1/photobook/orders
Authorization: Bearer <token_customer>
Content-Type: application/json
```

Body JSON:

```json
{
  "product_id": 1,
  "contributor_design_id": 10,
  "page_count": 24,
  "print_quantity": 2,
  "shipping_address": "Alamat pengiriman"
}
```

Field wajib: `product_id`, `page_count`, `print_quantity`. `contributor_design_id` dan `shipping_address` opsional.

Response membuat order dengan status awal:

- `payment_status`: `pending`
- `production_status`: `draft`
- `shipping_status`: `pending`
- `order_status`: `pending`

Simpan `order_number` dari response untuk semua proses berikutnya.

### 7. List dan Detail Order

```http
GET /api/v1/photobook/orders
Authorization: Bearer <token_customer>

GET /api/v1/photobook/orders/{order_number}
Authorization: Bearer <token_customer>
```

Endpoint ini hanya mengembalikan order milik customer login.

### 8. Upload Foto Order

```http
POST /api/v1/photobook/orders/upload-photo
Authorization: Bearer <token_customer>
Content-Type: multipart/form-data
```

Form-data:

| Field | Tipe | Wajib | Keterangan |
| --- | --- | --- | --- |
| `order_number` | string | Ya | Nomor order milik customer login. |
| `photo` | file image | Ya | `jpg`, `jpeg`, `png`, atau `webp`; maksimal 50 MB. |

Response data:

```json
{
  "id": 1,
  "order_number": "PB-20260606-0001",
  "original_file": "photobook/orders/PB-20260606-0001/photos/photo.jpg",
  "original_file_url": "https://.../storage/photobook/orders/PB-20260606-0001/photos/photo.jpg",
  "file_name": "photo.jpg",
  "file_size": 123456,
  "mime_type": "image/jpeg"
}
```

### 9. Save Project JSON

```http
POST /api/v1/photobook/orders/{order_number}/save-project
Authorization: Bearer <token_customer>
Content-Type: application/json
```

Body JSON:

```json
{
  "project_json": {
    "pages": []
  },
  "contributor_design_id": 10,
  "page_count": 24,
  "frame_mapping": {},
  "photo_mapping": {}
}
```

Field wajib: `project_json`. Field lain opsional. `project_json` boleh berupa object JSON atau string JSON.

Response data:

```json
{
  "project_id": 1
}
```

### 10. Upload Final PDF

```http
POST /api/v1/photobook/orders/{order_number}/upload-final-pdf
Authorization: Bearer <token_customer>
Content-Type: multipart/form-data
```

Form-data:

| Field | Tipe | Wajib | Keterangan |
| --- | --- | --- | --- |
| `final_pdf` | file PDF | Ya | Maksimal 200 MB. |
| `project_json` | string/object | Tidak | Snapshot project saat export. |
| `page_count` | integer | Tidak | Jumlah halaman final PDF. |

Response data:

```json
{
  "final_pdf_status": "uploaded",
  "print_file_ready": true
}
```

### 11. Print File Metadata

```http
GET /api/v1/photobook/orders/{order_number}/print-file
Authorization: Bearer <token_customer>
```

Response data:

```json
{
  "final_pdf_url": "https://...",
  "final_pdf_status": "uploaded",
  "print_file_ready": true,
  "final_pdf_file_name": "final.pdf",
  "final_pdf_file_size": 1234567,
  "final_pdf_page_count": 24,
  "final_pdf_uploaded_at": "2026-06-06T00:00:00.000000Z"
}
```

### 12. Shipping Rates

```http
POST /api/v1/photobook/shipping/rates
Content-Type: application/json
```

Body JSON:

```json
{
  "destination": "Kota/Kecamatan tujuan",
  "weight": 1000
}
```

Response saat ini:

```json
[
  {
    "service": "JNT REG",
    "cost": 20000,
    "etd_days": "2-4"
  }
]
```

### 13. Payment Midtrans Snap

```http
POST /api/v1/photobook/payment/create
Authorization: Bearer <token_customer>
Content-Type: application/json
```

Body JSON:

```json
{
  "order_number": "PB-20260606-0001",
  "require_print_file_ready": true
}
```

Keterangan:

- `order_number` wajib.
- `require_print_file_ready` opsional, default `true`.
- Jika `true`, payment hanya dibuat setelah final PDF berhasil diupload dan `print_file_ready=true`.

Response data:

```json
{
  "order_number": "PB-20260606-0001",
  "midtrans_order_id": "PB-20260606-0001",
  "snap_token": "snap-token",
  "redirect_url": "https://app.sandbox.midtrans.com/snap/v2/vtweb/...",
  "is_production": false
}
```

Error umum:

| HTTP | Message |
| --- | --- |
| `404` | `Order PhotoBook tidak ditemukan` |
| `422` | `Order sudah dibayar` |
| `422` | `Total order tidak valid` |
| `422` | `File final PDF belum siap untuk pembayaran` |

### 14. Tracking

```http
GET /api/v1/photobook/orders/{order_number}/tracking
Authorization: Bearer <token_customer>
```

Response data:

```json
{
  "order_number": "PB-20260606-0001",
  "shipping_status": "pending",
  "timeline": []
}
```

## Flow Android/Flutter yang Direkomendasikan

1. Resolve tenant dari domain utama jika user memilih tenant.
2. Login Google ke `/photobook/auth/google` dan simpan token.
3. Ambil produk aktif.
4. Ambil desain per produk atau semua desain.
5. Tampilkan editor berdasarkan `design_schema` dan `page_previews`.
6. Hitung harga dengan `/photobook/calculate-price`.
7. Buat order dan simpan `order_number`.
8. Upload foto customer dengan `/photobook/orders/upload-photo` jika aplikasi perlu menyimpan asset foto ke server.
9. Simpan project JSON.
10. Export PDF final di Flutter, lalu upload final PDF.
11. Buat payment Midtrans Snap dan buka `redirect_url` dengan browser/Custom Tabs.
12. Setelah user kembali ke aplikasi, polling `GET /photobook/orders/{order_number}` sampai `payment_status` berubah.
13. Tampilkan tracking order dari endpoint tracking.

## Contoh Flutter Singkat

### HTTP Client Dasar

```dart
class ApiClient {
  ApiClient({required this.baseUrl, this.token});

  final String baseUrl; // contoh: https://tenant.profesionalservis.my.id/api/v1
  final String? token;

  Map<String, String> jsonHeaders() => {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        if (token != null) 'Authorization': 'Bearer $token',
      };

  Map<String, String> multipartHeaders() => {
        'Accept': 'application/json',
        if (token != null) 'Authorization': 'Bearer $token',
      };

  Uri uri(String path) => Uri.parse('$baseUrl$path');
}
```

### Create Payment dan Buka Midtrans

```dart
Future<String> createPaymentRedirectUrl({
  required ApiClient api,
  required String orderNumber,
}) async {
  final response = await http.post(
    api.uri('/photobook/payment/create'),
    headers: api.jsonHeaders(),
    body: jsonEncode({
      'order_number': orderNumber,
      'require_print_file_ready': true,
    }),
  );

  final body = jsonDecode(response.body) as Map<String, dynamic>;
  if (response.statusCode >= 200 && response.statusCode < 300 && body['success'] == true) {
    return (body['data'] as Map<String, dynamic>)['redirect_url'] as String;
  }

  throw Exception(body['message']?.toString() ?? 'Gagal membuat payment');
}
```

### Upload Final PDF

```dart
Future<void> uploadFinalPdf({
  required ApiClient api,
  required String orderNumber,
  required String pdfPath,
  int? pageCount,
}) async {
  final request = http.MultipartRequest(
    'POST',
    api.uri('/photobook/orders/$orderNumber/upload-final-pdf'),
  );

  request.headers.addAll(api.multipartHeaders());
  request.files.add(await http.MultipartFile.fromPath('final_pdf', pdfPath));
  if (pageCount != null) {
    request.fields['page_count'] = pageCount.toString();
  }

  final streamed = await request.send();
  final response = await http.Response.fromStream(streamed);
  final body = jsonDecode(response.body) as Map<String, dynamic>;

  if (response.statusCode < 200 || response.statusCode >= 300 || body['success'] != true) {
    throw Exception(body['message']?.toString() ?? 'Gagal upload final PDF');
  }
}
```

## Catatan Webhook

Aplikasi Flutter tidak memanggil webhook Midtrans/JNT secara langsung. Webhook yang aktif di backend:

- `POST /api/midtrans/webhook`
- `POST /api/midtrans/webhook/tenant-subscription` (alias lama)
- `POST /api/v1/photobook/webhook/midtrans/photobook` (alias kompatibilitas)
- `POST /api/v1/webhook/midtrans/photobook` (alias kompatibilitas)
- `POST /api/v1/photobook/webhook/jnt`

Untuk detail pembayaran Midtrans di Android, lihat `docs/photobook-midtrans-android.md`.
