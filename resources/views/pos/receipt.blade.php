<x-app-layout title="Struk Pembayaran">

<style>
/* =====================================================
    CORE PRINT - MEKET KE ATAS
===================================================== */
@media print {
    @page {
        size: A4;
        margin: 0; /* Menghilangkan margin fisik kertas */
    }

    /* Hilangkan padding dari container utama x-app-layout (biasanya ada di main/div) */
    html, body, main, .py-12, .max-w-7xl { 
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
        top: 0 !important; /* Paksa nempel ke ujung atas */
        width: 100% !important;
        border: none !important;
        /* Padding ini adalah jarak aman agar printer tidak memotong teks */
        padding: 5mm 10mm !important; 
        box-sizing: border-box;
    }

    .no-print { display: none !important; }
}

/* =====================================================
    CORE LAYOUT
===================================================== */
.receipt-layout {
    margin: 0 auto;
    background: #fff;
    color: #000;
    font-family: 'Courier New', Courier, monospace;
    position: relative;
    width: 100%;
}

/* Toggle Visibility */
.receipt-standard, .receipt-thermal-80, .receipt-thermal-58 { display: none; }
.receipt-layout[data-format="standard"] .receipt-standard { display: block; }

.line-dashed { border-bottom: 1.5pt dashed #000; margin: 4px 0; }
.line-double { border-bottom: 3px double #000; margin: 4px 0; }
.text-bold { font-weight: bold; }
.text-right { text-align: right; }
.text-center { text-align: center; }

.header-table { width: 100%; margin-bottom: 5px; border-spacing: 0; }
.item-table { width: 100%; border-collapse: collapse; margin: 5px 0; }
.item-table th { border-top: 1.5pt dashed #000; border-bottom: 1.5pt dashed #000; padding: 4px; text-align: left; }
.item-table td { padding: 3px 5px; border-right: 1px dashed #000; }
.item-table td:last-child { border-right: none; }

.logo-img {
    height: 45px;
    width: auto;
    object-fit: contain;
    margin-right: 12px;
}

.receipt-watermark {
    position: absolute;
    top: 25%;
    left: 50%;
    transform: translate(-50%, -50%) rotate(-15deg);
    font-size: 50pt;
    font-weight: bold;
    color: rgba(0, 0, 0, 0.05);
    z-index: 0;
    pointer-events: none;
    white-space: nowrap;
}
</style>

@php
$logo = $store['logo']
    ? (Str::startsWith($store['logo'], ['http','https']) ? $store['logo'] : asset($store['logo']))
    : null;
@endphp

<div class="max-w-5xl mx-auto space-y-4 p-4">
    
    <div class="no-print bg-yellow-50 border-l-4 border-yellow-500 p-4 mb-4">
        <p class="text-sm text-yellow-700 font-bold uppercase">
            ⚠️ WAJIB: Saat print, ubah "Margins" menjadi "NONE" dan uncheck "Headers and footers"!
        </p>
    </div>

    <div class="receipt-actions flex flex-wrap gap-2 no-print">
        <button onclick="window.print()" class="bg-blue-600 text-white px-10 py-2 font-bold shadow-lg">🖨️ CETAK NOTA</button>
    </div>

    <div class="receipt-layout border p-8" data-layout data-format="standard">
        <div class="receipt-watermark">{{ strtoupper($store['name'] ?? 'INDOCOM') }}</div>

        <div class="receipt-standard">
            <table class="header-table">
                <tr>
                    <td width="60%" style="vertical-align: middle;">
                        <div style="display: flex; align-items: center;">
                            @if($logo)
                                <img src="{{ $logo }}" class="logo-img">
                            @endif
                            <div>
                                <div class="text-bold" style="font-size: 14pt; line-height: 1;">{{ strtoupper($store['name'] ?? 'NAMA TOKO') }}</div>
                                <div style="font-size: 9pt; line-height: 1.2; margin-top: 2px;">
                                    {{ $store['address'] ?? 'Alamat' }}<br>
                                    Telp/WA: {{ $store['phone'] ?? '-' }}
                                </div>
                            </div>
                        </div>
                    </td>
                    <td width="40%" class="text-right" style="vertical-align: top;">
                        <div class="text-bold" style="font-size: 12pt;">STRUK PEMBAYARAN</div>
                        <div style="font-size: 9pt;">
                            No: {{ $transaction->invoice_number }}<br>
                            Tgl: {{ $transaction->created_at->format('d/m/Y H:i') }}
                        </div>
                    </td>
                </tr>
            </table>

            <div class="line-double"></div>

            <table class="item-table">
                <thead>
                    <tr>
                        <th width="5%" class="text-center">No</th>
                        <th width="50%">Deskripsi Produk</th>
                        <th width="10%" class="text-center">Qty</th>
                        <th width="15%" class="text-right">Harga</th>
                        <th width="20%" class="text-right">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($transaction->items as $index => $item)
                    <tr style="font-size: 10pt;">
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td>{{ $item->product?->name ?? 'Item' }}</td>
                        <td class="text-center">{{ $item->quantity }}</td>
                        <td class="text-right">{{ number_format($item->price, 0, ',', '.') }}</td>
                        <td class="text-right text-bold">{{ number_format($item->total, 0, ',', '.') }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="line-dashed"></div>

            <table width="100%">
                <tr>
                    <td width="55%" style="font-size: 8pt; vertical-align: top;">
                        <p style="margin:0">* Barang yang sudah dibeli tidak dapat ditukar/dikembalikan.<br>
                        * Simpan struk ini sebagai bukti pembayaran sah.</p>
                    </td>
                    <td width="45%">
                        <table width="100%" style="font-size: 10pt;">
                            <tr>
                                <td class="text-right">Total :</td>
                                <td class="text-right text-bold">Rp {{ number_format($transaction->total, 0, ',', '.') }}</td>
                            </tr>
                            <tr>
                                <td class="text-right">Bayar :</td>
                                <td class="text-right">Rp {{ number_format($transaction->paid_amount, 0, ',', '.') }}</td>
                            </tr>
                            <tr>
                                <td class="text-right">Kembali :</td>
                                <td class="text-right">Rp {{ number_format($transaction->change_amount, 0, ',', '.') }}</td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>

            <div class="text-center" style="margin-top: 30px; font-size: 9pt; border-top: 1px dashed #ccc; padding-top: 10px;">
                --- Terima Kasih Telah Berbelanja ---
            </div>
        </div>
    </div>
</div>

</x-app-layout>
