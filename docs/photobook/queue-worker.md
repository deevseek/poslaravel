# Deployment Queue Worker PhotoBook

## Konfigurasi ENV (production)

```env
PHOTOBOOK_BUILD_SYNC=false
QUEUE_CONNECTION=database
```

## Queue Table

Cek migration `jobs`/`failed_jobs` sudah tersedia. Jika belum ada, jalankan:

```bash
php artisan queue:table
php artisan migrate
```

Jika migration queue sudah ada di project, cukup jalankan `php artisan migrate` tanpa membuat migration baru.

## Systemd Worker

File:

```text
/etc/systemd/system/photobook-queue.service
```

Isi:

```ini
[Unit]
Description=Laravel PhotoBook Queue Worker
After=network.target

[Service]
User=www
Group=www
Restart=always
WorkingDirectory=/www/wwwroot/poskomputer
ExecStart=/usr/bin/php artisan queue:work database --queue=default --sleep=3 --tries=3 --timeout=300
StandardOutput=append:/www/wwwroot/poskomputer/storage/logs/photobook-queue.log
StandardError=append:/www/wwwroot/poskomputer/storage/logs/photobook-queue-error.log

[Install]
WantedBy=multi-user.target
```

Jika path PHP berbeda, gunakan hasil:

```bash
which php
```

Aktifkan service:

```bash
systemctl daemon-reload
systemctl enable photobook-queue
systemctl start photobook-queue
systemctl status photobook-queue
```

Pantau log:

```bash
journalctl -u photobook-queue -f
```
