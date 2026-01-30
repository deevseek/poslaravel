<x-app-layout title="Struk Pembayaran">

<style>
/* =====================================================
    PENGATURAN PRINTING
===================================================== */
@media print {
    @page { margin: 0; }
    
    /* Ukuran Dinamis Berdasarkan Format */
    .receipt-layout[data-format="standard"] { width: 210mm; }
    .receipt-layout[data-format="thermal80"] { width: 80mm; }
    .receipt-layout[data-format="thermal58"] { width: 58mm; }

    html, body, main, div[class*="py-"], div[class*="max-w-"] { 
        margin: 0 !important; 
        padding: 0 !important; 
    }

    body * { visibility: hidden; }
    
    .receipt-layout, .receipt-layout * {
        visibility: visible;
    }

    .receipt-layout {
        position: absolute;
        left: 0;
        top: 0 !important; 
        width: 100% !important;
        border: none !important;
        padding: 5mm 10mm; /* Default A4 padding */
        box-sizing: border-box;
    }

    /* Penyesuaian padding untuk thermal agar tidak terlalu lebar */
    .receipt-layout[data-format^="thermal"] {
        padding: 5mm 4mm !important;
    }

    .no-print { display: none !important; }
}

/* =====================================================
    TAMPILAN LAYAR (PREVIEW)
===================================================== */
.receipt-layout {
    margin: 0 auto;
    background: #fff;
    color: #000;
    font-family: 'Courier New', Courier, monospace;
}

