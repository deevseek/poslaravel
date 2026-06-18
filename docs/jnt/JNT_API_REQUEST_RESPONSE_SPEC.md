# J&T API Request/Response Specification - Profesional Servis

## 1. Ringkasan

Profesional Servis akan mengonsumsi API J&T Express berikut:

1. Tariff Check API.
2. Order API.
3. Track API.
4. Cancel API.

Semua request dari Profesional Servis ke J&T menggunakan credential pusat akun **PROFESIONALSERVIS**. Credential rahasia seperti password, key, dan API key tidak boleh ditulis lengkap dalam dokumen; gunakan masked value seperti `A2F***`, `G4B***`, atau `AKe***`.

## 2. Arsitektur Request

```text
Tenant aktif -> Profesional Servis -> J&T Express API -> Response AWB/Tariff/Tracking
```

Prinsip integrasi:

- Credential J&T berasal dari `central.settings`.
- Mapping area berasal dari `central.jnt_area_mappings`.
- Data pickup/origin berasal dari `tenant.settings`.
- Data transaksi/customer/shipment berasal dari database tenant aktif.
- Tenant tidak melihat credential J&T global.

## 3. Tabel Aplikasi yang Terlibat

| Scope | Tabel | Fungsi |
|---|---|---|
| Central | `central.tenants` | Identifikasi tenant/subdomain |
| Central | `central.settings` | Credential J&T platform/global |
| Central | `central.jnt_area_mappings` | Mapping area nasional J&T |
| Tenant | `tenant.settings` | Setting pickup/origin tenant |
| Tenant | `tenant.transactions` | Data transaksi/checkout |
| Tenant | `tenant.shipments` | Data shipment, AWB, status tracking |
| Tenant | `tenant.customers` | Data customer dan alamat tujuan |

## 4. Credential dan Signature

| Item | Sumber | Catatan |
|---|---|---|
| `cusName` | Credential pusat | Contoh: `PROFESIONALSERVIS` |
| `username` | Credential pusat | Mask jika ditulis, contoh `PROFESIONALSERVIS` |
| `api_key` | Credential pusat | Wajib dimasking, contoh `A2F***` |
| `tariff_key` | Credential pusat | Wajib dimasking, contoh `G4B***` |
| `order_key` | Credential pusat | Wajib dimasking, contoh `AKe***` |
| `cancel_key` | Credential pusat | Wajib dimasking, contoh `AKe***` |

## 5. Tariff Check API

### 5.1 Endpoint

| Environment | Endpoint |
|---|---|
| Sandbox | `https://demo-general.inuat-jntexpress.id/jandt_track/inquiry.action` |
| Production | `{JNT_PRODUCTION_TARIFF_ENDPOINT_TO_BE_CONFIRMED}` |

### 5.2 Method dan Header

| Item | Nilai |
|---|---|
| Method | `POST` |
| Content-Type | `application/x-www-form-urlencoded` |

### 5.3 Authentication / Signature

Body form:

```text
data = JSON payload
sign = base64_encode(md5(data + tariff_key))
```

`tariff_key` berasal dari credential pusat dan harus dimasking jika ditulis di dokumentasi.

### 5.4 Request Body Payload

| Field | Tipe | Sumber | Wajib | Catatan |
|---|---|---|---|---|
| `weight` | number | Transaksi/checkout tenant | Ya | Berat dalam kg sesuai ketentuan J&T |
| `sendSiteCode` | string | `tenant.settings.jnt_send_site_code` | Ya | Site asal tenant |
| `destAreaCode` | string | `central.jnt_area_mappings.dest_area_code` | Ya | Area tujuan customer |
| `cusName` | string | Credential pusat | Ya | `PROFESIONALSERVIS` |
| `productType` | string | Default aplikasi | Ya | Default `EZ` |

### 5.5 Contoh Payload

```json
{
  "weight": 1,
  "sendSiteCode": "JAKARTA",
  "destAreaCode": "KALIDERES",
  "cusName": "PROFESIONALSERVIS",
  "productType": "EZ"
}
```

Form body:

```text
data={"weight":1,"sendSiteCode":"JAKARTA","destAreaCode":"KALIDERES","cusName":"PROFESIONALSERVIS","productType":"EZ"}
sign=base64_encode(md5(data + G4B***))
```

### 5.6 Contoh Response Sukses

```json
{
  "is_success": "true",
  "message": "success",
  "data": {
    "cost": 10000,
    "productType": "EZ",
    "currency": "IDR"
  }
}
```

### 5.7 Contoh Response Gagal

```json
{
  "is_success": "false",
  "message": "invalid Authorization"
}
```

### 5.8 Mapping Field Aplikasi ke J&T

