# Dokumentasi Payment PhotoBook Midtrans untuk Android (Flutter)

Dokumen ini fokus ke integrasi pembayaran **PhotoBook + Midtrans Snap** dari aplikasi Android/Flutter.

## 1. Ringkasan Flow

1. User login dan mendapatkan token customer.
2. User membuat order PhotoBook.
3. User upload final PDF (agar `print_file_ready = true`).
4. Android hit endpoint `POST /api/v1/photobook/payment/create`.
5. Backend membuat transaksi Snap ke Midtrans dan mengembalikan `snap_token` + `redirect_url`.
6. Android membuka halaman pembayaran Midtrans (WebView/Custom Tabs/browser).
7. Midtrans mengirim webhook ke backend.
8. Android refresh detail order sampai status pembayaran berubah menjadi `paid`.

---

## 2. Endpoint yang Dipakai Android

### 2.1 Create Payment

**URL**
`POST /api/v1/photobook/payment/create`

**Header**
- `Authorization: Bearer <token_customer>`
- `Accept: application/json`

**Body JSON**

```json
{
  "order_number": "PB-20260518-0001",
  "require_print_file_ready": true
}
```

Keterangan:
- `order_number` (wajib): nomor order PhotoBook milik customer login.
- `require_print_file_ready` (opsional, default `true`):
  - `true`: payment hanya boleh dibuat kalau final PDF sudah siap cetak.
  - `false`: bypass pengecekan siap cetak (hanya untuk kebutuhan khusus).

### 2.2 Contoh Response Sukses

```json
{
  "success": true,
  "message": "Payment PhotoBook berhasil dibuat",
  "data": {
    "order_number": "PB-20260518-0001",
    "midtrans_order_id": "PB-20260518-0001",
    "snap_token": "d4f7...",
    "redirect_url": "https://app.sandbox.midtrans.com/snap/v2/vtweb/...",
    "is_production": false
  }
}
```

### 2.3 Contoh Response Gagal yang Umum

**Order tidak ditemukan (404)**
```json
{
  "success": false,
  "message": "Order PhotoBook tidak ditemukan"
}
```

**Order sudah dibayar (422)**
```json
{
  "success": false,
  "message": "Order sudah dibayar"
}
```

**Final PDF belum siap (422)**
```json
{
  "success": false,
  "message": "File final PDF belum siap untuk pembayaran"
}
```

---

## 3. Cara Menjalankan Pembayaran di Android

Karena backend mengembalikan `redirect_url`, pola paling aman di Android adalah:

1. Panggil endpoint create payment.
2. Ambil `redirect_url`.
3. Buka `redirect_url` via Custom Tabs / browser / WebView.
4. Setelah user selesai, kembali ke aplikasi.
5. Hit endpoint detail order untuk cek `payment_status` terbaru.

> Catatan: Midtrans status final ditentukan oleh webhook ke backend, bukan hanya dari halaman sukses yang terlihat di sisi user.

---

## 4. Contoh Implementasi Flutter (HTTP + URL Launcher)

```dart
import 'dart:convert';
import 'package:http/http.dart' as http;
import 'package:url_launcher/url_launcher.dart';

class PhotobookPaymentService {
  final String baseUrl;
  final String token;

  PhotobookPaymentService({required this.baseUrl, required this.token});

  Future<void> createAndOpenPayment(String orderNumber) async {
    final uri = Uri.parse('$baseUrl/api/v1/photobook/payment/create');

    final response = await http.post(
      uri,
      headers: {
        'Authorization': 'Bearer $token',
        'Accept': 'application/json',
        'Content-Type': 'application/json',
      },
      body: jsonEncode({
        'order_number': orderNumber,
        'require_print_file_ready': true,
      }),
    );

    final json = jsonDecode(response.body) as Map<String, dynamic>;

    if (response.statusCode >= 200 && response.statusCode < 300 && json['success'] == true) {
      final data = json['data'] as Map<String, dynamic>;
      final redirectUrl = data['redirect_url'] as String?;

      if (redirectUrl == null || redirectUrl.isEmpty) {
        throw Exception('redirect_url kosong dari backend');
      }

      final launchUri = Uri.parse(redirectUrl);
      final ok = await launchUrl(launchUri, mode: LaunchMode.externalApplication);
      if (!ok) {
        throw Exception('Gagal membuka halaman pembayaran Midtrans');
      }
      return;
    }

    throw Exception(json['message']?.toString() ?? 'Gagal membuat payment');
  }
}
```

---

## 5. Polling Status Setelah User Kembali ke Aplikasi

Setelah halaman payment ditutup / user kembali ke app:

1. Panggil endpoint detail order: `GET /api/v1/photobook/orders/{order_number}`.
2. Periksa `payment_status`.
3. Jika belum `paid`, lakukan retry polling (misalnya tiap 3–5 detik, maksimal 1–2 menit).

Rekomendasi state UI:
- `pending`: tampilkan “Menunggu konfirmasi pembayaran”.
- `paid`: lanjut ke proses produksi / tracking.
- `failed|cancel|expire` (jika dipetakan di backend): tampilkan tombol bayar ulang.

---

## 6. Checklist Integrasi Android

- [ ] Selalu kirim Bearer token customer pada endpoint protected.
- [ ] Pastikan final PDF sudah di-upload sebelum create payment (jika `require_print_file_ready=true`).
- [ ] Simpan `order_number` di state lokal agar mudah polling setelah balik dari Midtrans.
- [ ] Handle error 404/422 dan tampilkan pesan dari backend.
- [ ] Jangan menandai order paid di sisi app tanpa verifikasi dari backend.

---

## 7. Catatan Konfigurasi Backend (untuk QA/UAT)

- Sandbox Snap URL: `https://app.sandbox.midtrans.com/snap/v1/transactions`
- Production Snap URL: `https://app.midtrans.com/snap/v1/transactions`
- Webhook PhotoBook yang disiapkan backend:
  - `POST /api/v1/photobook/webhook/midtrans/photobook`
  - `POST /api/v1/webhook/midtrans/photobook`

Jika create payment sukses tapi status order tidak berubah ke `paid`, biasanya masalah ada di konfigurasi webhook Midtrans ke backend.
