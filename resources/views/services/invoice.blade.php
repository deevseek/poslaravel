<x-app-layout :title="'Invoice Service ' . $service->service_number">
<style>
/* =================================================
    PRINT SETUP - MEKET KE ATAS
================================================== */
@media print {
    @page {
        size: A4;
        margin: 0; 
    }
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
}
table { width: 100%; border-collapse: collapse; }
td { vertical-align: top; padding: 2px 0; }

.header-logo {
    width: 60px; /* Ukuran logo */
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
</style>

{{-- TOMBOL CETAK --}}
<div class="no-print p-4 bg-gray-100 flex justify-between items-center border-b">
    <div class="text-xs text-red-600 font-bold">
        ⚠️ PENTING: Matikan "Headers & Footers" di setingan print agar nota tidak turun.
    </div>
    <button onclick="window.print()" class="bg-blue-600 text-white px-6 py-2 rounded font-bold shadow">
        🖨️ CETAK INVOICE
    </button>
</div>

<div class="invoice-container">
    {{-- HEADER DENGAN LOGO --}}
    <table>
        <tr>
            <td width="60%">
                {{-- Cek keberadaan logo secara sederhana --}}
                @if(!empty($storeLogo))
                    <img src="{{ asset($storeLogo) }}" class="header-logo">
                @else
                    {{-- Fallback jika variabel $storeLogo tidak ada, gunakan dari array store --}}
                    @if(isset($store['logo']))
                        <img src="{{ asset($store['logo']) }}" class="header-logo">
                    @endif
                @endif
                
                <div class="text-bold" style="font-size: 12pt;">{{ $storeName ?? $store['name'] }}</div>
                <div style="font-size: 9pt;">
                    {{ $storeAddress ?? $store['address'] ?? 'Nota Transaksi Jasa & Suku Cadang' }}<br>
                    Metode: {{ strtoupper(str_replace('-', ' ', $transaction->payment_method)) }}
                </div>
            </td>
            <td width="40%" class="text-right">
                <div class="text-bold" style="font-size: 14pt;">INVOICE SERVICE</div>
                <div style="font-size: 9pt;">
                    No: <b>{{ $transaction->invoice_number }}</b><br>
                    Tgl: {{ $transaction->created_at->format('d/m/Y H:i') }}<br>
                    Cust: {{ $service->customer->name }}
                </div>
            </td>
        </tr>
    </table>

    <div class="line-double"></div>

    {{-- TABEL ITEM --}}
    <table class="item-table">
        <thead>
            <tr>
                <th width="5%">No</th>
                <th width="50%">Deskripsi</th>
                <th width="10%" class="text-center">Qty</th>
                <th width="15%" class="text-right">Harga</th>
                <th width="20%" class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($transaction->items as $index => $item)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>
                    {{ $item->product?->name ?? 'Jasa Service' }}
                    @if($loop->first)
                        <br><small><i>Unit: {{ $service->device }}</i></small>
                    @endif
                </td>
                <td class="text-center">{{ $item->quantity }}</td>
                <td class="text-right">{{ number_format($item->price, 0, ',', '.') }}</td>
                <td class="text-right text-bold">{{ number_format($item->total, 0, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="line-dashed"></div>

    {{-- FOOTER TOTAL --}}
    <table>
        <tr>
            <td width="60%">
                @if ($service->warranty_days > 0)
                    <div style="border: 1px dashed #000; padding: 5px; display: inline-block; font-weight: bold; font-size: 8pt;">
                        GARANSI: {{ $service->warranty_days }} HARI
                    </div>
                @endif
                <p style="font-size: 8pt; margin-top: 5px;">
                    * Barang yang sudah dibeli tidak dapat ditukar.<br>
                    * Klaim garansi wajib menyertakan invoice ini.
                </p>
            </td>
            <td width="40%">
                <table style="font-size: 10pt;">
                    <tr>
                        <td class="text-right">Subtotal:</td>
                        <td class="text-right">Rp {{ number_format($transaction->subtotal, 0, ',', '.') }}</td>
                    </tr>
                    @if($transaction->discount > 0)
                    <tr>
                        <td class="text-right">Diskon:</td>
                        <td class="text-right">(-{{ number_format($transaction->discount, 0, ',', '.') }})</td>
                    </tr>
                    @endif
                    <tr class="text-bold">
                        <td class="text-right">GRAND TOTAL:</td>
                        <td class="text-right">Rp {{ number_format($transaction->total, 0, ',', '.') }}</td>
                    </tr>
                    <tr><td colspan="2" class="line-dashed"></td></tr>
                    <tr>
                        <td class="text-right">Bayar:</td>
                        <td class="text-right">Rp {{ number_format($transaction->paid_amount, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td class="text-right text-bold">Kembali:</td>
                        <td class="text-right text-bold">Rp {{ number_format($transaction->change_amount, 0, ',', '.') }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    {{-- TANDA TANGAN --}}
    <table style="margin-top: 20px;">
        <tr>
            <td width="33%" class="text-center">
                Hormat Kami,<br><br><br><br>
                ( Admin )
            </td>
            <td width="34%"></td>
            <td width="33%" class="text-center">
                Customer,<br><br><br><br>
                ( {{ $service->customer->name }} )
            </td>
        </tr>
    </table>
</div>
</x-app-layout>
