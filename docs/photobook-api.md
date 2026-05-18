# API PhotoBook v1 (Flutter Android)

Semua response sukses menggunakan format:
`{"success": true, "message": "...", "data": ...}`

Semua response error validasi mengikuti Laravel (422).

## Auth
- POST `/api/v1/photobook/auth/google` (public)
- GET `/api/v1/photobook/auth/me` (token customer)
- POST `/api/v1/photobook/auth/logout` (token customer)

## Produk & Desain
- GET `/api/v1/photobook/products`
- GET `/api/v1/photobook/products/{id}`
- GET `/api/v1/photobook/products/{id}/designs`
- GET `/api/v1/photobook/designs`
- GET `/api/v1/photobook/designs/{id}`
- GET `/api/v1/photobook/designs/{id}/download-idml`

Filter customer desain: approved, active, thumbnail ada, idml_file ada.

## Price
- POST `/api/v1/photobook/calculate-price`
Body: `product_id`, `contributor_design_id` (nullable), `page_count`, `print_quantity`.

## Order Customer
- POST `/api/v1/photobook/orders`
- GET `/api/v1/photobook/orders`
- GET `/api/v1/photobook/orders/{order_number}`
- POST `/api/v1/photobook/orders/{order_number}/save-project`
- POST `/api/v1/photobook/orders/{order_number}/upload-final-pdf`
- GET `/api/v1/photobook/orders/{order_number}/print-file`
- GET `/api/v1/photobook/orders/{order_number}/tracking`

## Shipping & Payment
- POST `/api/v1/photobook/shipping/rates`
- POST `/api/v1/photobook/payment/create`

## Webhook
- POST `/api/v1/photobook/webhook/midtrans/photobook`
- POST `/api/v1/photobook/webhook/jnt`

## Flow Android Singkat
1) Login Google
2) Ambil products
3) Ambil product designs
4) Calculate price
5) Create order
6) Save project JSON
7) Upload final PDF
8) Ambil shipping rates
9) Create payment
10) Poll order status
11) Tracking pengiriman

Lihat detail implementasi Midtrans Android di `docs/photobook-midtrans-android.md`.
