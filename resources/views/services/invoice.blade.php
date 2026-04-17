<x-app-layout :title="'Invoice Service ' . $service->service_number">
<style>
/* =================================================
    PRINT SETUP
================================================== */
@media print {
    @page { margin: 0; }
    .invoice-container[data-format="standard"] { width: 210mm; }
    .invoice-container[data-format="thermal80"] { width: 80mm; }
    .invoice-container[data-format="thermal58"] { width: 58mm; }

    body { margin: 0; padding: 0; background: #fff; }
    body * { visibility: hidden; }
    .invoice-container, .invoice-container * { visibility: visible; }
    .invoice-container {
        position: absolute;
        left: 0;
        top: 0 !important;
        width: 100%;
        padding: 2mm 4mm; 
        box-sizing: border-box;
    }
    .no-print { display: none !important; }
}

/* =================================================
    DESAIN NOTA
================================================== */
.invoice-container {
    font-family: 'Courier New', Courier, monospace;
    font-size: 10pt;
    font-weight: bold;
    line-height: 1.2;
    color: #000;
    margin: 0 auto;
    background: #fff;
}

table { width: 100%; border-collapse: collapse; table-layout: fixed; }
td, th { vertical-align: top; padding: 2px 0; }

.text-right { text-align: right; }
.text-center { text-align: center; }
.line-double { border-bottom: 4px double #000; margin: 5px 0; }
.line-dashed { border-bottom: 2pt dashed #000; margin: 5px 0; }

/* Kunci agar teks isi Diagnosa/Perbaikan tidak tembus margin */
.break-content {
    word-wrap: break-word !important;
    overflow-wrap: break-word !important;
    white-space: normal !important;
    display: block; /* Memaksa elemen membungkus teks */
}

/* Kunci agar angka Rp tetap satu baris */
.price-cell {
    white-space: nowrap !important;
    text-align: right;
}

.header-logo { width: 60px; height: auto; float: left; margin-right: 12px; }

/* =================================================
    LOGIKA THERMAL
================================================== */
.thermal-only { display: none; }
.invoice-container[data-format^="thermal"] .standard-only { display: none; }
.invoice-container[data-format^="thermal"] .thermal-only { display: block; }
.invoice-container[data-format^="thermal"] .store-identity { text-align: center; }
.invoice-container[data-format^="thermal"] .header-logo { float: none; margin: 0 auto 5px; display: block; }
.invoice-container[data-format="thermal58"] { font-size: 8.5pt; }
</style>

<div class="no-print p-4 bg-gray-800 flex flex-wrap justify-between items-center border-b gap-4">
    <div class="flex gap-2">
        <button onclick="setFormat('standard')" class="bg-gray-600 hover:bg-gray-500 text-white px-4 py-2 rounded text-xs font-bold transition">📄 A4</button>
        <button onclick="setFormat('thermal80')" class="bg-gray-600 hover:bg-gray-500 text-white px-4 py-2 rounded text-xs font-bold transition">🧾 80mm</button>
        <button onclick="setFormat('thermal58')" class="bg-gray-600 hover:bg-gray-500 text-white px-4 py-2 rounded text-xs font-bold transition">🧾 58mm</button>
    </div>
    <button onclick="window.print()" class="bg-blue-600 hover:bg-blue-500 text-white px-6 py-3 rounded font-bold shadow-lg transition">🖨️ CETAK</button>
</div>

<div class="invoice-container" data-format="standard" id="invoiceBox">
    {{-- HEADER --}}
    <table>
        <tr>
            <td class="store-identity">
                @php $logoPath = $storeLogo ?? ($store['logo'] ?? null); @endphp
                @if($logoPath) <img src="{{ asset($logoPath) }}" class="header-logo"> @endif
                <div style="font-size: 13pt;">{{ strtoupper($storeName ?? $store['name']) }}</div>
                <div style="font-size: 9pt;">{{ $storeAddress ?? $store['address'] ?? 'Nota Transaksi' }}</div>
            </td>
            <td width="40%" class="text-right standard-only">
                <div style="font-size: 14pt;">INVOICE SERVIS</div>
                <div style="font-size: 9pt;">
                    NO: {{ $transaction->invoice_number }}<br>
                    TGL: {{ $transaction->created_at->format('d/m/Y H:i') }}
                </div>
            </td>
        </tr>
    </table>

    <div class="thermal-only text-center" style="margin-top:10px; border-top:2pt dashed #000; padding-top:5px;">
        <div>SERVICE #{{ $transaction->invoice_number }}</div>
        <div>CUST: {{ strtoupper($service->customer->name) }}</div>
    </div>

    <div class="line-double"></div>

    {{-- TABEL ITEM --}}
    <table>
        <colgroup>
            <col style="width: 15%;">
            <col style="width: 45%;">
            <col style="width: 40%;">
        </colgroup>
        <thead>
            <tr style="border-bottom: 2pt dashed #000;">
                <th class="text-center">QTY</th>
                <th style="text-align: left;">DESKRIPSI</th>
                <th class="text-right">TOTAL</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($transaction->items as $item)
            <tr>
                <td class="text-center">{{ $item->quantity }}</td>
                <td>{{ strtoupper($item->product?->name ?? 'Jasa Service') }}</td>
                <td class="price-cell">Rp {{ number_format($item->total, 0, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="line-dashed"></div>

    {{-- DIAGNOSA & PERBAIKAN --}}
    <table style="width: 100%;">
        <colgroup>
            <col style="width: 25%;"> {{-- Label --}}
            <col style="width: 5%;">  {{-- Titik dua --}}
            <col style="width: 70%;"> {{-- Isi --}}
        </colgroup>
        <tr>
            <td>DIAGNOSA</td>
            <td>:</td>
            <td><span class="break-content">{{ $service->diagnosis ?: '-' }}</span></td>
        </tr>
        <tr>
            <td>PERBAIKAN</td>
            <td>:</td>
            <td><span class="break-content">{{ $service->notes ?: '-' }}</span></td>
        </tr>
    </table>

    <div class="line-dashed"></div>

    {{-- TOTALS --}}
    <table>
        <colgroup>
            <col style="width: 55%;">
            <col style="width: 45%;">
        </colgroup>
        <tbody>
            <tr>
                <td style="text-align: left;">SUBTOTAL:</td>
                <td class="price-cell">Rp {{ number_format($transaction->subtotal, 0, ',', '.') }}</td>
            </tr>
            @if($transaction->discount > 0)
            <tr>
                <td style="text-align: left;">DISKON:</td>
                <td class="price-cell">-Rp {{ number_format($transaction->discount, 0, ',', '.') }}</td>
            </tr>
            @endif
            <tr style="font-size: 11pt;">
                <td style="text-align: left;">TOTAL:</td>
                <td class="price-cell">Rp {{ number_format($transaction->total, 0, ',', '.') }}</td>
            </tr>
            <tr><td colspan="2" class="line-dashed"></td></tr>
            <tr>
                <td style="text-align: left;">BAYAR:</td>
                <td class="price-cell">Rp {{ number_format($transaction->paid_amount, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td style="text-align: left;">KEMBALI:</td>
                <td class="price-cell">Rp {{ number_format($transaction->change_amount, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <div class="thermal-only text-center" style="margin-top:15px; font-size: 9pt; border-top: 2pt dashed #000; padding-top: 10px;">
        TERIMA KASIH ATAS KEPERCAYAAN ANDA<br>
        * KLAIM GARANSI WAJIB SERTAKAN NOTA INI *
    </div>
</div>

<script>
function setFormat(format) {
    document.getElementById('invoiceBox').setAttribute('data-format', format);
}
</script>
</x-app-layout>
