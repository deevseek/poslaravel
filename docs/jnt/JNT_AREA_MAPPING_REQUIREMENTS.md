# J&T Area Mapping Requirements - Profesional Servis

## 1. Tujuan Dokumen

Dokumen ini menjelaskan kebutuhan mapping area nasional J&T Express untuk integrasi Profesional Servis. Mapping area diperlukan agar aplikasi dapat melakukan cek ongkir, membuat order/AWB, menentukan origin pickup tenant, dan menentukan destination customer secara konsisten.

## 2. Kenapa Mapping Area Nasional Diperlukan

Profesional Servis adalah SaaS multi-tenant dengan tenant di berbagai daerah. Setiap tenant dapat memiliki alamat pickup berbeda, sedangkan customer tujuan juga dapat berada di wilayah berbeda.

Mapping nasional dipakai untuk dua kebutuhan utama:

1. **Tariff Check API**  
   Menentukan `sendSiteCode` dan `destAreaCode`.

2. **Order API**  
   Menentukan `origin_code`, `destination_code`, dan `receiver_area`.

Tanpa mapping nasional resmi dari J&T, aplikasi tidak dapat memastikan kode area yang dikirim ke API sudah valid untuk produksi.

## 3. Tabel Mapping di Aplikasi

Mapping area disimpan pada central database agar dapat dipakai oleh semua tenant.

Nama tabel:

```text
central.jnt_area_mappings
```

Kolom yang dibutuhkan:

| Kolom | Deskripsi |
|---|---|
| `province` | Nama provinsi |
| `city` | Nama kota/kabupaten |
| `district` | Nama kecamatan |
| `postal_code` | Kode pos area jika tersedia |
| `origin_code` | Kode origin untuk Order API, terutama untuk alamat pickup tenant |
| `destination_code` | Kode destination untuk Order API |
| `receiver_area` | Area penerima untuk Order API |
| `send_site_code` | Kode site pengirim untuk Tariff Check API |
| `dest_area_code` | Kode area tujuan untuk Tariff Check API |
| `is_active` | Status aktif mapping di aplikasi |

## 4. Penjelasan Field Kritis

| Field aplikasi | Field J&T | API yang memakai | Fungsi |
|---|---|---|---|
| `send_site_code` | `sendSiteCode` | Tariff Check API | Kode site asal pengiriman berdasarkan pickup tenant |
| `dest_area_code` | `destAreaCode` | Tariff Check API | Kode area tujuan customer untuk cek ongkir |
| `origin_code` | `origin_code` | Order API | Kode origin alamat pickup tenant saat create order/AWB |
| `destination_code` | `destination_code` | Order API | Kode destination alamat customer |
| `receiver_area` | `receiver_area` | Order API | Area penerima yang diminta Order API |

## 5. Kebutuhan File Mapping dari J&T

Kami membutuhkan file mapping nasional dari J&T dalam format **CSV** atau **XLSX**.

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

Kolom tambahan seperti kode branch, kode gateway, nama kecamatan alternatif, atau status coverage akan sangat membantu jika tersedia.

## 6. Penggunaan Mapping untuk Tenant Pickup

Setiap tenant perlu diset data pickup berdasarkan alamat toko masing-masing:

| Setting tenant | Sumber mapping | Digunakan untuk |
|---|---|---|
| `jnt_origin_code` | `central.jnt_area_mappings.origin_code` | `origin_code` pada Order API |
| `jnt_send_site_code` | `central.jnt_area_mappings.send_site_code` | `sendSiteCode` pada Tariff Check API |
| Alamat pickup tenant | Input tenant + validasi area J&T | `shipper_addr` pada Order API |

Tenant hanya mengisi pickup/origin. Tenant tidak mengisi API key J&T karena credential J&T dikelola secara pusat oleh Profesional Servis.

## 7. Penggunaan Mapping untuk Customer Tujuan

Alamat customer tujuan dipetakan ke kode J&T berikut:

| Field tujuan | Sumber mapping | Digunakan untuk |
|---|---|---|
| `destination_code` | Mapping area customer | Order API |
| `receiver_area` | Mapping area customer | Order API |
| `dest_area_code` | Mapping area customer | Tariff Check API |

## 8. Contoh Template CSV

Template CSV disediakan pada file:

```text
docs/jnt/jnt_area_mapping_template.csv
```

> **Catatan penting:** baris contoh pada template adalah dummy/example only dan **tidak boleh dipakai untuk production** sebelum dikonfirmasi oleh J&T.

## 9. Data Privacy dan Arsitektur

- Mapping nasional berada di central database agar dapat digunakan lintas tenant.
- Data transaksi dan shipment tetap berada di database tenant masing-masing.
- Tenant A tidak dapat melihat shipment Tenant B karena database terpisah.
- Tidak diperlukan `tenant_id` pada tabel tenant seperti `shipments`, `transactions`, atau `customers`.

## 10. Pertanyaan untuk J&T Terkait Mapping

1. Apakah J&T dapat menyediakan mapping area nasional dengan kolom yang diminta?
2. Apakah `sendSiteCode` dan `origin_code` memiliki relasi satu-ke-satu atau dapat berbeda?
3. Apakah `destAreaCode`, `destination_code`, dan `receiver_area` memiliki update berkala?
4. Bagaimana mekanisme update mapping jika ada perubahan coverage?
5. Apakah ada flag khusus untuk area COD dan pickup?
6. Apakah ada validasi production yang berbeda dari sandbox untuk kode area?
