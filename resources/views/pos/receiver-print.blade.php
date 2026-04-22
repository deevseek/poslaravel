<x-app-layout title="Cetak Penerima POS">

<style>
/* =================================================
    PRINT RESET (TOTAL CONTROL)
================================================== */
@media print {
    @page { margin: 0; }
    .print-container[data-format="standard"] { width: 210mm; }
    .print-container[data-format="thermal80"] { width: 80mm; }
    .print-container[data-format="thermal58"] { width: 58mm; }

    body { margin: 0 !important; padding: 0 !important; background: #fff; }
    body * { visibility: hidden; }
    .print-container, .print-container * { visibility: visible; }

    .print-container {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        padding: 4mm;
        box-sizing: border-box;
    }
    .no-print { display: none !important; }

    /* Pastikan kontainer teks di thermal rata tengah */
    .print-container[data-format="thermal80"] .thermal-header-text,
    .print-container[data-format="thermal58"] .thermal-header-text {
        text-align: center !important;
        width: 100%;
    }
}

/* =================================================
    DESAIN CETAKAN (GLOBAL BOLD)
================================================== */
.print-container {
    font-family: 'Courier New', Courier, monospace;
    font-size: 10pt;
    color: #000;
    line-height: 1.2;
    margin: 0 auto;
    font-weight: bold;
    box-sizing: border-box;
    background: white;
}

.print-container * {
    font-weight: bold !important;
}

.format-content { display: none; }
.print-container[data-format="standard"] .standard-view { display: block; }
.print-container[data-format="thermal80"] .thermal-view { display: block; width: 100%; font-size: 9.5pt; }
.print-container[data-format="thermal58"] .thermal-view { display: block; width: 100%; font-size: 8.5pt; }

table.layout-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
table.layout-table td, table.layout-table th,
.print-container, .print-container * {
    white-space: normal !important;
    word-break: break-word !important;
    overflow-wrap: anywhere !important;
}
table.layout-table td { vertical-align: top; padding: 2px 0; word-wrap: break-word; }

.text-center { text-align: center; }
.text-right { text-align: right; }
.uppercase { text-transform: uppercase; }

.line-dashed { border-bottom: 2pt dashed #000; margin: 8px 0; }
.line-double { border-bottom: 2pt double #000; margin: 12px 0; }

/* Kotak untuk tampilan standar (A4) */
.party-box {
    border: 1px solid #000;
    padding: 3mm;
    min-height: 30mm;
}

.party-title { font-size: 11pt; margin-bottom: 4px; }
.party-line { font-size: 10pt; margin-bottom: 2px; white-space: pre-line; }
</style>

{{-- TOMBOL CETAK & PEMILIH FORMAT --}}
<div class="no-print p-4 bg-gray-800 text-white shadow-xl">
    <div class="max-w-5xl mx-auto flex flex-wrap justify-between items-center gap-4">
        <div class="flex gap-2">
            <button id="format-standard" onclick="switchFormat('standard')" class="bg-gray-600 hover:bg-gray-500 px-4 py-2 rounded text-sm font-bold transition"> Default / A4</button>
            <button id="format-thermal80" onclick="switchFormat('thermal80')" class="bg-gray-600 hover:bg-gray-500 px-4 py-2 rounded text-sm font-bold transition"> Thermal 80mm</button>
            <button id="format-thermal58" onclick="switchFormat('thermal58')" class="bg-gray-600 hover:bg-gray-500 px-4 py-2 rounded text-sm font-bold transition"> Thermal 58mm</button>
        </div>
        <div class="flex items-center gap-4">
            <span class="text-xs italic text-yellow-400 font-bold">*Set Margin: NONE & Headers: OFF</span>
            <a href="{{ route('pos.receipt', $transaction) }}" class="rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-100 transition">Kembali</a>
            <button onclick="window.print()" class="bg-blue-500 hover:bg-blue-400 px-8 py-2 font-bold rounded shadow-lg transition-all"> CETAK</button>
        </div>
    </div>
</div>

<div class="print-container" data-format="thermal80" id="printable-area">
    
    {{-- TAMPILAN STANDARD (A4) --}}
    <div class="format-content standard-view">
        <table class="layout-table">
            <tr>
                <td width="50%" style="padding-right:5px;">
                    <div class="party-box">
                        <div class="party-title">[ PENGIRIM ]</div>
                        <div class="party-line uppercase">{{ $store['name'] ?? '-' }}</div>
                        <div class="party-line">{{ $store['address'] ?? '-' }}</div>
                        <div class="party-line">Telp: {{ $store['phone'] ?? '-' }}</div>
                    </div>
                </td>
                <td width="50%" style="padding-left:5px;">
                    <div class="party-box">
                        <div class="party-title">[ PENERIMA ]</div>
                        <div class="party-line uppercase">{{ $transaction->customer->name }}</div>
                        <div class="party-line">{{ $transaction->customer->address ?? '-' }}</div>
                        <div class="party-line">Telp: {{ $transaction->customer->phone ?? '-' }}</div>
                    </div>
                </td>
            </tr>
        </table>

        <div class="line-dashed" style="margin-top: 15px;"></div>
        <div class="text-center" style="font-size:9pt;">DICETAK: {{ now()->format('d/m/Y H:i') }}</div>
    </div>

    {{-- TAMPILAN THERMAL --}}
    <div class="format-content thermal-view">
        <div class="text-center thermal-header-text">
            <div class="uppercase" style="font-size: 12pt; margin-bottom: 4px;">DETAIL PENERIMA POS</div>
            <div class="line-double" style="margin-bottom: 10px;"></div>
        </div>

        <div style="font-size: 10pt; margin-bottom: 4px;">[ PENGIRIM ]</div>
        <table class="layout-table" style="margin-bottom: 8px;">
            <tr><td width="25%">NAMA</td><td width="5%">:</td><td class="uppercase">{{ $store['name'] ?? '-' }}</td></tr>
            <tr><td>ALAMAT</td><td>:</td><td>{{ $store['address'] ?? '-' }}</td></tr>
            <tr><td>TELP</td><td>:</td><td>{{ $store['phone'] ?? '-' }}</td></tr>
        </table>

        <div class="line-dashed" style="margin-bottom: 10px;"></div>

        <div style="font-size: 10pt; margin-bottom: 4px;">[ PENERIMA ]</div>
        <table class="layout-table" style="margin-bottom: 8px;">
            <tr><td width="25%">NAMA</td><td width="5%">:</td><td class="uppercase">{{ $transaction->customer->name }}</td></tr>
            <tr><td>ALAMAT</td><td>:</td><td>{{ $transaction->customer->address ?? '-' }}</td></tr>
            <tr><td>TELP</td><td>:</td><td>{{ $transaction->customer->phone ?? '-' }}</td></tr>
        </table>

        <div class="line-dashed" style="margin-bottom: 10px;"></div>
        <div class="text-center" style="font-size:8.5pt;">DICETAK: {{ now()->format('d/m/Y H:i') }}</div>
    </div>
</div>

<script>
const ALLOWED_FORMATS = ['standard', 'thermal80', 'thermal58'];

function updateActiveFormatButton(format) {
    ALLOWED_FORMATS.forEach((item) => {
        const button = document.getElementById(`format-${item}`);
        if (button) {
            button.classList.toggle('bg-gray-600', item !== format);
            button.classList.toggle('bg-blue-600', item === format);
            button.classList.toggle('hover:bg-gray-500', item !== format);
            button.classList.toggle('hover:bg-blue-500', item === format);
        }
    });
}

function switchFormat(format) {
    const container = document.getElementById('printable-area');
    container.setAttribute('data-format', format);
    updateActiveFormatButton(format);
}

// Set default format ke Thermal80
window.addEventListener('DOMContentLoaded', () => {
    switchFormat('thermal80');
});
</script>

</x-app-layout>
