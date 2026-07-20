<x-app-layout :title="'Tanda Terima Servis'">

@php
    $receiptTermLines = $receiptTermLines ?? App\Models\Setting::warrantyTermLines(App\Models\Setting::SERVICE_RECEIPT_TERMS);
@endphp

<style>
/* =================================================
    PRINT RESET (TOTAL CONTROL)
================================================== */
@media print {
    @page { margin: 0; }
    
    /* Deteksi otomatis ukuran kertas berdasarkan data-format */
    .print-container[data-format="standard"] { width: 210mm !important; }
    .print-container[data-format="thermal80"] { width: 76mm !important; }
    .print-container[data-format="thermal58"] { width: 58mm !important; }

    body { margin: 0 !important; padding: 0 !important; background: #fff; }
    body * { visibility: hidden; }
    
    .print-container, .print-container * { visibility: visible; }

    .print-container {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        padding: 4mm; /* Margin sedikit dikurangi agar muat lebih banyak */
        box-sizing: border-box;
    }

    .print-container[data-format="thermal80"] {
        padding: 2mm !important;
    }

    .print-container[data-format="thermal58"] {
        padding: 1.5mm !important;
    }
    .no-print { display: none !important; }

    .print-container[data-format="thermal80"] .header-logo,
    .print-container[data-format="thermal58"] .header-logo {
        float: none !important;
        display: block !important;
        margin: 0 auto 5px auto !important;
        text-align: center;
    }

    .print-container[data-format="thermal80"] .thermal-header-text,
    .print-container[data-format="thermal58"] .thermal-header-text {
        text-align: center !important;
        width: 100%;
    }
}

@media print and (max-width: 90mm) {
    .print-container {
        width: 76mm !important;
        padding: 2mm !important;
    }

    .print-container .standard-view { display: none !important; }
    .print-container .thermal-view {
        display: block !important;
        width: 100% !important;
        font-size: 9.5pt !important;
    }

    .print-container .header-logo {
        float: none !important;
        display: block !important;
        margin: 0 auto 5px auto !important;
    }

    .print-container .thermal-header-text {
        text-align: center !important;
        width: 100% !important;
    }
}

@media print and (max-width: 65mm) {
    .print-container {
        width: 58mm !important;
        padding: 1.5mm !important;
    }

    .print-container .thermal-view {
        font-size: 8.5pt !important;
    }
}

/* =================================================
    DESAIN NOTA (GLOBAL BOLD)
================================================== */
.print-container {
    font-family: 'Courier New', Courier, monospace;
    font-size: 10pt;
    color: #000;
    line-height: 1.1;
    margin: 0 auto;
    font-weight: bold; /* Base Bold */
}

/* !IMPORTANT: MEMAKSA SEMUA ELEMEN JADI BOLD */
.print-container * {
    font-weight: bold !important;
}

/* SWITCHER LOGIC */
.format-content { display: none; }
.print-container[data-format="standard"] .standard-view { display: block; }
.print-container[data-format="thermal80"] .thermal-view { display: block; width: 100%; font-size: 9.5pt; }
.print-container[data-format="thermal58"] .thermal-view { display: block; width: 100%; font-size: 8.5pt; }

/* TABLE UTILS */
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

/* GARIS DIPERTEBAL AGAR IMBANG DENGAN TEKS BOLD */
.line-dashed { border-bottom: 2pt dashed #000; margin: 5px 0; }
.line-double { border-bottom: 4pt double #000; margin: 5px 0; }

.header-logo { 
    width: 75px; 
    height: 75px; 
    object-fit: contain; 
    float: left; 
    margin-right: 12px; 
}
.dots-fill { border-bottom: 1.5pt dashed #000; display: block; width: 100%; height: 12px; margin-bottom: 4px; }
</style>

{{-- TOMBOL CETAK & PEMILIH UKURAN --}}
<div class="no-print mb-4 p-4 bg-gray-800 text-white shadow-xl">
    <div class="max-w-5xl mx-auto flex flex-wrap justify-between items-center gap-4">
        <div class="flex gap-2">
            <button id="format-standard" onclick="switchFormat('standard')" class="bg-gray-600 hover:bg-gray-500 px-4 py-2 rounded text-sm font-bold transition">📄 Default / A4</button>
            <button id="format-thermal80" onclick="switchFormat('thermal80')" class="bg-gray-600 hover:bg-gray-500 px-4 py-2 rounded text-sm font-bold transition">🧾 Thermal 80mm</button>
            <button id="format-thermal58" onclick="switchFormat('thermal58')" class="bg-gray-600 hover:bg-gray-500 px-4 py-2 rounded text-sm font-bold transition">🧾 Thermal 58mm</button>
        </div>
        
        <div class="flex items-center gap-4">
            <span class="text-xs italic text-yellow-400 font-bold">*Set Margin: NONE & Headers: OFF</span>
            <button onclick="window.print()" class="bg-blue-500 hover:bg-blue-400 px-8 py-2 font-bold rounded shadow-lg transition-all">🖨️ CETAK NOTA</button>
        </div>
    </div>
</div>

<div class="print-container" data-format="standard" id="printable-area">
    
    {{-- =================================================
        VIEW 1: STANDARD (A4)
    ================================================== --}}
    <div class="format-content standard-view">
        <table class="layout-table">
            <tr>
                <td width="65%">
                    <div style="display: flex; align-items: flex-start;">
                        @if($store['logo'])
                            <div style="flex-shrink: 0; margin-right: 15px;">
                                <img src="{{ asset($store['logo']) }}" class="header-logo" style="width: 80px; height: 80px;">
                            </div>
                        @endif
                        <div style="flex-grow: 1;">
                            <div class="uppercase" style="font-size: 16pt; line-height: 1.2; margin-bottom: 2px; white-space: nowrap;">{{ $store['name'] }}</div>
                            <div style="font-size: 10pt; line-height: 1.3;">
                                <div style="margin-bottom: 2px;">{{ $store['address'] }}</div>
                                <div style="display: block;">Telp/WA: {{ $store['phone'] }}</div>
                            </div>
                        </div>
                    </div>
                </td>
                <td width="35%" class="text-right">
                    <div style="font-size: 14pt; margin-bottom: 2px;">TANDA TERIMA SERVIS</div>
                    <table style="width: 100%; font-size: 9pt;">
                        <tr><td class="text-right">No:</td><td class="text-right">{{ $service->service_number }}</td></tr>
                        <tr><td class="text-right">Tgl:</td><td class="text-right">{{ $service->created_at->format('d/m/Y') }}</td></tr>
                    </table>
                </td>
            </tr>
        </table>
        <div class="line-double"></div>
        <table class="layout-table" style="margin-top: 5px;">
            <tr>
                <td width="55%" style="border-right: 2pt dashed #000; padding-right: 10px;">
                    <div style="font-size: 10pt; margin-bottom: 3px;">[ DATA BARANG SERVIS ]</div>
                    <table style="width: 100%; font-size: 10pt;">
                        <tr><td width="90px">Barang</td><td>: {{ strtoupper($service->device) }}</td></tr>
                        <tr><td>Model/Seri</td><td>: {{ strtoupper($service->model ?? '-') }}</td></tr>
                        <tr><td>S/N</td><td>: {{ strtoupper($service->serial_number ?? '-') }}</td></tr>
                        <tr><td>Teknisi</td><td>: {{ strtoupper($service->technician_name ?? '-') }}</td></tr>
                        <tr><td>Kelengkapan</td><td>: {{ $service->accessories ?? '-' }}</td></tr>
                        <tr><td>Kerusakan</td><td>: <span>{{ strtoupper($service->complaint) }}</span></td></tr>
                        <tr><td>Uang Muka</td><td>: Rp {{ number_format($service->deposit ?? 0,0,',','.') }}</td></tr>
                    </table>
                </td>
                <td width="45%" style="padding-left: 10px;">
                    <div style="font-size: 10pt;">Estimasi Biaya & Sparepart:</div>
                    <div class="dots-fill"></div><div class="dots-fill"></div>
                    <div style="margin-top: 8px;">
                        <span style="font-size: 10pt;">Keterangan / Catatan:</span>
                        <div class="dots-fill"></div><div class="dots-fill"></div>
                    </div>
                </td>
            </tr>
        </table>
        <div class="line-dashed"></div>
        <table class="layout-table" style="margin-top: 5px;">
            <tr>
                <td width="15%" class="text-center">
                    <img src="{{ $progressQrUrl }}" style="width: 60px; height: 60px; border: 1.5pt solid #000;">
                    <div style="font-size: 8pt;">Status</div>
                </td>
                <td width="70%" style="padding: 0 10px;">
                    <div style="font-size: 8pt; border: 1.5pt dashed #000; padding: 4px;">
                        <strong>SYARAT & KETENTUAN:</strong><br>
                        @foreach($receiptTermLines as $index => $termLine)
                            {{ $index + 1 }}. {{ $termLine }}@if(! $loop->last)<br>@endif
                        @endforeach
                    </div>
                </td>
                <td width="15%" class="text-center">
                    <img src="{{ $trackingQrUrl ?? $progressQrUrl }}" style="width: 60px; height: 60px; border: 1.5pt solid #000;">
                    <div style="font-size: 8pt;">Tracking</div>
                </td>
            </tr>
        </table>
        <table class="layout-table" style="margin-top: 15px;">
            <tr>
                <td width="33%" class="text-center">Penerima,<br><br><br><div>({{ Auth::user()->name ?? 'Admin' }})</div></td>
                <td width="34%" class="text-center" style="vertical-align: bottom; font-size: 8pt;">Dicetak: {{ now()->format('d/m/Y H:i') }}</td>
                <td width="33%" class="text-center">Pemilik Barang,<br><br><br><div>({{ strtoupper($service->customer->name) }})</div></td>
            </tr>
        </table>
    </div>

    {{-- =================================================
        VIEW 2: THERMAL (80mm & 58mm) - BOLD OPTIMIZED
    ================================================== --}}
    <div class="format-content thermal-view">
        <div class="text-center thermal-header-text">
            @if($store['logo'])
                <img src="{{ asset($store['logo']) }}" class="header-logo" style="width: 50px; height: 50px;">
            @endif
            <div class="uppercase" style="font-size: 11pt">{{ $store['name'] }}</div>
            <div style="font-size: 8pt;">{{ $store['address'] }}</div>
            <div style="font-size: 8pt;">WA: {{ $store['phone'] }}</div>
            <div class="line-dashed"></div>
            <div style="font-size: 11pt;">TANDA TERIMA SERVIS</div>
            <div>#{{ $service->service_number }}</div>
            <div class="line-double"></div>
        </div>
        
        {{-- Tabel dengan lebar fix agar titik dua lurus --}}
        <table class="layout-table">
            <colgroup>
                <col style="width: 25%">
                <col style="width: 5%">
                <col style="width: 70%">
            </colgroup>
            <tr><td>TGL</td><td>:</td><td>{{ $service->created_at->format('d/m/y H:i') }}</td></tr>
            <tr><td>CUST</td><td>:</td><td>{{ strtoupper($service->customer->name) }}</td></tr>
            <tr><td>BRG</td><td>:</td><td>{{ strtoupper($service->device) }}</td></tr>
            <tr><td>MODEL</td><td>:</td><td>{{ strtoupper($service->model ?? '-') }}</td></tr>
            <tr><td>RUSAK</td><td>:</td><td>{{ strtoupper($service->complaint) }}</td></tr>
            <tr><td>TEKNISI</td><td>:</td><td>{{ strtoupper($service->technician_name ?? '-') }}</td></tr>
            <tr><td>DP</td><td>:</td><td>Rp {{ number_format($service->deposit ?? 0,0,',','.') }}</td></tr>
        </table>

        <div class="line-dashed"></div>
        <div class="text-center">
            {{-- QR diberi border agar tidak samar --}}
            <img src="{{ $progressQrUrl }}" style="width: 80px; height: 80px; margin: 5px 0; border: 2pt solid #000;">
            <div style="font-size: 8pt;">SCAN CEK STATUS</div>
            <div class="line-dashed" style="margin-bottom: 10px;"></div>
            <div class="text-center" style="font-size: 8pt; margin-bottom: 10px; font-weight: bold;">SYARAT & KETENTUAN:</div>
            <div style="font-size: 7.5pt; margin-bottom: 8px; line-height: 1.4;">
                @foreach($receiptTermLines as $termLine)
                    <div style="margin-bottom: {{ $loop->last ? '8px' : '5px' }};">{{ $termLine }}</div>
                @endforeach
            </div>
            <div class="line-dashed" style="margin-bottom: 10px;"></div>
            <div style="margin-top: 10px;" class="text-center">TERIMA KASIH</div>
        </div>
    </div>
</div>

<script>
const ALLOWED_FORMATS = ['standard', 'thermal80', 'thermal58'];

function updateActiveFormatButton(format) {
    ALLOWED_FORMATS.forEach((item) => {
        const button = document.getElementById(`format-${item}`);
        if (!button) return;

        const isActive = item === format;
        button.classList.toggle('bg-blue-600', isActive);
        button.classList.toggle('hover:bg-blue-500', isActive);
        button.classList.toggle('bg-gray-600', !isActive);
        button.classList.toggle('hover:bg-gray-500', !isActive);
    });
}

function syncPrintPageSize(format) {
    const pageStyleId = 'dynamic-print-page-size';
    const existingStyle = document.getElementById(pageStyleId);
    if (existingStyle) existingStyle.remove();

    const printProfiles = {
        standard: { page: 'A4', bodyWidth: '210mm' },
        thermal80: { page: '76mm 297mm', bodyWidth: '76mm' },
        thermal58: { page: '58mm 210mm', bodyWidth: '58mm' },
    };
    const profile = printProfiles[format] || printProfiles.standard;

    const style = document.createElement('style');
    style.id = pageStyleId;
    style.textContent = `@media print {
        @page { size: ${profile.page}; margin: 0; }
        html, body {
            width: ${profile.bodyWidth} !important;
            min-width: ${profile.bodyWidth} !important;
            max-width: ${profile.bodyWidth} !important;
            margin: 0 !important;
            overflow: hidden !important;
        }
    }`;
    document.head.appendChild(style);
}

function switchFormat(format) {
    const selectedFormat = ALLOWED_FORMATS.includes(format) ? format : 'standard';
    document.getElementById('printable-area').setAttribute('data-format', selectedFormat);
    syncPrintPageSize(selectedFormat);
    updateActiveFormatButton(selectedFormat);
}

document.addEventListener('DOMContentLoaded', () => {
    switchFormat('standard');
});
</script>

</x-app-layout>
