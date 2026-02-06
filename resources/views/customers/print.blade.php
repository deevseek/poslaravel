<x-app-layout title="Cetak Alamat Customer">

<style>
/* =================================================
    PRINT RESET (TOTAL CONTROL)
================================================== */
@media print {
    @page { margin: 0; }
    
    /* Deteksi otomatis ukuran kertas */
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
        padding: 5mm;
        box-sizing: border-box;
    }
    .no-print { display: none !important; }
}

/* =================================================
    DESAIN LABEL (GLOBAL BOLD)
================================================== */
.print-container {
    font-family: 'Courier New', Courier, monospace;
    font-size: 11pt; /* Font sedikit lebih besar untuk alamat */
    color: #000;
    line-height: 1.2;
    margin: 0 auto;
    font-weight: bold;
}

/* !IMPORTANT: MEMAKSA SEMUA MENJADI BOLD */
.print-container * {
    font-weight: bold !important;
}

/* SWITCHER LOGIC */
.format-content { display: none; }
.print-container[data-format="standard"] .standard-view { display: block; }
.print-container[data-format="thermal80"] .thermal-view { display: block; width: 100%; font-size: 10pt; }
.print-container[data-format="thermal58"] .thermal-view { display: block; width: 100%; font-size: 9pt; }

/* TABLE UTILS */
table.layout-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
table.layout-table td { vertical-align: top; padding: 3px 0; word-wrap: break-word; }

.text-center { text-align: center; }
.text-right { text-align: right; }
.uppercase { text-transform: uppercase; }

/* GARIS TABEL */
.line-dashed { border-bottom: 2pt dashed #000; margin: 8px 0; }
.line-double { border-bottom: 4pt double #000; margin: 8px 0; }
.box-border { border: 2pt solid #000; padding: 10px; margin-bottom: 10px; }

</style>

{{-- TOMBOL CETAK & PEMILIH UKURAN --}}
<div class="no-print mb-4 p-4 bg-gray-800 text-white shadow-xl">
    <div class="max-w-5xl mx-auto flex flex-wrap justify-between items-center gap-4">
        <div class="flex gap-2">
            <button onclick="switchFormat('standard')" class="bg-gray-600 hover:bg-gray-500 px-4 py-2 rounded text-sm font-bold">📄 A4 / Label</button>
            <button onclick="switchFormat('thermal80')" class="bg-gray-600 hover:bg-gray-500 px-4 py-2 rounded text-sm font-bold">🧾 Thermal 80mm</button>
            <button onclick="switchFormat('thermal58')" class="bg-gray-600 hover:bg-gray-500 px-4 py-2 rounded text-sm font-bold">🧾 Thermal 58mm</button>
            <a href="{{ route('customers.show', $customer) }}" class="bg-white text-gray-800 px-4 py-2 rounded text-sm font-bold hover:bg-gray-200">Kembali</a>
        </div>
        
        <div class="flex items-center gap-4">
            <span class="text-xs italic text-yellow-400 font-bold">*Set Margin: NONE</span>
            <button onclick="window.print()" class="bg-blue-500 hover:bg-blue-400 px-8 py-2 font-bold rounded shadow-lg transition-all">🖨️ CETAK</button>
        </div>
    </div>
</div>

<div class="print-container" data-format="standard" id="printable-area">
    
    {{-- =================================================
        VIEW 1: STANDARD (A4 / BESAR)
        Tampilan Kotak Besar seperti Resi Ekspedisi
    ================================================== --}}
    <div class="format-content standard-view">
        <div class="box-border">
            <table class="layout-table">
                <tr>
                    {{-- PENGIRIM --}}
                    <td width="50%" style="border-right: 2pt solid #000; padding-right: 15px;">
                        <div style="font-size: 9pt; margin-bottom: 5px;">DARI / PENGIRIM:</div>
                        <div class="uppercase" style="font-size: 14pt;">{{ $store['name'] }}</div>
                        <div style="font-size: 10pt;">{{ $store['address'] }}</div>
                        <div style="font-size: 10pt;">Telp: {{ $store['phone'] }}</div>
                    </td>
                    {{-- PENERIMA --}}
                    <td width="50%" style="padding-left: 15px;">
                        <div style="font-size: 9pt; margin-bottom: 5px;">KEPADA / PENERIMA:</div>
                        <div class="uppercase" style="font-size: 16pt;">{{ $customer->name }}</div>
                        <div style="font-size: 12pt;">{{ $customer->address ?? '-' }}</div>
                        <div style="font-size: 12pt; margin-top: 5px;">Telp: {{ $customer->phone ?? '-' }}</div>
                    </td>
                </tr>
            </table>
        </div>
        
        <div style="margin-top: 10px; border: 2pt dashed #000; padding: 10px;">
            <div style="font-size: 10pt;">CATATAN PENGIRIMAN:</div>
            <div style="height: 50px;"></div>
        </div>
    </div>

    {{-- =================================================
        VIEW 2: THERMAL (80mm & 58mm)
        Tampilan Vertikal Rapi
    ================================================== --}}
    <div class="format-content thermal-view">
        
        {{-- PENGIRIM (HEADER) --}}
        <div class="text-center">
            <div style="font-size: 8pt;">PENGIRIM:</div>
            <div class="uppercase" style="font-size: 11pt;">{{ $store['name'] }}</div>
            <div style="font-size: 8pt;">{{ $store['phone'] }}</div>
            <div class="line-double"></div>
        </div>

        {{-- PENERIMA (BODY) - MENGGUNAKAN TABEL AGAR RAPI --}}
        <div style="font-size: 9pt; margin-bottom: 5px;">KEPADA / PENERIMA:</div>
        
        <table class="layout-table">
            <colgroup>
                <col style="width: 25%">
                <col style="width: 5%">
                <col style="width: 70%">
            </colgroup>
            <tr>
                <td>NAMA</td>
                <td>:</td>
                <td style="font-size: 12pt;">{{ strtoupper($customer->name) }}</td>
            </tr>
            <tr>
                <td>TELP</td>
                <td>:</td>
                <td style="font-size: 11pt;">{{ $customer->phone ?? '-' }}</td>
            </tr>
            <tr>
                <td>ALAMAT</td>
                <td>:</td>
                <td>{{ strtoupper($customer->address ?? '-') }}</td>
            </tr>
        </table>

        <div class="line-dashed"></div>
        
        {{-- AREA CATATAN KECIL --}}
        <div style="border: 2pt solid #000; padding: 5px; margin-top: 5px;">
            <div style="font-size: 8pt;">CATATAN:</div>
            <br>
            <br>
        </div>

        <div class="text-center" style="font-size: 8pt; margin-top: 10px;">
            Dicetak: {{ now()->format('d/m/Y H:i') }}
        </div>
    </div>
</div>

<script>
function switchFormat(format) {
    document.getElementById('printable-area').setAttribute('data-format', format);
}
</script>

</x-app-layout>
