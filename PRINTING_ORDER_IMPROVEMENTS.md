# Perbaikan Modul Pesanan Percetakan (Printing Orders)

**Tanggal:** April 2026  
**File yang Dimodifikasi:**
- [resources/views/printing/orders/create.blade.php](resources/views/printing/orders/create.blade.php)
- [resources/views/printing/orders/edit.blade.php](resources/views/printing/orders/edit.blade.php)

---

## 📋 Ringkasan Perbaikan

Modul pesanan percetakan telah diperbaiki dengan fitur-fitur cascade dropdown dan conditional form fields yang lebih robust:

### ✅ Fitur yang Diimplementasikan

1. **Cascade Dropdown Kategori → Produk**
   - Ketika kategori produk dipilih, hanya produk dengan kategori tersebut yang ditampilkan
   - Filtering dilakukan secara real-time saat kategori berubah
   - Normalisasi text untuk perbandingan yang akurat

2. **Mode Qty (Hitungan Pcs/Unit)**
   - Produk dengan mode "qty" hanya menerima input quantity
   - Ukuran terkunci dan tidak bisa diubah
   - Helper text menampilkan minimum order yang sesuai

3. **Mode PXL (Hitungan Panjang × Lebar)**
   - Produk dengan mode "pxl" menampilkan form input Panjang (m) dan Lebar (m)
   - Quantity otomatis dihitung dari: Panjang × Lebar = Quantity
   - Input quantity menjadi read-only dan otomatis terisi
   - Ukuran text input juga otomatis terisi dari P × L

---

## 🔧 Detail Perbaikan Teknis

### 1. **Perbaikan `renderProductsByCategory()` / `filterProductsByCategory()`

**Sebelum:**
```javascript
const isMatch = !selectedCategoryName
    || normalizeText(option.dataset.category) === normalizeText(selectedCategoryName);
```

**Sesudah:**
```javascript
if (!selectedCategoryName) {
    // Jika kategori tidak dipilih, tampilkan semua produk
    Array.from(productInput.options).forEach((option) => {
        if (option.value) {
            option.hidden = false;
            option.disabled = false;
            selectableValues.push(option.value);
        }
    });
} else {
    // Filter hanya produk yang sesuai dengan kategori
    Array.from(productInput.options).forEach((option) => {
        if (!option.value) {
            option.hidden = false;
            return;
        }

        const optionCategory = normalizeText(option.dataset.category);
        const isMatch = optionCategory === normalizeText(selectedCategoryName);
        option.hidden = !isMatch;
        option.disabled = !isMatch;

        if (isMatch) {
            selectableValues.push(option.value);
        }
    });
}
```

**Keuntungan:**
- Logic lebih jelas dan mudah dipahami
- Handling kasus "kategori kosong" lebih eksplisit
- Performa lebih baik dengan early return

### 2. **Perbaikan `getCalculationMode()`

**Sebelum:**
```javascript
const isPxL = mode.includes('pxl') || mode === 'p x l' || mode === 'p*l' || mode === 'p×l';
```

**Sesudah:**
```javascript
if (!productInput.value) return 'qty';

const isPxL = mode.includes('pxl') 
    || mode === 'p x l' 
    || mode === 'p*l' 
    || mode === 'p×l'
    || mode.includes('panjang')
    || mode.includes('lebar');
```

**Keuntungan:**
- Guard clause untuk produk kosong
- Support lebih banyak variasi nama mode
- Lebih robust terhadap variasi input data

### 3. **Perbaikan `updateQtyMode()`

**Perbaikan utama:**
- Guard clause untuk produk kosong
- Calculation defaultMin dengan `Math.max()` yang benar
- Helper text yang lebih deskriptif untuk mode qty vs pxl
- Placeholder text yang informatif
- Sinkronisasi ukuran text input saat P×L berubah

**Sebelum:**
```javascript
const minQty = Math.max(defaultMin, 0.01);
qtyHelper.textContent = `Min Order: ${minQty} ${unit}`;
// ukuran text tidak tersinkronisasi otomatis
```

