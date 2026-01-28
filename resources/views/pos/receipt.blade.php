<x-app-layout title="Struk Pembayaran">

<style>
/* =====================================================
   GLOBAL & PRINT RESET
===================================================== */
@media print {
    @page {
        size: A4;
        margin: 4mm; /* Mepet seperti permintaan sebelumnya */
    }

    body {
        margin: 0;
        padding: 0;
        background: #fff !important;
    }

    /* Sembunyikan elemen UI */
    body * { visibility: hidden; }
    
    /* Hanya tampilkan area struk yang dipilih */
    .receipt-layout, .receipt-layout * {
        visibility: visible;
    }

    .receipt-layout {
        position: absolute;
        left: 0;
        top: 0;
        width: 100% !important;
        border: none !important;
        padding: 0 !important;
    }

    .receipt-actions, .no-print { display: none !important; }
}

/* =====================================================
   CORE LAYOUT
===================================================== */
.receipt-layout {
    margin: 0 auto;
    background: #fff;
    color: #000;
    font-family: 'Courier New', Courier, monospace; /* Gaya Dot-Matrix */
    position: relative;
    width: 100%;
}

/* Toggle Visibility berdasarkan format */
.receipt-standard, .receipt-thermal-80, .receipt-thermal-58 { display: none; }
.receipt-layout[data-format="standard"] .receipt-standard { display: block; }
.receipt-layout[data-format="thermal80"] .receipt-thermal-80 { display: block; }
.receipt-layout[data-format="thermal58"] .receipt-thermal-58 { display: block; }

