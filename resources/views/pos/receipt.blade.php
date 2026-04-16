<x-app-layout title="Invoice Pembayaran">

<style>
/* =====================================================
    PENGATURAN PRINTING
===================================================== */
@media print {
    @page { margin: 0; }
    
    /* Ukuran Dinamis Berdasarkan Format */
    .receipt-layout[data-format="standard"] { width: 210mm; }
    .receipt-layout[data-format="thermal80"] { width: 80mm; }
    .receipt-layout[data-format="thermal58"] { width: 58mm; }

    html, body, main, div[class*="py-"], div[class*="max-w-"] { 
        margin: 0 !important; 
        padding: 0 !important; 
    }

    body * { visibility: hidden; }
    
    .receipt-layout, .receipt-layout * {
        visibility: visible;
    }

    .receipt-layout {
        position: absolute;
        left: 0;
        top: 0 !important; 
        width: 100% !important;
        border: none !important;
        padding: 5mm 10mm; 
        box-sizing: border-box;
    }

    .receipt-layout[data-format^="thermal"] {
        padding: 5mm 4mm !important;
    }

    .no-print { display: none !important; }
}

/* =====================================================
    TAMPILAN LAYAR (PREVIEW) & GLOBAL BOLD
===================================================== */
.receipt-layout {
    margin: 0 auto;
    background: #fff;
    color: #000;
    font-family: 'Courier New', Courier, monospace;
    font-weight: bold; /* SEMUA TEXT JADI BOLD */
}

/* Memastikan semua elemen di dalam kontainer mewarisi ketebalan font */
.receipt-layout table, 
.receipt-layout td, 
.receipt-layout th, 
.receipt-layout div, 
.receipt-layout span {
    font-weight: bold !important;
}

.receipt-layout table td,
.receipt-layout table th,
.receipt-layout div,
.receipt-layout span {
    white-space: normal !important;
    word-break: break-word !important;
    overflow-wrap: anywhere !important;
}

