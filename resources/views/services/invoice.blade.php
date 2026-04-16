<x-app-layout :title="'Invoice Service ' . $service->service_number">
<style>
/* =================================================
    PRINT SETUP - MEKET KE ATAS
================================================== */
@media print {
    @page { margin: 0; }
    
    .invoice-container[data-format="standard"] { width: 210mm; }
    .invoice-container[data-format="thermal80"] { width: 80mm; }
    .invoice-container[data-format="thermal58"] { width: 58mm; }

    body { margin: 0; padding: 0; }
    body * { visibility: hidden; }
    .invoice-container, .invoice-container * { visibility: visible; }
    .invoice-container {
        position: absolute;
        left: 0;
        top: 0 !important;
        width: 100%;
        padding: 5mm 10mm; 
        box-sizing: border-box;
    }
    
    .invoice-container[data-format="thermal80"],
    .invoice-container[data-format="thermal58"] {
        padding: 5mm 4mm !important;
    }

    .no-print { display: none !important; }
}

/* =================================================
    DESAIN NOTA - GLOBAL BOLD
================================================== */
.invoice-container {
    font-family: 'Courier New', Courier, monospace;
    font-size: 10pt;
    font-weight: bold;
    line-height: 1.2;
    color: #000;
    margin: 0 auto;
}

.invoice-container table, 
.invoice-container td, 
.invoice-container th, 
.invoice-container div, 
.invoice-container span {
    font-weight: bold !important;
}

table { width: 100%; border-collapse: collapse; table-layout: fixed; }
td, th { vertical-align: top; padding: 2px 0; }

.header-logo {
    width: 60px;
    height: auto;
    float: left;
    margin-right: 12px;
}

.text-right { text-align: right; }
.text-center { text-align: center; }

