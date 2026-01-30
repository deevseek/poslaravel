<x-app-layout :title="'Invoice Service ' . $service->service_number">
<style>
/* =================================================
    PRINT SETUP - MEKET KE ATAS
================================================== */
@media print {
    @page {
        margin: 0; 
    }
    
    .invoice-container[data-format="standard"] { width: 210mm; }
    .invoice-container[data-format="thermal80"] { width: 80mm; }
    .invoice-container[data-format="thermal58"] { width: 58mm; }

    body {
        margin: 0;
        padding: 0;
    }
    body * { visibility: hidden; }
    .invoice-container, .invoice-container * {
        visibility: visible;
    }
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
    DESAIN NOTA
================================================== */
.invoice-container {
    font-family: 'Courier New', Courier, monospace;
    font-size: 10pt;
    line-height: 1.2;
    color: #000;
    margin: 0 auto;
}
table { width: 100%; border-collapse: collapse; }
td { vertical-align: top; padding: 2px 0; }

.header-logo {
    width: 60px;
    height: auto;
    max-height: 60px;
    float: left;
    margin-right: 12px;
}

.text-bold { font-weight: bold; }
.text-right { text-align: right; }
.text-center { text-align: center; }
.line-double { border-bottom: 3px double #000; margin: 5px 0; }
.line-dashed { border-bottom: 1.5pt dashed #000; margin: 5px 0; }

.item-table th {
    border-top: 1.5pt dashed #000;
    border-bottom: 1.5pt dashed #000;
    padding: 5px 0;
    text-align: left;
}

/* =================================================
    LOGIKA KHUSUS THERMAL (CENTERING)
================================================== */
.thermal-only { display: none; }

/* Jika format adalah thermal80 atau thermal58 */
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

/* Ukuran font lebih kecil untuk 58mm */
.invoice-container[data-format="thermal58"] { font-size: 8.5pt; }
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
                
                <div class="text-bold" style="font-size: 13pt; line-height: 1;">{{ $storeName ?? $store['name'] }}</div>
                <div style="font-size: 9pt; margin-top: 4px;">
                    {{ $storeAddress ?? $store['address'] ?? 'Nota Transaksi' }}<br>
                    <span class="standard-only text-bold">Metode: {{ strtoupper(str_replace('-', ' ', $transaction->payment_method)) }}</span>
                </div>
            </td>
            <td width="40%" class="text-right standard-only">
                <div class="text-bold" style="font-size: 14pt;">INVOICE SERVICE</div>
                <div style="font-size: 9pt;">
                    No: <b>{{ $transaction->invoice_number }}</b><br>
                    Tgl: {{ $transaction->created_at->format('d/m/Y H:i') }}<br>
                    Cust: {{ $service->customer->name }}
                </div>
            </td>
        </tr>
    </table>

    {{-- Info Khusus Thermal (Muncul di bawah Nama Toko yang Center) --}}
    <div class="thermal-only text-center" style="margin-top:10px; border-top:1px dashed #000; padding-top:5px;">
        <div class="text-bold">INVOICE SERVICE #{{ $transaction->invoice_number }}</div>
        <div>Tgl: {{ $transaction->created_at->format('d/m/Y H:i') }}</div>
        <div>Cust: {{ $service->customer->name }}</div>
        <div class="text-bold">Metode: {{ strtoupper(str_replace('-', ' ', $transaction->payment_method)) }}</div>
    </div>

    <div class="line-double"></div>

    {{-- TABEL ITEM --}}
    <table class="item-table">
        <thead>
            <tr>
                <th width="12%">Qty</th>
                <th width="53%">Deskripsi</th>
                <th width="35%" class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($transaction->items as $index => $item)
            <tr>
                <td class="text-center">{{ $item->quantity }}</td>
                <td>
                    {{ $item->product?->name ?? 'Jasa Service' }}
                    @if($loop->first)
                        <br><small><i>Unit: {{ $service->device }}</i></small>
                    @endif
                </td>
                <td class="text-right text-bold">{{ number_format($item->total, 0, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="line-dashed"></div>

    {{-- TOTALS --}}
    <table>
        <tr>
            <td width="40%">
                @if ($service->warranty_days > 0)
                    <div style="border: 1px dashed #000; padding: 3px; display: inline-block; font-weight: bold; font-size: 8pt;">
                        GARANSI: {{ $service->warranty_days }} HARI
                    </div>
                @endif
            </td>
            <td width="60%">
                <table>
                    <tr>
                        <td class="text-right">Subtotal:</td>
                        <td class="text-right">{{ number_format($transaction->subtotal, 0, ',', '.') }}</td>
                    </tr>
                    @if($transaction->discount > 0)
                    <tr>
                        <td class="text-right">Diskon:</td>
                        <td class="text-right">-{{ number_format($transaction->discount, 0, ',', '.') }}</td>
                    </tr>
                    @endif
                    <tr class="text-bold" style="font-size: 11pt;">
                        <td class="text-right">TOTAL:</td>
                        <td class="text-right">Rp {{ number_format($transaction->total, 0, ',', '.') }}</td>
                    </tr>
                    <tr><td colspan="2" class="line-dashed"></td></tr>
                    <tr>
                        <td class="text-right">Bayar:</td>
                        <td class="text-right">{{ number_format($transaction->paid_amount, 0, ',', '.') }}</td>
                    </tr>
                    <tr class="text-bold">
                        <td class="text-right">Kembali:</td>
                        <td class="text-right">{{ number_format($transaction->change_amount, 0, ',', '.') }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    {{-- FOOTER / TANDA TANGAN (Hanya A4) --}}
    <table style="margin-top: 20px;" class="standard-only">
        <tr>
            <td width="33%" class="text-center">Hormat Kami,<br><br><br><br>( Admin )</td>
            <td width="34%"></td>
            <td width="33%" class="text-center">Customer,<br><br><br><br>( {{ $service->customer->name }} )</td>
        </tr>
    </table>

    {{-- FOOTER KHUSUS THERMAL --}}
    <div class="thermal-only text-center" style="margin-top:15px; font-size: 8pt; border-top: 1px dashed #000; padding-top: 10px;">
        TERIMA KASIH ATAS KEPERCAYAAN ANDA<br>
        * Klaim garansi wajib sertakan nota ini *<br>
        Dicetak: {{ date('d/m/Y H:i') }}
    </div>
</div>

<script>
function setFormat(format) {
    const box = document.getElementById('invoiceBox');
    box.setAttribute('data-format', format);
}
</script>
</x-app-layout>