.header-table { width: 100%; border-spacing: 0; }
.item-table { width: 100%; border-collapse: collapse; margin-top: 5px; }
.item-table th { border-top: 1.5pt dashed #000; border-bottom: 1.5pt dashed #000; padding: 4px; text-align: left; }
.item-table td { padding: 3px 5px; border-right: 1px dashed #000; }
.item-table td:last-child { border-right: none; }

.line-dashed { border-bottom: 1.5pt dashed #000; margin: 4px 0; }
.line-double { border-bottom: 3px double #000; margin: 4px 0; }
.text-bold { font-weight: bold; }
.text-right { text-align: right; }
.text-center { text-align: center; }

.logo-img { height: 45px; width: auto; }

/* =====================================================
    LOGIKA CENTERING UNTUK THERMAL
===================================================== */
.thermal-only { display: none; }

/* Saat mode thermal diaktifkan melalui data-format */
.receipt-layout[data-format^="thermal"] .header-wrapper {
    display: block !important;
    text-align: center !important;
}

.receipt-layout[data-format^="thermal"] .logo-img {
    margin: 0 auto 5px auto !important;
    display: block;
}

.receipt-layout[data-format^="thermal"] .standard-only { display: none; }
.receipt-layout[data-format^="thermal"] .thermal-only { display: block; }

/* Perkecil font untuk 58mm */
.receipt-layout[data-format="thermal58"] { font-size: 8.5pt; }

/* Gaya Tombol */
.btn-format { @apply px-4 py-2 bg-gray-600 text-white rounded font-bold text-xs hover:bg-gray-500 transition; }
.btn-print { @apply px-8 py-2 bg-blue-600 text-white rounded font-bold shadow-lg hover:bg-blue-500 transition; }
</style>

{{-- MENU PILIHAN FORMAT --}}
<div class="max-w-4xl mx-auto p-4 no-print bg-gray-100 border-b flex flex-wrap justify-between items-center gap-4">
    <div class="flex gap-2">
        <button onclick="setFormat('standard')" class="btn-format">📄 A4 Standard</button>
        <button onclick="setFormat('thermal80')" class="btn-format">🧾 Thermal 80mm</button>
        <button onclick="setFormat('thermal58')" class="btn-format">🧾 Thermal 58mm</button>
    </div>
    
    <div class="flex items-center gap-4">
        <span class="text-xs text-gray-500 italic">Margin: None | Headers: Off</span>
        <button onclick="window.print()" class="btn-print">
            🖨️ CETAK STRUK
        </button>
    </div>
</div>

<div class="receipt-layout" data-format="standard" id="receiptBox">
    <table class="header-table">
        <tr>
            <td width="60%" style="vertical-align: middle;">
                <div class="header-wrapper" style="display: flex; align-items: center;">
                    @php
                        $logo = $store['logo'] 
                            ? (Str::startsWith($store['logo'], ['http','https']) ? $store['logo'] : asset($store['logo'])) 
                            : null;
                    @endphp
                    @if($logo)
                        <img src="{{ $logo }}" class="logo-img" style="margin-right: 12px;">
                    @endif
                    <div>
                        <div class="text-bold" style="font-size: 13pt; line-height: 1;">{{ strtoupper($store['name'] ?? 'INDOCOM') }}</div>
                        <div style="font-size: 8.5pt; line-height: 1.1; margin-top: 2px;">
                            {{ $store['address'] ?? 'Alamat' }}<br>
                            WA: {{ $store['phone'] ?? '-' }}
                        </div>
                    </div>
                </div>
            </td>
            <td width="40%" class="text-right standard-only" style="vertical-align: top;">
                <div class="text-bold" style="font-size: 11pt;">STRUK PEMBAYARAN</div>
                <div style="font-size: 8.5pt;">
                    No: {{ $transaction->invoice_number }}<br>
                    Tgl: {{ $transaction->created_at->format('d/m/Y H:i') }}
                </div>
            </td>
        </tr>
    </table>

    {{-- Info tambahan khusus thermal yang tampil di bawah header center --}}
    <div class="thermal-only text-center" style="margin-top: 10px; border-top: 1px dashed #000; padding-top: 5px;">
        <div class="text-bold">STRUK PEMBAYARAN</div>
        <div>No: {{ $transaction->invoice_number }}</div>
        <div>Tgl: {{ $transaction->created_at->format('d/m/Y H:i') }}</div>
    </div>

    <div class="line-double"></div>

    <table class="item-table">
        <thead>
            <tr>
                <th width="10%" class="text-center">Qty</th>
                <th width="50%">Deskripsi</th>
                <th width="40%" class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($transaction->items as $index => $item)
            <tr style="font-size: 9.5pt;">
                <td class="text-center">{{ $item->quantity }}</td>
                <td>{{ $item->product?->name ?? 'Item' }}</td>
                <td class="text-right text-bold">{{ number_format($item->total, 0, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="line-dashed"></div>

    <table width="100%">
        <tr>
            <td width="40%" class="standard-only" style="font-size: 8pt; vertical-align: top;">
                * Barang yang sudah dibeli tidak dapat ditukar.<br>
                * Simpan struk ini sebagai bukti sah.
            </td>
            <td width="60%">
                <table width="100%" style="font-size: 10pt;">
                    <tr class="text-bold">
                        <td class="text-right">TOTAL :</td>
                        <td class="text-right">Rp {{ number_format($transaction->total, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td class="text-right">Bayar :</td>
                        <td class="text-right">Rp {{ number_format($transaction->paid_amount, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td class="text-right">Kembali:</td>
                        <td class="text-right">Rp {{ number_format($transaction->change_amount, 0, ',', '.') }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="text-center" style="margin-top: 10mm; font-size: 9pt;">
        --- Terima Kasih Telah Berbelanja ---
        <div class="thermal-only" style="font-size: 7pt; margin-top: 4px;">
            Barang yang sudah dibeli tidak dapat ditukar.
        </div>
    </div>
</div>

<script>
function setFormat(format) {
    const box = document.getElementById('receiptBox');
    box.setAttribute('data-format', format);
    
    // Memberikan feedback visual tombol mana yang aktif (opsional)
    console.log("Format beralih ke: " + format);
}
</script>

</x-app-layout>
