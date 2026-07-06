# Jarvis Account Presence Monitor

Fitur ini menyediakan monitoring login, logout, akun aktif, dan domain tenant melalui API pusat yang dibaca oleh dashboard Jarvis.

## Data yang dipantau

- Login dan logout dari tabel pusat `tenant_auth_logs`.
- Sesi web aktif dari tabel pusat `tenant_user_sessions`.
- Domain/subdomain tenant.
- Sumber akses `web` atau `api`.
- Waktu login dan waktu terakhir terlihat.
- Status `online`, `idle`, `disconnected`, atau `logged_out`.

## Konfigurasi production

Tambahkan ke `.env` server Laravel:

```dotenv
JARVIS_API_TOKEN=GANTI_DENGAN_TOKEN_ACAK_MINIMAL_32_KARAKTER
JARVIS_ALLOWED_ORIGINS=https://deevseek.github.io,https://kontrolserver.profesionalservis.my.id
JARVIS_PRESENCE_HEARTBEAT_SECONDS=30
JARVIS_PRESENCE_ONLINE_SECONDS=75
JARVIS_PRESENCE_IDLE_SECONDS=180
JARVIS_PRESENCE_DEFAULT_LIMIT=50
```

Gunakan token berbeda dari token user POS, token ESP32, token MQTT, dan token Server Agent.

## Deployment

Dari direktori aplikasi:

```bash
git pull --ff-only
composer install --no-dev --optimize-autoloader
php artisan migrate --path=database/migrations/central --force
php artisan optimize:clear
php artisan optimize
```

Pastikan migration berikut berhasil:

```text
database/migrations/central/2026_07_06_000000_create_tenant_user_sessions_table.php
```

## Endpoint

Health check:

```bash
curl -H "X-Jarvis-Token: TOKEN_ANDA" \
  https://profesionalservis.my.id/api/jarvis/presence/health
```

Ringkasan semua tenant:

```bash
curl -H "X-Jarvis-Token: TOKEN_ANDA" \
  "https://profesionalservis.my.id/api/jarvis/presence/summary?limit=100"
```

Filter berdasarkan subdomain:

```bash
curl -H "X-Jarvis-Token: TOKEN_ANDA" \
  "https://profesionalservis.my.id/api/jarvis/presence/summary?tenant=tokojaya&limit=100"
```

## Cara kerja realtime

Dashboard Jarvis melakukan polling API setiap 5 detik. Login dan logout muncul dari log autentikasi pusat. Untuk pengguna web, middleware presence memperbarui `last_seen_at` pada request terautentikasi, termasuk request AJAX/polling yang dilakukan aplikasi.

Status ditentukan sebagai berikut:

- `online`: heartbeat/request terakhir masih dalam batas online.
- `idle`: tidak ada request baru setelah batas online, tetapi belum melewati batas idle.
- `disconnected`: melewati batas idle tanpa logout resmi.
- `logged_out`: logout resmi tercatat pada sesi.

Aplikasi mobile/API dapat memperbarui presence dengan:

```http
POST /api/jarvis/presence/heartbeat
Authorization: Bearer <API_TOKEN_USER>
Accept: application/json
```

## Keamanan

- Endpoint summary hanya menerima `X-Jarvis-Token` atau Bearer token Jarvis.
- CORS dibatasi menggunakan `JARVIS_ALLOWED_ORIGINS`.
- Endpoint tidak menyediakan shell command atau perubahan data tenant.
- Jangan menaruh `JARVIS_API_TOKEN` di repository.
- Pada GitHub Pages, pilih opsi penyimpanan token hanya untuk komputer pribadi yang terpercaya.

## Dashboard

Halaman monitor tersedia pada repo `deevseek/jarvis-dashboard`:

```text
presence.html
```

Isi `Summary URL` dengan:

```text
https://profesionalservis.my.id/api/jarvis/presence/summary
```

Kemudian masukkan token yang sama dengan `JARVIS_API_TOKEN` di server.
