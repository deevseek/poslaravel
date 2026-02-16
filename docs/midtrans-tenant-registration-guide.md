# Midtrans Sandbox Flow untuk Pendaftaran Tenant

Dokumen ini berisi contoh implementasi end-to-end pendaftaran tenant dengan pembayaran Midtrans Snap **sebelum tenant aktif**.

## 1) Endpoint backend: daftar tenant + create Snap token (POST)

Endpoint API:

- `POST /api/v1/tenant-registrations/snap`

Controller yang dipakai: `TenantRegistrationController@storeSnap`.

Alur endpoint:

1. Validasi data form pendaftaran tenant.
2. Simpan data tenant registration dengan status `pending_payment`.
3. Generate `order_id` unik.
4. Hit Midtrans Snap API untuk mendapatkan `token` + `redirect_url`.
5. Return JSON agar frontend bisa panggil `snap.pay(token)` (pop-up) atau redirect ke `redirect_url`.

Contoh respons sukses:

```json
{
  "message": "Pendaftaran berhasil dibuat. Lanjutkan pembayaran Midtrans.",
  "registration_id": 123,
  "order_id": "TENANT-123-AB12CD34",
  "snap_token": "a1b2c3...",
  "redirect_url": "https://app.sandbox.midtrans.com/snap/v2/vtweb/...",
  "gross_amount": 350000,
  "status": "pending_payment"
}
```

## 2) Contoh request ke Midtrans Snap API (Sandbox)

URL:

- `https://app.sandbox.midtrans.com/snap/v1/transactions`

Authorization:

- `Authorization: Basic base64(<SERVER_KEY>: )`

Contoh pembuatan header authorization:

```bash
printf '%s' 'SB-Mid-server-xxxxxxxxxxxx:' | base64
```

Contoh request (cURL):

```bash
curl --request POST 'https://app.sandbox.midtrans.com/snap/v1/transactions' \
  --header 'Accept: application/json' \
  --header 'Content-Type: application/json' \
  --header 'Authorization: Basic <BASE64_SERVER_KEY_COLON>' \
  --data '{
    "transaction_details": {
      "order_id": "TENANT-123-AB12CD34",
      "gross_amount": 350000
    },
    "customer_details": {
      "first_name": "Toko Maju Jaya",
      "email": "owner@example.com",
      "phone": "08123456789"
    }
  }'
```

> Di aplikasi ini, request Midtrans dilakukan di service `MidtransPaymentService` menggunakan Basic Auth server key dari backend.

## 3) Contoh frontend minimal HTML + JS (Snap pop-up)

```html
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Tenant Registration + Midtrans Snap</title>
  <script src="https://app.sandbox.midtrans.com/snap/snap.js" data-client-key="SB-Mid-client-xxxxxxxx"></script>
</head>
<body>
  <form id="tenantForm">
    <input name="name" placeholder="Nama usaha" required />
    <input name="subdomain" placeholder="Subdomain" required />
    <input name="admin_name" placeholder="Nama admin" required />
    <input name="email" type="email" placeholder="Email" required />
    <input name="phone" placeholder="Telepon" required />
    <textarea name="address" placeholder="Alamat"></textarea>
    <select name="plan_id" required>
      <option value="1">Basic - Rp100.000</option>
      <option value="2">Premium - Rp350.000</option>
    </select>
    <input name="password" type="password" required />
    <input name="password_confirmation" type="password" required />
    <label><input type="checkbox" name="agreement" value="1" required /> Setuju</label>
    <button type="submit">Daftar & Bayar</button>
  </form>

  <script>
    document.getElementById('tenantForm').addEventListener('submit', async (e) => {
      e.preventDefault();

      const form = e.currentTarget;
      const payload = Object.fromEntries(new FormData(form).entries());

      const res = await fetch('/api/v1/tenant-registrations/snap', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        },
        body: JSON.stringify(payload)
      });

      const data = await res.json();
      if (!res.ok) {
        alert(data.message || 'Gagal membuat transaksi');
        return;
      }

      window.snap.pay(data.snap_token, {
        onSuccess: function () {
          window.location.href = '/tenant-registrations/payment-finish?order_id=' + encodeURIComponent(data.order_id);
        },
        onPending: function () {
          window.location.href = '/tenant-registrations/payment-finish?order_id=' + encodeURIComponent(data.order_id);
        },
        onError: function () {
          alert('Pembayaran gagal. Silakan coba lagi.');
        },
        onClose: function () {
          console.log('User menutup popup tanpa menyelesaikan pembayaran.');
        }
      });
    });
  </script>
</body>
</html>
```

## 4) Webhook / callback backend untuk update status tenant

Endpoint webhook:

- `POST /api/midtrans/webhook/tenant-subscription`

Alur webhook:

1. Verifikasi signature Midtrans (`signature_key`).
2. Cari pendaftaran tenant berdasarkan `order_id`.
3. Update status transaksi Midtrans.
4. Jika transaksi status paid (`settlement` atau `capture` accepted):
   - update status registration ke `paid`,
   - kirim email notifikasi pembayaran sukses,
   - jalankan aktivasi tenant (status menjadi `active`).

## 5) Redirect finish dari Midtrans

Endpoint finish redirect:

- `GET /tenant-registrations/payment-finish`

Digunakan untuk menampilkan halaman hasil pembayaran ke user setelah proses Snap.