| Aplikasi | J&T | Catatan |
|---|---|---|
| `tenant.settings.jnt_send_site_code` | `sendSiteCode` | Berdasarkan pickup tenant |
| `central.jnt_area_mappings.dest_area_code` | `destAreaCode` | Berdasarkan tujuan customer |
| `central.settings.jnt_cus_name` | `cusName` | `PROFESIONALSERVIS` |
| Default aplikasi | `productType` | Default `EZ` |
| Berat transaksi | `weight` | Dari transaksi/checkout |

### 5.9 Catatan Validasi

- `sendSiteCode` harus valid untuk area pickup tenant.
- `destAreaCode` harus valid untuk area customer.
- Berat tidak boleh kosong atau nol.
- Jika mapping belum tersedia, tariff check harus ditahan atau diarahkan ke ongkir manual sementara.

## 6. Order API

### 6.1 Endpoint

| Environment | Endpoint |
|---|---|
| Sandbox | `https://demo-ecommerce.inuat-jntexpress.id/jts-idn-ecommerce-api/api/order/create` |
| Production | `{JNT_PRODUCTION_ORDER_ENDPOINT_TO_BE_CONFIRMED}` |

### 6.2 Method dan Header

| Item | Nilai |
|---|---|
| Method | `POST` |
| Content-Type | `application/x-www-form-urlencoded` |

### 6.3 Authentication / Signature

Body form:

```text
data_param = JSON {"detail":[payload]}
data_sign = base64_encode(md5(data_param + order_key))
```

### 6.4 Request Body Payload

| Field | Sumber | Catatan |
|---|---|---|
| `username` | Credential pusat | Contoh `PROFESIONALSERVIS` |
| `api_key` | Credential pusat | Masked, contoh `A2F***` |
| `orderid` | `tenant.shipments` / `tenant.transactions` | ID unik order |
| `shipper_name` | `tenant.settings` | Nama toko tenant |
| `shipper_contact` | `tenant.settings` | Kontak pickup tenant |
| `shipper_phone` | `tenant.settings` | Telepon pickup tenant |
| `shipper_addr` | `tenant.settings` | Alamat pickup tenant |
| `origin_code` | `tenant.settings.jnt_origin_code` | Origin tenant |
| `receiver_name` | `tenant.customers` / transaksi | Nama customer |
| `receiver_phone` | `tenant.customers` / transaksi | Telepon customer |
| `receiver_addr` | `tenant.customers` / transaksi | Alamat customer |
| `receiver_zip` | `tenant.customers` / transaksi | Kode pos customer |
| `destination_code` | `central.jnt_area_mappings.destination_code` | Tujuan J&T |
| `receiver_area` | `central.jnt_area_mappings.receiver_area` | Area penerima J&T |
| `qty` | Transaksi | Jumlah paket/item |
| `weight` | Transaksi | Berat paket |
| `goodsdesc` | Transaksi | Deskripsi barang |
| `servicetype` | Default / pilihan tenant | Misalnya service reguler sesuai J&T |
| `insurance` | Transaksi / default | Sesuai kebutuhan |
| `orderdate` | Sistem | Tanggal order |
| `item_name` | Transaksi | Nama item |
| `cod` | Transaksi / default | Nilai COD jika digunakan |
| `sendstarttime` | Tenant setting | Jam awal pickup |
| `sendendtime` | Tenant setting | Jam akhir pickup |
| `expresstype` | Default / pilihan tenant | Jenis pengiriman |
| `goodsvalue` | Transaksi | Nilai barang |

### 6.5 Contoh Payload

```json
{
  "detail": [
    {
      "username": "PROFESIONALSERVIS",
      "api_key": "A2F***",
      "orderid": "PS-INV-000001",
      "shipper_name": "Toko Contoh Tenant",
      "shipper_contact": "Admin Toko",
      "shipper_phone": "081234567890",
      "shipper_addr": "Jl. Contoh Pickup No. 1",
      "origin_code": "JKT",
      "receiver_name": "Customer Contoh",
      "receiver_phone": "081298765432",
      "receiver_addr": "Jl. Tujuan Contoh No. 2",
      "receiver_zip": "00000",
      "destination_code": "JKT",
      "receiver_area": "JKT001",
      "qty": 1,
      "weight": 1,
      "goodsdesc": "Sparepart servis",
      "servicetype": "1",
      "insurance": "0",
      "orderdate": "2026-06-18 10:00:00",
      "item_name": "Sparepart servis",
      "cod": "0",
      "sendstarttime": "09:00",
      "sendendtime": "17:00",
      "expresstype": "1",
      "goodsvalue": 100000
    }
  ]
}
```

Form body:

```text
data_param={"detail":[...]}
data_sign=base64_encode(md5(data_param + AKe***))
```

### 6.6 Contoh Response Sukses

```json
{
  "success": true,
  "desc": "Request berhasil",
  "detail": [
    {
      "status": "Sukses",
      "orderid": "PS-INV-000001",
      "awb_no": "JO0000000001"
    }
  ]
}
```

### 6.7 Contoh Response Gagal

