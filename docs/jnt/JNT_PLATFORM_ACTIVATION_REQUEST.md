# Permintaan Aktivasi Integrasi Platform J&T Express - Profesional Servis

Kepada Yth.  
Tim J&T Express Indonesia

Dengan hormat,

Kami dari **Profesional Servis** ingin mengajukan permintaan aktivasi dan konfirmasi teknis untuk integrasi J&T Express dengan model platform/aggregator pada aplikasi SaaS multi-tenant kami.

## 1. Perkenalan Profesional Servis

**Profesional Servis** adalah aplikasi SaaS multi-tenant untuk toko servis, toko sparepart, servis HP, servis laptop, elektronik, dan bisnis sejenis.

| Item | Informasi |
|---|---|
| Nama produk | Profesional Servis |
| Domain produksi | `https://profesionalservis.my.id` |
| Model tenant | Subdomain per tenant |
| Contoh subdomain | `ipung.profesionalservis.my.id`, `tokoabc.profesionalservis.my.id` |
| Arsitektur tenancy | Database-per-tenant |
| Akun J&T yang diharapkan | `PROFESIONALSERVIS` |

Profesional Servis bukan marketplace publik. Tenant kami adalah pelanggan aplikasi yang menggunakan sistem untuk mengelola transaksi toko/servis dan membutuhkan pengiriman barang, unit servis, atau sparepart melalui J&T Express.

## 2. Model SaaS Multi-Tenant

Aplikasi kami menggunakan arsitektur database-per-tenant:

- Central database menyimpan tenant, subscription, billing SaaS, global settings, credential J&T platform, dan mapping area nasional J&T.
- Tenant database menyimpan transaksi, shipment, customer, produk, servis, dan setting pickup/origin tenant.
- Data tenant tidak dicampur dalam satu tabel besar.
- Karena database tenant terpisah, tabel tenant seperti `shipments`, `transactions`, `customers`, dan `settings` tidak memakai `tenant_id`.

Tabel yang terlibat:

| Scope | Tabel |
|---|---|
| Central | `central.tenants` |
| Central | `central.settings` |
| Central | `central.jnt_area_mappings` |
| Tenant | `tenant.settings` |
| Tenant | `tenant.transactions` |
| Tenant | `tenant.shipments` |
| Tenant | `tenant.customers` |

## 3. Model Integrasi yang Diminta

Kami mengajukan model integrasi **platform/aggregator** dengan pola berikut:

- Satu credential J&T pusat milik akun **PROFESIONALSERVIS** dipakai oleh semua tenant.
- Credential J&T tidak ditampilkan kepada tenant.
- Tenant hanya mengisi alamat pickup/origin toko.
- Semua request API ke J&T memakai credential pusat.
- Payload shipper/origin mengikuti tenant aktif.
- Setiap tenant dapat memiliki alamat pickup, `origin_code`, dan `sendSiteCode` berbeda.

Diagram sederhana:

```text
Tenant -> Profesional Servis -> J&T API -> AWB/Tracking
```

Detail alur:

1. Tenant setting pickup.
2. Customer checkout / transaksi.
3. Tariff check.
4. Create order / generate AWB.
5. Print AWB.
6. Track AWB.
7. Cancel order jika diperlukan.

## 4. Permintaan Aktivasi Sandbox

Mohon aktivasi sandbox untuk API berikut pada akun **PROFESIONALSERVIS**:

| API | Kebutuhan |
|---|---|
| Tariff Check | Cek ongkir berdasarkan origin tenant dan destination customer |
| Order | Create order dan generate AWB |
| Track | Tracking AWB |
| Cancel | Cancel order jika diperlukan |

Mohon pastikan credential yang digunakan sudah aktif untuk seluruh endpoint sandbox tersebut. Credential rahasia akan kami simpan aman dan tidak akan ditulis lengkap dalam dokumentasi; contoh masked value: `A2F***`, `G4B***`, `AKe***`.

## 5. Permintaan Multi-Tenant dan Multi-Origin

Kami memohon konfirmasi dan aktivasi agar satu akun **PROFESIONALSERVIS** dapat digunakan untuk:

- Banyak tenant/toko dalam aplikasi Profesional Servis.
- Banyak alamat pickup nasional.
- Banyak `origin_code` sesuai lokasi tenant.
- Banyak `sendSiteCode` untuk tariff check.
- Pengiriman dari toko tenant yang berbeda-beda menggunakan credential pusat yang sama.

Contoh:

| Tenant | Subdomain | Pickup/origin |
|---|---|---|
| Tenant A | `ipung.profesionalservis.my.id` | Alamat toko Tenant A |
| Tenant B | `tokoabc.profesionalservis.my.id` | Alamat toko Tenant B |

Semua request tetap memakai credential **PROFESIONALSERVIS**, tetapi payload `shipper_addr`, `origin_code`, dan informasi pickup mengikuti tenant aktif.

## 6. Permintaan Mapping Area Nasional

Kami membutuhkan mapping area nasional J&T dalam format CSV/XLSX untuk kebutuhan Tariff Check dan Order API.

