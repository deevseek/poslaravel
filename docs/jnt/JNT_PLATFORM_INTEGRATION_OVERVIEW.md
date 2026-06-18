# J&T Express Platform Integration Overview - Profesional Servis

## 1. Ringkasan Profesional Servis

**Profesional Servis** adalah aplikasi SaaS multi-tenant untuk operasional toko servis, toko sparepart, servis HP, servis laptop, elektronik, dan bisnis sejenis.

| Item | Informasi |
|---|---|
| Nama produk | Profesional Servis |
| Domain produksi | `https://profesionalservis.my.id` |
| Model akses tenant | Subdomain per tenant |
| Format subdomain | `{tenant}.profesionalservis.my.id` |
| Contoh tenant | `ipung.profesionalservis.my.id`, `tokoabc.profesionalservis.my.id` |
| Model tenancy | Database-per-tenant |
| Model integrasi J&T yang diminta | Platform / aggregator |

Profesional Servis **bukan marketplace publik**. Tenant adalah pelanggan aplikasi Profesional Servis yang menggunakan sistem untuk mengelola transaksi toko/servis dan membutuhkan pengiriman barang, unit servis, atau sparepart melalui J&T Express.

## 2. Tujuan Integrasi J&T

Integrasi J&T Express ditujukan agar setiap tenant Profesional Servis dapat melakukan proses berikut dari dalam aplikasi:

1. Cek ongkir J&T.
2. Membuat order pengiriman / generate AWB.
3. Cetak label AWB.
4. Cancel order jika diperlukan.
5. Tracking AWB.

Integrasi diharapkan menggunakan satu credential J&T pusat milik akun **PROFESIONALSERVIS**, sementara data pengirim/pickup/origin tetap mengikuti alamat toko tenant masing-masing.

## 3. Model Bisnis SaaS Multi-Tenant

Profesional Servis menyediakan aplikasi operasional untuk banyak toko/tenant. Setiap tenant mempunyai data operasional sendiri, misalnya transaksi, pelanggan, shipment, produk, servis, dan setting pickup.

Karakteristik utama:

- Tenant menggunakan subdomain masing-masing.
- Tenant tidak melihat data tenant lain.
- Data operasional tenant dipisah dalam database tenant masing-masing.
- Credential J&T platform dikelola secara pusat oleh Profesional Servis.
- Tenant hanya mengisi data pickup/origin toko, bukan API key J&T.

## 4. Model Integrasi yang Diminta: Platform / Aggregator

Model yang diminta adalah model platform/aggregator dengan pola berikut:

- Satu akun/credential J&T pusat: **PROFESIONALSERVIS**.
- Credential pusat dipakai semua tenant untuk request ke J&T.
- Request keluar ke J&T tetap membawa data shipper/origin dari tenant aktif.
- Setiap tenant dapat memiliki alamat pickup berbeda.
- Setiap tenant dapat memiliki `origin_code` dan `send_site_code` berbeda.
- Billing dan rekonsiliasi shipment perlu dikonfirmasi apakah seluruhnya masuk ke akun **PROFESIONALSERVIS**.

Credential sensitif tidak ditampilkan ke tenant dan tidak disimpan pada database tenant. Contoh credential harus selalu dimasking, misalnya `A2F***`, `G4B***`, atau `AKe***`.

## 5. Arsitektur Database-per-Tenant

Profesional Servis menggunakan arsitektur **database-per-tenant**, bukan single database dengan satu tabel besar berisi seluruh data tenant.

### Central Database

Central database menyimpan data platform dan data global:

| Tabel | Fungsi |
|---|---|
| `central.tenants` | Master tenant/subdomain dan status tenant |
| `central.subscriptions` | Langganan SaaS tenant |
| `central.plans` | Paket SaaS |
| `central.settings` | Global settings, termasuk konfigurasi credential J&T platform |
| `central.jnt_area_mappings` | Mapping area nasional J&T untuk origin/destination/tariff |

### Tenant Database

Setiap tenant mempunyai database sendiri. Contoh:

#### Tenant A DB

- `tenant.transactions`
- `tenant.shipments`
- `tenant.customers`
- `tenant.products`
- `tenant.services`
- `tenant.settings` untuk pickup/origin J&T tenant

#### Tenant B DB

- `tenant.transactions`
- `tenant.shipments`
- `tenant.customers`
- `tenant.products`
- `tenant.services`
- `tenant.settings` untuk pickup/origin J&T tenant

Karena database tenant terpisah, tabel seperti `shipments`, `transactions`, `customers`, dan `settings` **tidak memakai `tenant_id`**.

## 6. Diagram Alur Integrasi

```text
+------------------+       +------------------------+       +-------------------+
| Tenant / Toko    | ----> | Profesional Servis     | ----> | J&T Express API   |
| Subdomain tenant |       | SaaS multi-tenant      |       | Tariff/Order/etc. |
+------------------+       +------------------------+       +-------------------+
         |                            |                              |
         | Pickup/origin tenant       | Credential PROFESIONALSERVIS |
         | Customer & transaksi       | Mapping area nasional        |
         v                            v                              v
+------------------+       +------------------------+       +-------------------+
| Tenant Database  |       | Central Database       |       | AWB / Tracking    |
| DB per tenant    |       | Credential & mapping   |       | Response          |
+------------------+       +------------------------+       +-------------------+
```

