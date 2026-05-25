# Troubleshooting `413 Request Entity Too Large` (Nginx / aaPanel)

Error `413 Request Entity Too Large` means **Nginx menolak upload sebelum request masuk ke Laravel/PHP**.

Berdasarkan konfigurasi yang Anda kirim, saat ini ada:

```nginx
http {
    ...
    client_max_body_size 50m;
    ...
}
```

Nilai `50m` ini akan membuat upload di atas 50 MB otomatis gagal dengan 413.

## 1) Perbaikan cepat (aaPanel)

### Opsi A — Ubah global Nginx (berlaku ke semua site)

Edit file utama Nginx (`/www/server/nginx/conf/nginx.conf`) pada blok `http {}`:

```nginx
client_max_body_size 256m;
```

### Opsi B — Ubah khusus domain (lebih aman/rekomendasi)

Edit file vhost domain, biasanya di:

```bash
/www/server/panel/vhost/nginx/<domain>.conf
```

Lalu di dalam blok `server { ... }` domain Anda, tambahkan:

```nginx
client_max_body_size 256m;
```

> Jika ada nilai `client_max_body_size` di level `server`, nilai ini akan override nilai global `http`.

## 2) Samakan limit PHP

Di PHP (php.ini / menu PHP aaPanel), pastikan minimal:

- `upload_max_filesize = 256M`
- `post_max_size = 256M`
- `memory_limit = 512M`
- `max_execution_time = 300`
- `max_input_time = 300`

## 3) Reload service

Setelah ubah config:

```bash
nginx -t
```

Jika output `syntax is ok`:

```bash
bt reload
# atau
systemctl reload nginx
```

Lalu restart PHP-FPM versi yang dipakai situs.

## 4) Verifikasi nilai aktif

Cek nilai aktif dari semua config yang diload:

```bash
nginx -T | grep -ni client_max_body_size
```

Pastikan domain Anda membaca nilai `256m` (bukan `50m`).

## 5) Snippet siap pakai

Anda juga bisa include snippet berikut pada vhost:

```nginx
include /path/to/poslaravel/deploy/nginx/upload_limits.conf;
```

File snippet ini sudah disediakan di repository.
