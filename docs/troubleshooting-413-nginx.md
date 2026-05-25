# Troubleshooting `413 Request Entity Too Large` (Nginx)

Error `413 Request Entity Too Large` means **Nginx rejected the upload before Laravel processed it**.

## 1) Set Nginx upload limit

Open your Nginx virtual host config (`server { ... }`) and add:

```nginx
client_max_body_size 256M;
```

Or include the provided snippet:

```nginx
include /path/to/poslaravel/deploy/nginx/upload_limits.conf;
```

Then reload Nginx:

```bash
sudo nginx -t && sudo systemctl reload nginx
```

## 2) Match PHP limits

In PHP-FPM/php.ini (or panel PHP settings), make sure:

- `upload_max_filesize = 256M`
- `post_max_size = 256M`
- `memory_limit = 512M` (or higher than post size)
- `max_execution_time = 300`
- `max_input_time = 300`

Restart PHP-FPM after changes.

## 3) If using aaPanel / BT Panel

For each site/domain, update Nginx site config (not global app list only):

```nginx
server {
    ...
    client_max_body_size 256M;
    ...
}
```

Then click **Save** and **Reload Nginx** in panel.

## 4) Verify

Run:

```bash
nginx -T | grep client_max_body_size -n
```

If the value appears in your active vhost and PHP limits are aligned, 413 should be resolved.