```json
{
  "success": true,
  "desc": "Request berhasil",
  "detail": [
    {
      "status": "Error",
      "reason": "Username atau Api Key salah"
    }
  ]
}
```

### 6.8 Catatan Validasi

- `orderid` harus unik.
- `shipper_*` wajib berasal dari tenant aktif.
- `origin_code`, `destination_code`, dan `receiver_area` wajib valid berdasarkan mapping J&T.
- `api_key` tidak boleh ditampilkan ke tenant.
- Jika API belum authorized, AWB otomatis tidak dapat diterbitkan dan operasional dapat memakai fallback ongkir manual sementara.

## 7. Track API

### 7.1 Endpoint

| Environment | Endpoint |
|---|---|
| Sandbox | `https://demo-general.inuat-jntexpress.id/jandt_track/track/trackAction!tracking.action` |
| Production | `{JNT_PRODUCTION_TRACK_ENDPOINT_TO_BE_CONFIRMED}` |

### 7.2 Method dan Header

| Item | Nilai |
|---|---|
| Method | `POST` |
| Authorization | Basic Auth |
| Content-Type | `text/plain` |

### 7.3 Request Body

Raw JSON:

```json
{
  "awb": "JO0000000001",
  "eccompanyid": "PROFESIONALSERVIS"
}
```

### 7.4 Mapping Field

| Aplikasi | J&T | Catatan |
|---|---|---|
| `tenant.shipments.awb_no` | `awb` | Nomor AWB shipment tenant |
| Credential pusat | `eccompanyid` | `PROFESIONALSERVIS` |
| Credential pusat | Basic Auth | Password/key harus dimasking |

### 7.5 Contoh Response Sukses

```json
{
  "error_id": "0",
  "awb": "JO0000000001",
  "details": [
    {
      "scan_time": "2026-06-18 12:00:00",
      "scan_status": "PICKED UP",
      "city": "JAKARTA"
    }
  ]
}
```

### 7.6 Contoh Response Gagal

```json
{
  "error_id": "404",
  "error_message": "Authorization failed"
}
```

### 7.7 Catatan Validasi

- AWB harus berasal dari shipment tenant aktif.
- Tenant tidak boleh dapat melacak atau melihat shipment tenant lain melalui aplikasi.
- Basic Auth harus menggunakan credential pusat dan tidak ditampilkan di UI tenant.

## 8. Cancel API

### 8.1 Endpoint

| Environment | Endpoint |
|---|---|
| Sandbox | `https://demo-ecommerce.inuat-jntexpress.id/jts-idn-ecommerce-api/api/order/cancel` |
| Production | `{JNT_PRODUCTION_CANCEL_ENDPOINT_TO_BE_CONFIRMED}` |

### 8.2 Method dan Header

| Item | Nilai |
|---|---|
| Method | `POST` |
| Content-Type | `application/x-www-form-urlencoded` |

### 8.3 Authentication / Signature

Body form:

```text
data_param = JSON {"detail":[payload]}
data_sign = base64_encode(md5(data_param + cancel_key))
```

### 8.4 Payload

| Field | Sumber | Catatan |
|---|---|---|
| `username` | Credential pusat | Contoh `PROFESIONALSERVIS` |
| `api_key` | Credential pusat | Masked, contoh `A2F***` |
| `orderid` | `tenant.shipments` / transaksi | Order yang akan dibatalkan |
| `remark` | Input aplikasi | Alasan pembatalan |

### 8.5 Contoh Payload

```json
{
  "detail": [
    {
      "username": "PROFESIONALSERVIS",
      "api_key": "A2F***",
      "orderid": "PS-INV-000001",
      "remark": "Dibatalkan oleh tenant sebelum pickup"
    }
  ]
}
```

Form body:

```text
data_param={"detail":[...]}
data_sign=base64_encode(md5(data_param + AKe***))
```

### 8.6 Contoh Response Sukses

```json
{
  "success": true,
  "desc": "Request berhasil",
  "detail": [
    {
      "status": "Sukses",
      "orderid": "PS-INV-000001"
    }
  ]
}
```

### 8.7 Contoh Response Gagal

```json
{
  "success": true,
  "desc": "Request berhasil",
  "detail": [
    {
      "status": "Error",
      "reason": "Username atau Api Key salah"
    }
  ]
}
```

### 8.8 Catatan Validasi

- Cancel hanya boleh dilakukan oleh tenant pemilik shipment.
- `orderid` harus ditemukan di database tenant aktif.
- Jika order sudah dipickup atau sudah masuk proses tertentu, status cancel mengikuti ketentuan J&T.

## 9. Fallback Manual

Jika API belum authorized, aplikasi dapat memakai ongkir manual sementara. Namun fitur berikut tetap membutuhkan aktivasi API resmi dari J&T:

- Generate AWB otomatis.
- Print label AWB dari response resmi.
- Tracking otomatis.
- Cancel order otomatis.
