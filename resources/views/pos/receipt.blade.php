<x-app-layout title="Struk Pembayaran">

<style>
/* =====================================================
    PRINT SETTINGS
===================================================== */
@media print {
    @page { margin: 0; }
    html, body { margin: 0 !important; padding: 0 !important; background: #fff; }
    
    .receipt-layout[data-format="standard"] { width: 210mm; }
    .receipt-layout[data-format="thermal80"] { width: 80mm; }
    .receipt-layout[data-format="thermal58"] { width: 58mm; }

    body * { visibility: hidden; }
    .receipt-layout, .receipt-layout * { visibility: visible; }
    .receipt-layout {
        position: absolute; left: 0; top: 0; width: 100%;
        padding: 5mm 5mm; box-sizing: border-box;
    }
    .no-print { display: none !important; }
}

/* =====================================================
    GLOBAL BOLD & LAYOUT
===================================================== */
.receipt-layout {
    font-family: 'Courier New', Courier, monospace;
    font-size: 10pt;
    color: #000;
    font-weight: bold; /* BASE BOLD */
}

/* MEMAKSA SEMUA MENJADI BOLD */
.receipt-layout * { font-weight: bold !important; }

/* Table Reset */
.receipt-layout table { width: 100%; border-collapse: collapse; table-layout: fixed; }
.receipt-layout td, .receipt-layout th { vertical-align: top; padding: 3px 0; word-wrap: break-word; }

/* Utility */
.text-right { text-align: right; }
.text-center { text-align: center; }
.line-dashed { border-bottom: 2pt dashed #000; margin: 6px 0; }
.line-double { border-bottom: 4pt double #000; margin: 6px 0; }

/* Thermal Specific */
.thermal-only { display: none; }
.receipt-layout[data-format^="thermal"] .standard-only { display: none; }
.receipt-layout[data-format^="thermal"] .thermal-only { display: block; }
.receipt-layout[data-format^="thermal"] .header-wrapper { text-align: center !important; }
.receipt-layout[data-format^="thermal"] .logo-img { margin: 0 auto 5px auto; display: block; }

/* Font Scaling */
.receipt-layout[data-format="thermal58"] { font-size: 9pt; }
</style>

<div class="no-print p-4 bg-gray-100 flex gap-2">
    <button onclick="setFormat('standard')" class="px-4 py-2 bg-gray-700 text-white rounded font-bold">📄 A4</button>
    <button onclick="setFormat('thermal80')" class="px-4 py-2 bg-gray-700 text-white rounded font-bold">🧾 80mm</button>
    <button onclick="setFormat('thermal58')" class="px-4 py-2 bg-gray-700 text-white rounded font-bold">🧾 58mm</button>
    <button onclick="window.print()" class="px-4 py-2 bg-blue-600 text-white rounded font-bold ml-auto">🖨️ CETAK</button>
</div>

<div class="receipt-layout" data-format="standard" id="receiptBox">
    <div class="header-wrapper">
        @if(isset($store['logo']) && $store['logo'])
            <img src="{{ asset($store['logo']) }}" class="logo-img" style="height: 50px; width: auto; margin-right: 10px; display: inline-block;">
        @endif
        <div style="display: inline-block; text-align: left; vertical-align: middle;">
            <div style="font-size: 12pt; text-transform: uppercase;">{{ $store['name'] ?? 'NAMA TOKO' }}</div>
            <div style="font-size: 9pt;">{{ $store['address'] ?? 'Alamat Toko' }}</div>
            <div style="font-size: 9pt;">WA: {{ $store['phone'] ?? '-' }}</div>
        </div>
    </div>

    <div class="line-double"></div>
    <table style="font-size: 9pt;">
        <tr>
            <td style="text-align: left;">NO: {{ $transaction->invoice_number }}</td>
            <td style="text-align: right;">{{ $transaction->created_at->format('d/m/y H:i') }}</td>
        </tr>
        <tr>
            <td style="text-align: left;">KSR: {{ strtoupper(Auth::user()->name ?? 'Admin') }}</td>
            <td style="text-align: right;">{{ strtoupper($transaction->customer_name ?? 'UMUM') }}</td>
        </tr>
    </table>
    <div class="line-dashed"></div>

    <table>
        <thead>
            <tr style="border-bottom: 2pt solid #000;">
                <th style="width: 15%; text-align: center;">QTY</th>
                <th style="width: 50%; text-align: left;">ITEM</th>
                <th style="width: 35%; text-align: right;">TOTAL</th>
            </tr>
        </thead>
        <tbody>
            @foreach($transaction->items as $item)
            <tr>
                <td class="text-center">{{ $item->quantity }}</td>
                <td>{{ strtoupper($item->product?->name ?? 'Item') }}</td>
                <td class="text-right">{{ number_format($item->total, 0, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="line-dashed"></div>

    <table style="width: 100%;">
        <tr>
            <td style="width: 40%; font-size: 8pt;" class="standard-only">
                * Barang yang dibeli tidak dapat ditukar<br>
                * Simpan struk sebagai bukti
            </td>
            <td style="width: 60%;">
                <table style="width: 100%;">
                    <tr>
                        <td class="text-right">TOTAL :</td>
                        <td class="text-right" style="font-size: 11pt;">{{ number_format($transaction->total, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td class="text-right">BAYAR :</td>
                        <td class="text-right">{{ number_format($transaction->paid_amount, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td class="text-right">KEMBALI :</td>
                        <td class="text-right">{{ number_format($transaction->change_amount, 0, ',', '.') }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="text-center" style="margin-top: 15px;">
        --- TERIMA KASIH ---
    </div>
</div>

<script>
function setFormat(fmt) { document.getElementById('receiptBox').setAttribute('data-format', fmt); }
</script>
</x-app-layout>