.header-table { width: 100%; border-spacing: 0; }
.item-table { width: 100%; border-collapse: collapse; margin-top: 5px; }
.item-table th { border-top: 2pt solid #000; border-bottom: 2pt solid #000; padding: 4px; text-align: left; }
.item-table td { padding: 4px 5px; border-right: 1px dashed #000; word-break: break-word !important; overflow-wrap: anywhere !important; white-space: normal !important; }
.item-table td:last-child { border-right: none; }

.line-dashed { border-bottom: 2pt dashed #000; margin: 4px 0; }
.line-double { border-bottom: 4px double #000; margin: 4px 0; }

.text-right { text-align: right; }
.text-center { text-align: center; }
.logo-img { height: 50px; width: auto; }

/* =====================================================
    LOGIKA CENTERING UNTUK THERMAL
===================================================== */
.thermal-only { display: none; }

.receipt-layout[data-format^="thermal"] .header-wrapper {
    display: block !important;
    text-align: center !important;
}

.receipt-layout[data-format^="thermal"] .logo-img {
    margin: 0 auto 5px auto !important;
    display: block;
}

.receipt-layout[data-format^="thermal"] .standard-only { display: none; }
.receipt-layout[data-format^="thermal"] .thermal-only { display: block; }

/* Penyesuaian font agar tetap tajam di 58mm */
.receipt-layout[data-format="thermal58"] { font-size: 9pt; }

/* Gaya Tombol */
.btn-format { @apply px-4 py-2 bg-gray-700 text-white rounded font-bold text-xs hover:bg-gray-600 transition; }
.btn-print { @apply px-8 py-2 bg-blue-700 text-white rounded font-bold shadow-lg hover:bg-blue-600 transition; }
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


@php
    $waReviewLink = $whatsAppReviewNotification['web_link'] ?? $whatsAppReviewNotification['link'] ?? null;
@endphp

<div class="no-print px-4 pb-4 bg-gray-800">
    @if ($waReviewLink)
        <a href="{{ $waReviewLink }}"
           target="_blank"
           class="inline-flex items-center rounded bg-green-600 px-4 py-2 text-xs font-bold text-white shadow hover:bg-green-500 transition">
            Kirim WA Review Penjualan
        </a>
        @if (! ($whatsAppReviewNotification['google_review_url'] ?? null))
            <p class="mt-2 text-xs text-yellow-300">Link Google Review belum diisi di modul Setting.</p>
        @endif
    @else
        <p class="text-xs text-yellow-300">Nomor WhatsApp customer belum tersedia untuk kirim link review.</p>
    @endif
</div>

<div class="receipt-layout" data-format="standard" id="receiptBox">
    <table class="header-table">
        <tr>
            <td width="60%" style="vertical-align: middle;">
                <div class="header-wrapper" style="display: flex; align-items: center;">
                    @php
                        $logo = $store['logo'] 
                            ? (Str::startsWith($store['logo'], ['http','https']) ? $store['logo'] : asset($store['logo'])) 
                            : null;
                    @endphp
                    @if($logo)
                        <img src="{{ $logo }}" class="logo-img" style="margin-right: 12px;">
                    @endif
                    <div>
                        <div style="font-size: 14pt; line-height: 1;">{{ strtoupper($store['name'] ?? 'INDOCOM') }}</div>
                        <div style="font-size: 9pt; line-height: 1.2; margin-top: 4px;">
                            {{ $store['address'] ?? 'Alamat' }}<br>
                            WA: {{ $store['phone'] ?? '-' }}
                        </div>
                    </div>
                </div>
            </td>
            <td width="40%" class="text-right standard-only" style="vertical-align: top;">
                <div style="font-size: 12pt;">INVOICE</div>
                <div style="font-size: 9pt;">
                    No: {{ $transaction->invoice_number }}<br>
                    Tgl: {{ $transaction->created_at->format('d/m/Y H:i') }}
                </div>
            </td>
        </tr>
    </table>

    <div class="thermal-only text-center" style="margin-top: 10px; border-top: 2pt dashed #000; padding-top: 5px;">
        <div style="font-size: 11pt;">STRUK PEMBAYARAN</div>
        <div>No: {{ $transaction->invoice_number }}</div>
        <div>Tgl: {{ $transaction->created_at->format('d/m/Y H:i') }}</div>
    </div>

    <div class="line-double"></div>

    <table class="item-table">
        <thead>
            <tr>
                <th width="12%" class="text-center">QTY</th>
                <th width="48%">DESKRIPSI</th>
                <th width="40%" class="text-right">TOTAL</th>
            </tr>
        </thead>
        <tbody>
            @foreach($transaction->items as $index => $item)
            <tr style="font-size: 10pt;">
                <td class="text-center">{{ $item->quantity }}</td>
                <td>{{ strtoupper($item->product?->name ?? 'Item') }}</td>
                <td class="text-right">{{ number_format($item->total, 0, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    @php
        $warrantyItems = $transaction->items->filter(fn ($item) => ($item->product?->warranty_days ?? 0) > 0);
    @endphp
    @if ($warrantyItems->isNotEmpty())
        <div class="line-dashed"></div>

        <div style="font-size: 9pt;">
            @foreach ($warrantyItems as $item)
                @php
                    $warrantyDays = (int) ($item->product?->warranty_days ?? 0);
                    $expiryDate = $transaction->created_at->copy()->addDays($warrantyDays);
                @endphp
                GARANSI {{ strtoupper($item->product?->name ?? 'ITEM') }}: {{ $warrantyDays }} HARI<br>
                S/D: {{ $expiryDate->translatedFormat('d F Y') }}<br>
            @endforeach
        </div>
    @endif

    <div class="line-dashed"></div>

    <table width="100%">
        <tr>
            <td width="40%" class="standard-only" style="font-size: 8.5pt; vertical-align: top;">
                * Barang yang sudah dibeli tidak dapat ditukar.<br>
                * Simpan struk sebagai bukti sah.
            </td>
            <td width="60%">
                <table width="100%" style="font-size: 11pt;">
                    <tr>
                        <td class="text-right">SUBTOTAL :</td>
                        <td class="text-right">Rp {{ number_format($transaction->subtotal, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td class="text-right">DISKON :</td>
                        <td class="text-right">Rp {{ number_format($transaction->discount, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td class="text-right">PPN {{ number_format($transaction->tax_rate ?? 0, 0, ',', '.') }}% :</td>
                        <td class="text-right">Rp {{ number_format($transaction->tax_amount ?? 0, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td class="text-right">TOTAL :</td>
                        <td class="text-right">Rp {{ number_format($transaction->total, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td class="text-right">BAYAR :</td>
                        <td class="text-right">Rp {{ number_format($transaction->paid_amount, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td class="text-right">KEMBALI:</td>
                        <td class="text-right">Rp {{ number_format($transaction->change_amount, 0, ',', '.') }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <table width="100%" class="standard-only" style="margin-top: 12mm;">
        <tr>
            <td width="50%" class="text-center" style="font-size: 10pt;">HORMAT KAMI,<br><br><br><br>( ADMIN )</td>
            <td width="50%" class="text-center" style="font-size: 10pt;">CUSTOMER,<br><br><br><br>( {{ strtoupper($transaction->customer->name ?? 'NAMA CUSTOMER') }} )</td>
        </tr>
    </table>

    <div class="text-center" style="margin-top: 10mm; font-size: 10pt;">
        --- TERIMA KASIH TELAH BERBELANJA ---
        <div class="thermal-only" style="font-size: 8pt; margin-top: 6px;">
            BARANG YANG SUDAH DIBELI<br>TIDAK DAPAT DITUKAR.
        </div>
    </div>
</div>

<script>
function setFormat(format) {
    const box = document.getElementById('receiptBox');
    box.setAttribute('data-format', format);
}
</script>

</x-app-layout>
