# J&T Testing Results and Issues - Profesional Servis

## 1. Ringkasan

Dokumen ini merangkum hasil pengujian sandbox J&T Express yang telah dilakukan untuk akun **PROFESIONALSERVIS**. Semua credential rahasia dimasking dan tidak ditulis lengkap.

Kesimpulan awal:

- Format request sudah mengikuti dokumentasi J&T yang tersedia.
- Server J&T memberikan HTTP 200, sehingga request sampai ke endpoint J&T.
- Namun semua response mengarah ke masalah authorization/credential.
- Mohon J&T mengecek status aktivasi sandbox API, whitelist, agreement, mapping, atau enablement internal untuk akun **PROFESIONALSERVIS**.

## 2. Credential Masking

Credential tidak ditulis lengkap dalam dokumen ini.

Contoh format masking:

| Credential | Contoh tampilan aman |
|---|---|
| Account / customer name | `PROFESIONALSERVIS` |
| API key | `A2F***` |
| Tariff key | `G4B***` |
| Order/cancel key | `AKe***` |
| Password / Basic Auth secret | `***MASKED***` |

## 3. Hasil Test Tariff Check API

| Item | Nilai |
|---|---|
| Endpoint | `https://demo-general.inuat-jntexpress.id/jandt_track/inquiry.action` |
| Method | `POST` |
| Content-Type | `application/x-www-form-urlencoded` |
| Signature | `base64_encode(md5(data + masked_tariff_key))` |

Request payload:

```json
{
  "sendSiteCode": "JAKARTA",
  "destAreaCode": "KALIDERES",
  "cusName": "PROFESIONALSERVIS",
  "productType": "EZ",
  "weight": 1
}
```

Form body:

```text
data={"sendSiteCode":"JAKARTA","destAreaCode":"KALIDERES","cusName":"PROFESIONALSERVIS","productType":"EZ","weight":1}
sign=base64_encode(md5(data + G4B***))
```

Response:

```json
{
  "is_success": "false",
  "message": "invalid Authorization"
}
```

Analisis:

- Request berhasil mencapai server J&T.
- Response menunjukkan authorization/signature/key belum valid atau belum authorized.
- Mohon J&T mengecek aktivasi `tariff_key` untuk akun **PROFESIONALSERVIS**.

## 4. Hasil Test Order API

| Item | Nilai |
|---|---|
| Endpoint | `https://demo-ecommerce.inuat-jntexpress.id/jts-idn-ecommerce-api/api/order/create` |
| Method | `POST` |
| Content-Type | `application/x-www-form-urlencoded` |
| Signature | `base64_encode(md5(data_param + masked_order_key))` |

Request:

```text
data_param wrapper {"detail":[...]}
data_sign base64_encode(md5(data_param + AKe***))
```

Response:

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

Analisis:

- Endpoint mengembalikan HTTP 200 dan response aplikasi J&T.
- Error berada pada level detail order: username atau API key salah.
- Mohon J&T mengecek apakah `username` dan `api_key` dashboard untuk **PROFESIONALSERVIS** sudah aktif untuk sandbox Order API.

## 5. Hasil Test Track API

| Item | Nilai |
|---|---|
| Endpoint | `https://demo-general.inuat-jntexpress.id/jandt_track/track/trackAction!tracking.action` |
| Method | `POST` |
| Authorization | Basic Authorization |
| Content-Type | `text/plain` |

Request body:

```json
{
  "awb": "JO0027364832",
  "eccompanyid": "PROFESIONALSERVIS"
}
```

Response:

```json
{
  "error_id": "404",
  "error_message": "Authorization failed"
}
```

Analisis:

- Request tracking mencapai endpoint sandbox.
- Response menunjukkan Basic Auth/eccompanyid belum authorized.
- Mohon J&T mengecek credential tracking dan status aktivasi track API untuk **PROFESIONALSERVIS**.

## 6. Hasil Test Cancel API

| Item | Nilai |
|---|---|
| Endpoint | `https://demo-ecommerce.inuat-jntexpress.id/jts-idn-ecommerce-api/api/order/cancel` |
| Method | `POST` |
| Content-Type | `application/x-www-form-urlencoded` |
| Signature | `base64_encode(md5(data_param + masked_cancel_key))` |

Request:

```text
data_param wrapper {"detail":[...]}
data_sign base64_encode(md5(data_param + AKe***))
```

Response:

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

Analisis:

- Endpoint mengembalikan HTTP 200.
- Response menunjukkan authorization username/api key belum valid atau belum aktif untuk Cancel API.

## 7. Analisis Umum

Berdasarkan semua pengujian:

1. Format request sudah mengikuti pola dokumentasi J&T.
2. Server J&T memberikan HTTP 200, artinya request sampai ke endpoint sandbox.
3. Semua API mengarah ke authorization/credential issue.
4. Kemungkinan penyebab yang perlu dikonfirmasi:
   - Akun **PROFESIONALSERVIS** belum authorized untuk sandbox API.
   - Credential dashboard perlu diaktifkan manual oleh J&T.
   - Perlu whitelist IP/domain.
   - Perlu aktivasi API per endpoint: Tariff Check, Order, Track, Cancel.
   - Perlu agreement khusus platform/aggregator.
   - Perlu mapping area resmi yang sesuai sandbox/production.

## 8. Permintaan Pengecekan ke J&T

Mohon bantuan tim J&T untuk mengecek:

- Apakah akun **PROFESIONALSERVIS** sudah aktif untuk sandbox API.
- Apakah credential yang tersedia sudah benar dan sudah enabled.
- Apakah diperlukan whitelist IP/domain untuk server Profesional Servis.
- Apakah perlu aktivasi khusus platform/aggregator.
- Apakah multi-origin pickup perlu enablement tambahan.
- Apakah mapping area nasional dapat disediakan untuk kebutuhan tariff dan order.

## 9. Fallback Sementara

Sambil menunggu aktivasi API, aplikasi dapat memakai ongkir manual sementara untuk tenant. Namun generate AWB otomatis, tracking otomatis, dan cancel otomatis tetap menunggu aktivasi J&T.
