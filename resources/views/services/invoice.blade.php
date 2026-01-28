<x-app-layout :title="'Invoice Service ' . $service->service_number">
<style>
/* =================================================
    RESET & PRINT SETUP
================================================== */
@media print {
    @page {
        size: A4; 
        margin: 0; /* Menghapus margin default browser */
    }
    
    body {
        margin: 0;
        padding: 0;
        background: #fff;
    }

    /* Sembunyikan elemen UI */
    body * { visibility: hidden; }
    
    /* Paksa posisi container ke titik nol */
    .invoice-container, .invoice-container * {
        visibility: visible;
    }

    .invoice-container {
        position: absolute;
        left: 0;
        top: 0 !important; /* Paksa nempel ke atas */
        width: 100%;
        padding: 5mm 10mm; /* Padding internal agar tidak terpotong printer */
        box-sizing: border-box;
    }

    .no-print { display: none !important; }
}

/* =================================================
    DESAIN INVOICE (Nota Style)
================================================== */
.invoice-container {
    font-family: 'Courier New', Courier, monospace;
    font-size: 10pt;
    color: #000;
    line-height: 1.1; /* Dipersempit agar lebih rapat */
    width: 100%;
}

table {
    width: 100%;
    border-collapse: collapse;
}

td {
    vertical-align: top;
    padding: 1px 0; /* Rapatkan padding antar baris */
}

/* Utilities */
.text-bold { font-weight: bold; }
.text-center { text-align: center; }
.text-right { text-align: right; }
.uppercase { text-transform: uppercase; }

/* Garis-garis lebih tegas */
.line-dashed { border-bottom: 1.5pt dashed #000; margin: 4px 0; }
.line-double { border-bottom: 3px double #000; margin: 4px 0; }

/* Tabel Item */
.item-table th {
    border-top: 1.5pt dashed #000;
    border-bottom: 1.5pt dashed #000;
    padding: 4px 2px;
    text-align: left;
}

.item-table td {
    padding: 3px 2px;
}
</style>

{{-- NOTIFIKASI SETTING (Hanya tampil di layar) --}}
<div class="no-print p-4 bg-yellow-100 border-b border-yellow-300 text-sm text-yellow-800">
    <strong>💡 Tips Print:</strong> Pada pengaturan print, pastikan <b>Margins: None</b> dan <b>Headers & Footers: Unchecked (Jangan dicentang)</b> agar nota tidak turun ke bawah.
</div>

<div class="no-print mb-4 flex gap-2 p-4">
    <button onclick="window.print()" class="bg-black text-white px-5 py-2 font-bold shadow-lg rounded">
        🖨️ CETAK INVOICE
    </button>
</div>

<div class="invoice-container">
    <div class="watermark">{{ strtoupper($storeName) }}</div>

    {{-- Header dibuat lebih ringkas --}}
    <table style="margin-bottom: 5px;">
        <tr>
            <td width="60%">
                <div class="text-bold uppercase" style="font-size: 12pt">{{ $storeName }}</div>
                <div style="font-size: 8.5pt;">
                    Nota Transaksi Jasa & Suku Cadang<br>
                    Metode Bayar: {{ strtoupper(str_replace('-', ' ', $transaction->payment_method)) }}
                </div>
            </td>
            <td width="40%" class="text-right">
                <div class="text-bold" style="font-size: 14pt;">INVOICE SERVICE</div>
                <table style="font-size: 9pt; width: 100%;">
                    <tr>
                        <td class="text-right">No. Inv:</td>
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

    {{-- Footer/Total --}}
    <table style="margin-top: 2px;">
        <tr>
            <td width="55%" style="font-size: 8pt; padding-right: 20px;">
                @if ($service->warranty_days > 0)
                    <div class="text-bold" style="border: 1.5pt dashed #000; padding: 3px 6px; display: inline-block; margin-bottom: 5px;">
                        GARANSI: {{ $service->warranty_days }} HARI
                    </div>
                @endif
                <p>
                    * Barang yang sudah dibeli tidak dapat ditukar/dikembalikan.<br>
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
                        <td class="text-right text-bold">Rp {{ number_format($transaction->total, 0, ',', '.') }}</td>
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

    {{-- Tanda Tangan dibuat lebih mepet --}}
    <table style="margin-top: 15px;">
        <tr>
            <td width="33%" class="text-center">
                Hormat Kami,
                <div style="margin-top: 30px; border-bottom: 1px solid #000; width: 70%; margin-left: auto; margin-right: auto;"></div>
                ( Admin )
            </td>
            <td width="34%"></td>
            <td width="33%" class="text-center">
                Customer,
                <div style="margin-top: 30px; border-bottom: 1px solid #000; width: 70%; margin-left: auto; margin-right: auto;"></div>
                ( {{ $service->customer->name }} )
            </td>
        </tr>
    </table>
</div>
</x-app-layout>
