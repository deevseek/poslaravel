<x-app-layout title="Struk Pembayaran">

<style>
/* =====================================================
    FORCE TOP ALIGNMENT
===================================================== */
@media print {
    @page {
        size: A4;
        margin: 0; /* Menghilangkan margin kertas bawaan */
    }

    body {
        margin: 0;
        padding: 0;
        background: #fff !important;
    }

    /* Sembunyikan elemen UI */
    body * { visibility: hidden; }
    
    .receipt-layout, .receipt-layout * {
        visibility: visible;
    }

    .receipt-layout {
        position: absolute;
        left: 0;
        top: 0 !important; /* Memaksa elemen nempel ke paling atas kertas */
        width: 100% !important;
        border: none !important;
        padding: 5mm 10mm 0 10mm !important; /* Padding atas minimal 5mm agar tidak terpotong printer */
        box-sizing: border-box;
    }

    .no-print { display: none !important; }
}

/* =====================================================
    CORE LAYOUT & TYPOGRAPHY
===================================================== */
.receipt-layout {
    margin: 0 auto;
    background: #fff;
    color: #000;
    font-family: 'Courier New', Courier, monospace;
    width: 100%;
}

/* Reset margin tabel agar tidak ada jarak tambahan */
.header-table { 
    width: 100%; 
    border-spacing: 0;
    margin-top: 0; 
    margin-bottom: 5px; 
}

.logo-img {
    height: 45px; /* Sedikit diperkecil agar lebih naik */
    width: auto;
    object-fit: contain;
    margin-right: 12px;
}

.text-bold { font-weight: bold; }
.text-right { text-align: right; }
.line-double { border-bottom: 3px double #000; margin: 4px 0; }
.line-dashed { border-bottom: 1.5pt dashed #000; margin: 4px 0; }

.item-table { width: 100%; border-collapse: collapse; }
.item-table th { border-top: 1.5pt dashed #000; border-bottom: 1.5pt dashed #000; padding: 3px; text-align: left; }
.item-table td { padding: 2px 5px; border-right: 1px dashed #000; }
.item-table td:last-child { border-right: none; }
</style>

<div class="max-w-5xl mx-auto space-y-4 p-4 no-print">
    {{-- Instruksi Penting --}}
    <div class="bg-yellow-100 border-l-4 border-yellow-500 p-4 text-yellow-700">
        <p class="font-bold">⚠️ WAJIB SETTING AGAR TIDAK TURUN KE BAWAH:</p>
        <ol class="list-decimal ml-5 text-sm">
            <li>Klik tombol Cetak.</li>
            <li>Di jendela print, cari <b>"More settings"</b> (Pengaturan lainnya).</li>
            <li>Hapus centang (Uncheck) pada <b>"Headers and footers"</b>.</li>
            <li>Ubah <b>"Margins"</b> menjadi <b>"None"</b>.</li>
        </ol>
    </div>

    <div class="receipt-actions flex gap-2">
        <button onclick="window.print()" class="bg-blue-600 text-white px-8 py-2 font-bold rounded shadow-lg">🖨️ CETAK SEKARANG</button>
    </div>
</div>

<div class="receipt-layout" data-layout data-format="standard">
    <div class="receipt-standard">
        <table class="header-table">
            <tr>
                <td width="65%" style="vertical-align: middle;">
                    <div style="display: flex; align-items: center;">
                        @if($logo)
                            <img src="{{ $logo }}" class="logo-img">
                        @endif
                        <div>
                            <div class="text-bold" style="font-size: 13pt; line-height: 1;">{{ strtoupper($store['name']) }}</div>
                            <div style="font-size: 8pt; line-height: 1.2; margin-top: 2px;">
                                {{ $store['address'] }}<br>
                                Telp: {{ $store['phone'] }}
                            </div>
                        </div>
                    </div>
                </td>
                <td width="35%" class="text-right" style="vertical-align: top;">
                    <div class="text-bold" style="font-size: 11pt;">STRUK PEMBAYARAN</div>
                    <div style="font-size: 8pt; margin-top: 2px;">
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
                    <th width="50%">Deskripsi Produk</th>
                    <th width="10%" class="text-center">Qty</th>
                    <th width="15%" class="text-right">Harga</th>
                    <th width="20%" class="text-right">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($transaction->items as $index => $item)
                <tr style="font-size: 9pt;">
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $item->product?->name }}</td>
                    <td class="text-center">{{ $item->quantity }}</td>
                    <td class="text-right">{{ number_format($item->price, 0, ',', '.') }}</td>
                    <td class="text-right text-bold">{{ number_format($item->total, 0, ',', '.') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <div class="line-dashed"></div>

        <table width="100%" style="font-size: 9pt;">
            <tr>
                <td width="60%" style="font-size: 7.5pt;">
                    * Simpan struk ini sebagai bukti transaksi.
                </td>
                <td width="40%">
                    <table width="100%">
                        <tr>
                            <td class="text-right">Total:</td>
                            <td class="text-right text-bold">Rp {{ number_format($transaction->total, 0, ',', '.') }}</td>
                        </tr>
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
    </div>
</div>

</x-app-layout>