Minimal kolom yang dibutuhkan:

```text
province
city
district
postal_code
origin_code
destination_code
receiver_area
send_site_code
dest_area_code
service_available
cod_available
pickup_available
```

Mapping ini akan disimpan pada `central.jnt_area_mappings` dan digunakan untuk:

- Menentukan `sendSiteCode` dan `destAreaCode` pada Tariff Check API.
- Menentukan `origin_code`, `destination_code`, dan `receiver_area` pada Order API.
- Menentukan setting origin/pickup untuk setiap tenant.

## 7. Permintaan Konfirmasi Billing dan Rekonsiliasi

Mohon konfirmasi skema billing untuk model platform ini:

- Apakah semua shipment dari seluruh tenant akan dibilling ke akun **PROFESIONALSERVIS**?
- Apakah J&T menyediakan laporan/reconciliation per shipment/AWB?
- Apakah ada field referensi yang sebaiknya kami isi untuk membedakan tenant, misalnya `orderid` atau remark internal?
- Apakah ada dashboard atau file settlement yang bisa digunakan untuk rekonsiliasi shipment semua tenant?

## 8. Permintaan Konfirmasi Pickup Multi-Lokasi

Mohon konfirmasi apakah pickup request dari banyak toko/tenant dapat diproses oleh J&T dengan satu akun platform.

Kebutuhan kami:

- Pickup dari alamat tenant berbeda.
- Origin pickup berbeda-beda secara nasional.
- Pickup time dapat mengikuti setting tenant.
- AWB tetap diterbitkan atas request aplikasi Profesional Servis.

## 9. Permintaan Konfirmasi Whitelist IP/Domain

Mohon informasikan apakah dibutuhkan whitelist untuk:

| Item | Nilai |
|---|---|
| Domain produksi | `https://profesionalservis.my.id` |
| Subdomain tenant | `{tenant}.profesionalservis.my.id` |
| IP server | Akan kami berikan sesuai arahan J&T jika diperlukan |

Jika whitelist IP diperlukan, mohon informasikan format data yang harus kami kirimkan dan apakah sandbox/production menggunakan whitelist berbeda.

## 10. Ringkasan Hasil Testing Sandbox

Kami telah melakukan pengujian sandbox dengan hasil berikut. Semua credential rahasia dimasking.

| API | Endpoint | Hasil |
|---|---|---|
| Tariff Check | `https://demo-general.inuat-jntexpress.id/jandt_track/inquiry.action` | `{"is_success":"false","message":"invalid Authorization"}` |
| Order | `https://demo-ecommerce.inuat-jntexpress.id/jts-idn-ecommerce-api/api/order/create` | `Username atau Api Key salah` |
| Track | `https://demo-general.inuat-jntexpress.id/jandt_track/track/trackAction!tracking.action` | `Authorization failed` |
| Cancel | `https://demo-ecommerce.inuat-jntexpress.id/jts-idn-ecommerce-api/api/order/cancel` | `Username atau Api Key salah` |

Analisis kami:

- Request sudah mencapai server J&T karena response HTTP 200 diterima.
- Format request mengikuti dokumentasi J&T.
- Error mengarah ke authorization/credential issue.
- Mohon tim J&T mengecek apakah akun **PROFESIONALSERVIS** sudah authorized/aktif untuk sandbox API.

## 11. Pertanyaan untuk Tim J&T

1. Apakah akun **PROFESIONALSERVIS** sudah aktif untuk sandbox API?
2. Apakah credential yang muncul di dashboard perlu diaktifkan manual oleh J&T?
3. Apakah satu credential boleh dipakai untuk banyak tenant/toko?
4. Apakah `shipper_addr`/`origin_code` boleh berbeda per order?
5. Apakah J&T mendukung platform SaaS dengan multi-origin pickup?
6. Apakah perlu whitelist IP server kami?
7. Apakah perlu agreement khusus aggregator/platform?
8. Bagaimana format mapping area nasional yang bisa J&T berikan?
9. Bagaimana skema billing dan rekonsiliasi untuk shipment semua tenant?
10. Apa syarat go-live production?

## 12. Arahan Next Step Menuju Production

Mohon arahan dari tim J&T terkait tahapan berikut:

1. Validasi model platform/aggregator untuk Profesional Servis.
2. Aktivasi credential sandbox untuk Tariff Check, Order, Track, dan Cancel.
3. Pemberian mapping area nasional.
4. Konfirmasi whitelist IP/domain jika diperlukan.
5. Pengujian end-to-end sandbox sampai AWB berhasil dibuat.
6. Konfirmasi skema billing dan rekonsiliasi.
7. Pengajuan aktivasi production.
8. Go-live production setelah UAT disetujui.

Demikian permintaan teknis ini kami sampaikan. Besar harapan kami tim J&T dapat membantu proses aktivasi dan konfirmasi agar integrasi Profesional Servis dengan J&T Express dapat berjalan sesuai model platform/aggregator yang dibutuhkan.

Hormat kami,  
**Tim Profesional Servis**