.line-double { border-bottom: 4px double #000; margin: 5px 0; }
.line-dashed { border-bottom: 2pt dashed #000; margin: 5px 0; }

.item-table th {
    border-top: 2pt dashed #000;
    border-bottom: 2pt dashed #000;
    padding: 5px 0;
    text-align: left;
}

/* =================================================
    LOGIKA KHUSUS THERMAL
================================================== */
.thermal-only { display: none; }

.invoice-container[data-format^="thermal"] .store-identity {
    text-align: center !important;
    width: 100% !important;
}

.invoice-container[data-format^="thermal"] .header-logo {
    float: none !important;
    margin: 0 auto 5px auto !important;
    display: block !important;
}

.invoice-container[data-format^="thermal"] .standard-only { display: none; }
.invoice-container[data-format^="thermal"] .thermal-only { display: block; }

/* Pencegahan angka terpotong pada Thermal */
.invoice-container[data-format^="thermal"] .price-cell {
    white-space: nowrap !important; /* Paksa satu baris */
    word-break: normal !important;
    overflow-wrap: normal !important;
}

.invoice-container[data-format="thermal58"] { font-size: 8.5pt; }

.totals-table td {
    padding-top: 1px;
    padding-bottom: 1px;
}
</style>

{{-- TOMBOL CETAK & PEMILIH FORMAT --}}
<div class="no-print p-4 bg-gray-800 flex flex-wrap justify-between items-center border-b gap-4">
    <div class="flex gap-2">
        <button onclick="setFormat('standard')" class="bg-gray-600 hover:bg-gray-500 text-white px-4 py-2 rounded text-xs font-bold transition">📄 A4 Standard</button>
        <button onclick="setFormat('thermal80')" class="bg-gray-600 hover:bg-gray-500 text-white px-4 py-2 rounded text-xs font-bold transition">🧾 Thermal 80mm</button>
        <button onclick="setFormat('thermal58')" class="bg-gray-600 hover:bg-gray-500 text-white px-4 py-2 rounded text-xs font-bold transition">🧾 Thermal 58mm</button>
    </div>
    
    <div class="flex items-center gap-4">
        <div class="text-xs text-yellow-400 font-bold italic text-right">
            *Margins: NONE<br>*Headers: OFF
        </div>
        <button onclick="window.print()" class="bg-blue-600 hover:bg-blue-500 text-white px-6 py-3 rounded font-bold shadow-lg transition">
            🖨️ CETAK INVOICE
        </button>
    </div>
</div>

<div class="invoice-container" data-format="standard" id="invoiceBox">
    {{-- HEADER --}}
    <table>
        <tr>
            <td class="store-identity">
                @php $logoPath = $storeLogo ?? ($store['logo'] ?? null); @endphp
                @if($logoPath)
                    <img src="{{ asset($logoPath) }}" class="header-logo">
                @endif
                
                <div style="font-size: 13pt; line-height: 1;">{{ strtoupper($storeName ?? $store['name']) }}</div>
                <div style="font-size: 9pt; margin-top: 4px;">
                    {{ $storeAddress ?? $store['address'] ?? 'Nota Transaksi' }}<br>
                    <span class="standard-only">METODE: {{ strtoupper(str_replace('-', ' ', $transaction->payment_method)) }}</span>
                </div>
            </td>
            <td width="40%" class="text-right standard-only">
                <div style="font-size: 14pt;">INVOICE SERVIS</div>
                <div style="font-size: 9pt;">
                    NO: {{ $transaction->invoice_number }}<br>
                    TGL: {{ $transaction->created_at->format('d/m/Y H:i') }}<br>
                    CUST: {{ strtoupper($service->customer->name) }}
                </div>
            </td>
        </tr>
    </table>

    <div class="thermal-only text-center" style="margin-top:10px; border-top:2pt dashed #000; padding-top:5px;">
        <div style="font-size: 11pt;">INVOICE SERVICE #{{ $transaction->invoice_number }}</div>
        <div>TGL: {{ $transaction->created_at->format('d/m/Y H:i') }}</div>
        <div>CUST: {{ strtoupper($service->customer->name) }}</div>
        <div>METODE: {{ strtoupper(str_replace('-', ' ', $transaction->payment_method)) }}</div>
    </div>

    <div class="line-double"></div>

    {{-- TABEL ITEM --}}
    <table class="item-table">
        <colgroup>
            <col style="width: 15%;">
            <col style="width: 45%;">
            <col style="width: 40%;">
        </colgroup>
        <thead>
            <tr>
                <th class="text-center">QTY</th>
                <th>DESKRIPSI</th>
                <th class="text-right">TOTAL</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($transaction->items as $item)
            <tr>
                <td class="text-center">{{ $item->quantity }}</td>
                <td>
                    {{ strtoupper($item->product?->name ?? 'Jasa Service') }}
                    @if($loop->first)
                        <br><small>UNIT: {{ strtoupper($service->device) }}</small>
                    @endif
                </td>
                <td class="text-right price-cell">Rp {{ number_format($item->total, 0, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="line-dashed"></div>

    {{-- DIAGNOSA & PERBAIKAN --}}
    <table style="margin-bottom: 10px; table-layout: fixed; width: 100%;">
        <colgroup>
            <col style="width: 28%;"> 
            <col style="width: 4%;">
            <col style="width: 68%;">
        </colgroup>
        <tr>
            <td>DIAGNOSA</td>
            <td>:</td>
            <td style="white-space: normal; word-wrap: break-word;">{{ $service->diagnosis ?: '-' }}</td>
        </tr>
        <tr>
            <td>PERBAIKAN</td>
            <td>:</td>
            <td style="white-space: normal; word-wrap: break-word;">{{ $service->notes ?: '-' }}</td>
        </tr>
    </table>

    <div class="line-dashed"></div>

    {{-- TOTALS --}}
    <table class="totals-table" style="width: 100%; table-layout: fixed; margin-top: 5px;">
        <colgroup>
            <col style="width: 15%;"> 
            <col style="width: 40%;">
            <col style="width: 45%;"> {{-- Diperlebar sedikit agar nominal panjang muat --}}
        </colgroup>
        <tbody>
            @if ($service->warranty_days > 0)
            <tr>
                <td colspan="3" style="padding-bottom: 5px;">
                    <div style="border: 1.5pt solid #000; padding: 2px 5px; display: inline-block; font-size: 8pt;">
                        GARANSI: {{ $service->warranty_days }} HARI (S/D {{ $transaction->created_at->copy()->addDays($service->warranty_days)->translatedFormat('d/m/Y') }})
                    </div>
                </td>
            </tr>
            @endif

            <tr>
                <td colspan="2" style="text-align: left;">SUBTOTAL:</td>
                <td class="text-right price-cell">Rp {{ number_format($transaction->subtotal, 0, ',', '.') }}</td>
            </tr>

            @if($transaction->discount > 0)
            <tr>
                <td colspan="2" style="text-align: left;">DISKON:</td>
                <td class="text-right price-cell">-Rp {{ number_format($transaction->discount, 0, ',', '.') }}</td>
            </tr>
            @endif

            <tr style="font-size: 11pt;">
                <td colspan="2" style="text-align: left;">TOTAL:</td>
                <td class="text-right price-cell">Rp {{ number_format($transaction->total, 0, ',', '.') }}</td>
            </tr>

            <tr><td colspan="3" class="line-dashed" style="margin: 2px 0;"></td></tr>

            <tr>
                <td colspan="2" style="text-align: left;">BAYAR:</td>
                <td class="text-right price-cell">Rp {{ number_format($transaction->paid_amount, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td colspan="2" style="text-align: left;">KEMBALI:</td>
                <td class="text-right price-cell">Rp {{ number_format($transaction->change_amount, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>
    
    {{-- FOOTER / TANDA TANGAN --}}
    <table style="margin-top: 25px;" class="standard-only">
        <tr>
            <td width="33%" class="text-center">HORMAT KAMI,<br><br><br><br>( ADMIN )</td>
            <td width="34%"></td>
            <td width="33%" class="text-center">CUSTOMER,<br><br><br><br>( {{ strtoupper($service->customer->name) }} )</td>
        </tr>
    </table>

    <div class="thermal-only text-center" style="margin-top:15px; font-size: 9pt; border-top: 2pt dashed #000; padding-top: 10px;">
        TERIMA KASIH ATAS KEPERCAYAAN ANDA<br>
        * KLAIM GARANSI WAJIB SERTAKAN NOTA INI *<br>
        DICETAK: {{ date('d/m/Y H:i') }}
    </div>
</div>

<script>
function setFormat(format) {
    const box = document.getElementById('invoiceBox');
    box.setAttribute('data-format', format);
}
</script>
</x-app-layout>
