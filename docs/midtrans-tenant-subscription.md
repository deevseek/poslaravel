# Setup Midtrans untuk Pembayaran Langganan Tenant

Dokumen ini menjelaskan konfigurasi Midtrans agar pendaftaran tenant bisa aktif otomatis setelah pembayaran sukses.

## 1) Konfigurasi di Dashboard Midtrans

1. Login ke Midtrans Dashboard (Sandbox untuk testing, Production untuk live).
2. Buka **Settings → Access Keys**.
3. Ambil:
   - Merchant ID
   - Client Key
   - Server Key
4. Buka **Settings → Configuration → Payment Notification URL**.
5. Isi URL webhook:

```text
https://domain-anda.com/api/midtrans/webhook/tenant-subscription
```

6. Masih di halaman konfigurasi Midtrans, isi **Finish Redirect URL** dengan URL halaman selesai bayar:

```text
https://domain-anda.com/tenant-registrations/payment-finish
```

> Jika aplikasi masih localhost, gunakan tunnel publik (misalnya ngrok/cloudflared) agar Midtrans bisa mengirim webhook.

## 2) Konfigurasi di Aplikasi

Masuk ke menu **Pengaturan Tenant** dan isi bagian **Integrasi Midtrans**:

- Aktifkan Midtrans
- Pilih mode Production/Sandbox
- Merchant ID
- Client Key
- Server Key

Alternatif via environment (`.env`):

```dotenv
MIDTRANS_ENABLED=true
MIDTRANS_IS_PRODUCTION=false
MIDTRANS_MERCHANT_ID=...
MIDTRANS_SERVER_KEY=...
MIDTRANS_CLIENT_KEY=...
MIDTRANS_FINISH_REDIRECT_URL=https://domain-anda.com/tenant-registrations/payment-finish
```

## 3) Aktifkan Scheduler Laravel

Sistem menyediakan fallback polling ke API Midtrans setiap 5 menit lewat command berikut:

```bash
php artisan tenant-registrations:sync-midtrans
```

Pastikan cron/scheduler aktif:

```bash
* * * * * php /path/to/project/artisan schedule:run >> /dev/null 2>&1
```

## 4) Alur Aktivasi Otomatis

1. User daftar tenant.
2. Sistem membuat transaksi Midtrans Snap.
3. User bayar lewat Midtrans.
4. Sistem menerima webhook (atau sinkronisasi scheduler).
5. Jika status transaksi sudah paid (`settlement` atau `capture` accepted), tenant diprovision otomatis dan status registrasi menjadi approved.

Catatan endpoint Snap:
- Production: `https://app.midtrans.com/snap/v1/transactions`
- Sandbox: `https://app.sandbox.midtrans.com/snap/v1/transactions`

## 5) Checklist Troubleshooting

- Webhook URL salah/tidak bisa diakses publik.
- Kunci Midtrans tertukar antara sandbox vs production.
- Scheduler tidak jalan sehingga fallback sinkronisasi tidak berjalan.
- Status transaksi masih `pending`/`deny`/`expire`.
