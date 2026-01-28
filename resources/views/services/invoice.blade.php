<x-app-layout :title="'Invoice Service ' . $service->service_number">

{{-- ================= PHP UNTUK URL LOGO ================= --}}
@php
$logoUrl = $store['logo']
    ? (\Illuminate\Support\Str::startsWith($store['logo'], ['http://','https://'])
        ? $store['logo']
        : asset($store['logo']))
    : null;
@endphp

<style>
/* =================================================
    RESET & PRINT SETUP
================================================== */
@media print {
    @page {
        size: A4; 
        margin: 0; /* Margin browser NOL */
    }
    
    body {
        margin: 0;
        padding: 0;
        background: #fff;
    }

    body * { visibility: hidden; }
    
    .invoice-container, .invoice-container * {
        visibility: visible;
    }

    .invoice-container {
        position: absolute;
        left: 0;
        top: 0 !important; /* Paksa nempel ke atas */
        width: 100%;
        padding: 5mm 8mm; /* Padding aman agar tidak terpotong */
        box-sizing: border-box;
    }

    .no-print { display: none !important; }
}

/* =================================================
    DESAIN INVOICE
================================================== */
.invoice-container {
    font-family: 'Courier New', Courier, monospace;
    font-size: 10pt;
    color: #000;
    line-height: 1.15;
    width: 100%;
}

table { width: 100%; border-collapse: collapse; }
td { vertical-align: top; padding: 1px 0; }

/* Utilities */
.text-bold { font-weight: bold; }
.text-center { text-align: center; }
.text-right { text-align: right; }
.uppercase { text-transform: uppercase; }

/* Garis & Logo */
.line-dashed { border-bottom: 1.5pt dashed #000; margin: 4px 0; }
.line-double { border-bottom: 3px double #000; margin: 4px 0; }

.header-logo {
    width: 50px;
    height: 50px;
    object-fit: contain;
    float: left; /* Agar teks di sebelahnya */
    margin-right: 10px;
}

/* Tabel Item */
.item-table th {
    border-top: 1.5pt dashed #000;
    border-bottom: 1.5pt dashed #000;
    padding: 4px 2px;
    text-align: left;
}
.item-table td { padding: 3px 2px; }
</style>

{{-- Notifikasi Setting Print --}}
<div class="no-print p-4 bg-yellow-50 border-b border-yellow-200 text-sm text-yellow-800 mb-4">
    <strong>💡 PENTING SAAT PRINT:</strong> Pastikan <b>Margins: None</b> dan uncheck/jangan centang <b>"Headers & Footers"</b> agar posisi pas di atas dan tidak ada tulisan link URL.
</div>

<div class="no-print mb-4 flex gap-2 px-4">
    <button onclick="window.print()" class="bg-black text-white px-5 py-2 font-bold shadow-lg rounded">
        🖨️ CETAK INVOICE
    </button>
</div>

<div class="invoice-container">
    {{-- Header dengan Logo dan Judul Kompak --}}
    <table style="margin-bottom: 5px;">
        <tr>
            <td width="65%">
                {{-- LOGO DITAMBAHKAN KEMBALI --}}
                @if($logoUrl)
                    <img src="{{ $logoUrl }}" class="header-logo">
                @endif
                
                <div class="text-bold uppercase" style="font-size: 12pt; margin-top: 2px;">{{ $storeName }}</div>
                <div style="font-size: 9pt;">
                    Nota Transaksi Jasa & Suku Cadang<br>
                    Bayar: {{ strtoupper(str_replace('-', ' ', $transaction->payment_method)) }}
                </div>
            </td>
            <td width="35%" class="text-right">
                <div class="text-bold" style="font-size: 14pt;">INVOICE SERVICE</div>
                <table style="font-size: 9pt; width: 100%;">
                    <tr>
                        <td class="text-right">No:</td>
                        <td class="text-bold" style="padding-left: 5px;">{{ $transaction->invoice_number }}</td>
                    </tr>
                    <tr>
                        <td class="text-right">Tgl:</td>
                        <td style="padding-left: 5px;">{{ $transaction->created_at->format('d/m/Y H:i') }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="line-double"></div>

    {{-- Tabel Item --}}
    <table class="item-table">
        <thead>
            <tr>
                <th width="5%" class="text-center">No</th>
                <th width="50%">Deskripsi Item / Jasa</th>
                <th width="10%" class="text-center">Qty</th>
                <th width="15%" class="text-right">Harga</th>
                <th width="20%" class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($transaction->items as $index => $item)
            <tr>
                <td class="text-center" style="border-right: 1pt dashed #000;">{{ $index + 1 }}</td>
                <td style="border-right: 1pt dashed #000; padding-left: 5px;">
                    {{ $item->product?->name ?? 'Jasa Service' }}
                    @if($loop->first)
                        <br><span style="font-size: 8pt; font-style: italic;">Unit: {{ $service->device }}</span>
                    @endif
                </td>
                <td class="text-center" style="border-right: 1pt dashed #000;">{{ $item->quantity }}</td>
                <td class="text-right" style="border-right: 1pt dashed #000; padding-right: 5px;">{{ number_format($item->price, 0, ',', '.') }}</td>
                <td class="text-right text-bold">{{ number_format($item->total, 0, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="line-dashed"></div>

    {{-- Footer Total & Garansi --}}
    <table style="margin-top: 2px;">
        <tr>
            <td width="55%" style="font-size: 8.5pt; padding-right: 15px;">
                @if ($service->warranty_days > 0)
                    <div class="text-bold" style="border: 1.5pt dashed #000; padding: 4px 8px; display: inline-block; margin-bottom: 5px;">
                        GARANSI: {{ $service->warranty_days }} HARI
                    </div>
                @endif
                <p style="margin: 5px 0 0 0;">
                    * Barang dibeli tidak dapat ditukar/dikembalikan.<br>
                    * Klaim garansi wajib menyertakan invoice ini.
                </p>
            </td>
            <td width="45%">
                <table style="width: 100%; font-size: 10pt;">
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
                    <tr>
                        <td class="text-right text-bold">GRAND TOTAL:</td>
                        <td class="text-right text-bold" style="font-size: 11pt;">Rp {{ number_format($transaction->total, 0, ',', '.') }}</td>
                    </tr>
                    <tr><td colspan="2"><div class="line-dashed"></div></td></tr>
                    <tr>
                        <td class="text-right">Bayar:</td>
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

    {{-- Tanda Tangan (Mepet) --}}
    <table style="margin-top: 15px;">
        <tr>
            <td width="33%" class="text-center">
                Hormat Kami,
                <div style="margin-top: 35px; border-bottom: 1px solid #000; width: 70%; margin-left: auto; margin-right: auto;"></div>
                ( Admin )
            </td>
            <td width="34%"></td>
            <td width="33%" class="text-center">
                Customer,
                <div style="margin-top: 35px; border-bottom: 1px solid #000; width: 70%; margin-left: auto; margin-right: auto;"></div>
                ( {{ $service->customer->name }} )
            </td>
        </tr>
    </table>
</div>
</x-app-layout>
