<x-app-layout title="Invoice Service">

<style>
@media print {
    @page { margin: 0; }
    html, body { margin: 0 !important; padding: 0 !important; background: #fff; }
    
    .invoice-container[data-format="standard"] { width: 210mm; }
    .invoice-container[data-format="thermal80"] { width: 80mm; }
    .invoice-container[data-format="thermal58"] { width: 58mm; }

    body * { visibility: hidden; }
    .invoice-container, .invoice-container * { visibility: visible; }
    .invoice-container { position: absolute; top: 0; left: 0; width: 100%; padding: 5mm; }
    .no-print { display: none !important; }
}

.invoice-container { font-family: 'Courier New', Courier, monospace; font-size: 10pt; font-weight: bold; color: #000; }
.invoice-container * { font-weight: bold !important; }

table { width: 100%; border-collapse: collapse; table-layout: fixed; }
td, th { vertical-align: top; padding: 3px 0; }

.line-dashed { border-bottom: 2pt dashed #000; margin: 5px 0; }
.line-double { border-bottom: 4pt double #000; margin: 5px 0; }
.text-right { text-align: right; }
.text-center { text-align: center; }

/* Thermal Logic */
.thermal-only { display: none; }
.invoice-container[data-format^="thermal"] .standard-only { display: none; }
.invoice-container[data-format^="thermal"] .thermal-only { display: block; }
.invoice-container[data-format^="thermal"] .header-box { text-align: center; }
.invoice-container[data-format="thermal58"] { font-size: 8.5pt; }
</style>

<div class="no-print p-4 bg-gray-800 text-white flex gap-2">
    <button onclick="setFmt('standard')" class="px-4 py-2 bg-gray-600 rounded font-bold">📄 A4</button>
    <button onclick="setFmt('thermal80')" class="px-4 py-2 bg-gray-600 rounded font-bold">🧾 80mm</button>
    <button onclick="setFmt('thermal58')" class="px-4 py-2 bg-gray-600 rounded font-bold">🧾 58mm</button>
    <button onclick="window.print()" class="px-4 py-2 bg-blue-600 rounded font-bold ml-auto">🖨️ CETAK</button>
</div>

<div class="invoice-container" data-format="standard" id="invBox">
    <div class="header-box">
        <div style="font-size: 13pt; text-transform: uppercase;">{{ $store['name'] ?? 'NAMA STORE' }}</div>
        <div style="font-size: 9pt;">{{ $store['address'] ?? '-' }}</div>
        <div class="line-double"></div>
        <div style="font-size: 11pt;">INVOICE SERVIS</div>
        <div style="font-size: 9pt;">NO: {{ $transaction->invoice_number }}</div>
    </div>

    <table style="margin-top: 5px; font-size: 9pt;">
        <tr>
            <td style="width: 25%;">TGL</td>
            <td style="width: 5%;">:</td>
            <td style="width: 70%;">{{ $transaction->created_at->format('d/m/Y H:i') }}</td>
        </tr>
        <tr>
            <td>CUST</td>
            <td>:</td>
            <td>{{ strtoupper($service->customer->name) }}</td>
        </tr>
        <tr>
            <td>UNIT</td>
            <td>:</td>
            <td>{{ strtoupper($service->device) }}</td>
        </tr>
    </table>

    <div class="line-dashed"></div>

    <table>
        <thead>
            <tr style="border-bottom: 2pt solid #000;">
                <th style="width: 15%; text-align: center;">QTY</th>
                <th style="width: 50%; text-align: left;">DESKRIPSI</th>
                <th style="width: 35%; text-align: right;">TOTAL</th>
            </tr>
        </thead>
        <tbody>
            @foreach($transaction->items as $item)
            <tr>
                <td class="text-center">{{ $item->quantity }}</td>
                <td>{{ strtoupper($item->product?->name ?? 'Jasa') }}</td>
                <td class="text-right">{{ number_format($item->total, 0, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="line-dashed"></div>

    <table>
        <tr>
            <td style="width: 45%;">
                @if($service->warranty_days > 0)
                <div style="border: 2pt solid #000; padding: 4px; text-align: center; font-size: 8pt;">
                    GARANSI<br>{{ $service->warranty_days }} HARI
                </div>
                @endif
            </td>
            <td style="width: 55%;">
                <table style="width: 100%;">
                    <tr>
                        <td class="text-right">SUBTOTAL:</td>
                        <td class="text-right">{{ number_format($transaction->subtotal, 0, ',', '.') }}</td>
                    </tr>
                    @if($transaction->discount > 0)
                    <tr>
                        <td class="text-right">DISKON:</td>
                        <td class="text-right">-{{ number_format($transaction->discount, 0, ',', '.') }}</td>
                    </tr>
                    @endif
                    <tr style="font-size: 11pt;">
                        <td class="text-right">TOTAL:</td>
                        <td class="text-right">Rp {{ number_format($transaction->total, 0, ',', '.') }}</td>
                    </tr>
                    <tr><td colspan="2" class="line-dashed"></td></tr>
                    <tr>
                        <td class="text-right">BAYAR:</td>
                        <td class="text-right">{{ number_format($transaction->paid_amount, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td class="text-right">KEMBALI:</td>
                        <td class="text-right">{{ number_format($transaction->change_amount, 0, ',', '.') }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="text-center" style="margin-top: 15px; font-size: 9pt;">
        TERIMA KASIH ATAS KEPERCAYAAN ANDA<br>
        <span style="font-size: 8pt;">* Klaim garansi wajib membawa nota ini *</span>
    </div>
</div>

<script>
function setFmt(f){ document.getElementById('invBox').setAttribute('data-format', f); }
</script>
</x-app-layout>