/* Utilities */
.line-dashed { border-bottom: 1.5pt dashed #000; margin: 5px 0; }
.line-double { border-bottom: 3px double #000; margin: 5px 0; }
.text-bold { font-weight: bold; }
.text-right { text-align: right; }
.text-center { text-align: center; }

/* =====================================================
   STANDARD RECEIPT (A4/A5 Style)
===================================================== */
.receipt-standard .header-table {
    width: 100%;
    margin-bottom: 10px;
}

.receipt-standard .item-table {
    width: 100%;
    border-collapse: collapse;
    margin: 10px 0;
}

.receipt-standard .item-table th {
    border-top: 1.5pt dashed #000;
    border-bottom: 1.5pt dashed #000;
    padding: 5px;
    text-align: left;
}

/* GARIS KOLOM VERTIKAL */
.receipt-standard .item-table td {
    padding: 4px 5px;
    border-right: 1px dashed #000; /* Garis kolom tidak hilang */
}
.receipt-standard .item-table td:last-child {
    border-right: none;
}

.receipt-standard .logo-img {
    height: 60px;
    width: auto;
    object-fit: contain;
}

/* Watermark */
.receipt-watermark {
    position: absolute;
    top: 30%;
    left: 50%;
    transform: translate(-50%, -50%) rotate(-15deg);
    font-size: 60pt;
    font-weight: bold;
    color: rgba(0, 0, 0, 0.05);
    z-index: 0;
    pointer-events: none;
    white-space: nowrap;
}

/* =====================================================
   THERMAL STYLE
===================================================== */
.thermal {
    font-family: monospace;
    font-size: 10pt;
    width: 100%;
}
.thermal hr { border-top: 1px dashed #000; }
</style>

@php
$logo = $store['logo']
    ? (Str::startsWith($store['logo'], ['http','https']) ? $store['logo'] : asset($store['logo']))
    : null;
@endphp

<div class="max-w-5xl mx-auto space-y-4 p-4">

    <div class="receipt-actions flex flex-wrap gap-2 no-print">
        <button data-format="standard" class="border px-4 py-2 bg-white hover:bg-gray-100">Standard (A4/A5)</button>
        <button data-format="thermal80" class="border px-4 py-2 bg-white hover:bg-gray-100">Thermal 80mm</button>
        <button data-format="thermal58" class="border px-4 py-2 bg-white hover:bg-gray-100">Thermal 58mm</button>
        <button onclick="window.print()" class="bg-black text-white px-6 py-2 font-bold shadow-lg ml-auto">🖨️ CETAK</button>
    </div>

    <div class="receipt-layout border p-4" data-layout data-format="standard">
        <div class="receipt-watermark">{{ strtoupper($store['name']) }}</div>

        <div class="receipt-standard">
            <table class="header-table">
                <tr>
                    <td width="15%">
                        @if($logo)
                            <img src="{{ $logo }}" class="logo-img">
                        @endif
                    </td>
                    <td width="45%">
                        <div class="text-bold" style="font-size: 14pt;">{{ strtoupper($store['name']) }}</div>
                        <div style="font-size: 9pt;">
                            {{ $store['address'] }}<br>
                            Telp/WA: {{ $store['phone'] }}
                        </div>
                    </td>
                    <td width="40%" class="text-right">
                        <div class="text-bold" style="font-size: 12pt;">STRUK PEMBAYARAN</div>
                        <div style="font-size: 9pt;">
                            No: {{ $transaction->invoice_number }}<br>
                            Tgl: {{ $transaction->created_at->format('d/m/Y H:i') }}<br>
                            Kasir: {{ Auth::user()->name ?? '-' }}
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
                    <tr>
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

            <table width="100%">
                <tr>
                    <td width="60%" style="font-size: 8pt; vertical-align: bottom;">
                        * Barang yang sudah dibeli tidak dapat ditukar/dikembalikan.<br>
                        * Simpan struk ini sebagai bukti pembayaran yang sah.
                    </td>
                    <td width="40%">
                        <table width="100%">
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
                                <td class="text-right text-bold" style="font-size: 11pt;">TOTAL :</td>
                                <td class="text-right text-bold" style="font-size: 11pt;">Rp {{ number_format($transaction->total, 0, ',', '.') }}</td>
                            </tr>
                            <tr><td colspan="2"><div class="line-dashed"></div></td></tr>
                            <tr>
                                <td class="text-right">Bayar ({{ strtoupper($transaction->payment_method) }}) :</td>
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

            <div class="text-center" style="margin-top: 30px; font-size: 9pt;">
                --- Terima Kasih Atas Kunjungan Anda ---
            </div>
        </div>

        <div class="receipt-thermal-80 thermal text-center">
            @if($logo)<img src="{{ $logo }}" style="width: 40mm; margin-bottom: 5px;">@endif
            <div class="text-bold">{{ strtoupper($store['name']) }}</div>
            <div>{{ $store['phone'] }}</div>
            <hr>
            <div class="text-left">
                Inv: {{ $transaction->invoice_number }}<br>
                Tgl: {{ $transaction->created_at->format('d/m/Y H:i') }}
            </div>
            <hr>
            @foreach($transaction->items as $item)
                <div class="text-left">{{ $item->product?->name }}</div>
                <div style="display:flex; justify-content:space-between">
                    <span>{{ $item->quantity }} x {{ number_format($item->price) }}</span>
                    <span>{{ number_format($item->total) }}</span>
                </div>
            @endforeach
            <hr>
            <div style="display:flex; justify-content:space-between; font-weight:bold">
                <span>TOTAL</span>
                <span>{{ number_format($transaction->total) }}</span>
            </div>
            <div style="margin-top: 10px;">TERIMA KASIH</div>
        </div>

        <div class="receipt-thermal-58 thermal text-center" style="font-size: 9pt;">
            <div class="text-bold">{{ strtoupper($store['name']) }}</div>
            <hr>
            @foreach($transaction->items as $item)
                <div class="text-left">{{ Str::limit($item->product?->name, 20) }}</div>
                <div style="display:flex; justify-content:space-between">
                    <span>{{ $item->quantity }}x</span>
                    <span>{{ number_format($item->total) }}</span>
                </div>
            @endforeach
            <hr>
            <div style="display:flex; justify-content:space-between; font-weight:bold">
                <span>TOTAL</span>
                <span>{{ number_format($transaction->total) }}</span>
            </div>
        </div>

    </div>
</div>

<script>
const layout = document.querySelector('[data-layout]');
document.querySelectorAll('[data-format]').forEach(btn => {
    btn.onclick = () => {
        layout.dataset.format = btn.dataset.format;
    };
});
</script>

</x-app-layout>