**Sesudah:**
```javascript
const defaultMin = isPxL 
    ? Math.max(Number(meta?.minimum_order || 0), 0.01)
    : Math.max(Number(meta?.general_min_qty || 1), 1);

qtyHelper.textContent = isPxL 
    ? `Min Order: ${defaultMin} ${unit}`
    : `Qty otomatis diisi saat dimension P x L diisi`;

// Sinkronisasi ukuran text input
if (isPxL) {
    const p = Number(dimensionP.value || 0);
    const l = Number(dimensionL.value || 0);
    ukuranTextInput.value = (p > 0 && l > 0) ? `${p} x ${l} m` : '';
    ukuranTextInput.placeholder = 'Otomatis dari Panjang x Lebar';
}
```

### 4. **Perbaikan Event Listeners**

**Perubahan:**
- Tambah event listener untuk dimension input changes
- Tambah `recalculatePaymentSummary()` saat dimension berubah
- Event listener untuk kategori change memanggil `recalculatePaymentSummary()`
- Event listener untuk produk change memanggil `recalculatePaymentSummary()`

**Sebelum:**
```javascript
categoryInput.addEventListener('change', () => {
    renderProductsByCategory();
    updateQtyMode();
});
dimensionP.addEventListener('input', syncQtyFromDimension);
dimensionL.addEventListener('input', syncQtyFromDimension);
```

**Sesudah:**
```javascript
categoryInput.addEventListener('change', () => {
    renderProductsByCategory();
    updateQtyMode();
    recalculatePaymentSummary();
});

productInput.addEventListener('change', () => {
    updateQtyMode();
    syncOrderNameWithProduct();
    recalculatePaymentSummary();
});

dimensionP.addEventListener('input', () => {
    syncQtyFromDimension();
    recalculatePaymentSummary();
});
dimensionL.addEventListener('input', () => {
    syncQtyFromDimension();
    recalculatePaymentSummary();
});
```

---

## 📝 Testing Checklist

Silakan lakukan testing pada kedua halaman untuk memastikan semuanya berfungsi dengan baik:

### ✅ Create Order (Buat Pesanan Baru)
- [ ] **Kategori Dropdown**
  - [ ] Awalnya kosong, pilih kategori → produk di-filter sesuai kategori
  - [ ] Ubah kategori → produk berubah sesuai kategori baru
  - [ ] Kosongkan kategori → semua produk muncul kembali

- [ ] **Produk dengan Mode QTY**
  - [ ] Pilih produk qty → form hanya tampil qty input
  - [ ] Qty input tidak read-only dan bisa diisi
  - [ ] Ukuran select disabled dan tersembunyi
  - [ ] Helper text menampilkan min order sesuai produk
  - [ ] Ubah qty → harga otomatis ter-update

- [ ] **Produk dengan Mode PXL**
  - [ ] Pilih produk pxl → form tampil P×L input
  - [ ] Qty input read-only dan tersembunyi
  - [ ] Isi panjang + lebar → qty otomatis dihitung
  - [ ] Ukuran text input otomatis terisi "P × L m"
  - [ ] Ubah panjang/lebar → qty dan ukuran text auto update

### ✅ Edit Order (Edit Pesanan Existing)
- [ ] Semua test di atas berlaku juga untuk halaman edit
- [ ] Data existing terbaca dengan benar
- [ ] Mode qty vs pxl terdeteksi sesuai produk
- [ ] Panjang/Lebar existing muncul saat halaman di-load

### ✅ Edge Cases
- [ ] Kategori tidak ada → produk tetap muncul
- [ ] Produk tidak ada → dropdown kosong
- [ ] Produk kosong → qty mode default (qty)
- [ ] P = 0 atau L = 0 → qty tidak dihitung
- [ ] Ubah kategori → produk yang dipilih di-reset jika tidak sesuai

---

## 🎯 Cara Menggunakan

### Untuk Produk Mode QTY (Hitung per Pcs/Unit)

1. Pilih kategori
2. Pilih produk (akan terlihat di bawah kategori yang dipilih)
3. **Hanya isi quantity** - ukuran otomatis terkunci
4. Isi informasi lainnya (customer, prioritas, dll)
5. Simpan pesanan