Ringkasnya:

```text
Tenant -> Profesional Servis -> J&T API -> AWB/Tracking
```

## 7. Alur Tenant Menggunakan J&T

1. **Tenant setting pickup**  
   Tenant mengisi alamat toko/pickup, nama pengirim, kontak, telepon, `origin_code`, dan `send_site_code` sesuai mapping J&T.

2. **Customer checkout / transaksi**  
   Tenant membuat transaksi dengan data customer dan alamat tujuan.

3. **Tariff check**  
   Aplikasi mengambil `sendSiteCode` dari setting tenant dan `destAreaCode` dari `central.jnt_area_mappings`, lalu mengirim request tariff ke J&T memakai credential pusat.

4. **Create order / AWB**  
   Aplikasi membuat order J&T memakai credential pusat, tetapi field `shipper_*` dan `origin_code` berasal dari setting pickup tenant aktif.

5. **Print AWB**  
   AWB yang berhasil dibuat disimpan pada `tenant.shipments` lalu dicetak oleh tenant.

6. **Track**  
   Tracking dilakukan menggunakan AWB dari `tenant.shipments` dan `eccompanyid` pusat **PROFESIONALSERVIS**.

7. **Cancel jika diperlukan**  
   Tenant dapat membatalkan order menggunakan `orderid` shipment tenant terkait.

## 8. Kenapa Credential Pusat Diperlukan

Credential pusat diperlukan karena Profesional Servis ingin mengelola integrasi sebagai platform SaaS, sehingga:

- Tenant tidak perlu memiliki credential J&T masing-masing.
- Aktivasi, whitelist, dan pengelolaan API dapat dilakukan terpusat.
- Credential J&T global tidak ditampilkan ke tenant.
- Keamanan API key lebih terkontrol.
- Billing dan rekonsiliasi dapat dikelola secara terpusat jika disetujui J&T.

## 9. Kenapa Pickup/Origin Harus Per Tenant

Walaupun credential J&T terpusat, setiap tenant adalah toko berbeda dengan alamat fisik berbeda. Karena itu, payload pengiriman harus mendukung:

- `shipper_name` sesuai tenant.
- `shipper_contact` sesuai tenant.
- `shipper_phone` sesuai tenant.
- `shipper_addr` sesuai alamat pickup tenant.
- `origin_code` sesuai area pickup tenant.
- `sendSiteCode` sesuai site pickup tenant untuk tariff check.

Tanpa dukungan multi-origin, pickup nasional untuk tenant di kota berbeda tidak dapat berjalan benar.

## 10. Data Privacy dan Isolasi Tenant

- Tenant A tidak dapat melihat shipment Tenant B karena database tenant terpisah.
- Data customer, transaksi, dan shipment tidak dicampur dalam satu tabel besar.
- Credential J&T global hanya berada di central database dan tidak ditampilkan ke tenant.
- Tenant hanya mengelola pickup/origin dan data shipment operasionalnya sendiri.

## 11. Fallback Manual Jika API Belum Authorized

Jika API J&T belum authorized atau belum aktif, aplikasi dapat menggunakan ongkir manual sementara untuk operasional tenant. Namun:

- Generate AWB otomatis menunggu aktivasi J&T.
- Tracking otomatis menunggu aktivasi J&T.
- Cancel otomatis menunggu aktivasi J&T.
- Ongkir manual tidak menggantikan kebutuhan mapping dan credential resmi J&T.

## 12. Batasan dan Asumsi

- Semua key/password/api key di dokumentasi harus dimasking dan tidak boleh ditulis lengkap.
- Contoh credential hanya berupa nama akun `PROFESIONALSERVIS` dan key masked seperti `A2F***`, `G4B***`, `AKe***`.
- Tidak ada penambahan `tenant_id` pada tabel tenant karena arsitektur memakai database-per-tenant.
- Mapping area nasional perlu dikonfirmasi dan disediakan oleh J&T.
- Endpoint production final harus dikonfirmasi oleh J&T.
- Whitelist IP/domain, aktivasi sandbox, dan aktivasi production bergantung pada ketentuan J&T.

## 13. Hal yang Perlu Dikonfirmasi oleh J&T

1. Apakah satu credential **PROFESIONALSERVIS** boleh dipakai banyak tenant/toko?
2. Apakah satu akun boleh membuat AWB dari banyak alamat pickup?
3. Apakah satu akun boleh memakai banyak `origin_code`?
4. Apakah billing semua shipment masuk ke akun **PROFESIONALSERVIS**?
5. Apakah diperlukan whitelist IP/domain?
6. Apakah diperlukan aktivasi sandbox/production khusus platform?
7. Apakah J&T bisa menyediakan mapping area nasional?
8. Apakah pickup request dari banyak toko bisa diproses oleh J&T?
