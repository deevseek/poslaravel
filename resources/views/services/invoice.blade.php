<x-app-layout :title="'Invoice Service ' . $service->service_number">
<style>
/* =================================================
   RESET & PRINT SETUP (WAJIB)
================================================== */
@media print {
    @page {
        size: A4; 
        margin: 4mm; /* Margin tipis agar mepet */
    }
    
    body {
        margin: 0;
        padding: 0;
        background: #fff;
    }

    /* Sembunyikan elemen UI */
    body * { visibility: hidden; }
    
    /* Hanya tampilkan area print */
    .invoice-container, .invoice-container * {
        visibility: visible;
    }

    .invoice-container {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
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
    line-height: 1.2;
    width: 100%;
    position: relative;
}

table {
    width: 100%;
    border-collapse: collapse;
}

td {
    vertical-align: top;
    padding: 2px 0;
}

/* Utilities */
.text-bold { font-weight: bold; }
.text-center { text-align: center; }
.text-right { text-align: right; }
.uppercase { text-transform: uppercase; }

/* Garis-garis */
.line-dashed { border-bottom: 2px dashed #000; margin: 5px 0; }
.line-double { border-bottom: 3px double #000; margin: 5px 0; }

/* Logo */
.header-logo {
    width: 50px;
    height: 50px;
    object-fit: contain;
    float: left;
    margin-right: 10px;
}

/* Tabel Item dengan Garis Kolom */
.item-table th {
    border-top: 2px dashed #000;
    border-bottom: 2px dashed #000;
    padding: 5px 2px;
    text-align: left;
}

.item-table td {
    padding: 4px 2px;
    /* border-right: 1px dashed #000; <- Opsional jika ingin garis vertikal penuh */
}

/* Watermark */
.watermark {
    position: absolute;
    top: 30%;
    left: 50%;
    transform: translate(-50%, -50%) rotate(-15deg);
    font-size: 60pt;
    font-weight: 900;
    color: rgba(0, 0, 0, 0.05);
    z-index: -1;
    pointer-events: none;
    white-space: nowrap;
}
</style>

{{-- TOMBOL CETAK --}}
<div class="no-print mb-4 flex gap-2 p-4">
    <button onclick="window.print()" class="bg-black text-white px-5 py-2 font-bold shadow-lg">
        🖨️ CETAK INVOICE
    </button>
</div>

<div class="invoice-container">
    <div class="watermark">{{ strtoupper($storeName) }}</div>

    <div class="text-center text-bold" style="font-size: 14pt; margin-bottom: 10px;">
        INVOICE SERVICE
    </div>

    <table>
        <tr>
            <td width="60%">
                {{-- Asumsi $storeLogo tersedia atau gunakan variabel yang sama dengan sebelumnya --}}
                <div class="text-bold uppercase" style="font-size: 11pt">{{ $storeName }}</div>
                <div style="font-size: 9pt;">
                    Nota Transaksi Jasa & Suku Cadang<br>
                    Metode: {{ strtoupper(str_replace('-', ' ', $transaction->payment_method)) }}
                </div>
            </td>
            <td width="40%" class="text-right">
                <table style="font-size: 9pt;">
                    <tr>
                        <td class="text-right">No. Invoice</td>
                        <td width="5%">:</td>
                        <td class="text-bold">{{ $transaction->invoice_number }}</td>
                    </tr>
                    <tr>
                        <td class="text-right">Tanggal</td>
                        <td>:</td>
                        <td>{{ $transaction->created_at->format('d/m/Y H:i') }}</td>
                    </tr>
                    <tr>
                        <td class="text-right">Customer</td>
                        <td>:</td>
                        <td>{{ $service->customer->name }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="line-double"></div>

    <table class="item-table">
        <thead>
            <tr>
                <th width="5%">No</th>
                <th width="50%">Deskripsi Item / Jasa</th>
                <th width="10%" class="text-center">Qty</th>
                <th width="15%" class="text-right">Harga</th>
                <th width="20%" class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($transaction->items as $index => $item)
            <tr>
                <td class="text-center" style="border-right: 2px dashed #000;">{{ $index + 1 }}</td>
                <td style="border-right: 2px dashed #000; padding-left: 5px;">
                    {{ $item->product?->name ?? 'Jasa Service' }}
                    @if($loop->first)
                        <br><span style="font-size: 8pt; font-style: italic;">Unit: {{ $service->device }}</span>
                    @endif
                </td>
                <td class="text-center" style="border-right: 2px dashed #000;">{{ $item->quantity }}</td>
                <td class="text-right" style="border-right: 2px dashed #000; padding-right: 5px;">{{ number_format($item->price, 0, ',', '.') }}</td>
                <td class="text-right" class="text-bold">{{ number_format($item->total, 0, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="line-dashed"></div>

    <table>
        <tr>
            <td width="60%" style="font-size: 8pt; padding-right: 20px;">
                @if ($service->warranty_days > 0)
                    <div class="text-bold" style="border: 2px dashed #000; padding: 5px; display: inline-block;">
                        GARANSI BERLAKU: {{ $service->warranty_days }} HARI
                    </div>
                @endif
                <p style="margin-top: 5px;">
                    * Barang yang sudah dibeli tidak dapat ditukar/dikembalikan.<br>
                    * Klaim garansi wajib menyertakan invoice ini.
                </p>
            </td>
            <td width="40%">
                <table style="width: 100%;">
                    <tr>
                        <td class="text-right">Subtotal :</td>
                        <td class="text-right">Rp {{ number_format($transaction->subtotal, 0, ',', '.') }}</td>
                    </tr>
                    @if($transaction->discount > 0)
                    <tr>
                        <td class="text-right">Diskon :</td>
                        <td class="text-right">(- {{ number_format($transaction->discount, 0, ',', '.') }})</td>
                    </tr>
                    @endif
                    <tr>
                        <td class="text-right text-bold">GRAND TOTAL :</td>
                        <td class="text-right text-bold">Rp {{ number_format($transaction->total, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td colspan="2"><div class="line-dashed"></div></td>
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

    <table style="margin-top: 30px;">
        <tr>
            <td width="33%" class="text-center">
                Hormat Kami,
                <div style="margin-top: 40px; border-bottom: 1px solid #000; width: 70%; margin: 40px auto 5px auto;"></div>
                ( Admin )
            </td>
            <td width="34%"></td>
            <td width="33%" class="text-center">
                Customer,
                <div style="margin-top: 40px; border-bottom: 1px solid #000; width: 70%; margin: 40px auto 5px auto;"></div>
                ( {{ $service->customer->name }} )
            </td>
        </tr>
    </table>

    <div class="text-center" style="font-size: 8pt; margin-top: 20px; color: #666;">
        --- Terima Kasih Telah Mempercayakan Servis Anda Kepada Kami ---
    </div>
</div>
</x-app-layout>