### Untuk Produk Mode PXL (Hitung per Panjang × Lebar)

1. Pilih kategori
2. Pilih produk pxl
3. **Isi Panjang (m) dan Lebar (m)**
   - Misal: Panjang = 2, Lebar = 3
   - Quantity otomatis = 2 × 3 = 6 m²
4. Quantity input akan ter-lock dan otomatis terisi
5. Isi informasi lainnya (customer, prioritas, dll)
6. Simpan pesanan

---

## 🔄 Flow Diagram

```
┌─────────────────────┐
│  Halaman Create/Edit│
└──────────┬──────────┘
           │
           ▼
    ┌──────────────┐
    │   Kategori   │ ◄─ Pilih kategori (opsional)
    └──────┬───────┘
           │
           ▼
    ┌──────────────┐
    │   Produk     │ ◄─ Filter berdasarkan kategori
    └──────┬───────┘
           │
           ▼
    ┌──────────────────────┐
    │ Mode Qty atau PXL?   │
    └──────┬────────┬──────┘
           │        │
    QTY ──┤        ├── PXL
        │        │
        ▼        ▼
    ┌─────────┐  ┌─────────────────┐
    │  Input  │  │ Input Panjang & │
    │  Qty    │  │ Lebar (m)       │
    └────┬────┘  └────────┬────────┘
         │                │
         │                ▼
         │          ┌──────────────┐
         │          │ Qty = P × L  │
         │          │ (Otomatis)   │
         │          └──────┬───────┘
         │                 │
         └────────┬────────┘
                  │
                  ▼
         ┌──────────────────┐
         │ Harga Otomatis   │
         │ Ter-update       │
         └────────┬─────────┘
                  │
                  ▼
         ┌──────────────────┐
         │  Simpan Pesanan  │
         └──────────────────┘
```

---

## 📊 Data Structure

### ProductMeta Structure

```javascript
{
  productId: {
    name: "Brosur A4",
    category: "Brosur",
    mode: "qty",  // atau "pxl"
    production_system: "digital",
    product_size: "a4",
    minimum_order: 10,
    general_min_qty: 100,
    unit: "lembar"  // atau "meter", "m"
  }
}
```

### Mode Detection

- **QTY**: `mode.includes('qty')` atau default
- **PXL**: Mode contains: `pxl`, `p x l`, `p*l`, `p×l`, `panjang`, `lebar`

---

## 🐛 Troubleshooting

### Masalah: Kategori tidak filter produk

**Solusi:**
- Pastikan data kategori di database sudah tersinkronisasi
- Check browser console untuk JavaScript errors
- Pastikan produk memiliki kategori yang sama dengan option yang ditampilkan

### Masalah: Mode PXL tidak terdeteksi

**Solusi:**
- Periksa nilai `price_calculation_mode` di database
- Pastikan mode sesuai dengan variasi: `pxl`, `p x l`, `p*l`, `p×l`, `panjang`, `lebar`
- Bersihkan browser cache (Ctrl+Shift+Delete)

### Masalah: Qty tidak auto-update saat P×L diubah

**Solusi:**
- Pastikan JavaScript tidak ada error di console
- Refresh halaman
- Cek bahwa produk terdeteksi sebagai mode pxl

---

## 📌 Notes

- Semua kalkulasi quantity dilakukan di frontend (JavaScript)
- Backend tetap memvalidasi data sebelum disimpan
- Perubahan tidak mempengaruhi API endpoints atau database structure
- Kompatibel dengan browser modern (Chrome, Firefox, Safari, Edge)

---

## 🔗 Related Files

- Controller: [app/Http/Controllers/PrintingModuleController.php](app/Http/Controllers/PrintingModuleController.php)
- Model: [app/Models/PrintProduct.php](app/Models/PrintProduct.php)
- Routes: [routes/web.php](routes/web.php) (percetakan routes)
- API: [routes/api.php](routes/api.php) (print-orders API)

---

**End of Document**
