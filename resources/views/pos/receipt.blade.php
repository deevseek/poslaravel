<x-app-layout title="Struk Pembayaran">

<style>
/* =====================================================
    PENGATURAN PRINTING - POSISI ZERO MARGIN
===================================================== */
@media print {
    @page {
        size: A4;
        margin: 0; /* Menghilangkan margin fisik kertas */
    }

    /* Menghilangkan padding wrapper dari template sistem */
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
        top: 0 !important; /* Paksa nempel ke ujung atas kertas */
        width: 100% !important;
        border: none !important;
        /* Padding kecil hanya untuk jarak aman printer agar tidak terpotong */
        padding: 5mm 10mm 0 10mm !important; 
        box-sizing: border-box;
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

.logo-img { height: 45px; width: auto; margin-right: 12px; }
</style>

<div class="max-w-4xl mx-auto p-4 no-print">
    {{-- Pengingat Penting --}}
    <div class="bg-red-600 text-white p-4 rounded mb-4 shadow">
        <strong class="block text-lg">⚠️ PERHATIAN AGAR TIDAK TURUN KE BAWAH:</strong>
        <p>Di jendela print yang muncul nanti, Anda <b>WAJIB</b> melakukan ini:</p>
        <ul class="list-disc ml-6 mt-1">
            <li><b>Margins:</b> Pilih "None"</li>
            <li><b>Headers and footers:</b> Hapus Centang (Uncheck)</li>
        </ul>
    </div>
    
    <button onclick="window.print()" class="w-full bg-blue-700 text-white py-3 font-bold text-xl rounded shadow-lg">
        🖨️ PROSES CETAK SEKARANG
    </button>
</div>

<div class="receipt-layout">
    <table class="header-table">
        <tr>
            <td width="60%" style="vertical-align: middle;">
                <div style="display: flex; align-items: center;">
                    @php
                        $logo = $store['logo'] 
                            ? (Str::startsWith($store['logo'], ['http','https']) ? $store['logo'] : asset($store['logo'])) 
                            : null;
                    @endphp
                    @if($logo)
                        <img src="{{ $logo }}" class="logo-img">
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
            <td width="40%" class="text-right" style="vertical-align: top;">
                <div class="text-bold" style="font-size: 11pt;">STRUK PEMBAYARAN</div>
                <div style="font-size: 8.5pt;">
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
                <th width="50%">Deskripsi</th>
                <th width="10%" class="text-center">Qty</th>
                <th width="15%" class="text-right">Harga</th>
                <th width="20%" class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($transaction->items as $index => $item)
            <tr style="font-size: 9.5pt;">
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
                * Barang yang sudah dibeli tidak dapat ditukar.<br>
                * Simpan struk ini sebagai bukti pembayaran.
            </td>
            <td width="45%">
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

    <div class="text-center" style="margin-top: 15mm; font-size: 9pt;">
        --- Terima Kasih Telah Berbelanja ---
    </div>
</div>

</x-app-layout>
