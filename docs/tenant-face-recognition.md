# Multi-Tenant Face Recognition Architecture

## FastAPI per Tenant (Template Layout)
```
fastapi/tenant-template/
├── app/
│   ├── config.py
│   └── main.py
├── requirements.txt
└── storage/
```
Each tenant gets its own copy of the template directory (for example `storage/face-recognition/tenants/tenant-<id>`), with its own `.env` that sets `TENANT_ID`, `API_KEY`, and `PORT`.

## Tenant-aware FastAPI
- `TENANT_ID` and `API_KEY` are required in `.env`.
- Dataset and embeddings are stored under `storage/{TENANT_ID}/dataset` and `storage/{TENANT_ID}/embeddings` inside the tenant project directory.

Endpoints:
- `POST /register-face`
- `POST /identify-face`
- `GET /health`

## Systemd Template
A reusable systemd template is stored in `deploy/systemd/face-tenant-template.service` and rendered into `/etc/systemd/system/face-tenant-{TENANT_ID}.service` with placeholders replaced.

## Laravel Tenant Lifecycle Flow
1. **Tenant dibuat** (di `TenantProvisioningService`/tenant module):
   - `TenantFaceRecognitionManager::createForTenant` dipanggil.
   - Menentukan port unik (mulai dari `config('face_recognition_tenant.base_port')`).
   - Membuat direktori FastAPI tenant.
   - Menyalin template FastAPI.
   - Membuat `.env` tenant.
   - Menulis file systemd `face-tenant-{TENANT_ID}.service`.
2. **Kontrol layanan** via `TenantFaceRecognitionManager`:
   - `start` -> `systemctl start face-tenant-{TENANT_ID}.service`
   - `stop` -> `systemctl stop ...`
   - `restart` -> `systemctl restart ...`
   - `delete` -> hapus service + folder + record DB.

## Routing Akses
- Internal: `http://127.0.0.1:{PORT}`
- Opsional: `https://face-{tenant}.domain.com` (reverse proxy/Cloudflare).

## Keamanan
- API key per tenant disimpan pada tabel `tenant_face_services`.
- FastAPI memvalidasi `X-API-KEY`.
