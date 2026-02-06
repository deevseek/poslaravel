<x-app-layout title="Cetak Alamat Customer">

<style>
/* =================================================
    PRINT RESET & STYLE (SAMA DENGAN SCRIPT LAIN)
================================================== */
@media print {
    @page { margin: 0; }
    
    /* Deteksi otomatis ukuran kertas */
    .print-container[data-format="standard"] { width: 210mm; }
    .print-container[data-format="thermal80"] { width: 80mm; }
    .print-container[data-format="thermal58"] { width: 58mm; }

    body { margin: 0 !important; padding: 0 !important; background: #fff; }
    body * { visibility: hidden; }
    
    /* Hanya tampilkan container print */
    .print-container, .print-container * { visibility: visible; }

    .print-container {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        padding: 5mm 10mm;
        box-sizing: border-box;
    }
    .no-print { display: none !important; }
    
    /* Hilangkan shadow/border card saat print */
    .print-card { box-shadow: none !important; border: none !important; }
}

/* =================================================
    GLOBAL BOLD & FONT SETTING
================================================== */
.print-container {
    font-family: 'Courier New', Courier, monospace;
    font-size: 10pt;
    color: #000;
    line-height: 1.2;
    margin: 0 auto;
    font-weight: normal; /* Base Bold */
}

/* MEMAKSA SEMUA MENJADI BOLD (Konsisten dengan script lain) */
.print-container * {
    font-weight: bold !important;
}

/* SWITCHER LOGIC */
.format-content { display: none; }
.print-container[data-format="standard"] .standard-view { display: block; }
.print-container[data-format^="thermal"] .thermal-view { display: block; }

/* TABLE UTILS UNTUK THERMAL */
table.layout-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
table.layout-table td { vertical-align: top; padding: 2px 0; word-wrap: break-word; }

/* GARIS */
.line-dashed { border-bottom: 2pt dashed #000; margin: 5px 0; }
.line-double { border-bottom: 4pt double #000; margin: 5px 0; }

/* Font Scaling untuk Thermal Kecil */
.print-container[data-format="thermal58"] { font-size: 8.5pt; }

/* Utility Classes */
.text-center { text-align: center; }
.uppercase { text-transform: uppercase; }
</style>

{{-- TOMBOL NAVIGATION (Style disamakan) --}}
<div class="no-print mb-4 p-4 bg-gray-800 text-white shadow-xl">
    <div class="max-w-5xl mx-auto flex flex-wrap justify-between items-center gap-4">
        <div class="flex gap-2">
            <button onclick="switchFormat('standard')" class="bg-gray-600 hover:bg-gray-500 px-4 py-2 rounded text-sm font-bold">📄 A4</button>
            <button onclick="switchFormat('thermal80')" class="bg-gray-600 hover:bg-gray-500 px-4 py-2 rounded text-sm font-bold">🧾 Thermal 80mm</button>
            <button onclick="switchFormat('thermal58')" class="bg-gray-600 hover:bg-gray-500 px-4 py-2 rounded text-sm font-bold">🧾 Thermal 58mm</button>
            <a href="{{ route('customers.show', $customer) }}" class="bg-white text-gray-800 px-4 py-2 rounded text-sm font-bold hover:bg-gray-200">Kembali</a>
        </div>
        
        <div class="flex items-center gap-4">
            <span class="text-xs italic text-yellow-400 font-bold">*Margins: NONE</span>
            <button onclick="window.print()" class="bg-blue-500 hover:bg-blue-400 px-8 py-2 font-bold rounded shadow-lg transition-all">🖨️ CETAK</button>
        </div>
    </div>
</div>

<div class="print-container" data-format="standard" id="customerPrintBox">
    
    {{-- =================================================
        VIEW 1: STANDARD (A4) - KONTEN ASLI ANDA
    ================================================== --}}
    <div class="format-content standard-view">
        <div class="print-card rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                {{-- Kolom Pengirim --}}
                <div class="space-y-3">
                    <p class="text-xs uppercase text-gray-500" style="margin-bottom: 5px;">Pengirim</p>
                    <p class="text-lg font-semibold text-gray-900 uppercase" style="font-size: 12pt;">{{ $store['name'] }}</p>
                    <p class="text-sm text-gray-700 whitespace-pre-line">{{ $store['address'] ?? '-' }}</p>
                    <p class="text-sm text-gray-700">Telp: {{ $store['phone'] ?? '-' }}</p>
                </div>
                {{-- Kolom Penerima --}}
                <div class="space-y-3">
                    <p class="text-xs uppercase text-gray-500" style="margin-bottom: 5px;">Penerima</p>
                    <p class="text-lg font-semibold text-gray-900 uppercase" style="font-size: 14pt;">{{ $customer->name }}</p>
                    <p class="text-sm text-gray-700 whitespace-pre-line">{{ $customer->address ?? '-' }}</p>
                    <p class="text-sm text-gray-700">Telp: {{ $customer->phone ?? '-' }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- =================================================
        VIEW 2: THERMAL (80/58) - KONTEN ASLI ANDA
    ================================================== --}}
    <div class="format-content thermal-view">
        <div class="line-double"></div>
        
        {{-- Tabel 1: Pengirim (Layout Fixed agar rapi) --}}
        <table class="layout-table">
            <colgroup>
                <col style="width: 30%">
                <col style="width: 5%">
                <col style="width: 65%">
            </colgroup>
            <tr><td>PENGIRIM</td><td>:</td><td>{{ $store['name'] ?? '-' }}</td></tr>
            <tr><td>ALAMAT</td><td>:</td><td>{{ $store['address'] ?? '-' }}</td></tr>
            <tr><td>TELP</td><td>:</td><td>{{ $store['phone'] ?? '-' }}</td></tr>
        </table>

        <div class="line-dashed"></div>

        {{-- Tabel 2: Penerima (Layout Fixed agar rapi) --}}
        <table class="layout-table">
            <colgroup>
                <col style="width: 30%">
                <col style="width: 5%">
                <col style="width: 65%">
            </colgroup>
            <tr><td>PENERIMA</td><td>:</td><td>{{ $customer->name }}</td></tr>
            <tr><td>ALAMAT</td><td>:</td><td>{{ $customer->address ?? '-' }}</td></tr>
            <tr><td>TELP</td><td>:</td><td>{{ $customer->phone ?? '-' }}</td></tr>
        </table>

        <div class="line-dashed"></div>
        
        <div class="text-center" style="font-size: 9pt; margin-top: 8px;">
            DICETAK: {{ now()->format('d/m/Y H:i') }}
        </div>
    </div>

</div>

<script>
function switchFormat(format) {
    document.getElementById('customerPrintBox').setAttribute('data-format', format);
}
</script>

</x-app-layout>
